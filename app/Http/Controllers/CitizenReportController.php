<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CitizenReport;
use App\Models\PublicProject;
use App\Models\ReportUpvote;
use App\Services\AuditChainService;
use App\Services\ImageSanitizer;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class CitizenReportController extends Controller
{
    public function index(Request $request): View
    {
        $now = Carbon::now('Asia/Jakarta');
        $warningThreshold = $now->copy()->addHours(18);

        $query = CitizenReport::query()->with(['project', 'user', 'assignedOfficer']);

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('ticket_code', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($priority = $request->query('priority')) {
            $query->where('priority', $priority);
        }

        if ($sla = $request->query('sla')) {
            if ($sla === 'overdue') {
                $query->where(function ($q) use ($now) {
                    $q->where(function ($q1) {
                        $q1->where('status', 'selesai')
                            ->whereRaw('COALESCE(resolved_at, closed_at, updated_at) > sla_deadline');
                    })->orWhere(function ($q2) use ($now) {
                        $q2->where('status', '!=', 'selesai')
                            ->where('sla_deadline', '<', $now);
                    });
                });
            } elseif ($sla === 'warning') {
                $query->where('status', '!=', 'selesai')
                    ->whereBetween('sla_deadline', [$now, $warningThreshold]);
            } elseif ($sla === 'on_track') {
                $query->where(function ($q) use ($warningThreshold) {
                    $q->where(function ($q1) {
                        $q1->where('status', 'selesai')
                            ->whereRaw('COALESCE(resolved_at, closed_at, updated_at) <= sla_deadline');
                    })->orWhere(function ($q2) use ($warningThreshold) {
                        $q2->where('status', '!=', 'selesai')
                            ->where('sla_deadline', '>', $warningThreshold);
                    });
                });
            }
        }

        $reports = $query->orderByRaw(
            "CASE status
                WHEN 'revisi' THEN 1
                WHEN 'menunggu_konfirmasi_warga' THEN 2
                WHEN 'menunggu_verifikasi' THEN 3
                WHEN 'diproses' THEN 4
                ELSE 5
            END"
        )
            ->orderBy('sla_deadline')
            ->get();

        return view('reports.index', [
            'reports' => $reports,
            'summary' => CitizenReport::summaryMetrics($now),
        ]);
    }

    public function create(Request $request): View
    {
        return view('reports.create', [
            'projects' => PublicProject::query()->orderBy('title')->get(),
            'selectedProjectId' => $request->query('proyek'),
        ]);
    }

    public function store(
        Request $request,
        AuditChainService $auditService,
        ImageSanitizer $imageSanitizer
    ): RedirectResponse {
        $validated = $request->validate([
            'title' => ['required', 'string', 'min:8', 'max:160'],
            'category' => ['required', 'string', 'max:80'],
            'priority' => ['required', 'in:normal,tinggi,kritikal'],
            'public_project_id' => ['nullable', 'exists:public_projects,id'],
            'location' => ['required', 'string', 'min:5', 'max:180'],
            'description' => ['required', 'string', 'min:20', 'max:2000'],
            'evidence_image' => ['nullable', 'file', 'mimes:jpeg,jpg,png,webp', 'max:3072'],
            'is_anonymous' => ['nullable', 'boolean'],
        ]);

        $user = Auth::user();
        $slaHours = CitizenReport::slaHoursForPriority($validated['priority']);
        $now = Carbon::now('Asia/Jakarta');

        $evidencePath = null;
        if ($request->hasFile('evidence_image')) {
            try {
                $evidencePath = $imageSanitizer->store($request->file('evidence_image'), 'reports/evidence');
            } catch (RuntimeException) {
                throw ValidationException::withMessages([
                    'evidence_image' => 'Gambar bukti tidak dapat diproses. Gunakan foto JPG, PNG, atau WEBP.',
                ]);
            }
        }

        $report = DB::transaction(function () use ($user, $validated, $evidencePath, $slaHours, $now, $auditService) {
            $report = CitizenReport::create([
                'ticket_code' => 'TMP-'.Str::ulid(),
                'user_id' => $user->id,
                'public_project_id' => $validated['public_project_id'] ?? null,
                'assigned_officer_id' => null,
                'title' => $validated['title'],
                'category' => $validated['category'],
                'priority' => $validated['priority'],
                'location' => $validated['location'],
                'description' => $validated['description'],
                'evidence_image' => $evidencePath,
                'status' => 'menunggu_verifikasi',
                'sla_hours' => $slaHours,
                'sla_deadline' => $now->copy()->addHours($slaHours),
                'upvotes_count' => 0,
                'is_anonymous' => $validated['is_anonymous'] ?? false,
            ]);

            $report->update([
                'ticket_code' => $this->generateTicketCode($report->id, $now),
            ]);

            $auditService->record(
                $user,
                'REPORT_SUBMITTED',
                'CitizenReport',
                $report->ticket_code,
                "Laporan warga baru [{$report->ticket_code}] dengan target SLA {$slaHours} jam.",
                [
                    'ticket_code' => $report->ticket_code,
                    'priority' => $report->priority,
                    'sla_hours' => $slaHours,
                    'sla_deadline' => $report->sla_deadline->toIso8601String(),
                    'public_project_id' => $report->public_project_id,
                    'is_anonymous' => $report->is_anonymous,
                ]
            );

            return $report;
        });

        return redirect()
            ->route('laporan.show', $report->ticket_code)
            ->with('success', "Tiket {$report->ticket_code} berhasil dibuat! Target SLA {$slaHours} jam telah dikunci di rantai audit.");
    }

    private function generateTicketCode(int $reportId, Carbon $now): string
    {
        $number = $reportId + 100;

        do {
            $code = 'LP-'.$now->year.'-'.str_pad((string) $number, 4, '0', STR_PAD_LEFT);
            $exists = CitizenReport::query()->where('ticket_code', $code)->exists();
            $number++;
        } while ($exists);

        return $code;
    }

    public function show(string $ticketCode): View
    {
        $report = CitizenReport::query()
            ->where('ticket_code', $ticketCode)
            ->with(['user', 'project', 'assignedOfficer', 'upvotes'])
            ->firstOrFail();

        $auditLogs = AuditLog::query()
            ->where('entity_type', 'CitizenReport')
            ->where('entity_code', $report->ticket_code)
            ->orderByDesc('sequence_number')
            ->get();

        return view('reports.show', [
            'report' => $report,
            'auditLogs' => $auditLogs,
            'hasUpvoted' => $report->isUpvotedBy(Auth::user()),
        ]);
    }

    public function upvote(CitizenReport $report): RedirectResponse
    {
        $user = Auth::user();

        if ($report->user_id === $user->id) {
            return back()->with('error', 'Pelapor tidak dapat mendukung laporannya sendiri.');
        }

        DB::transaction(function () use ($report, $user) {
            $existing = ReportUpvote::query()
                ->where('citizen_report_id', $report->id)
                ->where('user_id', $user->id)
                ->first();

            if ($existing) {
                $existing->delete();
            } else {
                ReportUpvote::create([
                    'citizen_report_id' => $report->id,
                    'user_id' => $user->id,
                ]);
            }

            $report->update([
                'upvotes_count' => $report->upvotes()->count(),
            ]);
        });

        return back()->with('success', 'Dukungan warga pada laporan berhasil diperbarui.');
    }

    public function officerAction(
        Request $request,
        CitizenReport $report,
        AuditChainService $auditService,
        ImageSanitizer $imageSanitizer
    ): RedirectResponse {
        $user = Auth::user();
        if (! $user || ! $user->canManageGovernance()) {
            abort(403, 'Hanya Petugas Instansi atau Auditor yang dapat menindaklanjuti tiket.');
        }

        $validated = $request->validate([
            'action' => ['required', 'in:proses,selesaikan_untuk_konfirmasi'],
            'resolution_note' => ['required', 'string', 'min:8', 'max:1200'],
            'resolution_image' => ['nullable', 'file', 'mimes:jpeg,jpg,png,webp', 'max:3072'],
        ]);

        $oldStatus = $report->status;
        $newStatus = $validated['action'] === 'selesaikan_untuk_konfirmasi'
            ? 'menunggu_konfirmasi_warga'
            : 'diproses';

        if (! $report->canTransitionTo($newStatus)) {
            throw ValidationException::withMessages([
                'action' => "Aksi tidak diizinkan dari status saat ini ({$report->statusLabel()}).",
            ]);
        }

        $resolutionPath = $report->resolution_image;

        if ($request->hasFile('resolution_image')) {
            try {
                $resolutionPath = $imageSanitizer->store($request->file('resolution_image'), 'reports/resolution');
            } catch (RuntimeException) {
                throw ValidationException::withMessages([
                    'resolution_image' => 'Gambar bukti penyelesaian tidak dapat diproses. Gunakan foto JPG, PNG, atau WEBP.',
                ]);
            }
        }

        $summary = $newStatus === 'menunggu_konfirmasi_warga'
            ? "Petugas menyelesaikan penanganan {$report->ticket_code}; menunggu verifikasi dua arah warga."
            : "Petugas memulai penanganan lapangan untuk tiket {$report->ticket_code}.";

        DB::transaction(function () use (
            $report,
            $user,
            $oldStatus,
            $newStatus,
            $validated,
            $resolutionPath,
            $summary,
            $auditService
        ) {
            $report->update([
                'assigned_officer_id' => $user->id,
                'status' => $newStatus,
                'resolution_note' => $validated['resolution_note'],
                'resolution_image' => $resolutionPath,
                'responded_at' => $report->responded_at ?? now(),
                'resolved_at' => $newStatus === 'menunggu_konfirmasi_warga' ? now() : $report->resolved_at,
                'sla_reminded_at' => null,
            ]);

            $auditService->record(
                $user,
                'REPORT_STATUS_CHANGED',
                'CitizenReport',
                $report->ticket_code,
                $summary,
                [
                    'ticket_code' => $report->ticket_code,
                    'status_before' => $oldStatus,
                    'status_after' => $newStatus,
                    'officer' => $user->name,
                    'has_resolution_image' => (bool) $resolutionPath,
                ]
            );
        });

        return redirect()
            ->route('laporan.show', $report->ticket_code)
            ->with('success', $summary);
    }

    public function citizenSignOff(
        Request $request,
        CitizenReport $report,
        AuditChainService $auditService
    ): RedirectResponse {
        $user = Auth::user();
        if (! ($request->user()?->id === $report->user_id)) {
            abort(403, 'Hanya warga pelapor pemilik tiket yang dapat melakukan konfirmasi hasil.');
        }

        $validated = $request->validate([
            'decision' => ['required', 'in:setuju,revisi'],
            'citizen_rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'citizen_feedback' => ['required', 'string', 'min:5', 'max:800'],
        ]);

        $oldStatus = $report->status;
        $approved = $validated['decision'] === 'setuju';
        $newStatus = $approved ? 'selesai' : 'revisi';

        if (! $report->canTransitionTo($newStatus)) {
            return back()->with('error', 'Tiket ini belum berada pada tahap verifikasi warga.');
        }

        $report->update([
            'status' => $newStatus,
            'citizen_rating' => $approved ? ($validated['citizen_rating'] ?? 5) : null,
            'citizen_feedback' => $validated['citizen_feedback'],
            'closed_at' => $approved ? now() : null,
            'sla_reminded_at' => null,
        ]);

        $summary = $approved
            ? "Warga menyetujui hasil perbaikan {$report->ticket_code} (Rating {$report->citizen_rating}/5). Tiket resmi ditutup."
            : "Warga menolak penutupan sepihak dan meminta revisi ulang pada tiket {$report->ticket_code}.";

        $auditService->record(
            $user,
            'CITIZEN_SIGN_OFF',
            'CitizenReport',
            $report->ticket_code,
            $summary,
            [
                'ticket_code' => $report->ticket_code,
                'status_before' => $oldStatus,
                'status_after' => $report->status,
                'decision' => $validated['decision'],
                'citizen_rating' => $report->citizen_rating,
            ]
        );

        return redirect()
            ->route('laporan.show', $report->ticket_code)
            ->with('success', $summary);
    }
}
