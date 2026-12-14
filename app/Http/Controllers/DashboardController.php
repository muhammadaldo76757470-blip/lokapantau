<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CitizenReport;
use App\Models\PublicProject;
use App\Services\AuditChainService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(AuditChainService $auditService): View
    {
        $user = Auth::user();
        $chainVerification = $auditService->verifyChain();
        $projects = PublicProject::query()->withCount('reports')->orderByDesc('budget_allocated')->get();
        $allReports = CitizenReport::query()->with(['project', 'user', 'assignedOfficer'])->orderBy('sla_deadline')->get();

        $myReports = $allReports->where('user_id', $user->id)->values();
        $awaitingMySignOff = $myReports->where('status', 'menunggu_konfirmasi_warga')->values();

        $priorityQueue = $allReports
            ->where('status', '!=', 'selesai')
            ->sortBy('sla_deadline')
            ->values();

        $anomalyProjects = $projects->filter(fn (PublicProject $p) => $p->hasBudgetAnomaly() || $p->risk_level === 'tinggi')->values();

        $slaMetrics = [
            'on_track' => $allReports->filter(fn (CitizenReport $r) => $r->slaState() === 'on_track')->count(),
            'warning' => $allReports->filter(fn (CitizenReport $r) => $r->slaState() === 'warning')->count(),
            'overdue' => $allReports->filter(fn (CitizenReport $r) => $r->slaState() === 'overdue')->count(),
        ];

        $pendingApprovals = $user->isAdmin()
            ? \App\Models\User::query()
                ->whereIn('role', ['petugas', 'auditor'])
                ->where('status', 'pending')
                ->whereNotNull('profile_completed_at')
                ->count()
            : 0;

        return view('dashboard.index', [
            'user' => $user,
            'chainVerification' => $chainVerification,
            'projects' => $projects,
            'allReports' => $allReports,
            'myReports' => $myReports,
            'awaitingMySignOff' => $awaitingMySignOff,
            'priorityQueue' => $priorityQueue,
            'anomalyProjects' => $anomalyProjects,
            'slaMetrics' => $slaMetrics,
            'pendingApprovals' => $pendingApprovals,
            'recentAuditLogs' => AuditLog::query()->orderByDesc('sequence_number')->take(6)->get(),
        ]);
    }
}
