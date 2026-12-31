<?php

namespace App\Http\Controllers\Subcontractor;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Subcontractor\Concerns\AnnotatesBudgetLineItems;
use App\Models\PaymentApplication;
use App\Models\Project;
use App\Models\ProjectBudget;
use App\Services\G702PdfService;
use App\Services\PaymentApplicationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ApplicationPaymentController extends Controller
{
    use AnnotatesBudgetLineItems;

    protected PaymentApplicationService $service;

    protected G702PdfService $pdfService;

    public function __construct(PaymentApplicationService $service, G702PdfService $pdfService)
    {
        $this->service = $service;
        $this->pdfService = $pdfService;
    }

    public function index(Request $request)
    {
        $pageTitle = 'Application Of Payment';
        $description = 'Select a project to create or continue a payment application.';
        $vendorId = Auth::id();

        $projects = Project::assignedToVendor($vendorId)
            ->select('id', 'name', 'project_unique_id', 'retainage_rate', 'status', 'address', 'cover_image')
            ->with(['budgets' => function ($q) use ($vendorId) {
                $q->where('vendor_id', $vendorId)->where('amount_sub_contractor', '>', 0);
            }, 'budgets.subItems'])
            ->orderBy('name')
            ->get();

        $budgetIds = $projects->flatMap->budgets->pluck('id');

        [$latestByBudget, $latestBySubItem] = $this->latestItemsFor($budgetIds, $vendorId);

        $appsByProject = PaymentApplication::where('subcontractor_id', $vendorId)
            ->where('aop_type', 'subcontractor')
            ->whereIn('project_id', $projects->pluck('id'))
            ->orderByDesc('created_at')
            ->get()
            ->groupBy('project_id');

        $projects->each(function ($project) use ($latestByBudget, $latestBySubItem, $appsByProject) {
            $project->budgets->each(fn ($budget) => $this->annotateBudgetItem($budget, $latestByBudget, $latestBySubItem));

            $project->contract_sum = (float) $project->budgets->sum('adjusted_scheduled_value');
            $project->line_item_count = $project->budgets->count();
            $completed = (float) $project->budgets->sum('previous_completed');
            $project->percent_complete = $project->contract_sum > 0
                ? round(($completed / $project->contract_sum) * 100, 1)
                : 0;
            $project->applications = $appsByProject->get($project->id, collect());
            $project->latest_application = $project->applications->first();
        });

        $totalContractSum = (float) $projects->sum('contract_sum');
        $totalLineItems = $projects->sum('line_item_count');
        $totalProjects = $projects->count();
        $overallPercentComplete = $totalContractSum > 0
            ? round(($projects->sum(fn ($p) => ($p->percent_complete / 100) * $p->contract_sum) / $totalContractSum) * 100, 1)
            : 0;

        $isCompliant = Auth::user()->isComplianceComplete();
        $compliancePercent = Auth::user()->compliancePercent();

        return view('subcontractor.aop.index', compact(
            'pageTitle',
            'description',
            'projects',
            'totalContractSum',
            'totalProjects',
            'totalLineItems',
            'overallPercentComplete',
            'isCompliant',
            'compliancePercent'
        ));
    }

    public function createForProject(Project $project)
    {
        if (! Auth::user()->isComplianceComplete()) {
            return redirect()->route('sub-contractor.aop.index')
                ->with('error', 'Complete your compliance documents before creating a payment application. All documents must be approved by the GC first.');
        }

        return $this->lineItemForm($project);
    }

    /** The schedule of values form, blank or filled in with an application being changed. */
    private function lineItemForm(Project $project, ?PaymentApplication $application = null)
    {
        $vendorId = Auth::id();

        $budgetItems = ProjectBudget::where('project_id', $project->id)
            ->where('vendor_id', $vendorId)
            ->where('amount_sub_contractor', '>', 0)
            ->with('subItems')
            ->orderBy('cost_code')
            ->get();

        if ($budgetItems->isEmpty()) {
            abort(404, 'No payment application items available for this project.');
        }

        [$latestByBudget, $latestBySubItem] = $this->latestItemsFor($budgetItems->pluck('id'), $vendorId, $application?->id);

        $budgetItems->each(fn ($budget) => $this->annotateBudgetItem($budget, $latestByBudget, $latestBySubItem));

        if ($application) {
            $lines = $application->items()->get();
            foreach ($budgetItems as $budget) {
                $budget->entered = $lines->first(fn ($l) => $l->project_budget_id === $budget->id && ! $l->project_budget_sub_item_id);
                foreach ($budget->subItems as $subItem) {
                    $subItem->entered = $lines->firstWhere('project_budget_sub_item_id', $subItem->id);
                }
            }
        }

        $retainageRate = (float) ($project->retainage_rate ?? 10);
        $projectSum = (float) $budgetItems->sum('adjusted_scheduled_value');
        $projectRetain = $projectSum * ($retainageRate / 100);
        $projectNet = $projectSum - $projectRetain;

        $pageTitle = $application ? 'Edit AOP #'.$application->application_number : 'Application Of Payment';

        return view('subcontractor.aop.create', compact(
            'application',
            'project',
            'budgetItems',
            'retainageRate',
            'projectSum',
            'projectRetain',
            'projectNet',
            'pageTitle'
        ));
    }

    private function validateLineItems(Request $request): array
    {
        $validated = $request->validate([
            'period_start' => 'nullable|date',
            'period_end' => 'nullable|date|after_or_equal:period_start',
            'items' => 'required|array',
            'items.*.this_period' => 'nullable|numeric|min:0',
            'items.*.materials' => 'nullable|numeric|min:0',
            'items.*.sub_items' => 'nullable|array',
            'items.*.sub_items.*.this_period' => 'nullable|numeric|min:0',
            'items.*.sub_items.*.materials' => 'nullable|numeric|min:0',
        ]);

        // A submission with every value left at zero must never reach the
        // database — it would reserve an application number (or wipe the
        // values of a reopened one) with nothing real in it.
        $lines = collect($validated['items'])->flatMap(fn ($item) => [$item, ...array_values($item['sub_items'] ?? [])]);
        if (! $lines->contains(fn ($l) => (float) ($l['this_period'] ?? 0) > 0 || (float) ($l['materials'] ?? 0) > 0)) {
            throw ValidationException::withMessages(['error' => 'Enter work or materials for at least one line item before submitting.']);
        }

        return $validated;
    }

    /** Write the submitted amounts onto the application's lines. */
    private function applyLineItems(PaymentApplication $paymentApp, $budgetItems, array $validated): void
    {
        foreach ($budgetItems as $budget) {
            $input = $validated['items'][$budget->id] ?? [];

            if (! empty($input['sub_items']) && $budget->subItems->isNotEmpty()) {
                foreach ($input['sub_items'] as $subItemId => $data) {
                    $line = $paymentApp->items()->where('project_budget_sub_item_id', $subItemId)->first();
                    if ($line) {
                        $this->service->updateLineItem($line, (float) ($data['this_period'] ?? 0), (float) ($data['materials'] ?? 0));
                    }
                }

                continue;
            }

            $line = $paymentApp->items()
                ->where('project_budget_id', $budget->id)
                ->whereNull('project_budget_sub_item_id')
                ->first();
            if ($line) {
                $this->service->updateLineItem($line, (float) ($input['this_period'] ?? 0), (float) ($input['materials'] ?? 0));
            }
        }
    }

    private function generatePdf(PaymentApplication $paymentApp): void
    {
        try {
            $paymentApp->update(['pdf_path' => $this->pdfService->generate($paymentApp)]);
        } catch (\Exception $e) {
            Log::error('PDF generation failed for PayApp #'.$paymentApp->id.': '.$e->getMessage());
        }
    }

    /** Only the subcontractor's own rejected (or unfinished) application can be changed. */
    private function authorizeChanges(PaymentApplication $application): void
    {
        if ($application->subcontractor_id !== Auth::id() || ! $application->isSubcontractorAop()) {
            abort(403, 'Unauthorized access to payment application.');
        }
    }

    public function edit(PaymentApplication $application)
    {
        $this->authorizeChanges($application);

        if (! $application->canEdit()) {
            return redirect()->route('sub-contractor.aop.preview', $application)
                ->with('error', 'This application can no longer be changed.');
        }

        return $this->lineItemForm($application->project, $application);
    }

    public function resubmit(Request $request, PaymentApplication $application)
    {
        $this->authorizeChanges($application);

        if (! Auth::user()->isComplianceComplete()) {
            return redirect()->route('sub-contractor.aop.index')
                ->with('error', 'Complete your compliance documents before submitting a payment application. All documents must be approved by the GC first.');
        }

        $validated = $this->validateLineItems($request);

        try {
            DB::transaction(function () use ($application, $validated) {
                $this->service->reopenForChanges(
                    $application,
                    isset($validated['period_start']) ? Carbon::parse($validated['period_start']) : null,
                    isset($validated['period_end']) ? Carbon::parse($validated['period_end']) : null,
                );

                $budgetItems = ProjectBudget::where('project_id', $application->project_id)
                    ->where('vendor_id', Auth::id())
                    ->whereIn('id', array_keys($validated['items']))
                    ->with('subItems')
                    ->get();

                $this->applyLineItems($application, $budgetItems, $validated);
                $this->service->generateForSignature($application->refresh());
            });

            $this->generatePdf($application->refresh());

            return redirect()->route('sub-contractor.aop.preview', $application)
                ->with('success', 'Changes saved. Download the new PDF, sign it, and upload it below to resubmit.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->withErrors(['error' => 'Failed to save changes: '.$e->getMessage()])
                ->withInput();
        }
    }

    public function submit(Request $request)
    {
        if (! Auth::user()->isComplianceComplete()) {
            return redirect()->route('sub-contractor.aop.index')
                ->with('error', 'Complete your compliance documents before submitting a payment application. All documents must be approved by the GC first.');
        }

        $validated = $this->validateLineItems($request);

        $periodStart = $request->filled('period_start') ? Carbon::parse($request->period_start) : null;
        $periodEnd = $request->filled('period_end') ? Carbon::parse($request->period_end) : null;

        try {
            $budgetItems = ProjectBudget::whereIn('id', array_keys($validated['items']))
                ->where('vendor_id', Auth::id())
                ->with(['project', 'subItems'])
                ->get();

            if ($budgetItems->isEmpty()) {
                return redirect()->back()->withErrors(['error' => 'No valid budget items found for submission.']);
            }

            $byProject = $budgetItems->groupBy('project_id');
            $createdApplications = [];

            foreach ($byProject as $projectId => $items) {
                $project = $items->first()->project;

                // Everything from draft-creation through locking the line
                // items for signature happens atomically — if anything in
                // here throws, the draft and its reserved application
                // number are rolled back instead of being left orphaned.
                $paymentApp = DB::transaction(function () use ($project, $items, $validated, $periodStart, $periodEnd) {
                    $paymentApp = $this->service->createSubcontractorDraft($project, Auth::user(), $periodEnd, $periodStart);

                    $this->applyLineItems($paymentApp, $items, $validated);

                    // Lock the line items and generate the unsigned PDF, but do NOT
                    // send it to the GC yet — the subcontractor must download, sign,
                    // and upload it back first. See preview()/uploadSigned() below.
                    $this->service->generateForSignature($paymentApp);

                    return $paymentApp;
                });

                $this->generatePdf($paymentApp);

                $createdApplications[] = $paymentApp;
            }

            if (count($createdApplications) === 1) {
                return redirect()
                    ->route('sub-contractor.aop.preview', $createdApplications[0])
                    ->with('success', 'Payment application PDF generated. Review, sign, and upload it below to send it for GC review.');
            }

            return redirect()
                ->route('sub-contractor.aop.index')
                ->with('success', 'Payment application PDFs generated. Open each one to sign and upload before it is sent for review.');

        } catch (\Exception $e) {
            return redirect()->back()
                ->withErrors(['error' => 'Failed to submit pay application: '.$e->getMessage()])
                ->withInput();
        }
    }

    public function preview(PaymentApplication $application)
    {
        if ($application->subcontractor_id !== Auth::id() || ! $application->isSubcontractorAop()) {
            abort(403, 'Unauthorized access to payment application.');
        }

        $application->load(['project', 'audits.user']);

        $pdfReady = $this->resolvePdfDisk($application->activePdfPath()) !== null;

        // Self-heal: if the PDF failed to generate (or was never saved) at
        // submit time, retry now instead of showing a broken preview.
        if (! $pdfReady) {
            try {
                $pdfPath = $this->pdfService->generate($application);
                $application->update(['pdf_path' => $pdfPath]);
                $pdfReady = true;
            } catch (\Exception $e) {
                Log::error('PDF regeneration failed for PayApp #'.$application->id.': '.$e->getMessage());
            }
        }

        return view('subcontractor.aop.preview', [
            'application' => $application,
            'pdfReady' => $pdfReady,
            'pageTitle' => 'Review & Sign — AOP #'.$application->application_number,
        ]);
    }

    public function uploadSigned(Request $request, PaymentApplication $application)
    {
        if ($application->subcontractor_id !== Auth::id() || ! $application->isSubcontractorAop()) {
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

            $this->service->attachSupportingDocument($application, $request->file('supporting_document'));
            $this->service->submitSignedCopy($application, $signedPath, $validated['certification_notes'] ?? '');

            return redirect()
                ->route('sub-contractor.aop.index')
                ->with('success', 'Signed payment application uploaded and submitted for GC review!');

        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Failed to upload signed application: '.$e->getMessage()]);
        }
    }

    public function show(PaymentApplication $application)
    {
        if ($application->subcontractor_id !== Auth::id() || ! $application->isSubcontractorAop()) {
            abort(403, 'Unauthorized access to payment application.');
        }

        $application->load([
            'items.projectBudget',
            'changeOrders',
            'project',
        ]);

        return view('subcontractor.aop.show', [
            'application' => $application,
            'pageTitle' => 'Payment Application #'.$application->application_number,
        ]);
    }

    public function viewPdf(PaymentApplication $application)
    {
        if ($application->subcontractor_id !== Auth::id() || ! $application->isSubcontractorAop()) {
            abort(403, 'Unauthorized access.');
        }

        $path = $application->activePdfPath();
        $disk = $this->resolvePdfDisk($path);

        // NOTE: this route is embedded in an <iframe> on the preview page —
        // never redirect() here. A redirect gets followed inside the frame
        // and reloads the entire dashboard page inside the PDF box.
        if (! $path || ! $disk) {
            abort(404, 'PDF document not found or pending generation.');
        }

        return Storage::disk($disk)->response($path);
    }

    public function downloadPdf(PaymentApplication $application)
    {
        if ($application->subcontractor_id !== Auth::id() || ! $application->isSubcontractorAop()) {
            abort(403, 'Unauthorized access.');
        }

        $path = $application->activePdfPath();
        $disk = $this->resolvePdfDisk($path);

        if (! $path || ! $disk) {
            abort(404, 'PDF document not found or pending generation.');
        }

        return Storage::disk($disk)->download(
            $path,
            'AOP-'.$application->application_number.'-'.now()->format('Y-m-d').'.pdf'
        );
    }

    /**
     * Payment application PDFs are written via the default disk. Check the
     * 'private' and 'local' disks (which usually share the same physical
     * root) plus 'public' as a fallback in case FILESYSTEM_DISK differs
     * between environments.
     */
    private function resolvePdfDisk(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        foreach (['private', 'local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return $disk;
            }
        }

        return null;
    }
}