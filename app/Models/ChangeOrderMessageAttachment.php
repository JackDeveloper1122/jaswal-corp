<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChangeOrderMessageAttachment extends Model
{
    use HasFactory;

    protected $fillable = [
        'change_order_message_id',
        'uploaded_by',
        'file_name',
        'file_path',
        'file_size',
        'mime_type',
    ];

    public function message()
    {
        return $this->belongsTo(ChangeOrderMessage::class, 'change_order_message_id');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}