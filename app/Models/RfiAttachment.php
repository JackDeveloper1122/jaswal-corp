<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RfiAttachment extends Model
{
    use HasFactory;

    protected $table = 'rfi_attachments';

    protected $fillable = [
        'rfi_id',
        'rfi_reply_id',
        'uploaded_by',
        'file_name',
        'file_path',
        'file_size',
        'mime_type',
    ];

    public function rfi()
    {
        return $this->belongsTo(Rfi::class, 'rfi_id');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}