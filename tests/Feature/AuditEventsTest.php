<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuditEventsTest extends TestCase
{
    use RefreshDatabase;

    public function test_successful_login_is_recorded_in_audit_chain(): void
    {
        $user = User::factory()->create([
            'username' => 'budi.audit',
            'email' => 'budi.audit@example.com',
            'password' => 'rahasia123',
        ]);

        $this->post(route('login.submit'), [
            'login' => 'budi.audit',
            'password' => 'rahasia123',
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('audit_logs', [
            'action_type' => 'USER_LOGIN',
            'entity_type' => 'User',
            'entity_code' => 'budi.audit',
            'actor_id' => $user->id,
        ]);
    }

    public function test_registration_is_recorded_in_audit_chain(): void
    {
        Notification::fake();

        $this->post(route('register.submit'), [
            'username' => 'budi.baru',
            'email' => 'budi.baru@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'latitude' => '-7.05',
            'longitude' => '110.42',
        ])->assertRedirect(route('verification.notice'));

        $this->assertDatabaseHas('audit_logs', [
            'action_type' => 'USER_REGISTERED',
            'entity_type' => 'User',
            'entity_code' => 'budi.baru',
        ]);
    }
}
