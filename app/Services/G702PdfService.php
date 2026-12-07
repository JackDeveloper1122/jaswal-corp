<?php

namespace App\Services;

use App\Models\PaymentApplication;
use App\Models\ChangeOrder;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class G702PdfService
{
    public function generate(PaymentApplication $application): string
    {
        $data = $this->prepareData($application);

        $pdf = Pdf::loadView('pdfs.g702-g703', $data)
            ->setPaper('letter landscape')
            ->setOption('margin-top', 0)
            ->setOption('margin-bottom', 0)
            ->setOption('margin-left', 0)
            ->setOption('margin-right', 0);

        $filename = $this->generateFilename($application);
        $directory = 'payment-applications';

        if (!Storage::exists($directory)) {
            Storage::makeDirectory($directory);
        }

        $path = $directory . '/' . $filename;
        Storage::put($path, $pdf->output());

        return $path;
    }

    private function prepareData(PaymentApplication $application): array
    {
        $application->load([
            'project',
            'subcontractor',
            'items.projectBudget',
            'approvedBy'
        ]);

        $isOwnerAop = $application->isOwnerAop();

        // Safe Carbon Date Parsing
        $appDate = $application->application_date ? Carbon::parse($application->application_date) : now();
        $periodStart = $application->period_start ? Carbon::parse($application->period_start) : now()->startOfMonth();
        $periodEnd = $application->period_end ? Carbon::parse($application->period_end) : now()->endOfMonth();

        // Query change orders according to AOP tier
        $coQuery = ChangeOrder::where(function ($query) use ($application) {
            $query->where('project_id', $application->project_id)
                ->orWhere('created_by', $application->subcontractor_id);
        });

        if ($isOwnerAop) {
            $coQuery->where('is_approved_by_owner', 1);
        } else {
            $coQuery->where('status', 'approved');
        }

        $changeOrders = $coQuery->get();

        $changeOrderAdditions = 0;
        $changeOrderDeductions = 0;

        foreach ($changeOrders as $co) {
            $coAmount = $isOwnerAop ? ($co->owner_amount ?? $co->amount) : $co->amount;

            if ($co->type === 'deduction') {
                $changeOrderDeductions += $coAmount;
            } else {
                $changeOrderAdditions += $coAmount;
            }
        }

        $changeOrderNet = $changeOrderAdditions - $changeOrderDeductions;

        $items = $application->items;

        // Process line items mapped to exact keys expected by Blade
        $processedItems = $items->map(function ($item) use ($application, $changeOrders, $isOwnerAop) {
            $budget = $item->projectBudget;

            // 1. Resolve Scheduled Value (Column C)
            $scheduledVal = (float) ($item->scheduled_value ?? 0);

            if ($scheduledVal <= 0) {
                $baseContract = (float) ($budget->contract_sum ?? 0);

                $matchingCoSum = $changeOrders->filter(function ($co) use ($budget, $item) {
                    return ($budget && $co->project_budget_id == $budget->id)
                        || ($budget && $co->title == $budget->description)
                        || ($budget && $co->title == $budget->cost_code)
                        || ($item->description && str_contains($item->description, $co->title));
                })->sum(function ($co) use ($isOwnerAop) {
                    return $isOwnerAop ? ($co->owner_amount ?? $co->amount) : $co->amount;
                });

                $scheduledVal = ($baseContract > 0) ? ($baseContract + $matchingCoSum) : $matchingCoSum;
            }

            // 2. Resolve Work Completed & Stored
            $previous = (float) ($item->previous_completed ?? $item->from_previous_applications ?? 0);
            $thisPeriod = (float) ($item->work_completed_this_period ?? $item->this_period_work ?? $item->this_period ?? 0);
            $materialsStored = (float) ($item->materials_stored ?? $item->materials_stored_and_used ?? $item->materials ?? 0);

            $totalCompletedAndStored = $previous + $thisPeriod + $materialsStored;
            if ($totalCompletedAndStored <= 0 && isset($item->total_completed_and_stored_to_date)) {
                $totalCompletedAndStored = (float) $item->total_completed_and_stored_to_date;
            }

            $balanceToFinish = max(0, $scheduledVal - $totalCompletedAndStored);
            $percentage = $scheduledVal > 0 ? round(($totalCompletedAndStored / $scheduledVal) * 100, 2) : 0;

            $retainageRate = $application->retainage_rate ?? 10;
            $itemRetainage = $totalCompletedAndStored * ($retainageRate / 100);

            return (object) [
                'cost_code'                           => $item->project_budget_sub_item_id ? ($item->cost_code ?? $budget->cost_code ?? 'CO') : ($budget->cost_code ?? $item->cost_code ?? 'CO'),
                'description'                         => $item->project_budget_sub_item_id ? ($item->description ?? $budget->description ?? 'Change Order') : ($budget->description ?? $item->description ?? 'Change Order'),
                'scheduled_value'                     => $scheduledVal,
                'from_previous_applications'          => $previous,
                'this_period_work'                    => $thisPeriod,
                'materials_stored_and_used'           => $materialsStored,
                'total_completed_and_stored_to_date'  => $totalCompletedAndStored,
                'percent_complete'                    => $percentage,
                'balance_to_finish'                   => $balanceToFinish,
                'retainage_amount'                    => $itemRetainage,
            ];
        });

        // Sequential line-item numbers (1, 2, 3, 4...) for the G703 "Item No."
        // column — independent of cost_code, which can repeat across several
        // sub-items that share one parent budget line.
        $processedItems = $processedItems->values();
        foreach ($processedItems as $lineIndex => $processedItem) {
            $processedItem->line_number = $lineIndex + 1;
        }

        // Re-assign processed items back onto the application object for $application->items->sum(...) in Blade
        $application->setRelation('items', $processedItems);

        $totalCompletedAndStored = $processedItems->sum('total_completed_and_stored_to_date');

        $retainageRate = $application->retainage_rate ?? 10;
        $retainageCompletedWork = $totalCompletedAndStored * ($retainageRate / 100);
        $retainageStoredMaterials = 0;
        $totalRetainage = $retainageCompletedWork + $retainageStoredMaterials;

        $earnedLessRetainage = $totalCompletedAndStored - $totalRetainage;

        // Less previous certificates
        $prevCertQuery = PaymentApplication::where('project_id', $application->project_id)
            ->where('aop_type', $application->aop_type)
            ->where('id', '<', $application->id)
            ->where('status', 'approved');

        if (!$isOwnerAop) {
            $prevCertQuery->where('subcontractor_id', $application->subcontractor_id);
        }

        $lessPreviousCertificates = (float) $prevCertQuery->sum('current_payment_due');
        $currentPaymentDue = max(0, $earnedLessRetainage - $lessPreviousCertificates);

        $contractSumToDate = $application->original_contract_sum + $changeOrderNet;
        $balanceToFinish = $contractSumToDate - $totalCompletedAndStored;

        $itemsPerPage = 24;
        $itemPages = $processedItems
            ->chunk($itemsPerPage)
            ->map(function ($pageItems, $pageNum) {
                return [
                    'page_number' => $pageNum + 1,
                    'items'       => $pageItems->values(),
                ];
            });

        // Entity details
        $contractorName    = $isOwnerAop ? ($application->project->general_contractor_name ?? \App\Models\SiteSetting::get('company_name', 'Jaswal Corp')) : ($application->subcontractor->name ?? 'Subcontractor');
        $contractorAddress = $isOwnerAop ? ($application->project->gc_address ?? '') : ($application->subcontractor->company_address ?? '');
        $contractorContact = $isOwnerAop ? ($application->project->gc_email ?? '') : ($application->subcontractor->email ?? '');

        // The executed contract date lives per (project, vendor) on the
        // subcontractor's budget line for sub-tier AOPs — every line item
        // for one subcontractor on one application shares the same vendor,
        // so the first item's (pre-remap) budget row is authoritative. Must
        // read from $items, not $application->items — the latter is
        // reassigned to the plain-object $processedItems below and no
        // longer carries the projectBudget relation. Owner-tier AOPs have
        // no single vendor, so their contract date is edited by the GC on
        // the project itself (Project::owner_contract_date).
        $vendorContractDate = $isOwnerAop
            ? $application->project->owner_contract_date
            : $items->first()?->projectBudget?->contract_date;

        return [
            'application'         => $application,
            'aop_type'            => $application->aop_type,

            'contractor_name'     => $contractorName,
            'contractor_address'  => $contractorAddress,
            'contractor_contact'  => $contractorContact,

            'project_name'        => $application->project->name ?? 'N/A',
            'project_address'     => $application->project->address ?? '',
            'project_number'      => $application->project->project_unique_id ?? 'N/A',
            'gc_name'             => $application->project->general_contractor_name ?? \App\Models\SiteSetting::get('company_name', 'Jaswal Corp'),
            'gc_address'          => $application->project->gc_address ?? '',
            'architect_name'      => $application->project->architect_name ?? 'Architect',

            'application_number'  => $application->application_number ?? 1,
            'application_date'    => $appDate->format('M d, Y'),
            'period_from'         => $periodStart->format('M d, Y'),
            'period_to'           => $periodEnd->format('M d, Y'),
            'contract_date'       => $vendorContractDate ? Carbon::parse($vendorContractDate)->format('M d, Y') : 'N/A',

            'original_contract_sum'      => number_format($application->original_contract_sum, 2),
            'net_change_orders'          => number_format($changeOrderNet, 2),
            'contract_sum_to_date'       => number_format($contractSumToDate, 2),
            'total_completed_and_stored' => number_format($totalCompletedAndStored, 2),

            'retainage_rate'             => number_format($retainageRate, 2),
            'retainage_completed_work'   => number_format($retainageCompletedWork, 2),
            'retainage_stored_materials' => number_format($retainageStoredMaterials, 2),
            'total_retainage'            => number_format($totalRetainage, 2),

            'earned_less_retainage'      => number_format($earnedLessRetainage, 2),
            'less_previous_certificates' => number_format($lessPreviousCertificates, 2),
            'current_payment_due'        => number_format($currentPaymentDue, 2),
            'balance_to_finish'          => number_format($balanceToFinish, 2),

            'change_order_summary' => [
                'additions'  => number_format($changeOrderAdditions, 2),
                'deductions' => number_format($changeOrderDeductions, 2),
                'net'        => number_format($changeOrderNet, 2),
            ],

            'change_orders' => $changeOrders->map(function ($co) use ($isOwnerAop) {
                $amt = $isOwnerAop ? ($co->owner_amount ?? $co->amount) : $co->amount;
                return [
                    'number'      => $co->id,
                    'description' => $co->description,
                    'amount'      => number_format($amt, 2),
                    'status'      => $co->status,
                    'approved_at' => $co->approved_at ? Carbon::parse($co->approved_at)->format('M d, Y') : 'N/A',
                    'created_at'  => $co->created_at ? Carbon::parse($co->created_at)->format('M d, Y') : 'N/A',
                ];
            })->toArray(),

            'contractor_certification_notes' => $application->contractor_certification_notes ?? '',
            'contractor_signed_by'          => $isOwnerAop ? ($application->project->general_contractor_name ?? \App\Models\SiteSetting::get('company_name', 'GC Representative')) : ($application->subcontractor->name ?? 'Subcontractor Representative'),
            'contractor_signed_date'        => $application->contractor_signed_at ? Carbon::parse($application->contractor_signed_at)->format('M d, Y') : 'N/A',

            'architect_certification_notes'  => $application->architect_certification_notes ?? '',
            'approved_by'                    => $application->approvedBy?->name ?? '',
            'approved_date'                  => $application->approved_at ? Carbon::parse($application->approved_at)->format('M d, Y') : 'N/A',

            'item_pages'   => $itemPages,
            'status'       => $application->status,
            'status_label' => ucfirst($application->status ?? 'submitted'),
        ];
    }

    private function generateFilename(PaymentApplication $application): string
    {
        $prefix = $application->isOwnerAop() ? 'OWNER_G702' : 'SUB_G702';
        $entityId = $application->isOwnerAop() ? 'GC' : 'SUB' . $application->subcontractor_id;

        return sprintf(
            '%s_%s_%s_AOP%d_%s.pdf',
            $prefix,
            $application->project->project_unique_id ?? 'PROJ',
            $entityId,
            $application->application_number ?? 1,
            now()->format('YmdHis')
        );
    }
}