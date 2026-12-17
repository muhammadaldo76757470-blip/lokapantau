<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AuditChainService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditTrailSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_audit_ledger_endpoints(): void
    {
        $this->get(route('audit.index'))->assertRedirect(route('login'));
        $this->post(route('audit.verify'))->assertRedirect(route('login'));
        $this->get(route('audit.export-csv'))->assertRedirect(route('login'));
        $this->get(route('audit.print'))->assertRedirect(route('login'));
    }

    public function test_warga_cannot_access_audit_ledger_endpoints(): void
    {
        $warga = User::factory()->create(['role' => 'warga']);

        $this->actingAs($warga)->get(route('audit.index'))->assertForbidden();
        $this->actingAs($warga)->post(route('audit.verify'))->assertForbidden();
        $this->actingAs($warga)->get(route('audit.export-csv'))->assertForbidden();
        $this->actingAs($warga)->get(route('audit.print'))->assertForbidden();
        $this->actingAs($warga)->post(route('audit.anchor'))->assertForbidden();
    }

    public function test_staff_roles_can_access_audit_ledger_endpoints(): void
    {
        foreach (['petugas', 'auditor', 'admin'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)->get(route('audit.index'))->assertOk();
            $this->actingAs($user)->post(route('audit.verify'))->assertRedirect(route('audit.index'));
            $this->actingAs($user)->get(route('audit.export-csv'))->assertOk();
            $this->actingAs($user)->get(route('audit.print'))->assertOk();
        }
    }

    public function test_staff_can_create_external_anchor(): void
    {
        $auditor = User::factory()->create(['role' => 'auditor']);

        app(AuditChainService::class)->record(
            $auditor,
            'GENESIS_INIT',
            'SystemLedger',
            'GENESIS',
            'Inisialisasi ledger untuk pengujian jangkar.'
        );

        $this->actingAs($auditor)
            ->post(route('audit.anchor'))
            ->assertRedirect(route('audit.index'));

        $this->assertFileExists(config('audit.anchor_path').'/head.json');
    }
}
