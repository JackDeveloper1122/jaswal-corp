<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectTeam extends Model
{
    protected $fillable = [
        'project_id',
        'user_id',
        'role',
        'company_name',
        'contact_person',
        'email',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
        
    }
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    
}