<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'nik',
        'phone',
        'role',
        'agency_name',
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
            'password' => 'hashed',
        ];
    }

    public function reports(): HasMany
    {
        return $this->hasMany(CitizenReport::class, 'user_id');
    }

    public function assignedReports(): HasMany
    {
        return $this->hasMany(CitizenReport::class, 'assigned_officer_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'actor_id');
    }

    public function upvotes(): HasMany
    {
        return $this->hasMany(ReportUpvote::class, 'user_id');
    }

    public function isWarga(): bool
    {
        return $this->role === 'warga';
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

    public function roleLabel(): string
    {
        return match ($this->role) {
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

        return substr($this->nik, 0, 4) . str_repeat('*', max(4, strlen($this->nik) - 8)) . substr($this->nik, -4);
    }
}
