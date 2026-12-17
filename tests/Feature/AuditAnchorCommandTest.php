<?php

namespace Tests\Feature;

use App\Services\AuditChainService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AuditAnchorCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_anchor_command_writes_external_anchor_from_latest_block(): void
    {
        $directory = storage_path('framework/testing/audit-anchor-'.uniqid());
        config(['audit.anchor_path' => $directory]);

        try {
            $service = app(AuditChainService::class);
            $service->record(null, 'TEST_EVENT', 'Test', 'TEST-001', 'Uji perintah jangkar audit.');

            File::delete($directory.DIRECTORY_SEPARATOR.'head.json');

            $this->artisan('audit:anchor')
                ->expectsOutputToContain('Jangkar audit')
                ->assertSuccessful();

            $anchor = $service->readAnchor();

            $this->assertNotNull($anchor);
            $this->assertSame(1, $anchor['sequence_number']);
        } finally {
            File::deleteDirectory($directory);
        }
    }
}
