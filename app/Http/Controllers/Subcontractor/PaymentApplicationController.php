<?php

namespace App\Http\Controllers\Subcontractor;

use App\Http\Controllers\Controller;
use App\Models\PaymentApplication;
use App\Models\PaymentApplicationItem;
use App\Models\Project;
use App\Services\PaymentApplicationService;
use App\Services\G702PdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PaymentApplicationController extends Controller
{
    protected PaymentApplicationService $service;
    protected G702PdfService $pdfService;

    public function __construct(PaymentApplicationService $service, G702PdfService $pdfService)
    {
        $this->service = $service;
        $this->pdfService = $pdfService;
    }

    public function edit(PaymentApplication $application)
    {
        $this->authorize('update', $application);

        if (!$application->canEdit()) {
            return redirect()
                ->route('sub-contractor.payment-applications.show', $application)
                ->with('warning', 'This application cannot be edited in its current status.');
        }

        $pageTitle = "AOP #{$application->application_number} - Enter Work Values";
        
        $application->load('items.projectBudget', 'project');

        return view('subcontractor.payment-applications.edit', compact(
            'pageTitle',
            'application'
        ));
    }

    public function submit(Request $request, PaymentApplication $application)
    {
        $this->authorize('update', $application);

        $validated = $request->validate([
            'items' => 'required|array',
            'items.*.this_period_work' => 'required|numeric|min:0',
            'items.*.materials_stored_and_used' => 'required|numeric|min:0',
            'contractor_certification_notes' => 'nullable|string|max:1000',
            'accept_certification' => 'required|accepted',
        ]);

        try {
            foreach ($validated['items'] as $itemId => $data) {
                $item = PaymentApplicationItem::findOrFail($itemId);
                
                if ($item->payment_application_id !== $application->id) {
                    throw new \Exception('Invalid line item.');
                }

                $this->service->updateLineItem(
                    $item,
                    (float) $data['this_period_work'],
                    (float) $data['materials_stored_and_used']
                );
            }

            $this->service->submit(
                $application,
                $validated['contractor_certification_notes'] ?? ''
            );

            $pdfPath = $this->pdfService->generate($application);
            $application->pdf_path = $pdfPath;
            $application->save();

            return redirect()
                ->route('sub-contractor.payment-applications.show', $application)
                ->with('success', 'Payment application submitted successfully! PDF has been generated and sent to the GC for review.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->withErrors(['error' => $e->getMessage()])
                ->withInput();
        }
    }

    public function show(PaymentApplication $application)
    {
        $this->authorize('view', $application);

        $pageTitle = "AOP #{$application->application_number}";

        $application->load('items.projectBudget', 'project', 'subcontractor', 'audits');

        $cumulativeTotals = $this->service->getCumulativeTotals($application);

        return view('subcontractor.payment-applications.show', compact(
            'pageTitle',
            'application',
            'cumulativeTotals'
        ));
    }

    public function downloadPdf(PaymentApplication $application)
    {
        $this->authorize('view', $application);

        if (!$application->pdf_path || !file_exists(storage_path('app/' . $application->pdf_path))) {
            return redirect()->back()
                ->withErrors(['error' => 'PDF not available. Please submit the application first.']);
        }

        $filename = "AOP-{$application->project->project_unique_id}-#{$application->application_number}.pdf";

        return response()->download(
            storage_path('app/' . $application->pdf_path),
            $filename
        );
    }
}