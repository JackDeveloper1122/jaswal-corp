<?php

namespace App\Http\Controllers\gc;

use App\Http\Controllers\Controller;
use App\Models\PaymentApplication;
use App\Models\PaymentApplicationItem;
use App\Models\Project;
use App\Models\ProjectBudget;
use App\Services\G702PdfService;
use App\Services\PaymentApplicationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ApplicationPaymentController extends Controller
{
    protected G702PdfService $pdfService;

    protected PaymentApplicationService $paymentApplicationService;

    public function __construct(G702PdfService $pdfService, PaymentApplicationService $paymentApplicationService)
    {
        $this->pdfService = $pdfService;
        $this->paymentApplicationService = $paymentApplicationService;
    }

    public function index()
    {
        $pageTitle = 'Payment Applications';
        $description = 'Review and manage payment applications from all subcontractors.';

        $applications = PaymentApplication::whereIn('status', ['submitted', 'under_review', 'approved', 'paid', 'rejected'])
            ->where('aop_type', 'subcontractor')
            ->with('project', 'subcontractor', 'items')
            ->orderByDesc('application_date')
            ->get();

        $totalSubmitted = $applications->where('status', 'submitted')->count();
        $totalUnderReview = $applications->where('status', 'under_review')->count();
        $totalApproved = $applications->where('status', 'approved')->count();
        $totalPaid = $applications->where('status', 'paid')->count();
        $totalRejected = $applications->where('status', 'rejected')->count();

        $totalPaymentDue = $applications->where('status', 'submitted')->sum('current_payment_due');
        $totalApprovedAmount = $applications->where('status', 'approved')->sum('current_payment_due');

        $groupedByProject = $applications->groupBy('project_id');

        $ownerApplications = PaymentApplication::where('aop_type', 'owner')
            ->with('project')
            ->orderByDesc('id')
            ->get();

        return view('gc.aop.index', compact(
            'pageTitle',
            'description',
            'applications',
            'groupedByProject',
            'ownerApplications',
            'totalSubmitted',
            'totalUnderReview',
            'totalApproved',
            'totalPaid',
            'totalRejected',
            'totalPaymentDue',
            'totalApprovedAmount'
        ));
    }

    public function show(PaymentApplication $application)
    {
        $application->load([
            'project',
            'subcontractor',
            'items.projectBudget',
            'changeOrders.changeOrder',
            'approvedBy',
        ]);

        $pageTitle = 'Payment Application #'.$application->application_number;

        if ($application->isOwnerAop()) {
            $description = $application->status === 'draft'
                ? 'Draft — kept with you. Edit it or send it to the '.($application->project->name ?? 'project').' owner when ready.'
                : 'Payment application submitted to '.($application->project->name ?? 'the project').' owner.';
        } else {
            $description = 'Review payment application from '.($application->subcontractor->name ?? 'Subcontractor');
        }

        return view('gc.aop.show', compact(
            'application',
            'pageTitle',
            'description'
        ));
    }

    public function viewPdfInEditor(PaymentApplication $application)
    {
        if (! $application->pdf_path) {
            return redirect()->back()->with('error', 'PDF not generated yet');
        }

        if (! Storage::disk('private')->exists($application->pdf_path) && ! Storage::exists($application->pdf_path)) {
            return redirect()->back()->with('error', 'PDF file not found');
        }

        try {
            $disk = Storage::disk('private')->exists($application->pdf_path) ? 'private' : 'local';
            $pdfContent = Storage::disk($disk)->get($application->pdf_path);
            $pdfBase64 = base64_encode($pdfContent);
            $pdfUrl = 'data:application/pdf;base64,'.$pdfBase64;

            return view('gc.aop.pdf-editor', [
                'application' => $application,
                'pdfUrl' => $pdfUrl,
                'pageTitle' => 'View & Edit PDF - AOP #'.$application->application_number,
            ]);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Error loading PDF: '.$e->getMessage());
        }
    }

    public function downloadPdf(PaymentApplication $application)
    {
        if (! $application->pdf_path) {
            return redirect()->back()->with('error', 'PDF not generated yet');
        }

        $disk = Storage::disk('private')->exists($application->pdf_path) ? 'private' : 'local';

        if (! Storage::disk($disk)->exists($application->pdf_path)) {
            return redirect()->back()->with('error', 'PDF file not found');
        }

        return Storage::disk($disk)->download(
            $application->pdf_path,
            'AOP-'.$application->application_number.'-'.now()->format('Y-m-d').'.pdf'
        );
    }

    public function approve(Request $request, PaymentApplication $application)
    {
        $request->validate([
            'gc_approval_notes' => 'nullable|string|max:1000',
        ]);

        try {
            $this->paymentApplicationService->approveSubcontractorApplication(
                $application,
                auth()->id(),
                $request->gc_approval_notes
            );

            return redirect()
                ->back()
                ->with('success', 'Payment application approved successfully.');

        } catch (\Exception $e) {
            Log::error('AOP approval failed: '.$e->getMessage());

            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function reject(Request $request, PaymentApplication $application)
    {
        $request->validate([
            'rejection_reason' => 'required|string|max:500',
        ]);

        try {
            if (! in_array($application->status, ['submitted', 'under_review'])) {
                return redirect()->back()->withErrors(['error' => 'Only submitted applications can be rejected']);
            }

            $this->paymentApplicationService->rejectAndReset($application, $request->rejection_reason);

            return redirect()
                ->back()
                ->with('success', 'Payment application rejected. Subcontractor notified.');

        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function markUnderReview(Request $request, PaymentApplication $application)
    {
        try {
            $this->paymentApplicationService->markUnderReview($application);

            return redirect()
                ->back()
                ->with('success', 'Payment application marked as under review');

        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function markAsPaid(Request $request, PaymentApplication $application)
    {
        $request->validate([
            'payment_method' => 'required|in:check,wire_transfer,ach,credit_card',
            'payment_reference' => 'nullable|string|max:100',
        ]);

        try {
            $this->paymentApplicationService->markAsPaid($application, $request->payment_method, $request->payment_reference);

            return redirect()
                ->back()
                ->with('success', 'Payment application marked as paid');

        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function filterByStatus($status)
    {
        $validStatuses = ['submitted', 'under_review', 'approved', 'rejected', 'paid'];

        if (! in_array($status, $validStatuses)) {
            return redirect()->route('gc.aop.index');
        }

        $applications = PaymentApplication::where('status', $status)
            ->where('aop_type', 'subcontractor')
            ->with('project', 'subcontractor')
            ->orderByDesc('application_date')
            ->get();

        $pageTitle = ucfirst(str_replace('_', ' ', $status)).' Applications';

        return view('gc.aop.filtered', compact('applications', 'pageTitle', 'status'));
    }

    public function filterByProject($projectId)
    {
        $project = Project::findOrFail($projectId);

        $applications = PaymentApplication::where('project_id', $projectId)
            ->where('aop_type', 'subcontractor')
            ->whereIn('status', ['submitted', 'under_review', 'approved', 'paid'])
            ->with('subcontractor')
            ->orderByDesc('application_date')
            ->get();

        $pageTitle = 'Applications - '.$project->name;

        return view('gc.aop.filtered', compact('applications', 'pageTitle', 'project'));
    }

    /**
     * Project picker for billing the owner from the GC's own Schedule of
     * Values — independent of the subcontractor-approval flow. Shows
     * whether each project already has a draft in progress.
     */
    public function billOwnerIndex()
    {
        $pageTitle = 'Bill Owner';
        $description = 'Build and send a payment application to the owner from your own project Schedule of Values.';

        $projects = Project::whereHas('budgets', function ($q) {
            $q->where('amount_owner', '>', 0);
        })
            ->with('budgets')
            ->orderBy('name')
            ->get();

        $draftsByProject = PaymentApplication::where('aop_type', 'owner')
            ->where('status', 'draft')
            ->whereIn('project_id', $projects->pluck('id'))
            ->get()
            ->keyBy('project_id');

        $projects->each(function ($project) use ($draftsByProject) {
            $project->ownerDraft = $draftsByProject->get($project->id);
        });

        return view('gc.aop.bill-owner-index', compact('pageTitle', 'description', 'projects'));
    }

    public function createOwner(Project $project)
    {
        $pageTitle = 'Bill Owner — '.$project->name;

        $budgetItems = ProjectBudget::where('project_id', $project->id)
            ->where('amount_owner', '>', 0)
            ->orderBy('cost_code')
            ->get();

        if ($budgetItems->isEmpty()) {
            return redirect()->route('gc.aop.bill-owner')
                ->with('error', 'This project has no owner-side budget line items to bill against.');
        }

        // Previously-billed (submitted-or-later) owner-tier amounts per
        // budget line, so the entry form can show "completed to date" and
        // let the % field compute against the right remaining balance —
        // mirrors AnnotatesBudgetLineItems for the subcontractor flow.
        $latestOwnerItems = PaymentApplicationItem::whereIn('project_budget_id', $budgetItems->pluck('id'))
            ->whereHas('paymentApplication', function ($q) {
                $q->where('aop_type', 'owner')
                    ->whereIn('status', ['submitted', 'under_review', 'pending_owner_approval', 'approved', 'paid', 'finalized']);
            })
            ->orderByDesc('created_at')
            ->get()
            ->groupBy('project_budget_id')
            ->map(fn ($items) => $items->first());

        $budgetItems->each(function ($item) use ($latestOwnerItems) {
            $latest = $latestOwnerItems->get($item->id);
            $previousWork = (float) ($latest?->total_completed_and_stored_to_date ?? 0);

            $item->previous_completed = $previousWork;
            $item->previous_percent = $item->amount_owner > 0
                ? round(($previousWork / $item->amount_owner) * 100, 2)
                : 0;
        });

        $draft = $this->paymentApplicationService->findOwnerDraftForProject($project);

        if ($draft) {
            $draft->load('items');
            $existingValues = $draft->items->keyBy('project_budget_id');

            $budgetItems->each(function ($item) use ($existingValues) {
                $existing = $existingValues->get($item->id);
                $item->draft_this_period = $existing ? (float) $existing->this_period_work : 0;
                $item->draft_materials = $existing ? (float) $existing->materials_stored_and_used : 0;
            });
        }

        $projectSum = (float) $budgetItems->sum('amount_owner');

        return view('gc.aop.create-owner', compact('pageTitle', 'project', 'budgetItems', 'projectSum', 'draft'));
    }

    public function saveOwner(Request $request, Project $project)
    {
        $validated = $request->validate([
            'action' => 'required|in:draft,send',
            'period_start' => 'nullable|date',
            'period_end' => 'nullable|date|after_or_equal:period_start',
            'contract_date' => 'nullable|date',
            'items' => 'required|array',
            'items.*.this_period' => 'nullable|numeric|min:0',
            'items.*.materials' => 'nullable|numeric|min:0',
        ]);

        $periodStart = $request->filled('period_start') ? Carbon::parse($request->period_start) : null;
        $periodEnd = $request->filled('period_end') ? Carbon::parse($request->period_end) : null;

        if ($request->filled('contract_date')) {
            $project->update(['owner_contract_date' => $validated['contract_date']]);
        }

        try {
            $existingDraft = $this->paymentApplicationService->findOwnerDraftForProject($project);

            $paymentApp = $this->paymentApplicationService->saveOwnerDraft(
                $project,
                $validated['items'],
                $periodStart,
                $periodEnd,
                $existingDraft
            );

            if ($validated['action'] === 'send') {
                // Lock the line items and generate the unsigned PDF, but do
                // NOT send it to the owner yet — the GC must download,
                // certify/sign, and upload it back first, exactly like the
                // subcontractor flow. See uploadSignedOwner() below.
                $this->paymentApplicationService->generateForSignature($paymentApp);

                try {
                    $pdfPath = $this->pdfService->generate($paymentApp);
                    $paymentApp->update(['pdf_path' => $pdfPath]);
                } catch (\Exception $pdfException) {
                    Log::error('Owner AOP PDF generation failed for PayApp #'.$paymentApp->id.': '.$pdfException->getMessage());
                }

                return redirect()
                    ->route('gc.aop.show', $paymentApp)
                    ->with('success', 'PDF generated. Download, certify, and upload the signed copy below to send it to the owner.');
            }

            return redirect()
                ->route('gc.aop.show', $paymentApp)
                ->with('success', 'Saved as draft — AOP #'.$paymentApp->application_number.' is kept with you until you send it to the owner.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->withErrors(['error' => $e->getMessage()])
                ->withInput();
        }
    }

    public function uploadSignedOwner(Request $request, PaymentApplication $application)
    {
        if (! $application->isOwnerAop()) {
            abort(403, 'Unauthorized access to payment application.');
        }

        if (! $application->isPendingSignature()) {
            return redirect()->back()->withErrors(['error' => 'This application is not awaiting a signed copy.']);
        }

        $validated = $request->validate([
            'signed_pdf' => 'required|file|mimes:pdf|max:10240',
            'supporting_document' => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx|max:10240',
            'certification_notes' => 'nullable|string|max:1000',
        ]);

        try {
            $signedPath = $request->file('signed_pdf')->store('payment-applications-signed');

            $this->paymentApplicationService->attachSupportingDocument($application, $request->file('supporting_document'));
            $this->paymentApplicationService->submitOwnerSignedCopy($application, $signedPath, $validated['certification_notes'] ?? '');

            return redirect()
                ->route('gc.aop.show', $application)
                ->with('success', 'Signed payment application uploaded and sent to the owner for approval!');

        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Failed to upload signed application: '.$e->getMessage()]);
        }
    }

    public function getSummary()
    {
        $submitted = PaymentApplication::where('status', 'submitted')->where('aop_type', 'subcontractor')->count();
        $underReview = PaymentApplication::where('status', 'under_review')->where('aop_type', 'subcontractor')->count();
        $approved = PaymentApplication::where('status', 'approved')->where('aop_type', 'subcontractor')->count();
        $paid = PaymentApplication::where('status', 'paid')->where('aop_type', 'subcontractor')->count();

        $pendingAmount = PaymentApplication::where('status', 'submitted')->where('aop_type', 'subcontractor')->sum('current_payment_due');
        $approvedAmount = PaymentApplication::where('status', 'approved')->where('aop_type', 'subcontractor')->sum('current_payment_due');

        return response()->json([
            'submitted' => $submitted,
            'under_review' => $underReview,
            'approved' => $approved,
            'paid' => $paid,
            'pending_amount' => $pendingAmount,
            'approved_amount' => $approvedAmount,
        ]);
    }
}
