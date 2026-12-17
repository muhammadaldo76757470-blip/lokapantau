<?php

namespace App\Console\Commands;

use App\Services\AuditChainService;
use Illuminate\Console\Command;

class AnchorAuditChain extends Command
{
    protected $signature = 'audit:anchor';

    protected $description = 'Tulis ulang jangkar eksternal (head.json) dari blok audit terakhir';

    public function handle(AuditChainService $auditService): int
    {
        $anchor = $auditService->anchorChain();

        if ($anchor === null) {
            $this->warn('Belum ada blok audit yang dapat dijadikan jangkar.');

            return self::SUCCESS;
        }

        $this->info(sprintf(
            'Jangkar audit diperbarui: blok #%d (%s…) pada %s.',
            $anchor['sequence_number'],
            substr($anchor['hash'], 0, 16),
            $anchor['anchored_at']
        ));

        return self::SUCCESS;
    }
}
