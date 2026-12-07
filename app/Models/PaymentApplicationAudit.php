<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentApplicationAudit extends Model
{
    public $timestamps = true;

    protected $fillable = [
        'payment_application_id',
        'user_id',
        'action',
        'changes',
        'notes',
        'ip_address',
    ];

    protected $casts = [
        'changes' => 'json',
    ];

    public function paymentApplication(): BelongsTo
    {
        return $this->belongsTo(PaymentApplication::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getActionLabel(): string
    {
        return match ($this->action) {
            'created' => 'Created',
            'pdf_generated' => 'PDF Generated',
            'submitted' => 'Submitted for Review',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'paid' => 'Marked as Paid',
            'modified' => 'Modified',
            'message_posted' => 'Discussion Comment Posted',
            default => ucfirst(str_replace('_', ' ', $this->action)),
        };
    }
}
