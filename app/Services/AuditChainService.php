<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AuditChainService
{
    public const GENESIS_HASH = '0000000000000000000000000000000000000000000000000000000000000000';

    /**
     * Append a tamper-evident SHA-256 hash-chained audit block.
     */
    public function record(
        ?User $actor,
        string $actionType,
        string $entityType,
        string $entityCode,
        string $summary,
        array $payload = [],
        ?Carbon $recordedAt = null
    ): AuditLog {
        return DB::transaction(function () use (
            $actor,
            $actionType,
            $entityType,
            $entityCode,
            $summary,
            $payload,
            $recordedAt
        ) {
            $latestBlock = AuditLog::query()
                ->lockForUpdate()
                ->orderByDesc('sequence_number')
                ->first();

            $sequenceNumber = $latestBlock ? $latestBlock->sequence_number + 1 : 1;
            $prevHash = $latestBlock ? $latestBlock->current_hash : self::GENESIS_HASH;
            $timestamp = ($recordedAt ? $recordedAt->copy() : Carbon::now('Asia/Jakarta'))
                ->setTimezone('Asia/Jakarta')
                ->startOfSecond();

            $actorName = $actor?->name ?? 'Sistem LOKAPANTAU';
            $actorRole = $actor?->role ?? 'system';
            $normalizedPayload = $this->canonicalize($payload);

            $currentHash = $this->computeHash(
                $sequenceNumber,
                $timestamp,
                $actorRole,
                $actionType,
                $entityType,
                $entityCode,
                $prevHash,
                $normalizedPayload
            );

            return AuditLog::create([
                'sequence_number' => $sequenceNumber,
                'actor_id' => $actor?->id,
                'actor_name' => $actorName,
                'actor_role' => $actorRole,
                'action_type' => $actionType,
                'entity_type' => $entityType,
                'entity_code' => $entityCode,
                'summary' => $summary,
                'payload_snapshot' => $normalizedPayload,
                'prev_hash' => $prevHash,
                'current_hash' => $currentHash,
                'recorded_at' => $timestamp,
            ]);
        });
    }

    /**
     * Verify every block in the hash chain from Genesis (#1) to the latest record.
     *
     * @return array{
     *     is_valid: bool,
     *     total_blocks: int,
     *     verified_blocks: int,
     *     last_hash: string,
     *     checked_at: string,
     *     anomalies: list<array<string, mixed>>
     * }
     */
    public function verifyChain(): array
    {
        $blocks = AuditLog::query()
            ->orderBy('sequence_number')
            ->get();

        $expectedPrevHash = self::GENESIS_HASH;
        $verifiedBlocks = 0;
        $anomalies = [];
        $lastHash = self::GENESIS_HASH;

        foreach ($blocks as $block) {
            $blockValid = true;
            $reasons = [];

            if ($block->prev_hash !== $expectedPrevHash) {
                $blockValid = false;
                $reasons[] = 'Rantai prev_hash tidak cocok dengan blok sebelumnya.';
            }

            $timestamp = Carbon::parse($block->recorded_at)
                ->setTimezone('Asia/Jakarta')
                ->startOfSecond();

            $recalculated = $this->computeHash(
                (int) $block->sequence_number,
                $timestamp,
                $block->actor_role,
                $block->action_type,
                $block->entity_type,
                $block->entity_code,
                $block->prev_hash,
                $this->canonicalize($block->payload_snapshot ?? [])
            );

            if (! hash_equals($recalculated, $block->current_hash)) {
                $blockValid = false;
                $reasons[] = 'Hash SHA-256 payload/metadata tidak sesuai (terindikasi perubahan langsung di database).';
            }

            if ($blockValid) {
                $verifiedBlocks++;
            } else {
                $anomalies[] = [
                    'sequence_number' => $block->sequence_number,
                    'entity_code' => $block->entity_code,
                    'stored_hash' => $block->current_hash,
                    'expected_hash' => $recalculated,
                    'reasons' => $reasons,
                ];
            }

            $expectedPrevHash = $block->current_hash;
            $lastHash = $block->current_hash;
        }

        return [
            'is_valid' => count($anomalies) === 0 && $blocks->count() > 0,
            'total_blocks' => $blocks->count(),
            'verified_blocks' => $verifiedBlocks,
            'last_hash' => $lastHash,
            'checked_at' => Carbon::now('Asia/Jakarta')->format('d M Y, H:i:s') . ' WIB',
            'anomalies' => $anomalies,
        ];
    }

    public function computeHash(
        int $sequenceNumber,
        Carbon $timestamp,
        string $actorRole,
        string $actionType,
        string $entityType,
        string $entityCode,
        string $prevHash,
        array $normalizedPayload
    ): string {
        $jsonPayload = json_encode(
            $normalizedPayload,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        $preimage = implode('|', [
            $sequenceNumber,
            $timestamp->format('Y-m-d\TH:i:sP'),
            $actorRole,
            $actionType,
            $entityType,
            $entityCode,
            $prevHash,
            $jsonPayload,
        ]);

        return hash('sha256', $preimage);
    }

    /**
     * Deterministically sort associative keys recursively while keeping list indices intact.
     */
    private function canonicalize(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (! array_is_list($value)) {
            ksort($value);
        }

        foreach ($value as $key => $item) {
            $value[$key] = $this->canonicalize($item);
        }

        return $value;
    }
}
