<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportUpvote extends Model
{
    protected $fillable = [
        'citizen_report_id',
        'user_id',
    ];

    public function report(): BelongsTo
    {
        return $this->belongsTo(CitizenReport::class, 'citizen_report_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
