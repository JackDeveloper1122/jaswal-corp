<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserComplianceDocument extends Model
{
    protected $fillable = [
        'user_id',
        'created_by',
        'name',
        'type',
        'issue_date',
        'expiry_date',
        'file_path',
        'notes',
        'status',
    ];

    protected $casts = [
        'issue_date'  => 'date',
        'expiry_date' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isExpired(): bool
    {
        return $this->expiry_date && $this->expiry_date->isPast();
    }

    public function isExpiringSoon(int $days = 30): bool
    {
        return $this->expiry_date && $this->expiry_date->isFuture()
            && $this->expiry_date->diffInDays(now()) <= $days;
    }
}
