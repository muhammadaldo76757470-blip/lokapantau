<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CheapHostingSupportTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_disk_writes_directly_under_public_storage(): void
    {
        $this->assertSame(public_path('storage'), config('filesystems.disks.public.root'));

        Storage::disk('public')->put('deploy-probe.txt', 'ok');

        try {
            $this->assertFileExists(public_path('storage/deploy-probe.txt'));
        } finally {
            Storage::disk('public')->delete('deploy-probe.txt');
        }
    }

    public function test_scheduler_endpoint_is_disabled_without_configured_token(): void
    {
        config(['scheduler.token' => '']);

        $this->get('/cron/sla-remind/apa-saja')->assertNotFound();
    }

    public function test_scheduler_endpoint_rejects_wrong_token(): void
    {
        config(['scheduler.token' => 'token-rahasia-panjang']);

        $this->get('/cron/sla-remind/token-salah')->assertNotFound();
    }

    public function test_scheduler_endpoint_runs_sla_reminder_with_valid_token(): void
    {
        Notification::fake();
        config(['scheduler.token' => 'token-rahasia-panjang']);

        $this->get('/cron/sla-remind/token-rahasia-panjang?dry_run=1')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Tidak ada tiket yang perlu diingatkan.');
    }
}
