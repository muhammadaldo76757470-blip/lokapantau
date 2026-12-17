<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'nik',
        'kk',
        'phone',
        'role',
        'agency_name',
        'nip',
        'unit_kerja',
        'latitude',
        'longitude',
        'status',
        'profile_completed_at',
        'rejection_reason',
        'avatar_color',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'profile_completed_at' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'password' => 'hashed',
            'nik' => 'encrypted',
            'kk' => 'encrypted',
            'nip' => 'encrypted',
        ];
    }

    /** @return HasMany<CitizenReport, $this> */
    public function reports(): HasMany
    {
        return $this->hasMany(CitizenReport::class, 'user_id');
    }

    /** @return HasMany<CitizenReport, $this> */
    public function assignedReports(): HasMany
    {
        return $this->hasMany(CitizenReport::class, 'assigned_officer_id');
    }

    /** @return HasMany<AuditLog, $this> */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'actor_id');
    }

    /** @return HasMany<ReportUpvote, $this> */
    public function upvotes(): HasMany
    {
        return $this->hasMany(ReportUpvote::class, 'user_id');
    }

    public function isWarga(): bool
    {
        return $this->role === 'warga';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function hasCompletedProfile(): bool
    {
        return $this->profile_completed_at !== null;
    }

    public function isActiveAccount(): bool
    {
        return $this->email_verified_at !== null
            && $this->hasCompletedProfile()
            && $this->status === 'active';
    }

    public function isPetugas(): bool
    {
        return $this->role === 'petugas';
    }

    public function isAuditor(): bool
    {
        return $this->role === 'auditor';
    }

    public function canManageGovernance(): bool
    {
        return in_array($this->role, ['petugas', 'auditor'], true);
    }

    public function canAccessAuditLedger(): bool
    {
        return $this->isAdmin() || $this->canManageGovernance();
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            'admin' => 'Administrator Sistem',
            'petugas' => 'Petugas Instansi',
            'auditor' => 'Auditor Inspektorat',
            default => 'Warga Pelapor',
        };
    }

    public function maskedNik(): string
    {
        if (! $this->nik || strlen($this->nik) < 8) {
            return 'Terverifikasi';
        }

        return substr($this->nik, 0, 4).str_repeat('*', max(4, strlen($this->nik) - 8)).substr($this->nik, -4);
    }
}
