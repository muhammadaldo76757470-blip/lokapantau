<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CitizenReport;
use App\Models\PublicProject;
use App\Services\AuditChainService;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index(AuditChainService $auditService): View
    {
        $projects = PublicProject::query()
            ->withCount('reports')
            ->orderByDesc('budget_allocated')
            ->get();

        $totalAllocated = (int) $projects->sum('budget_allocated');
        $totalRealized = (int) $projects->sum('budget_realized');
        $absorptionPercent = $totalAllocated > 0
            ? round(($totalRealized / $totalAllocated) * 100, 1)
            : 0;

        $recentReports = CitizenReport::query()
            ->with(['project', 'user'])
            ->latest()
            ->take(4)
            ->get();

        $slaMetrics = CitizenReport::summaryMetrics();
        $totalReports = $slaMetrics['total'];
        $onTrackReports = max(0, $totalReports - $slaMetrics['overdue']);
        $slaComplianceRate = $totalReports > 0
            ? round(($onTrackReports / $totalReports) * 100, 1)
            : 100;

        $anomalyProjects = $projects->filter(fn (PublicProject $p) => $p->hasBudgetAnomaly());
        $chainStatus = $auditService->cachedVerification();

        $chartProjects = $projects->map(fn (PublicProject $p) => [
            'code' => $p->project_code,
            'short_title' => mb_strimwidth($p->title, 0, 26, '…'),
            'physical' => $p->physical_progress,
            'financial' => $p->financial_progress,
            'allocated_m' => round($p->budget_allocated / 1_000_000_000, 2),
            'realized_m' => round($p->budget_realized / 1_000_000_000, 2),
        ])->values();

        $mapProjects = $projects->filter(fn (PublicProject $p) => $p->latitude && $p->longitude)
            ->map(fn (PublicProject $p) => [
                'code' => $p->project_code,
                'title' => $p->title,
                'slug' => $p->slug,
                'location' => $p->location,
                'lat' => $p->latitude,
                'lng' => $p->longitude,
                'physical' => $p->physical_progress,
                'financial' => $p->financial_progress,
                'has_anomaly' => $p->hasBudgetAnomaly(),
                'status' => $p->status,
                'status_label' => $p->statusLabel(),
                'budget_compact' => PublicProject::formatCompactRupiah($p->budget_allocated),
                'url' => route('proyek.show', $p->slug),
            ])->values();

        return view('landing', [
            'projects' => $projects->take(3),
            'recentReports' => $recentReports,
            'recentAuditBlocks' => AuditLog::query()->orderByDesc('sequence_number')->take(4)->get(),
            'stats' => [
                'total_allocated_compact' => PublicProject::formatCompactRupiah($totalAllocated),
                'total_realized_compact' => PublicProject::formatCompactRupiah($totalRealized),
                'absorption_percent' => $absorptionPercent,
                'total_projects' => $projects->count(),
                'anomaly_count' => $anomalyProjects->count(),
                'total_reports' => $totalReports,
                'sla_compliance_rate' => $slaComplianceRate,
                'awaiting_citizen_signoff' => $slaMetrics['awaiting_signoff'],
            ],
            'chainStatus' => $chainStatus,
            'chartProjects' => $chartProjects,
            'mapProjects' => $mapProjects,
        ]);
    }
}
