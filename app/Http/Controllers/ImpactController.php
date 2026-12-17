<?php

namespace App\Http\Controllers;

use App\Models\CitizenReport;
use App\Models\PublicProject;
use App\Services\AuditChainService;
use Illuminate\View\View;

class ImpactController extends Controller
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

        $anomalyCount = $projects->filter(fn (PublicProject $p) => $p->hasBudgetAnomaly())->count();
        $verifiedProjects = $projects->filter(fn (PublicProject $p) => $p->verified_at !== null)->count();

        $slaMetrics = CitizenReport::summaryMetrics();
        $totalReports = $slaMetrics['total'];
        $onTrackReports = max(0, $totalReports - $slaMetrics['overdue']);
        $slaComplianceRate = $totalReports > 0
            ? round(($onTrackReports / $totalReports) * 100, 1)
            : 100;
        $resolvedReports = CitizenReport::query()->where('status', 'selesai')->count();

        $chainStatus = $auditService->cachedVerification();

        $caseStudy = $projects->first(fn (PublicProject $p) => str_contains((string) $p->slug, 'kaligawe'))
            ?? $projects->first();

        return view('impact.index', [
            'metrics' => [
                'total_projects' => $projects->count(),
                'verified_projects' => $verifiedProjects,
                'total_allocated_compact' => PublicProject::formatCompactRupiah($totalAllocated),
                'total_realized_compact' => PublicProject::formatCompactRupiah($totalRealized),
                'absorption_percent' => $absorptionPercent,
                'anomaly_count' => $anomalyCount,
                'total_reports' => $totalReports,
                'resolved_reports' => $resolvedReports,
                'sla_compliance_rate' => $slaComplianceRate,
                'audit_blocks' => $chainStatus['total_blocks'],
                'audit_valid' => $chainStatus['is_valid'],
                'audit_verified_blocks' => $chainStatus['verified_blocks'],
                'has_anchor' => $chainStatus['anchor'] !== null,
            ],
            'caseStudy' => $caseStudy,
        ]);
    }
}
