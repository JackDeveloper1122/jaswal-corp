<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubmittalReply extends Model
{
    use HasFactory;

    protected $table = 'submittal_replies';

    protected $fillable = [
        'submittal_id',
        'user_id',
        'message',
    ];

    public function submittal()
    {
        return $this->belongsTo(Submittal::class, 'submittal_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function attachments()
    {
        return $this->hasMany(SubmittalAttachment::class, 'submittal_id', 'submittal_id');
    }
}
