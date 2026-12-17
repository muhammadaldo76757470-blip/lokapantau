<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditChainService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditChainIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private function recordBlock(?User $actor = null, string $summary = 'Blok uji integritas.'): AuditLog
    {
        return app(AuditChainService::class)->record(
            $actor,
            'PROGRESS_UPDATED',
            'PublicProject',
            'PRJ-TEST-001',
            $summary,
            ['physical_after' => 50]
        );
    }

    public function test_fresh_chain_is_valid_and_has_external_anchor(): void
    {
        $user = User::factory()->create();
        $this->recordBlock($user);
        $this->recordBlock($user);

        $result = app(AuditChainService::class)->verifyChain();

        $this->assertTrue($result['is_valid']);
        $this->assertSame(2, $result['total_blocks']);
        $this->assertSame(2, $result['verified_blocks']);

        $anchor = json_decode(file_get_contents(config('audit.anchor_path').'/head.json'), true);
        $this->assertSame(2, $anchor['sequence_number']);
        $this->assertSame(AuditLog::query()->where('sequence_number', 2)->value('current_hash'), $anchor['hash']);
    }

    public function test_tampering_summary_invalidates_chain(): void
    {
        $user = User::factory()->create();
        $this->recordBlock($user, 'Ringkasan asli yang sah.');

        AuditLog::query()->where('sequence_number', 1)->update(['summary' => 'Ringkasan palsu.']);

        $result = app(AuditChainService::class)->verifyChain();

        $this->assertFalse($result['is_valid']);
        $this->assertSame(1, $result['anomalies'][0]['sequence_number']);
    }

    public function test_tampering_actor_name_invalidates_chain(): void
    {
        $user = User::factory()->create(['name' => 'Petugas Asli']);
        $this->recordBlock($user);

        AuditLog::query()->where('sequence_number', 1)->update(['actor_name' => 'Nama Palsu']);

        $result = app(AuditChainService::class)->verifyChain();

        $this->assertFalse($result['is_valid']);
        $this->assertSame(1, $result['anomalies'][0]['sequence_number']);
    }

    public function test_tampering_payload_invalidates_chain(): void
    {
        $user = User::factory()->create();
        $this->recordBlock($user);

        AuditLog::query()->where('sequence_number', 1)->update([
            'payload_snapshot' => json_encode(['physical_after' => 99]),
        ]);

        $this->assertFalse(app(AuditChainService::class)->verifyChain()['is_valid']);
    }

    public function test_deleting_middle_block_is_detected(): void
    {
        $user = User::factory()->create();
        $this->recordBlock($user);
        $this->recordBlock($user);
        $this->recordBlock($user);

        AuditLog::query()->where('sequence_number', 2)->delete();

        $result = app(AuditChainService::class)->verifyChain();

        $this->assertFalse($result['is_valid']);
        $this->assertNotEmpty($result['anomalies']);
    }

    public function test_deleting_tail_block_is_detected_by_external_anchor(): void
    {
        $user = User::factory()->create();
        $this->recordBlock($user);
        $this->recordBlock($user);

        AuditLog::query()->where('sequence_number', 2)->delete();

        $result = app(AuditChainService::class)->verifyChain();

        $this->assertFalse($result['is_valid']);
        $reasons = collect($result['anomalies'])->flatMap(fn ($a) => $a['reasons'])->implode(' ');
        $this->assertStringContainsString('jangkar', strtolower($reasons));
    }

    public function test_legacy_version_one_blocks_remain_verifiable(): void
    {
        $service = app(AuditChainService::class);
        $timestamp = Carbon::now('Asia/Jakarta')->startOfSecond();
        $payload = ['legacy' => true];

        $hash = $service->computeHash(
            1,
            $timestamp,
            'system',
            'GENESIS_INIT',
            'SystemLedger',
            'GENESIS',
            AuditChainService::GENESIS_HASH,
            $payload,
            1
        );

        AuditLog::create([
            'sequence_number' => 1,
            'actor_id' => null,
            'actor_name' => 'Sistem LOKAPANTAU',
            'actor_role' => 'system',
            'action_type' => 'GENESIS_INIT',
            'entity_type' => 'SystemLedger',
            'entity_code' => 'GENESIS',
            'summary' => 'Blok lama format v1.',
            'payload_snapshot' => $payload,
            'prev_hash' => AuditChainService::GENESIS_HASH,
            'current_hash' => $hash,
            'hash_version' => 1,
            'recorded_at' => $timestamp,
        ]);

        $this->recordBlock(User::factory()->create());

        $result = $service->verifyChain();

        $this->assertTrue($result['is_valid']);
        $this->assertSame(2, $result['verified_blocks']);
    }
}
