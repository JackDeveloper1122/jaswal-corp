<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectBudget extends Model
{
    protected $fillable = [
        'project_id',
        'vendor_id',
        'cost_code',
        'description',
        'amount_sub_contractor',
        'amount_owner',
        'markup_percentage',
        'margin',
        'contract_sum',
        'contract_date',
    ];

    protected $casts = [
        'contract_date' => 'date',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function vendor()
    {
        return $this->belongsTo(User::class, 'vendor_id');
    }

    public function changeOrders(): HasMany
    {
        return $this->hasMany(ChangeOrder::class, 'project_budget_id');
    }

    public function subItems()
    {
        return $this->hasMany(ProjectBudgetSubItem::class);
    }

    public function hasSubItems(): bool
    {
        return $this->subItems()->exists();
    }

    /**
     * The line item only becomes billable once every sub-item in its
     * breakdown has been individually approved by the GC.
     */
    public function subItemsAreApproved(): bool
    {
        return $this->subItems->isNotEmpty() && $this->subItems->every(fn ($s) => $s->isApproved());
    }

    public function subItemsHaveRejections(): bool
    {
        return $this->subItems->contains(fn ($s) => $s->isRejected());
    }
}
