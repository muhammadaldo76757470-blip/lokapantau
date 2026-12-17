<?php

namespace App\Notifications;

use App\Models\CitizenReport;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SlaDeadlineNotification extends Notification
{
    public function __construct(
        public CitizenReport $report
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $isOverdue = $this->report->slaState() === 'overdue';
        $subject = $isOverdue
            ? "SLA Terlewati: {$this->report->ticket_code}"
            : "Pengingat SLA: {$this->report->ticket_code}";

        return (new MailMessage)
            ->subject($subject)
            ->greeting('Pengingat SLA LOKAPANTAU')
            ->line($isOverdue
                ? "Tiket {$this->report->ticket_code} telah melewati tenggat SLA."
                : "Tiket {$this->report->ticket_code} akan segera mencapai tenggat SLA.")
            ->line("Judul: {$this->report->title}")
            ->line('Status saat ini: '.$this->report->statusLabel())
            ->line('Sisa waktu: '.$this->report->slaSummaryText())
            ->action('Buka Tiket', route('laporan.show', $this->report->ticket_code))
            ->line('Mohon segera tindak lanjuti laporan ini melalui portal LOKAPANTAU.');
    }
}
