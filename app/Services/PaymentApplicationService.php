<?php

namespace App\Services;

use App\Models\ChangeOrder;
use App\Models\PaymentApplication;
use App\Models\PaymentApplicationChangeOrder;
use App\Models\PaymentApplicationItem;
use App\Models\Project;
use App\Models\ProjectBudget;
use App\Models\User;
use App\Support\Notifier;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentApplicationService
{
    protected G702PdfService $pdfService;

    public function __construct(G702PdfService $pdfService)
    {
        $this->pdfService = $pdfService;
    }

    /**
     * The GC and the subcontractor have a page per application; the other
     * roles only have the list.
     */
    private function aopUrlFor(User $u, PaymentApplication $application): string
    {
        return match ($u->type) {
            'gc' => route('gc.aop.show', $application),
            'sub-contractor' => route('sub-contractor.aop.preview', $application),
            default => route("{$u->type}.aop.index"),
        };
    }

    public function createSubcontractorDraft(Project $project, User $subcontractor, ?Carbon $periodEnd = null, ?Carbon $periodStart = null): PaymentApplication
    {
        $periodEnd = $periodEnd ?? Carbon::now();
        $periodStart = $periodStart ?? $periodEnd->copy()->subMonth()->addDay();

        $appNumber = PaymentApplication::getNextApplicationNumber($project, $subcontractor, 'subcontractor');

        $budgetItems = ProjectBudget::where('project_id', $project->id)
            ->where('vendor_id', $subcontractor->id)
            ->where('amount_sub_contractor', '>', 0)
            ->with('subItems')
            ->get();

        $paymentApp = PaymentApplication::create([
            'document_uuid' => (string) Str::uuid(),
            'project_id' => $project->id,
            'subcontractor_id' => $subcontractor->id,
            'aop_type' => 'subcontractor',
            'application_number' => $appNumber,
            'application_date' => now(),
            'period_start' => $periodStart->format('Y-m-d 00:00:00'),
            'period_end' => $periodEnd->format('Y-m-d 23:59:59'),
            'original_contract_sum' => $budgetItems->sum('amount_sub_contractor'),
            'retainage_rate' => $project->retainage_rate ?? 10,
            'status' => 'draft',
        ]);

        $this->buildSubcontractorItems($paymentApp, $budgetItems);

        // NOTE: approved change orders are no longer attached here — GC
        // approval (gc/ChangeOrderController::approve) now creates a real
        // ProjectBudget line for the change order, so it's already included
        // in $budgetItems above. Attaching it again here would double-count
        // its amount in both the schedule of values and the net-change-orders
        // summary.
        $paymentApp->recalculateTotals();
        $paymentApp->logAudit('created', null, 'Subcontractor payment application draft created');

        return $paymentApp;
    }

    /**
     * One zero-value line per budget line (or per sub-item when it is split),
     * carrying forward what earlier applications already billed.
     */
    private function buildSubcontractorItems(PaymentApplication $paymentApp, Collection $budgetItems): void
    {
        foreach ($budgetItems as $budget) {
            if ($budget->subItems->isNotEmpty()) {
                foreach ($budget->subItems as $subItem) {
                    $previousTotal = PaymentApplicationItem::whereHas('paymentApplication', function ($q) use ($paymentApp) {
                        $q->where('project_id', $paymentApp->project_id)
                            ->where('subcontractor_id', $paymentApp->subcontractor_id)
                            ->where('aop_type', 'subcontractor')
                            ->whereIn('status', ['submitted', 'under_review', 'approved', 'paid', 'finalized'])
                            ->where('id', '<', $paymentApp->id);
                    })
                        ->where('project_budget_sub_item_id', $subItem->id)
                        ->sum('this_period_work');

                    $item = PaymentApplicationItem::create([
                        'payment_application_id' => $paymentApp->id,
                        'project_budget_id' => $budget->id,
                        'project_budget_sub_item_id' => $subItem->id,
                        'cost_code' => $subItem->cost_code ?: $budget->cost_code,
                        'description' => $subItem->description,
                        'scheduled_value' => $subItem->amount,
                        'from_previous_applications' => $previousTotal,
                        'this_period_work' => 0,
                        'materials_stored_and_used' => 0,
                        'item_status' => 'pending',
                    ]);

                    $item->calculate();
                    $item->save();
                }

                continue;
            }

            $previousTotal = PaymentApplicationItem::whereHas('paymentApplication', function ($q) use ($paymentApp) {
                $q->where('project_id', $paymentApp->project_id)
                    ->where('subcontractor_id', $paymentApp->subcontractor_id)
                    ->where('aop_type', 'subcontractor')
                    ->whereIn('status', ['submitted', 'under_review', 'approved', 'paid', 'finalized'])
                    ->where('id', '<', $paymentApp->id);
            })
                ->where('project_budget_id', $budget->id)
                ->whereNull('project_budget_sub_item_id')
                ->sum('this_period_work');

            $item = PaymentApplicationItem::create([
                'payment_application_id' => $paymentApp->id,
                'project_budget_id' => $budget->id,
                'cost_code' => $budget->cost_code,
                'description' => $budget->description,
                'scheduled_value' => $budget->amount_sub_contractor,
                'from_previous_applications' => $previousTotal,
                'this_period_work' => 0,
                'materials_stored_and_used' => 0,
                'item_status' => 'pending',
            ]);

            $item->calculate();
            $item->save();
        }
    }

    /**
     * Reopen a rejected (or draft) subcontractor application for changes. It
     * keeps its number and history; the lines are rebuilt from the current
     * budget and the old signed copy is dropped so it must be signed again.
     */
    public function reopenForChanges(PaymentApplication $paymentApp, ?Carbon $periodStart, ?Carbon $periodEnd): PaymentApplication
    {
        if (! $paymentApp->isSubcontractorAop() || ! $paymentApp->canEdit()) {
            throw new \Exception('Only a rejected or draft application can be changed.');
        }

        $budgetItems = ProjectBudget::where('project_id', $paymentApp->project_id)
            ->where('vendor_id', $paymentApp->subcontractor_id)
            ->where('amount_sub_contractor', '>', 0)
            ->with('subItems')
            ->get();

        $paymentApp->items()->delete();
        $paymentApp->update([
            'status' => 'draft',
            'application_date' => now(),
            'period_start' => $periodStart?->format('Y-m-d 00:00:00') ?? $paymentApp->period_start,
            'period_end' => $periodEnd?->format('Y-m-d 23:59:59') ?? $paymentApp->period_end,
            'original_contract_sum' => $budgetItems->sum('amount_sub_contractor'),
            'pdf_path' => null,
            'signed_pdf_path' => null,
            'contractor_signed_at' => null,
            'rejection_reason' => null,
            'rejected_at' => null,
        ]);

        $this->buildSubcontractorItems($paymentApp, $budgetItems);
        $paymentApp->recalculateTotals();
        $paymentApp->logAudit('modified', auth()->id(), 'Reopened for changes by the subcontractor.');

        return $paymentApp;
    }

    public function createOwnerDraft(Project $project, ?Carbon $periodEnd = null, ?Carbon $periodStart = null): PaymentApplication
    {
        $periodEnd = $periodEnd ?? Carbon::now();
        $periodStart = $periodStart ?? $periodEnd->copy()->subMonth()->addDay();

        $appNumber = PaymentApplication::getNextApplicationNumber($project, null, 'owner');

        $budgetItems = ProjectBudget::where('project_id', $project->id)->get();

        $paymentApp = PaymentApplication::create([
            'document_uuid' => (string) Str::uuid(), // FIXED: Added UUID generation here
            'project_id' => $project->id,
            'subcontractor_id' => null,
            'aop_type' => 'owner',
            'application_number' => $appNumber,
            'application_date' => now(),
            'period_start' => $periodStart->format('Y-m-d 00:00:00'),
            'period_end' => $periodEnd->format('Y-m-d 23:59:59'),
            'original_contract_sum' => $budgetItems->sum('amount_owner'),
            'retainage_rate' => $project->owner_retainage_rate ?? $project->retainage_rate ?? 10,
            'status' => 'draft',
        ]);

        foreach ($budgetItems as $budget) {
            $previousTotal = PaymentApplicationItem::whereHas('paymentApplication', function ($q) use ($project, $paymentApp) {
                $q->where('project_id', $project->id)
                    ->where('aop_type', 'owner')
                    ->whereIn('status', ['submitted', 'under_review', 'approved', 'paid', 'finalized'])
                    ->where('id', '<', $paymentApp->id);
            })
                ->where('project_budget_id', $budget->id)
                ->sum('this_period_work');

            $item = PaymentApplicationItem::create([
                'payment_application_id' => $paymentApp->id,
                'project_budget_id' => $budget->id,
                'cost_code' => $budget->cost_code,
                'description' => $budget->description,
                'scheduled_value' => $budget->amount_owner,
                'from_previous_applications' => $previousTotal,
                'this_period_work' => 0,
                'materials_stored_and_used' => 0,
                'item_status' => 'pending',
            ]);

            $item->calculate();
            $item->save();
        }

        $this->attachChangeOrders($paymentApp);
        $paymentApp->recalculateTotals();
        $paymentApp->logAudit('created', null, 'Owner payment application draft created');

        return $paymentApp;
    }

    public function createDraft(Project $project, User $subcontractor, ?Carbon $periodEnd = null): PaymentApplication
    {
        return $this->createSubcontractorDraft($project, $subcontractor, $periodEnd);
    }

    /**
     * The GC's own project Schedule of Values (not a subcontractor
     * roll-up) that's currently in progress and hasn't been sent to the
     * owner yet — if one exists, reuse it instead of burning a new
     * application_number on every save.
     */
    public function findOwnerDraftForProject(Project $project): ?PaymentApplication
    {
        return PaymentApplication::where('project_id', $project->id)
            ->where('aop_type', 'owner')
            ->where('status', 'draft')
            ->latest('id')
            ->first();
    }

    /**
     * Save (create or update) the GC's own owner-tier billing — built from
     * the project's Schedule of Values, independent of any subcontractor
     * approval. Always leaves it in 'draft': invisible to the Owner, kept
     * with the GC, and freely re-editable until sendOwnerToOwner() is
     * called. Re-saving an existing draft updates the same row instead of
     * creating a new one each time.
     *
     * @param  array<int, array{this_period?: float|string, materials?: float|string}>  $itemValues  keyed by project_budget_id
     */
    public function saveOwnerDraft(Project $project, array $itemValues, ?Carbon $periodStart = null, ?Carbon $periodEnd = null, ?PaymentApplication $existingDraft = null): PaymentApplication
    {
        return DB::transaction(function () use ($project, $itemValues, $periodStart, $periodEnd, $existingDraft) {
            $paymentApp = $existingDraft ?? $this->createOwnerDraft($project, $periodEnd, $periodStart);

            if ($existingDraft && ($periodStart || $periodEnd)) {
                $paymentApp->update([
                    'period_start' => $periodStart ?? $paymentApp->period_start,
                    'period_end' => $periodEnd ?? $paymentApp->period_end,
                ]);
            }

            foreach ($itemValues as $budgetId => $data) {
                $item = $paymentApp->items()->where('project_budget_id', $budgetId)->first();

                if (! $item) {
                    continue;
                }

                $this->updateLineItem($item, (float) ($data['this_period'] ?? 0), (float) ($data['materials'] ?? 0));
            }

            $paymentApp->logAudit(
                $existingDraft ? 'modified' : 'created',
                auth()->id(),
                $existingDraft ? 'Draft owner application updated by GC.' : 'Draft owner application created by GC.'
            );

            return $paymentApp->fresh();
        });
    }

    /**
     * Record the GC's certified, signed copy of a draft owner application
     * and release it to the owner for approval. Mirrors
     * submitSignedCopy() (the subcontractor-tier equivalent), but targets
     * the owner lifecycle's 'pending_owner_approval' status and notifies
     * the project's owners instead of the GC. This is the only point where
     * an owner-tier AOP becomes visible to the owner — everything before
     * this is the GC's own working copy.
     */
    public function submitOwnerSignedCopy(PaymentApplication $paymentApp, string $signedPdfPath, string $certificationNotes = ''): PaymentApplication
    {
        if (! $paymentApp->isOwnerAop() || ! $paymentApp->isPendingSignature()) {
            throw new \Exception('This application is not awaiting a signed copy.');
        }

        $paymentApp->items()->update(['item_status' => 'submitted']);

        $paymentApp->update([
            'status' => 'pending_owner_approval',
            'signed_pdf_path' => $signedPdfPath,
            'contractor_certification_notes' => $certificationNotes,
            'contractor_signed_at' => now(),
        ]);

        $paymentApp->logAudit('submitted', auth()->id(), $certificationNotes ?: 'GC-certified payment application sent to Owner.');

        $paymentApp->loadMissing('project.teams.user');
        $owners = $paymentApp->project->teams
            ->where('role', 'owner')
            ->pluck('user')
            ->filter();

        Notifier::send(
            $owners,
            "Payment Application Submitted — #{$paymentApp->application_number}",
            'A new payment application from your General Contractor is ready for your review.',
            fn ($u) => $this->aopUrlFor($u, $paymentApp),
            'fa-file-invoice-dollar'
        );

        return $paymentApp;
    }

    public function attachChangeOrders(PaymentApplication $paymentApp): void
    {
        $coQuery = ChangeOrder::where('project_id', $paymentApp->project_id)
            ->whereBetween('created_at', [
                $paymentApp->period_start,
                $paymentApp->period_end,
            ]);

        if ($paymentApp->isOwnerAop()) {
            $coQuery->where('is_approved_by_owner', 1);
        } else {
            $coQuery->where('status', 'approved');
        }

        $approvedCOs = $coQuery->get();

        foreach ($approvedCOs as $co) {
            $existing = PaymentApplicationChangeOrder::where('payment_application_id', $paymentApp->id)
                ->where('change_order_id', $co->id)
                ->exists();

            if (! $existing) {
                $coAmount = $paymentApp->isOwnerAop() ? ($co->owner_amount ?? $co->amount) : $co->amount;

                PaymentApplicationChangeOrder::create([
                    'payment_application_id' => $paymentApp->id,
                    'change_order_id' => $co->id,
                    'additions' => ($co->type === 'addition' || ! $co->type) ? $coAmount : 0,
                    'deductions' => $co->type === 'deduction' ? $coAmount : 0,
                ]);
            }
        }
    }

    public function updateLineItem(PaymentApplicationItem $item, float $thisPeriodWork, float $materialsStoredUsed): PaymentApplicationItem
    {
        if (! $item->paymentApplication->canEdit()) {
            throw new \Exception('Cannot edit submitted applications.');
        }

        $item->this_period_work = $thisPeriodWork;
        $item->materials_stored_and_used = $materialsStoredUsed;
        $item->calculate();
        $item->save();

        $item->paymentApplication->recalculateTotals();

        return $item;
    }

    public function calculateNetChangeOrders(PaymentApplication $paymentApp): float
    {
        return $paymentApp->changeOrders()->sum('additions') - $paymentApp->changeOrders()->sum('deductions');
    }

    public function validate(PaymentApplication $paymentApp): array
    {
        $errors = [];

        $hasValues = $paymentApp->items()
            ->where(function ($q) {
                $q->where('this_period_work', '>', 0)
                    ->orWhere('materials_stored_and_used', '>', 0);
            })
            ->exists();

        if (! $hasValues) {
            $errors[] = 'At least one line item must have work or materials submitted.';
        }

        if ($paymentApp->retainage_rate < 0 || $paymentApp->retainage_rate > 100) {
            $errors[] = 'Invalid retainage rate.';
        }

        if ($paymentApp->current_payment_due < 0) {
            $errors[] = 'Current payment due cannot be negative.';
        }

        return $errors;
    }

    /**
     * Lock the line items and generate the unsigned G702 PDF, without yet
     * sending the application to the GC. It stays invisible to the GC until
     * the subcontractor uploads back a signed copy via submitSignedCopy().
     */
    public function generateForSignature(PaymentApplication $paymentApp): PaymentApplication
    {
        $errors = $this->validate($paymentApp);
        if (! empty($errors)) {
            throw new \Exception('Validation failed: '.implode(', ', $errors));
        }

        $paymentApp->items()->update(['item_status' => 'pending_signature']);

        $paymentApp->update([
            'status' => 'pending_signature',
        ]);

        $paymentApp->logAudit('pdf_generated', auth()->id(), 'Payment application PDF generated — awaiting subcontractor signature.');

        return $paymentApp;
    }

    /** Save the optional second document sent with the signed copy (kept as is when none is uploaded). */
    public function attachSupportingDocument(PaymentApplication $paymentApp, ?UploadedFile $file): void
    {
        if (! $file) {
            return;
        }

        $paymentApp->update([
            'supporting_document_path' => $file->store('payment-applications-supporting'),
            'supporting_document_name' => $file->getClientOriginalName(),
        ]);
    }

    /**
     * Record the subcontractor's signed, uploaded copy and release the
     * application to the GC for review.
     */
    public function submitSignedCopy(PaymentApplication $paymentApp, string $signedPdfPath, string $certificationNotes = ''): PaymentApplication
    {
        if (! $paymentApp->isPendingSignature()) {
            throw new \Exception('This application is not awaiting a signed copy.');
        }

        $paymentApp->items()->update(['item_status' => 'submitted']);

        $paymentApp->update([
            'status' => 'submitted',
            'signed_pdf_path' => $signedPdfPath,
            'contractor_certification_notes' => $certificationNotes,
            'contractor_signed_at' => now(),
        ]);

        $paymentApp->logAudit('submitted', auth()->id(), $certificationNotes ?: 'Signed payment application uploaded and submitted for GC review.');

        $paymentApp->loadMissing('project.creator');
        Notifier::send(
            [$paymentApp->project?->creator],
            "Signed Payment Application Submitted — #{$paymentApp->application_number}",
            'A signed copy has been uploaded and is ready for review.',
            fn ($u) => $this->aopUrlFor($u, $paymentApp),
            'fa-file-signature'
        );

        return $paymentApp;
    }

    public function submit(PaymentApplication $paymentApp, string $certificationNotes = ''): PaymentApplication
    {
        $errors = $this->validate($paymentApp);
        if (! empty($errors)) {
            throw new \Exception('Validation failed: '.implode(', ', $errors));
        }

        $paymentApp->items()->update(['item_status' => 'submitted']);

        // FIXED: Direct update on model to break infinite recursion loop
        $paymentApp->update([
            'status' => 'submitted',
            'contractor_certification_notes' => $certificationNotes,
            'contractor_signed_at' => now(),
        ]);

        $paymentApp->logAudit('submitted', auth()->id(), $certificationNotes ?: 'Payment application submitted for review');

        $paymentApp->loadMissing('project.creator');
        Notifier::send(
            [$paymentApp->project?->creator],
            "Payment Application Submitted — #{$paymentApp->application_number}",
            'Ready for your review.',
            fn ($u) => $this->aopUrlFor($u, $paymentApp),
            'fa-file-invoice-dollar'
        );

        return $paymentApp;
    }

    public function rejectAndReset(PaymentApplication $paymentApp, string $reason): PaymentApplication
    {
        $paymentApp->update([
            'status' => 'rejected',
            'rejection_reason' => $reason,
            'rejected_at' => now(),
        ]);

        $paymentApp->items()->update(['item_status' => 'pending']);
        $paymentApp->logAudit('rejected', auth()->id(), $reason);

        $paymentApp->loadMissing('subcontractor');
        Notifier::send(
            [$paymentApp->subcontractor],
            "Payment Application Rejected — #{$paymentApp->application_number}",
            $reason,
            fn ($u) => $this->aopUrlFor($u, $paymentApp),
            'fa-circle-xmark',
            'danger'
        );

        return $paymentApp;
    }

    /**
     * Approve a submitted subcontractor application. This is a pure
     * approval — it does NOT create or touch any Owner-tier AOP. The GC
     * builds and sends Owner AOPs separately, from their own project
     * Schedule of Values (see saveOwnerDraft()/sendOwnerToOwner()), on
     * whatever billing cycle makes sense to them rather than one-per-
     * subcontractor-approval. Shared by the GC and Staff review screens so
     * both approve identically.
     */
    public function approveSubcontractorApplication(PaymentApplication $application, ?int $approvedBy = null, ?string $notes = null): PaymentApplication
    {
        if (! in_array($application->status, ['submitted', 'under_review'])) {
            throw new \Exception('Only submitted or under_review applications can be approved. Current status: '.$application->status);
        }

        $application->load(['items.projectBudget', 'project']);

        if ($application->items->isEmpty()) {
            throw new \Exception('This payment application has no line items.');
        }

        return DB::transaction(function () use ($application, $approvedBy, $notes) {
            $application->update([
                'status' => 'approved',
                'approved_by' => $approvedBy ?? auth()->id(),
                'approved_at' => now(),
                'gc_approval_notes' => $notes,
            ]);

            $application->logAudit('approved', $approvedBy, $notes);

            $application->loadMissing('subcontractor');
            Notifier::send(
                [$application->subcontractor],
                "Payment Application Approved — #{$application->application_number}",
                'Your payment application has been approved.',
                fn ($u) => $this->aopUrlFor($u, $application),
                'fa-circle-check',
                'success'
            );

            return $application->fresh();
        });
    }

    public function markUnderReview(PaymentApplication $application): PaymentApplication
    {
        if ($application->status !== 'submitted') {
            throw new \Exception('Only submitted applications can be marked as under review.');
        }

        $application->update(['status' => 'under_review']);
        $application->logAudit('modified', auth()->id(), 'Marked as under review.');

        $application->loadMissing('subcontractor');
        Notifier::send(
            [$application->subcontractor],
            "Payment Application Under Review — #{$application->application_number}",
            'Your payment application is now being reviewed.',
            fn ($u) => $this->aopUrlFor($u, $application),
            'fa-magnifying-glass'
        );

        return $application;
    }

    public function markAsPaid(PaymentApplication $application, string $paymentMethod, ?string $paymentReference = null): PaymentApplication
    {
        if ($application->status !== 'approved') {
            throw new \Exception('Only approved applications can be marked as paid.');
        }

        $application->update([
            'status' => 'paid',
            'payment_method' => $paymentMethod,
            'payment_reference' => $paymentReference,
            'paid_at' => now(),
        ]);

        $application->logAudit('paid', auth()->id(), 'Marked as paid via '.$paymentMethod.'.');

        $application->loadMissing('subcontractor');
        Notifier::send(
            [$application->subcontractor],
            "Payment Application Paid — #{$application->application_number}",
            'Marked as paid via '.$paymentMethod.'.',
            fn ($u) => $this->aopUrlFor($u, $application),
            'fa-money-check-dollar',
            'success'
        );

        return $application;
    }

    public function getHistory(Project $project, ?User $subcontractor = null, int $limit = 10, string $aopType = 'subcontractor'): Collection
    {
        $query = PaymentApplication::where('project_id', $project->id)
            ->where('aop_type', $aopType)
            ->whereIn('status', ['approved', 'paid']);

        if ($aopType === 'subcontractor' && $subcontractor) {
            $query->where('subcontractor_id', $subcontractor->id);
        }

        return $query->orderByDesc('application_date')
            ->limit($limit)
            ->get();
    }

    public function getCumulativeTotals(PaymentApplication $paymentApp): array
    {
        $query = PaymentApplication::where('project_id', $paymentApp->project_id)
            ->where('aop_type', $paymentApp->aop_type)
            ->whereIn('status', ['submitted', 'under_review', 'approved', 'paid'])
            ->where('id', '<', $paymentApp->id);

        if ($paymentApp->isSubcontractorAop()) {
            $query->where('subcontractor_id', $paymentApp->subcontractor_id);
        }

        $previous = $query->get();

        return [
            'total_work_to_date' => $previous->sum('total_completed_and_stored_to_date'),
            'total_paid_to_date' => $previous->sum('current_payment_due'),
            'total_retainage_held' => $previous->sum('total_retainage'),
        ];
    }
}