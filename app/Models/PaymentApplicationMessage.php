<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentApplicationMessage extends Model
{
    protected $fillable = [
        'payment_application_id',
        'user_id',
        'parent_id',
        'message',
    ];

    public function paymentApplication()
    {
        return $this->belongsTo(PaymentApplication::class, 'payment_application_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function attachments()
    {
        return $this->hasMany(PaymentApplicationMessageAttachment::class, 'payment_application_message_id');
    }

    public function parent()
    {
        return $this->belongsTo(PaymentApplicationMessage::class, 'parent_id');
    }

    public function replies()
    {
        return $this->hasMany(PaymentApplicationMessage::class, 'parent_id')->orderBy('created_at', 'asc');
    }
}
