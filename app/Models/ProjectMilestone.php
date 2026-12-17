<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectMilestone extends Model
{
    protected $fillable = [
        'public_project_id',
        'stage_number',
        'title',
        'target_percentage',
        'actual_percentage',
        'budget_used',
        'status',
        'evidence_note',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'stage_number' => 'integer',
            'target_percentage' => 'integer',
            'actual_percentage' => 'integer',
            'budget_used' => 'integer',
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<PublicProject, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(PublicProject::class, 'public_project_id');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'terverifikasi' => 'Terverifikasi',
            'berjalan' => 'Dalam Pengerjaan',
            'tertunda' => 'Tertunda',
            default => 'Terjadwal',
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'terverifikasi' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            'berjalan' => 'bg-blue-50 text-[#0F2D52] border-blue-200',
            'tertunda' => 'bg-rose-50 text-rose-800 border-rose-200',
            default => 'bg-slate-100 text-slate-700 border-slate-200',
        };
    }
}
