<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChangeOrderItem extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'change_order_items';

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
        'item_index'       => 'integer',
        'qty'              => 'decimal:2',
        'labor_cost'       => 'decimal:2',
        'material_cost'    => 'decimal:2',
        'subcontract_cost' => 'decimal:2',
        'total_line_cost'  => 'decimal:2',
    ];

    /**
     * Relationship: Item belongs to a parent Change Order.
     */
    public function changeOrder()
    {
        return $this->belongsTo(ChangeOrder::class, 'change_order_id');
    }
}