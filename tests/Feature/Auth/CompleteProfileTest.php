<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompleteProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_warga_completing_profile_becomes_active(): void
    {
        $user = User::factory()->create([
            'role' => 'warga',
            'status' => 'pending',
            'profile_completed_at' => null,
        ]);

        $this->actingAs($user)->post(route('profile.complete.submit'), [
            'role' => 'warga',
            'kk' => '3374061201100001',
            'nik' => '3374061504980002',
        ])->assertRedirect(route('dashboard'));

        $user->refresh();
        $this->assertSame('warga', $user->role);
        $this->assertSame('active', $user->status);
        $this->assertSame('3374061201100001', $user->kk);
        $this->assertSame('3374061504980002', $user->nik);
        $this->assertNotNull($user->profile_completed_at);
    }

    public function test_warga_profile_requires_kk_and_nik(): void
    {
        $user = User::factory()->create([
            'role' => 'warga',
            'status' => 'pending',
            'profile_completed_at' => null,
        ]);

        $this->actingAs($user)->post(route('profile.complete.submit'), [
            'role' => 'warga',
        ])->assertSessionHasErrors(['kk', 'nik']);
    }

    public function test_officer_profile_requires_agency_nip_and_unit(): void
    {
        $user = User::factory()->create([
            'role' => 'petugas',
            'status' => 'pending',
            'profile_completed_at' => null,
        ]);

        $this->actingAs($user)->post(route('profile.complete.submit'), [
            'role' => 'petugas',
        ])->assertSessionHasErrors(['agency_name', 'nip', 'unit_kerja']);
    }

    public function test_officer_completing_profile_stays_pending(): void
    {
        $user = User::factory()->create([
            'role' => 'petugas',
            'status' => 'pending',
            'profile_completed_at' => null,
        ]);

        $this->actingAs($user)->post(route('profile.complete.submit'), [
            'role' => 'petugas',
            'agency_name' => 'Dinas Pekerjaan Umum',
            'nip' => '198001012005011001',
            'unit_kerja' => 'Bidang Infrastruktur',
        ])->assertRedirect(route('account.pending'));

        $user->refresh();
        $this->assertSame('petugas', $user->role);
        $this->assertSame('pending', $user->status);
        $this->assertSame('Dinas Pekerjaan Umum', $user->agency_name);
        $this->assertSame('Bidang Infrastruktur', $user->unit_kerja);
        $this->assertNotNull($user->profile_completed_at);
    }

    public function test_completed_profile_cannot_be_resubmitted(): void
    {
        $user = User::factory()->pendingApproval()->create();

        $this->actingAs($user)->post(route('profile.complete.submit'), [
            'role' => 'warga',
        ])->assertRedirect(route('account.pending'));

        $user->refresh();
        $this->assertSame('petugas', $user->role);
        $this->assertSame('pending', $user->status);
    }

    public function test_switching_from_officer_to_warga_activates_account(): void
    {
        $user = User::factory()->create([
            'role' => 'petugas',
            'status' => 'pending',
            'profile_completed_at' => null,
        ]);

        $this->actingAs($user)->post(route('profile.complete.submit'), [
            'role' => 'warga',
            'kk' => '3374061201100001',
            'nik' => '3374061504980002',
        ])->assertRedirect(route('dashboard'));

        $this->assertSame('active', $user->fresh()->status);
        $this->assertNull($user->fresh()->agency_name);
        $this->assertNull($user->fresh()->nip);
        $this->assertNull($user->fresh()->unit_kerja);
        $this->assertSame('3374061201100001', $user->fresh()->kk);
        $this->assertSame('3374061504980002', $user->fresh()->nik);
    }
}
