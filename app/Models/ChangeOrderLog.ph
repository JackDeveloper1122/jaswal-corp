<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChangeOrderLog extends Model
{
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
        return $table->belongsTo(ChangeOrder::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}