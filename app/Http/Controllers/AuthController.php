<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'))
                ->with('success', 'Selamat datang kembali di LOKAPANTAU.');
        }

        return back()
            ->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])
            ->onlyInput('email');
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'nik' => ['nullable', 'string', 'min:12', 'max:20'],
            'phone' => ['nullable', 'string', 'max:24'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'nik' => $validated['nik'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'role' => 'warga',
            'avatar_color' => '#06b6d4',
            'password' => $validated['password'],
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('dashboard')
            ->with('success', 'Akun warga berhasil dibuat. Anda sekarang dapat mengirim laporan berbasis SLA dan mengawasi anggaran publik.');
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
