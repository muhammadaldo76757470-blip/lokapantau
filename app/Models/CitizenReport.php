<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CitizenReport extends Model
{
    /**
     * Peta transisi status yang sah (state machine tiket pengaduan).
     *
     * @var array<string, list<string>>
     */
    public const TRANSITIONS = [
        'menunggu_verifikasi' => ['diproses'],
        'diproses' => ['diproses', 'menunggu_konfirmasi_warga'],
        'revisi' => ['diproses', 'menunggu_konfirmasi_warga'],
        'menunggu_konfirmasi_warga' => ['selesai', 'revisi'],
        'selesai' => [],
    ];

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
        'sla_reminded_at',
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
            'sla_reminded_at' => 'datetime',
            'responded_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<PublicProject, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(PublicProject::class, 'public_project_id');
    }

    /** @return BelongsTo<User, $this> */
    public function assignedOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_officer_id');
    }

    /** @return HasMany<ReportUpvote, $this> */
    public function upvotes(): HasMany
    {
        return $this->hasMany(ReportUpvote::class);
    }

    /**
     * Ringkasan metrik SLA dalam satu query agregat (hemat memori untuk data besar).
     *
     * @return array{total: int, on_track: int, warning: int, overdue: int, awaiting_signoff: int}
     */
    public static function summaryMetrics(?Carbon $now = null): array
    {
        $now = ($now ?? Carbon::now('Asia/Jakarta'))->copy();
        $warningThreshold = $now->copy()->addHours(18);

        $row = static::query()->selectRaw(
            "COUNT(*) as total,
            SUM(CASE WHEN (status = 'selesai' AND COALESCE(resolved_at, closed_at, updated_at) <= sla_deadline)
                OR (status != 'selesai' AND sla_deadline > ?) THEN 1 ELSE 0 END) as on_track,
            SUM(CASE WHEN status != 'selesai' AND sla_deadline >= ? AND sla_deadline <= ? THEN 1 ELSE 0 END) as warning,
            SUM(CASE WHEN (status = 'selesai' AND COALESCE(resolved_at, closed_at, updated_at) > sla_deadline)
                OR (status != 'selesai' AND sla_deadline < ?) THEN 1 ELSE 0 END) as overdue,
            SUM(CASE WHEN status = 'menunggu_konfirmasi_warga' THEN 1 ELSE 0 END) as awaiting_signoff",
            [$warningThreshold, $now, $warningThreshold, $now]
        )->first();

        return [
            'total' => (int) ($row->total ?? 0),
            'on_track' => (int) ($row->on_track ?? 0),
            'warning' => (int) ($row->warning ?? 0),
            'overdue' => (int) ($row->overdue ?? 0),
            'awaiting_signoff' => (int) ($row->awaiting_signoff ?? 0),
        ];
    }

    /**
     * @return list<string>
     */
    public function allowedTransitions(): array
    {
        return self::TRANSITIONS[$this->status];
    }

    public function canTransitionTo(string $status): bool
    {
        return in_array($status, $this->allowedTransitions(), true);
    }

    public function awaitingOfficerAction(): bool
    {
        return in_array($this->status, ['menunggu_verifikasi', 'diproses', 'revisi'], true);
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
            'revisi' => 'Diminta Revisi Warga',
            'menunggu_verifikasi' => 'Menunggu Verifikasi',
            'diproses' => 'Sedang Ditangani',
            'menunggu_konfirmasi_warga' => 'Menunggu Konfirmasi Warga',
            'selesai' => 'Selesai & Terkonfirmasi',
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

        return $this->user->name ?? 'Warga Semarang';
    }

    public function isUpvotedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $this->upvotes()->where('user_id', $user->id)->exists();
    }
}
