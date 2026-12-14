<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CitizenReport extends Model
{
    protected $fillable = [
        'ticket_code',
        'user_id',
        'public_project_id',
        'assigned_officer_id',
        'title',
        'category',
        'priority',
        'location',
        'description',
        'evidence_image',
        'resolution_image',
        'resolution_note',
        'citizen_feedback',
        'citizen_rating',
        'status',
        'sla_hours',
        'sla_deadline',
        'responded_at',
        'resolved_at',
        'closed_at',
        'upvotes_count',
        'is_anonymous',
    ];

    protected function casts(): array
    {
        return [
            'sla_hours' => 'integer',
            'citizen_rating' => 'integer',
            'upvotes_count' => 'integer',
            'is_anonymous' => 'boolean',
            'sla_deadline' => 'datetime',
            'responded_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(PublicProject::class, 'public_project_id');
    }

    public function assignedOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_officer_id');
    }

    public function upvotes(): HasMany
    {
        return $this->hasMany(ReportUpvote::class);
    }

    public static function slaHoursForPriority(string $priority): int
    {
        return match ($priority) {
            'kritikal' => 24,
            'tinggi' => 72,
            default => 168,
        };
    }

    public function slaState(): string
    {
        if ($this->status === 'selesai') {
            $reference = $this->resolved_at ?? $this->closed_at ?? $this->updated_at;

            return $reference && $reference->greaterThan($this->sla_deadline)
                ? 'overdue'
                : 'on_track';
        }

        $now = Carbon::now('Asia/Jakarta');
        if ($now->greaterThan($this->sla_deadline)) {
            return 'overdue';
        }

        if ($now->diffInHours($this->sla_deadline, false) <= 18) {
            return 'warning';
        }

        return 'on_track';
    }

    public function slaSummaryText(): string
    {
        if ($this->status === 'selesai') {
            return $this->slaState() === 'overdue'
                ? 'Selesai (Melewati SLA)'
                : 'Selesai Tepat SLA';
        }

        $now = Carbon::now('Asia/Jakarta');
        $diffMinutes = $now->diffInMinutes($this->sla_deadline, false);

        if ($diffMinutes < 0) {
            $overdueHours = (int) ceil(abs($diffMinutes) / 60);
            if ($overdueHours >= 24) {
                $days = intdiv($overdueHours, 24);
                $remHours = $overdueHours % 24;

                return "Lewat SLA {$days}h {$remHours}j";
            }

            return "Lewat SLA {$overdueHours} jam";
        }

        $hoursLeft = (int) floor($diffMinutes / 60);
        if ($hoursLeft >= 24) {
            $days = intdiv($hoursLeft, 24);
            $remHours = $hoursLeft % 24;

            return "Sisa {$days} hari {$remHours} jam";
        }

        return $hoursLeft > 0
            ? "Sisa {$hoursLeft} jam lagi"
            : "Sisa {$diffMinutes} menit lagi";
    }

    public function slaBadgeClass(): string
    {
        return match ($this->slaState()) {
            'overdue' => 'bg-rose-50 text-rose-800 border-rose-200',
            'warning' => 'bg-amber-50 text-amber-800 border-amber-200',
            default => 'bg-emerald-50 text-emerald-800 border-emerald-200',
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'menunggu_verifikasi' => 'Menunggu Verifikasi',
            'diproses' => 'Sedang Ditangani',
            'menunggu_konfirmasi_warga' => 'Menunggu Konfirmasi Warga',
            'selesai' => 'Selesai & Terkonfirmasi',
            'revisi' => 'Diminta Revisi Warga',
            default => ucfirst($this->status),
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'selesai' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            'menunggu_konfirmasi_warga' => 'bg-amber-50 text-amber-800 border-amber-200',
            'revisi' => 'bg-rose-50 text-rose-800 border-rose-200',
            'diproses' => 'bg-blue-50 text-[#0F2D52] border-blue-200',
            default => 'bg-slate-100 text-slate-700 border-slate-200',
        };
    }

    public function priorityLabel(): string
    {
        return match ($this->priority) {
            'kritikal' => 'Kritikal (SLA 24j)',
            'tinggi' => 'Tinggi (SLA 72j)',
            default => 'Normal (SLA 7h)',
        };
    }

    public function priorityBadgeClass(): string
    {
        return match ($this->priority) {
            'kritikal' => 'bg-rose-50 text-rose-800 border-rose-200',
            'tinggi' => 'bg-amber-50 text-amber-800 border-amber-200',
            default => 'bg-slate-100 text-slate-700 border-slate-200',
        };
    }

    public function reporterDisplayName(): string
    {
        if ($this->is_anonymous) {
            return 'Warga Anonim (Terverifikasi)';
        }

        return $this->user?->name ?? 'Warga Semarang';
    }

    public function isUpvotedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $this->upvotes()->where('user_id', $user->id)->exists();
    }
}
