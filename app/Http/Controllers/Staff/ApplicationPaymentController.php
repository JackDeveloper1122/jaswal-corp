<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\PaymentApplication;
use App\Services\PaymentApplicationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ApplicationPaymentController extends Controller
{
    protected PaymentApplicationService $paymentApplicationService;

    public function __construct(PaymentApplicationService $paymentApplicationService)
    {
        $this->paymentApplicationService = $paymentApplicationService;
    }

    private function authorizeAccess(PaymentApplication $application): void
    {
        $project = $application->project;

        if (! $project || ! $project->isStaffAssigned(auth()->id())) {
            abort(403, 'Unauthorized: You are not assigned to this project.');
        }
    }

    public function index()
    {
        $pageTitle = 'Payment Applications';
        $description = 'Payment applications for projects you are assigned to manage.';

        $userId = auth()->id();

        $applications = PaymentApplication::whereIn('status', ['submitted', 'under_review', 'approved', 'paid', 'rejected'])
            ->where('aop_type', 'subcontractor')
            ->whereHas('project', function ($q) use ($userId) {
                $q->assignedToStaff($userId);
            })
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

        return view('staff.aop.index', compact(
            'pageTitle',
            'description',
            'applications',
            'groupedByProject',
            'totalSubmitted',
            'totalUnderReview',
            'totalApproved',
            'totalPaid',
            'totalRejected',
            'totalPaymentDue',
            'totalApprovedAmount'
        ));
    }

    public function viewPdf(PaymentApplication $application)
    {
        $this->authorizeAccess($application);

        $path = $application->activePdfPath();
        $disk = $this->resolvePdfDisk($path);

        if (! $path || ! $disk) {
            abort(404, 'PDF document not found or pending generation.');
        }

        return Storage::disk($disk)->response($path);
    }

    public function downloadPdf(PaymentApplication $application)
    {
        $this->authorizeAccess($application);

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

    public function approve(Request $request, PaymentApplication $application)
    {
        $this->authorizeAccess($application);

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
            Log::error('Staff AOP approval failed: '.$e->getMessage());

            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function reject(Request $request, PaymentApplication $application)
    {
        $this->authorizeAccess($application);

        $request->validate([
            'rejection_reason' => 'required|string|max:500',
        ]);

        try {
            if (! in_array($application->status, ['submitted', 'under_review'])) {
                return redirect()->back()->withErrors(['error' => 'Only submitted applications can be rejected']);
            }

            $this->paymentApplicationService->rejectAndReset($application, $request->rejection_reason);

            return redirect()->back()->with('success', 'Payment application rejected. Subcontractor notified.');

        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function markUnderReview(Request $request, PaymentApplication $application)
    {
        $this->authorizeAccess($application);

        try {
            $this->paymentApplicationService->markUnderReview($application);

            return redirect()->back()->with('success', 'Payment application marked as under review');

        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function markAsPaid(Request $request, PaymentApplication $application)
    {
        $this->authorizeAccess($application);

        $request->validate([
            'payment_method' => 'required|in:check,wire_transfer,ach,credit_card',
            'payment_reference' => 'nullable|string|max:100',
        ]);

        try {
            $this->paymentApplicationService->markAsPaid($application, $request->payment_method, $request->payment_reference);

            return redirect()->back()->with('success', 'Payment application marked as paid');

        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }
    }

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
