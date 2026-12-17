<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ProjectMilestone;
use App\Models\PublicProject;
use App\Services\AuditChainService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ProjectTransparencyController extends Controller
{
    public function index(Request $request): View
    {
        $query = PublicProject::query()->withCount('reports');

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('project_code', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('responsible_agency', 'like', "%{$search}%");
            });
        }

        if ($category = $request->query('category')) {
            $query->where('category', $category);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($risk = $request->query('risk_level')) {
            $query->where('risk_level', $risk);
        }

        if ($request->boolean('anomaly')) {
            $query->whereRaw('(financial_progress - physical_progress) >= ?', [15])
                ->where('physical_progress', '<', 100);
        }

        $projects = $query->orderByRaw(
            "CASE risk_level
                WHEN 'tinggi' THEN 1
                WHEN 'sedang' THEN 2
                ELSE 3
            END"
        )
            ->orderByDesc('budget_allocated')
            ->get();

        $allProjects = PublicProject::all();
        $totalAllocated = (int) $allProjects->sum('budget_allocated');
        $totalRealized = (int) $allProjects->sum('budget_realized');

        $mapProjects = $projects->filter(fn (PublicProject $p) => $p->latitude && $p->longitude)
            ->map(fn (PublicProject $p) => [
                'code' => $p->project_code,
                'title' => $p->title,
                'slug' => $p->slug,
                'category' => $p->category,
                'location' => $p->location,
                'lat' => $p->latitude,
                'lng' => $p->longitude,
                'physical' => $p->physical_progress,
                'financial' => $p->financial_progress,
                'has_anomaly' => $p->hasBudgetAnomaly(),
                'variance_gap' => $p->budgetVarianceGap(),
                'status' => $p->status,
                'status_label' => $p->statusLabel(),
                'budget_compact' => PublicProject::formatCompactRupiah($p->budget_allocated),
                'realized_compact' => PublicProject::formatCompactRupiah($p->budget_realized),
                'url' => route('proyek.show', $p->slug),
            ])->values();

        return view('projects.index', [
            'projects' => $projects,
            'mapProjects' => $mapProjects,
            'categories' => PublicProject::query()->select('category')->distinct()->pluck('category'),
            'summary' => [
                'count' => $allProjects->count(),
                'total_allocated' => PublicProject::formatCompactRupiah($totalAllocated),
                'total_realized' => PublicProject::formatCompactRupiah($totalRealized),
                'avg_physical' => (int) round($allProjects->avg('physical_progress') ?? 0),
                'anomaly_count' => $allProjects->filter(fn (PublicProject $p) => $p->hasBudgetAnomaly())->count(),
            ],
        ]);
    }

    public function show(string $slug): View
    {
        $project = PublicProject::query()
            ->where('slug', $slug)
            ->with(['milestones', 'reports.user', 'updater', 'verifier'])
            ->firstOrFail();

        $auditLogs = AuditLog::query()
            ->where('entity_type', 'PublicProject')
            ->where('entity_code', $project->project_code)
            ->orderByDesc('sequence_number')
            ->get();

        return view('projects.show', [
            'project' => $project,
            'auditLogs' => $auditLogs,
        ]);
    }

    public function updateProgress(
        Request $request,
        PublicProject $project,
        AuditChainService $auditService
    ): RedirectResponse {
        $user = Auth::user();
        if (! $user || ! $user->isPetugas()) {
            abort(403, 'Hanya Petugas Instansi yang dapat memperbarui progres proyek. Auditor bertugas memverifikasi hasilnya.');
        }

        $validated = $request->validate([
            'physical_progress' => ['required', 'integer', 'min:0', 'max:100'],
            'budget_realized' => ['required', 'integer', 'min:0', 'max:'.$project->budget_allocated],
            'status' => ['required', 'in:perencanaan,berjalan,evaluasi,selesai,bermasalah'],
            'milestone_id' => ['nullable', 'exists:project_milestones,id'],
            'milestone_status' => ['nullable', 'in:terjadwal,berjalan,terverifikasi,tertunda'],
            'milestone_note' => ['nullable', 'string', 'max:500'],
            'audit_note' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $oldPhysical = $project->physical_progress;
        $oldRealized = $project->budget_realized;
        $oldStatus = $project->status;
        $wasVerified = $project->isVerified();

        $financialProgress = (int) min(
            100,
            round(($validated['budget_realized'] / max(1, $project->budget_allocated)) * 100)
        );
        $varianceGap = $financialProgress - (int) $validated['physical_progress'];

        $riskLevel = 'rendah';
        if ($validated['status'] === 'bermasalah' || ($varianceGap >= 15 && (int) $validated['physical_progress'] < 100)) {
            $riskLevel = 'tinggi';
        } elseif ($varianceGap >= 8) {
            $riskLevel = 'sedang';
        }

        $project->update([
            'physical_progress' => (int) $validated['physical_progress'],
            'budget_realized' => (int) $validated['budget_realized'],
            'financial_progress' => $financialProgress,
            'status' => $validated['status'],
            'risk_level' => $riskLevel,
            'last_updated_by' => $user->id,
            'verified_by' => null,
            'verified_at' => null,
        ]);

        if (! empty($validated['milestone_id'])) {
            $milestone = ProjectMilestone::query()
                ->where('id', $validated['milestone_id'])
                ->where('public_project_id', $project->id)
                ->first();

            if ($milestone) {
                $newMilestoneStatus = $validated['milestone_status'] ?? $milestone->status;
                $milestone->update([
                    'status' => $newMilestoneStatus,
                    'evidence_note' => $validated['milestone_note'] ?: $milestone->evidence_note,
                    'actual_percentage' => $newMilestoneStatus === 'terverifikasi'
                        ? $milestone->target_percentage
                        : $milestone->actual_percentage,
                    'completed_at' => $newMilestoneStatus === 'terverifikasi' ? now() : null,
                ]);
            }
        }

        $auditService->record(
            $user,
            'PROGRESS_UPDATED',
            'PublicProject',
            $project->project_code,
            $validated['audit_note'],
            [
                'project_code' => $project->project_code,
                'physical_before' => $oldPhysical,
                'physical_after' => (int) $validated['physical_progress'],
                'realized_before' => $oldRealized,
                'realized_after' => (int) $validated['budget_realized'],
                'financial_progress' => $financialProgress,
                'status_before' => $oldStatus,
                'status_after' => $validated['status'],
                'risk_level' => $riskLevel,
                'verification_reset' => $wasVerified,
            ]
        );

        return redirect()
            ->route('proyek.show', $project->slug)
            ->with('success', 'Progres proyek & realisasi anggaran diperbarui dan dicatat permanen ke rantai audit SHA-256.');
    }

    public function verify(
        Request $request,
        PublicProject $project,
        AuditChainService $auditService
    ): RedirectResponse {
        $user = Auth::user();
        if (! $user || ! $user->isAuditor()) {
            abort(403, 'Hanya Auditor Inspektorat yang dapat mengesahkan progres proyek.');
        }

        $validated = $request->validate([
            'verification_note' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $project->update([
            'verified_by' => $user->id,
            'verified_at' => now(),
        ]);

        $auditService->record(
            $user,
            'PROJECT_VERIFIED',
            'PublicProject',
            $project->project_code,
            $validated['verification_note'],
            [
                'project_code' => $project->project_code,
                'physical_progress' => $project->physical_progress,
                'financial_progress' => $project->financial_progress,
                'verified_by' => $user->name,
                'verified_at' => $project->verified_at?->toIso8601String(),
            ]
        );

        return redirect()
            ->route('proyek.show', $project->slug)
            ->with('success', 'Progres proyek telah diverifikasi oleh Auditor dan dikunci ke rantai audit SHA-256.');
    }
}
