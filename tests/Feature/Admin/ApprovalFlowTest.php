<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApprovalFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_see_pending_officers(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pending = User::factory()->pendingApproval()->create();

        $this->actingAs($admin)
            ->get(route('admin.pendaftar.index'))
            ->assertOk()
            ->assertSee($pending->username);
    }

    public function test_non_admin_is_forbidden(): void
    {
        $warga = User::factory()->create();

        $this->actingAs($warga)
            ->get(route('admin.pendaftar.index'))
            ->assertForbidden();
    }

    public function test_admin_can_approve_pending_officer(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pending = User::factory()->pendingApproval()->create();

        $this->actingAs($admin)
            ->post(route('admin.pendaftar.approve', $pending))
            ->assertRedirect(route('admin.pendaftar.index'));

        $this->assertSame('active', $pending->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'action_type' => 'ACCOUNT_APPROVED',
            'entity_code' => $pending->username,
        ]);
    }

    public function test_admin_can_reject_with_reason(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pending = User::factory()->pendingApproval()->create();

        $this->actingAs($admin)
            ->post(route('admin.pendaftar.reject', $pending), [
                'rejection_reason' => 'NIP tidak terdaftar di instansi.',
            ])
            ->assertRedirect(route('admin.pendaftar.index'));

        $pending->refresh();
        $this->assertSame('rejected', $pending->status);
        $this->assertSame('NIP tidak terdaftar di instansi.', $pending->rejection_reason);
        $this->assertDatabaseHas('audit_logs', [
            'action_type' => 'ACCOUNT_REJECTED',
            'entity_code' => $pending->username,
        ]);
    }

    public function test_reject_requires_reason(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pending = User::factory()->pendingApproval()->create();

        $this->actingAs($admin)
            ->post(route('admin.pendaftar.reject', $pending), [])
            ->assertSessionHasErrors('rejection_reason');
    }

    public function test_admin_can_reapprove_rejected_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $rejected = User::factory()->pendingApproval()->create([
            'status' => 'rejected',
            'rejection_reason' => 'Data kurang lengkap',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.pendaftar.index'))
            ->assertOk()
            ->assertSee('Ditolak (dapat disetujui ulang)');

        $this->actingAs($admin)
            ->post(route('admin.pendaftar.approve', $rejected))
            ->assertRedirect(route('admin.pendaftar.index'));

        $rejected->refresh();
        $this->assertSame('active', $rejected->status);
        $this->assertNull($rejected->rejection_reason);
    }
}
