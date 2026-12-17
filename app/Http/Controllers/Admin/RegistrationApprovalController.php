<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditChainService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RegistrationApprovalController extends Controller
{
    public function index(): View
    {
        $pendingUsers = User::query()
            ->whereIn('role', ['petugas', 'auditor'])
            ->where('status', 'pending')
            ->whereNotNull('profile_completed_at')
            ->latest()
            ->get();

        $rejectedUsers = User::query()
            ->whereIn('role', ['petugas', 'auditor'])
            ->where('status', 'rejected')
            ->whereNotNull('profile_completed_at')
            ->latest('updated_at')
            ->get();

        return view('admin.pending', [
            'pendingUsers' => $pendingUsers,
            'rejectedUsers' => $rejectedUsers,
        ]);
    }

    public function approve(Request $request, User $user, AuditChainService $auditService): RedirectResponse
    {
        abort_unless(in_array($user->role, ['petugas', 'auditor'], true), 422);
        abort_unless(in_array($user->status, ['pending', 'rejected'], true), 422, 'Akun sudah aktif atau tidak dapat disetujui.');

        $oldStatus = $user->status;

        DB::transaction(function () use ($request, $user, $auditService, $oldStatus) {
            $user->update([
                'status' => 'active',
                'rejection_reason' => null,
            ]);

            $auditService->record(
                $request->user(),
                'ACCOUNT_APPROVED',
                'User',
                $user->username,
                "Administrator menyetujui akun {$user->roleLabel()} {$user->username}.",
                [
                    'username' => $user->username,
                    'role' => $user->role,
                    'status_before' => $oldStatus,
                    'status_after' => 'active',
                ]
            );
        });

        return redirect()
            ->route('admin.pendaftar.index')
            ->with('success', "Akun {$user->username} disetujui.");
    }

    public function reject(Request $request, User $user, AuditChainService $auditService): RedirectResponse
    {
        abort_unless(in_array($user->role, ['petugas', 'auditor'], true), 422);
        abort_unless(in_array($user->status, ['pending', 'rejected'], true), 422, 'Akun sudah aktif atau tidak dapat ditolak.');

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        $oldStatus = $user->status;

        DB::transaction(function () use ($request, $user, $auditService, $validated, $oldStatus) {
            $user->update([
                'status' => 'rejected',
                'rejection_reason' => $validated['rejection_reason'],
            ]);

            $auditService->record(
                $request->user(),
                'ACCOUNT_REJECTED',
                'User',
                $user->username,
                "Administrator menolak akun {$user->roleLabel()} {$user->username}.",
                [
                    'username' => $user->username,
                    'role' => $user->role,
                    'status_before' => $oldStatus,
                    'status_after' => 'rejected',
                    'rejection_reason' => $validated['rejection_reason'],
                ]
            );
        });

        return redirect()
            ->route('admin.pendaftar.index')
            ->with('success', "Akun {$user->username} ditolak.");
    }
}
