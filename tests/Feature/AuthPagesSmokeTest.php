<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthPagesSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_auth_pages_render(): void
    {
        $this->get(route('login'))->assertOk();
        $this->get(route('register'))->assertOk();
    }

    public function test_verification_notice_renders(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get(route('verification.notice'))->assertOk();
    }

    public function test_complete_profile_page_renders(): void
    {
        $user = User::factory()->create(['profile_completed_at' => null]);

        $this->actingAs($user)->get(route('profile.complete'))->assertOk();
    }

    public function test_pending_and_rejected_pages_render(): void
    {
        $pending = User::factory()->pendingApproval()->create();

        $this->actingAs($pending)->get(route('account.pending'))->assertOk();

        $rejected = User::factory()->pendingApproval()->create([
            'status' => 'rejected',
            'rejection_reason' => 'Data tidak lengkap',
        ]);

        $this->actingAs($rejected)->get(route('account.rejected'))
            ->assertOk()
            ->assertSee('Data tidak lengkap');
    }

    public function test_admin_dashboard_renders(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Panel Administrator');
    }
}
