<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_with_username(): void
    {
        $user = User::factory()->create([
            'username' => 'budi',
            'email' => 'budi@example.com',
            'password' => 'rahasia123',
        ]);

        $this->post(route('login.submit'), [
            'login' => 'budi',
            'password' => 'rahasia123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_with_email_still_works(): void
    {
        $user = User::factory()->create([
            'email' => 'siti@example.com',
            'password' => 'rahasia123',
        ]);

        $this->post(route('login.submit'), [
            'login' => 'siti@example.com',
            'password' => 'rahasia123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_login_is_rejected(): void
    {
        $this->post(route('login.submit'), [
            'login' => 'tidakada',
            'password' => 'salah',
        ])->assertSessionHasErrors('login');
    }

    public function test_demo_login_still_works_for_active_seed_account(): void
    {
        $officer = User::factory()->create([
            'email' => 'petugas@lokapantau.id',
            'role' => 'petugas',
            'status' => 'active',
        ]);

        $this->from(route('login'))
            ->post(route('demo-login', 'petugas'))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($officer);
    }

    public function test_registered_user_can_login_again_before_verifying_email(): void
    {
        Notification::fake();

        $this->post('/daftar', [
            'username' => 'budi.warga',
            'email' => 'budi@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'latitude' => '-7.05',
            'longitude' => '110.42',
        ])->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'budi@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('rahasia123', $user->password));
        Notification::assertSentTo($user, VerifyEmail::class);

        $this->post(route('logout'))->assertRedirect(route('landing'));
        $this->assertGuest();

        $this->post(route('login.submit'), [
            'login' => 'budi.warga',
            'password' => 'rahasia123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);

        $this->get(route('dashboard'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_verified_user_without_profile_is_sent_to_profile_after_login(): void
    {
        $user = User::factory()->create([
            'username' => 'belumlengkap',
            'email' => 'belumlengkap@example.com',
            'password' => 'rahasia123',
            'profile_completed_at' => null,
        ]);

        $this->post(route('login.submit'), [
            'login' => 'belumlengkap',
            'password' => 'rahasia123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);

        $this->get(route('dashboard'))
            ->assertRedirect(route('profile.complete'));
    }
}
