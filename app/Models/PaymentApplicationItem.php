<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentApplicationItem extends Model
{
    public $timestamps = true;

    protected $fillable = [
        'payment_application_id',
        'project_budget_id',
        'project_budget_sub_item_id',
        'cost_code',
        'description',
        'scheduled_value',
        'from_previous_applications',
        'this_period_work',
        'materials_stored_and_used',
        'total_completed_and_stored_to_date',
        'percent_complete',
        'balance_to_finish',
        'retainage_amount',
        'item_status',
    ];

    protected $casts = [
        'scheduled_value' => 'decimal:2',
        'from_previous_applications' => 'decimal:2',
        'this_period_work' => 'decimal:2',
        'materials_stored_and_used' => 'decimal:2',
        'total_completed_and_stored_to_date' => 'decimal:2',
        'percent_complete' => 'decimal:2',
        'balance_to_finish' => 'decimal:2',
        'retainage_amount' => 'decimal:2',
    ];


    public function paymentApplication(): BelongsTo
    {
        return $this->belongsTo(PaymentApplication::class);
    }

    public function projectBudget(): BelongsTo
    {
        return $this->belongsTo(ProjectBudget::class);
    }

    public function projectBudgetSubItem(): BelongsTo
    {
        return $this->belongsTo(ProjectBudgetSubItem::class);
    }


    public function calculate(): void
    {
        $this->total_completed_and_stored_to_date = 
            $this->from_previous_applications + 
            $this->this_period_work + 
            $this->materials_stored_and_used;

        if ($this->scheduled_value > 0) {
            $this->percent_complete = ($this->total_completed_and_stored_to_date / $this->scheduled_value) * 100;
        }

        $this->balance_to_finish = $this->scheduled_value - $this->total_completed_and_stored_to_date;

        $retainageRate = $this->paymentApplication->retainage_rate ?? 10;
        $this->retainage_amount = $this->total_completed_and_stored_to_date * ($retainageRate / 100);
    }

    public function getNetPayable(): float
    {
        return $this->total_completed_and_stored_to_date - $this->retainage_amount;
    }
}

class PaymentApplicationChangeOrder extends Model
{
    public $timestamps = true;

    protected $fillable = [
        'payment_application_id',
        'change_order_id',
        'additions',
        'deductions',
    ];

    protected $casts = [
        'additions' => 'decimal:2',
        'deductions' => 'decimal:2',
    ];

    public function paymentApplication(): BelongsTo
    {
        return $this->belongsTo(PaymentApplication::class);
    }

    public function changeOrder(): BelongsTo
    {
        return $this->belongsTo(ChangeOrder::class);
    }

    public function getNetChange(): float
    {
        return $this->additions - $this->deductions;
    }
}
