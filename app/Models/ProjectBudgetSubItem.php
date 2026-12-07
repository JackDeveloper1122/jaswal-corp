<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectBudgetSubItem extends Model
{
    protected $fillable = [
        'project_budget_id',
        'cost_code',
        'description',
        'amount',
        'status',
        'approved_at',
        'approved_by',
        'rejection_reason',
        'rejected_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
    ];

    public function projectBudget()
    {
        return $this->belongsTo(ProjectBudget::class);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending_approval';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }
}
