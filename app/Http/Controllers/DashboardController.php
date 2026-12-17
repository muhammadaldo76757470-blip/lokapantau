<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CitizenReport;
use App\Models\PublicProject;
use App\Models\User;
use App\Services\AuditChainService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(AuditChainService $auditService): View
    {
        $user = Auth::user();
        $chainVerification = $auditService->cachedVerification();
        $projects = PublicProject::query()->withCount('reports')->orderByDesc('budget_allocated')->get();

        $myReports = CitizenReport::query()
            ->with(['project', 'assignedOfficer'])
            ->where('user_id', $user->id)
            ->orderBy('sla_deadline')
            ->get();

        $awaitingMySignOff = $myReports->where('status', 'menunggu_konfirmasi_warga')->values();

        $priorityQueue = $user->canManageGovernance()
            ? CitizenReport::query()
                ->with(['project', 'user'])
                ->where('status', '!=', 'selesai')
                ->orderBy('sla_deadline')
                ->get()
            : collect();

        $anomalyProjects = $projects->filter(fn (PublicProject $p) => $p->hasBudgetAnomaly() || $p->risk_level === 'tinggi')->values();

        $slaMetrics = CitizenReport::summaryMetrics();

        $pendingApprovals = $user->isAdmin()
            ? User::query()
                ->whereIn('role', ['petugas', 'auditor'])
                ->where('status', 'pending')
                ->whereNotNull('profile_completed_at')
                ->count()
            : 0;

        return view('dashboard.index', [
            'user' => $user,
            'chainVerification' => $chainVerification,
            'projects' => $projects,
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
