<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChangeOrderLog extends Model
{
    use HasFactory;

    protected $table = 'change_order_logs';

    protected $fillable = [
        'change_order_id',
        'user_id',
        'action',
        'title',
        'description',
        'meta_data',
    ];

    protected $casts = [
        'meta_data' => 'array',
    ];

    public function changeOrder()
    {
        return $this->belongsTo(ChangeOrder::class, 'change_order_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}