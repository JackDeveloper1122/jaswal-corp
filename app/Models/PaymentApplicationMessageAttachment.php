<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentApplicationMessageAttachment extends Model
{
    protected $fillable = [
        'payment_application_message_id',
        'uploaded_by',
        'file_name',
        'file_path',
        'file_size',
        'mime_type',
    ];

    public function message()
    {
        return $this->belongsTo(PaymentApplicationMessage::class, 'payment_application_message_id');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
