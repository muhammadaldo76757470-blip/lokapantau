<?php

namespace App\Console\Commands;

use App\Models\CitizenReport;
use App\Models\User;
use App\Notifications\SlaDeadlineNotification;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class SendSlaReminders extends Command
{
    protected $signature = 'sla:remind {--dry-run : Tampilkan tiket yang akan diingatkan tanpa mengirim notifikasi}';

    protected $description = 'Kirim pengingat email untuk laporan yang mendekati atau melewati tenggat SLA';

    public function handle(): int
    {
        $now = Carbon::now('Asia/Jakarta');
        $threshold = $now->copy()->addHours(18);

        $reports = CitizenReport::query()
            ->with(['assignedOfficer'])
            ->where('status', '!=', 'selesai')
            ->whereNull('sla_reminded_at')
            ->where('sla_deadline', '<=', $threshold)
            ->orderBy('sla_deadline')
            ->get();

        if ($reports->isEmpty()) {
            $this->info('Tidak ada tiket yang perlu diingatkan.');

            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            $this->info("Dry run: {$reports->count()} tiket akan diingatkan.");

            foreach ($reports as $report) {
                $this->line(sprintf(
                    '- %s (%s) tenggat %s, state %s',
                    $report->ticket_code,
                    $report->statusLabel(),
                    $report->sla_deadline->format('d M Y H:i'),
                    $report->slaState()
                ));
            }

            return self::SUCCESS;
        }

        $sent = 0;
        $fallbackOfficers = null;

        foreach ($reports as $report) {
            $officer = $report->assignedOfficer;

            if ($officer && filled($officer->email)) {
                $recipients = [$officer->email];
            } else {
                $fallbackOfficers ??= User::query()
                    ->where('role', 'petugas')
                    ->where('status', 'active')
                    ->whereNotNull('email')
                    ->pluck('email')
                    ->all();
                $recipients = $fallbackOfficers;
            }

            foreach ($recipients as $email) {
                Notification::route('mail', $email)->notify(new SlaDeadlineNotification($report));
                $sent++;
            }

            $report->forceFill(['sla_reminded_at' => $now])->save();
        }

        $this->info("Pengingat SLA terkirim untuk {$reports->count()} tiket ({$sent} notifikasi).");

        return self::SUCCESS;
    }
}
