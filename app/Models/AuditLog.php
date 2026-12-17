<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    protected $fillable = [
        'sequence_number',
        'hash_version',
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
            'hash_version' => 'integer',
            'payload_snapshot' => 'array',
            'recorded_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function shortHash(): string
    {
        return substr($this->current_hash, 0, 12).'…'.substr($this->current_hash, -8);
    }

    public function shortPrevHash(): string
    {
        if ($this->prev_hash === str_repeat('0', 64)) {
            return 'GENESIS (0000…0000)';
        }

        return substr($this->prev_hash, 0, 12).'…'.substr($this->prev_hash, -8);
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
            'ACCOUNT_APPROVED' => 'Persetujuan Akun Petugas/Auditor',
            'ACCOUNT_REJECTED' => 'Penolakan Akun Petugas/Auditor',
            'USER_LOGIN' => 'Login Pengguna',
            'USER_REGISTERED' => 'Registrasi Akun Baru',
            'PROJECT_VERIFIED' => 'Pengesahan Auditor atas Progres Proyek',
            default => str_replace('_', ' ', $this->action_type),
        };
    }

    public function actionBadgeClass(): string
    {
        return match ($this->action_type) {
            'CITIZEN_SIGN_OFF' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            'PROGRESS_UPDATED' => 'bg-blue-50 text-[#0F2D52] border-blue-200',
            'REPORT_SUBMITTED' => 'bg-amber-50 text-amber-800 border-amber-200',
            'REPORT_STATUS_CHANGED' => 'bg-sky-50 text-sky-800 border-sky-200',
            'PROJECT_CREATED' => 'bg-slate-100 text-slate-700 border-slate-200',
            'ACCOUNT_APPROVED' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            'ACCOUNT_REJECTED' => 'bg-rose-50 text-rose-800 border-rose-200',
            'USER_LOGIN' => 'bg-slate-100 text-slate-700 border-slate-200',
            'USER_REGISTERED' => 'bg-indigo-50 text-indigo-800 border-indigo-200',
            'PROJECT_VERIFIED' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            default => 'bg-slate-100 text-slate-700 border-slate-200',
        };
    }
}
