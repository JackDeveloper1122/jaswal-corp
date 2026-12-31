<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Project extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name', 'project_unique_id', 'status', 'address', 'start_date',
        'end_date', 'cover_image', 'retainage_rate', 'billing_cycle_day',
        'owner_visibility_mode', 'created_by', 'owner_contract_date',
    ];

    protected $casts = [
        'owner_contract_date' => 'date',
    ];

    public function getCoverUrlAttribute(): string
    {
        return $this->cover_image
            ? route('media', $this->cover_image)
            : asset('dashboard_assets/images/placeholder-project.svg');
    }

    public function photos()
    {
        return $this->hasMany(ProjectPhoto::class);
    }

    public function teams()
    {
        return $this->hasMany(ProjectTeam::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function budgets()
    {
        return $this->hasMany(ProjectBudget::class);
    }

    public function getVendorStats()
    {
        return $this->budgets
            ->whereNotNull('vendor_id')
            ->groupBy('vendor_id')
            ->map(function ($vendorBudgets) {
                $vendor = $vendorBudgets->first()->vendor;
                $vendor->total_contract = $vendorBudgets->sum('contract_sum');
                $vendor->billed_percent = 79;
                $vendor->category = $vendorBudgets->first()->description ?? 'General';

                return $vendor;
            });
    }

    public function scopeAssignedToVendor($query, $vendorId)
    {
        return $query->whereHas('budgets', function ($q) use ($vendorId) {
            $q->where('vendor_id', $vendorId);
        });
    }

    public function scopeAssignedToStaff($query, $userId)
    {
        return $query->whereHas('teams', function ($q) use ($userId) {
            $q->where('role', 'staff')->where('user_id', $userId);
        });
    }

    public function scopeAssignedToOwner($query, $userId)
    {
        return $query->whereHas('teams', function ($q) use ($userId) {
            $q->where('role', 'owner')->where('user_id', $userId);
        });
    }

    public function scopeAssignedToArchitect($query, $userId)
    {
        return $query->whereHas('teams', function ($q) use ($userId) {
            $q->where('role', 'architect')->where('user_id', $userId);
        });
    }

    public function isArchitectAssigned(int $userId): bool
    {
        return $this->teams()->where('role', 'architect')->where('user_id', $userId)->exists();
    }

    public function rfis()
    {
        return $this->hasMany(Rfi::class);
    }

    public function submittals()
    {
        return $this->hasMany(Submittal::class);
    }

    public function drawingDocuments()
    {
        return $this->hasMany(DrawingDocument::class);
    }

    public function isStaffAssigned(int $userId): bool
    {
        return $this->teams()->where('role', 'staff')->where('user_id', $userId)->exists();
    }

    public function changeOrders()
    {
        return $this->hasMany(ChangeOrder::class);
    }

    public function paymentApplications()
    {
        return $this->hasMany(PaymentApplication::class);
    }

}
