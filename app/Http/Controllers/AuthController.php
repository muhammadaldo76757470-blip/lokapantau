<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditChainService;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request, AuditChainService $auditService): RedirectResponse
    {
        $validated = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()
            ->where('email', $validated['login'])
            ->orWhere('username', strtolower($validated['login']))
            ->first();

        if ($user && Auth::attempt(
            ['email' => $user->email, 'password' => $validated['password']],
            $request->boolean('remember')
        )) {
            $request->session()->regenerate();

            $auditService->record(
                $user,
                'USER_LOGIN',
                'User',
                $user->username,
                "Pengguna {$user->username} berhasil masuk ke portal.",
                [
                    'username' => $user->username,
                    'role' => $user->role,
                    'remember' => $request->boolean('remember'),
                ]
            );

            return redirect()->intended(route('dashboard'))
                ->with('success', 'Selamat datang kembali di LOKAPANTAU.');
        }

        return back()
            ->withErrors(['login' => 'Email/username atau kata sandi tidak sesuai.'])
            ->onlyInput('login');
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request, AuditChainService $auditService): RedirectResponse
    {
        $request->merge([
            'username' => Str::lower(trim((string) $request->input('username'))),
        ]);

        $validated = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users', 'username')],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $palette = ['#06b6d4', '#3b82f6', '#10b981', '#8b5cf6', '#f59e0b'];

        $user = User::create([
            'name' => $validated['username'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => 'warga',
            'status' => 'pending',
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'avatar_color' => $palette[array_rand($palette)],
        ]);

        $auditService->record(
            $user,
            'USER_REGISTERED',
            'User',
            $user->username,
            "Pendaftaran akun baru {$user->username} (menunggu verifikasi email).",
            [
                'username' => $user->username,
                'email_verified' => false,
            ]
        );

        $user->sendEmailVerificationNotification();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('verification.notice')
            ->with('success', 'Akun berhasil dibuat. Verifikasi email Anda untuk melanjutkan.');
    }

    public function showVerifyEmail(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        $demoVerificationUrl = null;

        if (config('mail.default') === 'log' && app()->environment(['local', 'testing'])) {
            $demoVerificationUrl = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
                'id' => $user->id,
                'hash' => sha1($user->email),
            ]);
        }

        return view('auth.verify-email', [
            'demoVerificationUrl' => $demoVerificationUrl,
        ]);
    }

    public function verifyEmail(EmailVerificationRequest $request): RedirectResponse
    {
        $request->fulfill();

        return redirect()
            ->route('profile.complete')
            ->with('success', 'Email berhasil diverifikasi. Lengkapi profil sesuai role Anda.');
    }

    public function resendVerification(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('success', 'Link verifikasi baru telah dikirim ke email Anda.');
    }

    public function showCompleteProfile(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->hasCompletedProfile()) {
            return match ($user->status) {
                'active' => redirect()->route('dashboard'),
                'rejected' => redirect()->route('account.rejected'),
                default => redirect()->route('account.pending'),
            };
        }

        return view('auth.complete-profile');
    }

    public function completeProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasCompletedProfile()) {
            return match ($user->status) {
                'active' => redirect()->route('dashboard'),
                'rejected' => redirect()->route('account.rejected'),
                default => redirect()->route('account.pending'),
            };
        }

        $validated = $request->validate([
            'role' => ['required', Rule::in(['warga', 'petugas', 'auditor'])],
            'kk' => ['required_if:role,warga', 'nullable', 'regex:/^\d{16}$/'],
            'nik' => ['required_if:role,warga', 'nullable', 'regex:/^\d{16}$/'],
            'agency_name' => ['required_if:role,petugas,auditor', 'nullable', 'string', 'max:150'],
            'nip' => ['required_if:role,petugas,auditor', 'nullable', 'regex:/^\d{8,20}$/'],
            'unit_kerja' => ['required_if:role,petugas,auditor', 'nullable', 'string', 'max:120'],
        ], [
            'kk.required_if' => 'Nomor KK wajib diisi untuk akun warga.',
            'kk.regex' => 'Nomor KK harus 16 digit angka.',
            'nik.required_if' => 'NIK wajib diisi untuk akun warga.',
            'nik.regex' => 'NIK harus 16 digit angka.',
            'agency_name.required_if' => 'Instansi wajib diisi untuk petugas/auditor.',
            'nip.required_if' => 'NIP wajib diisi untuk petugas/auditor.',
            'nip.regex' => 'NIP harus 8-20 digit angka.',
            'unit_kerja.required_if' => 'Unit kerja wajib diisi untuk petugas/auditor.',
        ]);

        $isStaff = in_array($validated['role'], ['petugas', 'auditor'], true);
        $status = $isStaff ? 'pending' : 'active';

        $user->update([
            'role' => $validated['role'],
            'kk' => $isStaff ? null : ($validated['kk'] ?? null),
            'nik' => $isStaff ? null : ($validated['nik'] ?? null),
            'agency_name' => $isStaff ? $validated['agency_name'] : null,
            'nip' => $isStaff ? $validated['nip'] : null,
            'unit_kerja' => $isStaff ? $validated['unit_kerja'] : null,
            'status' => $status,
            'rejection_reason' => null,
            'profile_completed_at' => now(),
        ]);

        return $status === 'active'
            ? redirect()->route('dashboard')->with('success', 'Profil lengkap. Akun Anda sudah aktif.')
            : redirect()->route('account.pending')->with('success', 'Data instansi terkirim. Menunggu persetujuan admin.');
    }

    public function showPending(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if (! $user->hasCompletedProfile()) {
            return redirect()->route('profile.complete');
        }

        if ($user->status === 'active') {
            return redirect()->route('dashboard');
        }

        if ($user->status === 'rejected') {
            return redirect()->route('account.rejected');
        }

        return view('auth.pending-approval');
    }

    public function showRejected(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if (! $user->hasCompletedProfile()) {
            return redirect()->route('profile.complete');
        }

        if ($user->status !== 'rejected') {
            return redirect()->route('dashboard');
        }

        return view('auth.rejected', [
            'rejectionReason' => $user->rejection_reason,
        ]);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing')
            ->with('success', 'Anda telah keluar dari sesi LOKAPANTAU.');
    }

    public function quickDemoLogin(Request $request, string $role): RedirectResponse
    {
        abort_unless(config('app.demo_login'), 404);

        $demoEmailMap = [
            'warga' => 'warga@lokapantau.id',
            'petugas' => 'petugas@lokapantau.id',
            'auditor' => 'auditor@lokapantau.id',
        ];

        if (! isset($demoEmailMap[$role])) {
            abort(404);
        }

        $user = User::query()->where('email', $demoEmailMap[$role])->firstOrFail();
        Auth::login($user);
        $request->session()->regenerate();

        $previous = url()->previous();
        $isAuthPage = str_contains($previous, '/masuk') || str_contains($previous, '/daftar');

        return ($isAuthPage ? redirect()->route('dashboard') : redirect()->back())
            ->with('success', "Mode Demo aktif sebagai {$user->name} ({$user->roleLabel()}).");
    }
}
