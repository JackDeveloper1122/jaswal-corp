<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubmittalAttachment extends Model
{
    use HasFactory;

    protected $table = 'submittal_attachments';

    protected $fillable = [
        'submittal_id',
        'submittal_reply_id',
        'uploaded_by',
        'file_name',
        'file_path',
        'file_size',
        'mime_type',
    ];

    public function submittal()
    {
        return $this->belongsTo(Submittal::class, 'submittal_id');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
