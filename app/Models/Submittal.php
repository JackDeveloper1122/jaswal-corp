<?php

namespace App\Models;

use App\Models\Concerns\GroupsAttachmentsByReply;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Submittal extends Model
{
    use HasFactory, GroupsAttachmentsByReply;

    public const DECIDED_STATUSES = ['approved', 'approved_as_noted', 'revise_and_resubmit', 'rejected'];

    protected $table = 'submittals';

    protected $fillable = [
        'submittal_number',
        'project_id',
        'subcontractor_id',
        'gc_id',
        'architect_id',
        'final_decision_maker_id',
        'routed_at',
        'subject',
        'message',
        'spec_section',
        'submittal_type',
        'revision_number',
        'due_date',
        'status',
        'priority',
        'responded_by',
        'responded_at',
    ];

    protected $casts = [
        'routed_at' => 'datetime',
        'due_date' => 'date',
        'responded_at' => 'datetime',
        'revision_number' => 'integer',
    ];

    protected function replyKeyName(): string
    {
        return 'submittal_reply_id';
    }

    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function subcontractor()
    {
        return $this->belongsTo(User::class, 'subcontractor_id');
    }

    public function gc()
    {
        return $this->belongsTo(User::class, 'gc_id');
    }

    public function architect()
    {
        return $this->belongsTo(User::class, 'architect_id');
    }

    public function finalDecisionMaker()
    {
        return $this->belongsTo(User::class, 'final_decision_maker_id');
    }

    public function responder()
    {
        return $this->belongsTo(User::class, 'responded_by');
    }

    public function attachments()
    {
        return $this->hasMany(SubmittalAttachment::class, 'submittal_id');
    }

    public function replies()
    {
        return $this->hasMany(SubmittalReply::class, 'submittal_id')->oldest();
    }

    public function routedUsers()
    {
        return $this->belongsToMany(User::class, 'submittal_user_routes', 'submittal_id', 'user_id')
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

    /**
     * Whether this user's review counts as the official decision. When the
     * GC has named a final decision maker, only that person can move the
     * official status and everyone else can still comment. With nobody
     * named, anyone the submittal is assigned to can decide.
     */
    public function canDecide(int $userId): bool
    {
        if (! $this->isRoutedTo($userId)) {
            return false;
        }

        if ($this->final_decision_maker_id) {
            return (int) $this->final_decision_maker_id === $userId;
        }

        return true;
    }
}
