<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_table_has_registration_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('users', [
            'username', 'nip', 'unit_kerja', 'latitude', 'longitude',
            'status', 'profile_completed_at', 'rejection_reason',
        ]));
    }

    public function test_factory_creates_active_verified_user(): void
    {
        $user = User::factory()->create();

        $this->assertNotEmpty($user->username);
        $this->assertTrue($user->isActiveAccount());
        $this->assertFalse($user->isAdmin());
    }

    public function test_admin_helper_and_label(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->assertTrue($admin->isAdmin());
        $this->assertSame('Administrator Sistem', $admin->roleLabel());
    }

    public function test_unverified_user_is_not_active(): void
    {
        $user = User::factory()->unverified()->create();

        $this->assertFalse($user->isActiveAccount());
    }

    public function test_pending_approval_state_is_not_active(): void
    {
        $user = User::factory()->pendingApproval()->create();

        $this->assertSame('petugas', $user->role);
        $this->assertSame('pending', $user->status);
        $this->assertTrue($user->hasCompletedProfile());
        $this->assertFalse($user->isActiveAccount());
    }
}
