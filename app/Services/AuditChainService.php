<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class AuditChainService
{
    public const GENESIS_HASH = '0000000000000000000000000000000000000000000000000000000000000000';

    /**
     * Versi 2 memasukkan actor_name dan summary ke dalam preimage hash.
     * Blok lama (v1) tetap dapat diverifikasi dengan rumus lamanya.
     */
    public const CURRENT_HASH_VERSION = 2;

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
        $log = DB::transaction(function () use (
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

            $actorName = $actor->name ?? 'Sistem LOKAPANTAU';
            $actorRole = $actor->role ?? 'system';
            $normalizedPayload = $this->canonicalize($payload);

            $currentHash = $this->computeHash(
                $sequenceNumber,
                $timestamp,
                $actorRole,
                $actionType,
                $entityType,
                $entityCode,
                $prevHash,
                $normalizedPayload,
                self::CURRENT_HASH_VERSION,
                $actorName,
                $summary
            );

            return AuditLog::create([
                'sequence_number' => $sequenceNumber,
                'hash_version' => self::CURRENT_HASH_VERSION,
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

        // Simpan jangkar eksternal di luar database agar pemotongan blok terakhir terdeteksi.
        $this->writeAnchor($log->sequence_number, $log->current_hash);
        $this->flushVerificationCache();

        return $log;
    }

    /**
     * Hasil verifikasi rantai yang di-cache singkat untuk halaman ringkasan (landing/dashboard).
     *
     * @return array<string, mixed>
     */
    public function cachedVerification(): array
    {
        $seconds = (int) config('audit.verify_cache_seconds', 30);

        if ($seconds <= 0) {
            return $this->verifyChain();
        }

        return Cache::remember('audit.chain.verification', $seconds, fn () => $this->verifyChain());
    }

    public function flushVerificationCache(): void
    {
        Cache::forget('audit.chain.verification');
    }

    /**
     * Tulis ulang jangkar eksternal dari blok terakhir yang ada di database.
     *
     * @return array{sequence_number: int, hash: string, anchored_at: string}|null
     */
    public function anchorChain(): ?array
    {
        $latest = AuditLog::query()->orderByDesc('sequence_number')->first();

        if (! $latest) {
            return null;
        }

        $anchor = $this->writeAnchor($latest->sequence_number, $latest->current_hash);
        $this->flushVerificationCache();

        return $anchor;
    }

    /**
     * @return array{sequence_number: int, hash: string, anchored_at: string}
     */
    public function writeAnchor(int $sequenceNumber, string $hash): array
    {
        $anchor = [
            'sequence_number' => $sequenceNumber,
            'hash' => $hash,
            'anchored_at' => Carbon::now('Asia/Jakarta')->toIso8601String(),
        ];

        $path = $this->anchorFile();
        File::ensureDirectoryExists(dirname($path));
        File::put($path, json_encode($anchor, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return $anchor;
    }

    /**
     * @return array{sequence_number: int, hash: string, anchored_at?: string}|null
     */
    public function readAnchor(): ?array
    {
        $path = $this->anchorFile();

        if (! is_file($path)) {
            return null;
        }

        $data = json_decode((string) file_get_contents($path), true);

        if (! is_array($data) || ! isset($data['sequence_number'], $data['hash'])) {
            return null;
        }

        return $data;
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
     *     anomalies: list<array<string, mixed>>,
     *     anchor: array<string, mixed>|null
     * }
     */
    public function verifyChain(): array
    {
        $expectedPrevHash = self::GENESIS_HASH;
        $expectedSequence = 1;
        $totalBlocks = 0;
        $verifiedBlocks = 0;
        $anomalies = [];
        $lastHash = self::GENESIS_HASH;
        $anchor = $this->readAnchor();
        $anchorHashAtSequence = null;

        AuditLog::query()
            ->orderBy('id')
            ->chunkById(500, function ($blocks) use (
                &$expectedPrevHash,
                &$expectedSequence,
                &$totalBlocks,
                &$verifiedBlocks,
                &$anomalies,
                &$lastHash,
                &$anchorHashAtSequence,
                $anchor
            ) {
                foreach ($blocks as $block) {
                    $totalBlocks++;
                    $blockValid = true;
                    $reasons = [];

                    if ((int) $block->sequence_number !== $expectedSequence) {
                        $blockValid = false;
                        $reasons[] = "Nomor urut blok tidak berurutan (diharapkan #{$expectedSequence}, ditemukan #{$block->sequence_number}); kemungkinan ada blok yang dihapus.";
                    }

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
                        $this->canonicalize($block->payload_snapshot ?? []),
                        (int) ($block->hash_version ?? 1),
                        $block->actor_name,
                        $block->summary
                    );

                    if (! hash_equals($recalculated, $block->current_hash)) {
                        $blockValid = false;
                        $reasons[] = 'Hash SHA-256 payload/metadata tidak sesuai (terindikasi perubahan langsung di database).';
                    }

                    if ($anchor && (int) $anchor['sequence_number'] === (int) $block->sequence_number) {
                        $anchorHashAtSequence = $block->current_hash;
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
                    $expectedSequence = (int) $block->sequence_number + 1;
                }
            });

        if ($anchor !== null) {
            $anchorSequence = (int) $anchor['sequence_number'];

            if ($totalBlocks < $anchorSequence) {
                $anomalies[] = [
                    'sequence_number' => $anchorSequence,
                    'entity_code' => 'JANGKAR-EKSTERNAL',
                    'stored_hash' => (string) $anchor['hash'],
                    'expected_hash' => $lastHash,
                    'reasons' => ['Rantai lebih pendek dari jangkar eksternal; blok terakhir kemungkinan dihapus.'],
                ];
            } elseif ($anchorHashAtSequence === null || ! hash_equals((string) $anchor['hash'], $anchorHashAtSequence)) {
                $anomalies[] = [
                    'sequence_number' => $anchorSequence,
                    'entity_code' => 'JANGKAR-EKSTERNAL',
                    'stored_hash' => (string) $anchor['hash'],
                    'expected_hash' => $anchorHashAtSequence ?? $lastHash,
                    'reasons' => ['Hash rantai tidak cocok dengan jangkar eksternal; rantai telah ditulis ulang.'],
                ];
            }
        }

        return [
            'is_valid' => count($anomalies) === 0 && $totalBlocks > 0,
            'total_blocks' => $totalBlocks,
            'verified_blocks' => $verifiedBlocks,
            'last_hash' => $lastHash,
            'checked_at' => Carbon::now('Asia/Jakarta')->format('d M Y, H:i:s').' WIB',
            'anomalies' => $anomalies,
            'anchor' => $anchor,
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
        array $normalizedPayload,
        int $version = 1,
        string $actorName = '',
        string $summary = ''
    ): string {
        $jsonPayload = json_encode(
            $normalizedPayload,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        $fields = $version >= 2
            ? [
                'v2',
                (string) $sequenceNumber,
                $timestamp->format('Y-m-d\TH:i:sP'),
                $actorRole,
                $actorName,
                $actionType,
                $entityType,
                $entityCode,
                $prevHash,
                $summary,
                $jsonPayload,
            ]
            : [
                (string) $sequenceNumber,
                $timestamp->format('Y-m-d\TH:i:sP'),
                $actorRole,
                $actionType,
                $entityType,
                $entityCode,
                $prevHash,
                $jsonPayload,
            ];

        return hash('sha256', implode('|', $fields));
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

    private function anchorFile(): string
    {
        $directory = (string) config('audit.anchor_path', storage_path('app/private/audit-anchors'));

        return rtrim($directory, '/\\').DIRECTORY_SEPARATOR.'head.json';
    }
}
