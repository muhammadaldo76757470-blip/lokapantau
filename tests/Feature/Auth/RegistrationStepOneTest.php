<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationStepOneTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_pending_user_with_gps(): void
    {
        Notification::fake();

        $response = $this->post('/daftar', [
            'username' => 'Budi.Warga',
            'email' => 'budi@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'latitude' => '-7.0500000',
            'longitude' => '110.4200000',
        ]);

        $response->assertRedirect('/verifikasi-email');

        $user = User::where('email', 'budi@example.com')->firstOrFail();
        $this->assertSame('budi.warga', $user->username);
        $this->assertSame('warga', $user->role);
        $this->assertSame('pending', $user->status);
        $this->assertNull($user->email_verified_at);
        $this->assertSame('-7.0500000', (string) $user->latitude);
        $this->assertAuthenticatedAs($user);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_duplicate_username_is_case_insensitive(): void
    {
        User::factory()->create(['username' => 'budi']);

        $this->post('/daftar', [
            'username' => 'BUDI',
            'email' => 'budi2@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'latitude' => '-7.05',
            'longitude' => '110.42',
        ])->assertSessionHasErrors('username');
    }

    public function test_registration_requires_gps_and_password_confirmation(): void
    {
        $this->post('/daftar', [
            'username' => 'tanpagps',
            'email' => 'tanpagps@example.com',
            'password' => 'rahasia123',
        ])->assertSessionHasErrors(['latitude', 'longitude', 'password']);
    }

    public function test_duplicate_email_is_rejected(): void
    {
        User::factory()->create(['email' => 'sama@example.com']);

        $this->post('/daftar', [
            'username' => 'uniklain',
            'email' => 'sama@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'latitude' => '-7.05',
            'longitude' => '110.42',
        ])->assertSessionHasErrors('email');
    }
}
