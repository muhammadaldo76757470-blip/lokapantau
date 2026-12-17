<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_identity_fields_are_encrypted_at_rest(): void
    {
        $user = User::factory()->create([
            'role' => 'warga',
            'nik' => '3374061504980002',
            'kk' => '3374061201100001',
            'nip' => '198001012005011001',
        ]);

        $raw = DB::table('users')->where('id', $user->id)->first();

        $this->assertNotSame('3374061504980002', $raw->nik);
        $this->assertNotSame('3374061201100001', $raw->kk);
        $this->assertNotSame('198001012005011001', $raw->nip);

        $fresh = $user->fresh();
        $this->assertSame('3374061504980002', $fresh->nik);
        $this->assertSame('3374061201100001', $fresh->kk);
        $this->assertSame('198001012005011001', $fresh->nip);
        $this->assertStringContainsString('*', $fresh->maskedNik());
    }
}
