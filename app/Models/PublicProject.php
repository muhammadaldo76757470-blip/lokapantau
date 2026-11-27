<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PublicProject extends Model
{
    protected $fillable = [
        'project_code',
        'title',
        'slug',
        'category',
        'location',
        'latitude',
        'longitude',
        'responsible_agency',
        'contractor_name',
        'fiscal_year',
        'budget_allocated',
        'budget_realized',
        'physical_progress',
        'financial_progress',
        'status',
        'risk_level',
        'start_date',
        'target_end_date',
        'description',
        'thumbnail_image',
        'last_updated_by',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'fiscal_year' => 'integer',
            'budget_allocated' => 'integer',
            'budget_realized' => 'integer',
            'physical_progress' => 'integer',
            'financial_progress' => 'integer',
            'start_date' => 'date',
            'target_end_date' => 'date',
        ];
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(ProjectMilestone::class)->orderBy('stage_number');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(CitizenReport::class)->latest();
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_updated_by');
    }

    /**
     * Selisih persentase serapan anggaran terhadap realisasi fisik di lapangan.
     * Nilai positif besar (>= 15%) menandakan potensi deviasi/anomali serapan.
     */
    public function budgetVarianceGap(): int
    {
        return $this->financial_progress - $this->physical_progress;
    }

    public function hasBudgetAnomaly(): bool
    {
        return $this->budgetVarianceGap() >= 15 && $this->physical_progress < 100;
    }

    public function thumbnailUrl(): ?string
    {
        return $this->thumbnail_image ? asset($this->thumbnail_image) : null;
    }

    public static function formatRupiah(int $amount): string
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }

    public static function formatCompactRupiah(int $amount): string
    {
        if ($amount >= 1_000_000_000) {
            return 'Rp ' . number_format($amount / 1_000_000_000, 2, ',', '.') . ' M';
        }
        if ($amount >= 1_000_000) {
            return 'Rp ' . number_format($amount / 1_000_000, 1, ',', '.') . ' Jt';
        }

        return self::formatRupiah($amount);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'perencanaan' => 'Perencanaan',
            'berjalan' => 'Sedang Berjalan',
            'evaluasi' => 'Evaluasi Teknis',
            'selesai' => 'Selesai 100%',
            'bermasalah' => 'Perlu Atensi',
            default => ucfirst($this->status),
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'selesai' => 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
            'bermasalah' => 'bg-rose-500/15 text-rose-300 border-rose-500/30',
            'evaluasi' => 'bg-amber-500/15 text-amber-300 border-amber-500/30',
            'perencanaan' => 'bg-slate-500/15 text-slate-300 border-slate-500/30',
            default => 'bg-cyan-500/15 text-cyan-300 border-cyan-500/30',
        };
    }

    public function riskLabel(): string
    {
        return match ($this->risk_level) {
            'tinggi' => 'Risiko Tinggi',
            'sedang' => 'Risiko Sedang',
            default => 'Risiko Rendah',
        };
    }

    public function riskBadgeClass(): string
    {
        return match ($this->risk_level) {
            'tinggi' => 'bg-rose-500/15 text-rose-300 border-rose-500/30',
            'sedang' => 'bg-amber-500/15 text-amber-300 border-amber-500/30',
            default => 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
        };
    }
}
