<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RfiReply extends Model
{
    use HasFactory;

    protected $table = 'rfi_replies';

    protected $fillable = [
        'rfi_id',
        'user_id',
        'message',
    ];

    public function rfi()
    {
        return $this->belongsTo(Rfi::class, 'rfi_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function attachments()
    {
        return $this->hasMany(RfiAttachment::class, 'rfi_id', 'rfi_id');
    }
}