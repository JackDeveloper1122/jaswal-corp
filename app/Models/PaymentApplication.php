<?php

namespace App\Models;

use App\Services\PaymentApplicationService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Log;

class PaymentApplication extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'payment_applications';

    protected $fillable = [
        'project_id',
        'aop_type',
        'subcontractor_id',
        'application_number',
        'application_date',
        'period_start',
        'period_end',
        'original_contract_sum',
        'net_change_orders',
        'contract_sum_to_date',
        'total_completed_and_stored_to_date',
        'retainage_rate',
        'retainage_completed_work',
        'retainage_stored_materials',
        'total_retainage',
        'earned_less_retainage',
        'less_previous_certificates',
        'current_payment_due',
        'balance_to_finish',
        'status',
        'contractor_certification_notes',
        'contractor_signature_path',
        'contractor_signed_at',
        'architect_certification_notes',
        'gc_approval_notes',
        'approved_at',
        'approved_by',
        'rejection_reason',
        'rejected_at',
        'paid_at',
        'payment_method',
        'payment_reference',
        'pdf_path',
        'signed_pdf_path',
        'supporting_document_path',
        'supporting_document_name',
        'document_uuid',
    ];

    protected $casts = [
        'application_date' => 'date',
        'period_start' => 'datetime',
        'period_end' => 'datetime',
        'contractor_signed_at' => 'datetime',
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'paid_at' => 'datetime',

        'original_contract_sum' => 'decimal:2',
        'net_change_orders' => 'decimal:2',
        'contract_sum_to_date' => 'decimal:2',
        'total_completed_and_stored_to_date' => 'decimal:2',
        'retainage_rate' => 'decimal:2',
        'retainage_completed_work' => 'decimal:2',
        'retainage_stored_materials' => 'decimal:2',
        'total_retainage' => 'decimal:2',
        'earned_less_retainage' => 'decimal:2',
        'less_previous_certificates' => 'decimal:2',
        'current_payment_due' => 'decimal:2',
        'balance_to_finish' => 'decimal:2',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function subcontractor()
    {
        return $this->belongsTo(User::class, 'subcontractor_id');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function items()
    {
        return $this->hasMany(PaymentApplicationItem::class, 'payment_application_id');
    }

    public function changeOrders()
    {
        return $this->hasMany(PaymentApplicationChangeOrder::class, 'payment_application_id');
    }

    public function audits()
    {
        return $this->hasMany(PaymentApplicationAudit::class, 'payment_application_id')->orderByDesc('created_at');
    }

    public function messages()
    {
        return $this->hasMany(PaymentApplicationMessage::class, 'payment_application_id');
    }

    public function isOwnerAop(): bool
    {
        return $this->aop_type === 'owner';
    }

    public function isSubcontractorAop(): bool
    {
        return $this->aop_type === 'subcontractor';
    }

    public function isPendingSignature(): bool
    {
        return $this->status === 'pending_signature';
    }

    public function canEdit(): bool
    {
        return in_array($this->status, ['draft', 'rejected']);
    }

    /**
     * The PDF that should be shown/downloaded: the subcontractor-signed copy
     * once uploaded, falling back to the system-generated draft PDF.
     */
    public function activePdfPath(): ?string
    {
        return $this->signed_pdf_path ?: $this->pdf_path;
    }

    public static function getNextApplicationNumber(Project $project, ?User $subcontractor = null, string $type = 'subcontractor'): int
    {
        $query = static::where('project_id', $project->id)
            ->where('aop_type', $type);

        if ($type === 'subcontractor' && $subcontractor) {
            $query->where('subcontractor_id', $subcontractor->id);
        }

        return ($query->max('application_number') ?? 0) + 1;
    }

    public function recalculateTotals(): void
    {
        $totalWork = $this->items()->sum('total_completed_and_stored_to_date');

        $rate = $this->retainage_rate ?? 10.00;

        $retainageWork = $totalWork * ($rate / 100);
        $totalRetainage = $retainageWork;

        $earnedLessRetainage = $totalWork - $totalRetainage;
        $currentDue = max(0, $earnedLessRetainage - $this->less_previous_certificates);
        $contractSumToDate = $this->original_contract_sum + $this->net_change_orders;

        $this->update([
            'total_completed_and_stored_to_date' => $totalWork,
            'retainage_completed_work' => $retainageWork,
            'total_retainage' => $totalRetainage,
            'earned_less_retainage' => $earnedLessRetainage,
            'current_payment_due' => $currentDue,
            'contract_sum_to_date' => $contractSumToDate,
            'balance_to_finish' => $contractSumToDate - $totalWork,
        ]);
    }

    public function logAudit(string $action, ?int $performedBy = null, ?string $notes = null): void
    {
        $this->audits()->create([
            'action' => $action,
            'user_id' => $performedBy ?? auth()->id(),
            'notes' => $notes,
            'ip_address' => request()?->ip(),
        ]);

        Log::info("PayApp #{$this->id} Audit [{$action}]: {$notes}", [
            'pay_app_id' => $this->id,
            'user_id' => $performedBy ?? auth()->id(),
        ]);
    }

    public function submit(?string $notes = null): self
    {
        /** @var PaymentApplicationService $service */
        $service = app(PaymentApplicationService::class);

        return $service->submit($this, $notes ?? '');
    }
}
