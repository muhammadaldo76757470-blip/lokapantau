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
            'terverifikasi' => 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
            'berjalan' => 'bg-cyan-500/15 text-cyan-300 border-cyan-500/30',
            'tertunda' => 'bg-rose-500/15 text-rose-300 border-rose-500/30',
            default => 'bg-slate-500/15 text-slate-300 border-slate-500/30',
        };
    }
}
