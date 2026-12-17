<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Artisan;

class SchedulerController extends Controller
{
    /**
     * Jalankan pengingat SLA dari cron eksternal untuk hosting tanpa SSH/Cron Jobs.
     */
    public function slaRemind(Request $request, string $token): Response
    {
        $expected = (string) config('scheduler.token');

        abort_if($expected === '' || ! hash_equals($expected, $token), 404);

        $options = $request->boolean('dry_run') ? ['--dry-run' => true] : [];
        Artisan::call('sla:remind', $options);

        return response(Artisan::output(), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }
}
