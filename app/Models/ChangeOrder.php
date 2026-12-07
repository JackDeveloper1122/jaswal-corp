<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChangeOrder extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'change_orders';

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array
     */
    protected $guarded = [];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'amount' => 'decimal:2',
        'direct_subtotal' => 'decimal:2',
        'overhead_pct' => 'decimal:2',
        'overhead_amount' => 'decimal:2',
        'profit_pct' => 'decimal:2',
        'profit_amount' => 'decimal:2',
        'bond_pct' => 'decimal:2',
        'bond_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'original_contract_amount' => 'decimal:2',
        'previous_approved_amount' => 'decimal:2',
        'revised_contract_amount' => 'decimal:2',
        'days_requested' => 'integer',
        'new_completion_date' => 'date',
        'attachments' => 'array', // Automatically handles JSON conversion
    ];

    /**
     * Relationship: Change Order belongs to a Project.
     */
    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    /**
     * Relationship: Change Order belongs to a Project Budget line item.
     * Inverse of ProjectBudget::changeOrders().
     */
    public function projectBudget()
    {
        return $this->belongsTo(ProjectBudget::class, 'project_budget_id');
    }

    /**
     * Relationship: Change Order has many granular cost breakdown items.
     */
    public function items()
    {
        return $this->hasMany(ChangeOrderItem::class, 'change_order_id')->orderBy('item_index', 'asc');
    }

    /**
     * Relationship: Change Order belongs to the Subcontractor (User) who created it.
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relationship: Users granted access to view this Change Order by the General Contractor.
     */
    public function accessibleUsers()
    {
        return $this->belongsToMany(User::class, 'change_order_user_access', 'change_order_id', 'user_id')
            ->withTimestamps();
    }

    public function logs()
    {
        return $this->hasMany(ChangeOrderLog::class, 'change_order_id', 'id')->orderBy('created_at', 'desc');
    }
}
