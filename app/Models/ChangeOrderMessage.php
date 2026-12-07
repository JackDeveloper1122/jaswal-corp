<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChangeOrderMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'change_order_id',
        'user_id',
        'parent_id',
        'message',
    ];

    public function changeOrder()
    {
        return $this->belongsTo(ChangeOrder::class, 'change_order_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function attachments()
    {
        return $this->hasMany(ChangeOrderMessageAttachment::class, 'change_order_message_id');
    }

    public function parent()
    {
        return $this->belongsTo(ChangeOrderMessage::class, 'parent_id');
    }

    public function replies()
    {
        return $this->hasMany(ChangeOrderMessage::class, 'parent_id')->orderBy('created_at', 'asc');
    }
}