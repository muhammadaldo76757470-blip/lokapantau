<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    protected $fillable = [
        'sequence_number',
        'actor_id',
        'actor_name',
        'actor_role',
        'action_type',
        'entity_type',
        'entity_code',
        'summary',
        'payload_snapshot',
        'prev_hash',
        'current_hash',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'sequence_number' => 'integer',
            'payload_snapshot' => 'array',
            'recorded_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function shortHash(): string
    {
        return substr($this->current_hash, 0, 12) . '…' . substr($this->current_hash, -8);
    }

    public function shortPrevHash(): string
    {
        if ($this->prev_hash === str_repeat('0', 64)) {
            return 'GENESIS (0000…0000)';
        }

        return substr($this->prev_hash, 0, 12) . '…' . substr($this->prev_hash, -8);
    }

    public function actionLabel(): string
    {
        return match ($this->action_type) {
            'GENESIS_INIT' => 'Inisialisasi Rantai Audit',
            'PROJECT_CREATED' => 'Registrasi Proyek Publik',
            'PROGRESS_UPDATED' => 'Pembaruan Progres & Serapan',
            'REPORT_SUBMITTED' => 'Laporan Warga Masuk',
            'REPORT_STATUS_CHANGED' => 'Tindak Lanjut Petugas',
            'CITIZEN_SIGN_OFF' => 'Verifikasi Dua Arah Warga',
            default => str_replace('_', ' ', $this->action_type),
        };
    }

    public function actionBadgeClass(): string
    {
        return match ($this->action_type) {
            'CITIZEN_SIGN_OFF' => 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
            'PROGRESS_UPDATED' => 'bg-cyan-500/15 text-cyan-300 border-cyan-500/30',
            'REPORT_SUBMITTED' => 'bg-amber-500/15 text-amber-300 border-amber-500/30',
            'REPORT_STATUS_CHANGED' => 'bg-sky-500/15 text-sky-300 border-sky-500/30',
            'PROJECT_CREATED' => 'bg-indigo-500/15 text-indigo-300 border-indigo-500/30',
            default => 'bg-slate-500/15 text-slate-300 border-slate-500/30',
        };
    }
}
