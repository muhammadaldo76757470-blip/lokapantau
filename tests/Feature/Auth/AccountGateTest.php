<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountGateTest extends TestCase
{
    use RefreshDatabase;

    public function test_unverified_user_is_redirected_to_verification_notice(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get('/dashboard')
            ->assertRedirect(route('verification.notice'));
    }

    public function test_verified_user_without_profile_is_redirected_to_complete_profile(): void
    {
        $user = User::factory()->create(['profile_completed_at' => null]);

        $this->actingAs($user)->get('/dashboard')
            ->assertRedirect(route('profile.complete'));
    }

    public function test_pending_officer_is_redirected_to_pending_page(): void
    {
        $user = User::factory()->pendingApproval()->create();

        $this->actingAs($user)->get('/dashboard')
            ->assertRedirect(route('account.pending'));
    }

    public function test_rejected_user_is_redirected_to_rejected_page(): void
    {
        $user = User::factory()->create([
            'status' => 'rejected',
            'rejection_reason' => 'NIP tidak valid',
        ]);

        $this->actingAs($user)->get('/dashboard')
            ->assertRedirect(route('account.rejected'));
    }

    public function test_active_user_can_open_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/dashboard')->assertOk();
    }
}
