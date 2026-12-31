<?php

namespace App\Models;

use App\Models\Concerns\GroupsAttachmentsByReply;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Rfi extends Model
{
    use HasFactory, GroupsAttachmentsByReply;

    public const OPEN_STATUSES = ['pending', 'under_review'];

    protected $table = 'rfis';

    protected $fillable = [
        'rfi_number',
        'project_id',
        'subcontractor_id',
        'gc_id',
        'architect_id',
        'final_decision_maker_id',
        'routed_at',
        'subject',
        'message',
        'response',
        'status',
        'priority',
        'responded_by',
        'responded_at',
    ];

    protected $casts = [
        'responded_at' => 'datetime',
        'routed_at' => 'datetime',
    ];

    protected function replyKeyName(): string
    {
        return 'rfi_reply_id';
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN_STATUSES, true);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'Open',
            'under_review' => 'Open – Under Review',
            'responded' => 'Responded',
            'approved' => 'Closed – Approved',
            'rejected' => 'Closed – Rejected',
            default => ucfirst($this->status),
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'approved' => 'success',
            'rejected' => 'danger',
            'responded' => 'info',
            'closed' => 'secondary',
            default => 'warning',
        };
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
        return $this->hasMany(RfiAttachment::class, 'rfi_id');
    }

    public function replies()
    {
        return $this->hasMany(RfiReply::class, 'rfi_id')->oldest();
    }

    public function routedUsers()
    {
        return $this->belongsToMany(User::class, 'rfi_user_routes', 'rfi_id', 'user_id')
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
     * Whether this user's response counts as the official decision. When the
     * GC has routed this RFI to more than one person, only the designated
     * final decision maker can move the official status — everyone else can
     * still reply, but their reply doesn't close it out.
     */
    public function canDecide(int $userId): bool
    {
        if (! $this->isRoutedTo($userId)) {
            return false;
        }

        if ($this->final_decision_maker_id) {
            return (int) $this->final_decision_maker_id === $userId;
        }

        return $this->routedUsers()->count() <= 1;
    }
}
