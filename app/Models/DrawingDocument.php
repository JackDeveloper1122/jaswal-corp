<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DrawingDocument extends Model
{
    use HasFactory;

    protected $table = 'drawing_documents';

    protected $fillable = [
        'project_id',
        'uploaded_by',
        'title',
        'category',
        'version',
        'sheet_code',
        'file_name',
        'file_path',
        'file_size',
        'mime_type',
        'status',
        'routed_at',
    ];

    protected $casts = [
        'routed_at' => 'datetime',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function routedUsers()
    {
        return $this->belongsToMany(User::class, 'drawing_document_user_routes', 'drawing_document_id', 'user_id')
            ->withPivot('routed_by')
            ->withTimestamps();
    }

    public function isRoutedTo(int $userId): bool
    {
        return $this->routedUsers()->where('users.id', $userId)->exists();
    }

    public function scopeRoutedTo($query, int $userId)
    {
        return $query->whereHas('routedUsers', fn ($q) => $q->where('users.id', $userId));
    }
}
