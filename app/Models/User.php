<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'type',
        'password',
        'is_active',
        'profile_photo_path',
        'invite_token',
        'invite_token_expires_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function budgets()
    {
        return $this->hasMany(ProjectBudget::class, 'vendor_id');
    }

    public function pushSubscriptions()
    {
        return $this->hasMany(PushSubscription::class);
    }

    public function complianceDocuments()
    {
        return $this->hasMany(UserComplianceDocument::class, 'user_id');
    }

    /**
     * A subcontractor is "100% compliant" when every compliance document on
     * their account is approved (status 2) — none missing a file (0),
     * pending GC review (1), or kicked back for resubmission (3). No
     * required documents at all counts as compliant (nothing outstanding).
     */
    public function isComplianceComplete(): bool
    {
        return ! $this->complianceDocuments()->where('status', '!=', 2)->exists();
    }

    /**
     * Approved-document percentage, for display. A subcontractor with no
     * compliance documents at all shows as 100% (nothing outstanding).
     */
    public function compliancePercent(): int
    {
        $total = $this->complianceDocuments()->count();

        if ($total === 0) {
            return 100;
        }

        $approved = $this->complianceDocuments()->where('status', 2)->count();

        return (int) round(($approved / $total) * 100);
    }

    public function getProfilePhotoUrlAttribute(): string
    {
        if ($this->profile_photo_path) {
            return asset('storage/'.$this->profile_photo_path);
        }

        $defaultPath = public_path('dashboard_assets/images/user.png');

        return asset('dashboard_assets/images/user.png').'?v='.(file_exists($defaultPath) ? filemtime($defaultPath) : '1');
    }

    /**
     * Get the total subcontractor contract value for a specific project.
     */
    public function getTotalContractForProject(int $projectId): float
    {
        return (float) $this->budgets()
            ->where('project_id', $projectId)
            ->sum('amount_sub_contractor');
    }

    /**
     * Get the total work billed to date (via PaymentApplicationItems) for a project.
     */
    public function getBilledAmountForProject(int $projectId): float
    {
        return (float) PaymentApplicationItem::whereHas('paymentApplication', function ($q) use ($projectId) {
            $q->where('project_id', $projectId)
                ->where('subcontractor_id', $this->id)
                ->where('aop_type', 'subcontractor')
                ->whereIn('status', ['submitted', 'under_review', 'approved', 'paid', 'finalized']);
        })
            ->sum('this_period_work');
    }

    /**
     * Calculate billed percentage for a given project safely.
     */
    public function getBilledPercentForProject(int $projectId): float
    {
        $contract = $this->getTotalContractForProject($projectId);
        if ($contract <= 0) {
            return 0.0;
        }

        $billed = $this->getBilledAmountForProject($projectId);

        return min(100, round(($billed / $contract) * 100, 1));
    }
}
