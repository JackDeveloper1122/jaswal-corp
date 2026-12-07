<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\PaymentApplication;
use App\Support\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ApplicationPaymentController extends Controller
{
    public function index()
    {
        $pageTitle = 'Payment Applications';
        $description = 'Review and approve prime contract payment applications from General Contractor.';

        $applications = PaymentApplication::where('aop_type', 'owner')
            ->whereIn('status', ['pending_owner_approval', 'approved', 'rejected', 'paid'])
            ->with(['project', 'items.projectBudget'])
            ->orderByDesc('application_date')
            ->get();

        $totalPending = $applications->where('status', 'pending_owner_approval')->count();
        $totalApproved = $applications->where('status', 'approved')->count();
        $totalPaid = $applications->where('status', 'paid')->count();

        $pendingAmount = $applications->where('status', 'pending_owner_approval')->sum('current_payment_due');
        $approvedAmount = $applications->where('status', 'approved')->sum('current_payment_due');

        return view('owner.aop.index', compact(
            'pageTitle',
            'description',
            'applications',
            'totalPending',
            'totalApproved',
            'totalPaid',
            'pendingAmount',
            'approvedAmount'
        ));
    }

    public function show(PaymentApplication $application)
    {
        if ($application->aop_type !== 'owner') {
            return redirect()->route('owner.aop.index')->with('error', 'Unauthorized or invalid application type.');
        }

        $application->load([
            'project',
            'items.projectBudget',
            'changeOrders.changeOrder',
            'approvedBy',
        ]);

        $pageTitle = 'Owner AOP #'.$application->application_number;
        $description = 'Review Prime Contract Application for Project: '.($application->project->name ?? 'N/A');

        return view('owner.aop.show', compact(
            'application',
            'pageTitle',
            'description'
        ));
    }

    public function viewPdf(PaymentApplication $application)
    {
        if ($application->aop_type !== 'owner') {
            return redirect()->back()->with('error', 'Invalid application record.');
        }

        if (! $application->pdf_path) {
            return redirect()->back()->with('error', 'PDF document has not been generated yet.');
        }

        $disk = Storage::disk('private')->exists($application->pdf_path) ? 'private' : 'local';

        if (! Storage::disk($disk)->exists($application->pdf_path)) {
            return redirect()->back()->with('error', 'PDF file not found in storage.');
        }

        return Storage::disk($disk)->response(
            $application->pdf_path,
            'Owner-AOP-'.$application->application_number.'.pdf',
            ['Content-Type' => 'application/pdf']
        );
    }

    public function downloadPdf(PaymentApplication $application)
    {
        if ($application->aop_type !== 'owner') {
            return redirect()->back()->with('error', 'Invalid application record.');
        }

        if (! $application->pdf_path) {
            return redirect()->back()->with('error', 'PDF document not generated.');
        }

        $disk = Storage::disk('private')->exists($application->pdf_path) ? 'private' : 'local';

        if (! Storage::disk($disk)->exists($application->pdf_path)) {
            return redirect()->back()->with('error', 'PDF file not found.');
        }

        return Storage::disk($disk)->download(
            $application->pdf_path,
            'Owner-AOP-'.$application->application_number.'-'.now()->format('Y-m-d').'.pdf'
        );
    }

    public function approve(Request $request, PaymentApplication $application)
    {
        if ($application->aop_type !== 'owner') {
            return redirect()->back()->with('error', 'Invalid application type.');
        }

        if ($application->status !== 'pending_owner_approval') {
            return redirect()->back()->with('error', 'Only pending applications can be approved.');
        }

        try {
            $application->status = 'approved';
            $application->approved_by = auth()->id();
            $application->approved_at = now();
            // $application->owner_approval_notes = $request->owner_approval_notes;
            $application->save();

            $application->loadMissing('project.creator');
            Notifier::send(
                [$application->project?->creator],
                "Owner Approved Payment Application #{$application->application_number}",
                'The owner has approved this payment application.',
                fn ($u) => route("{$u->type}.aop.show", $application),
                'fa-circle-check',
                'success'
            );

            return redirect()
                ->back()
                ->with('success', 'Payment Application #'.$application->application_number.' approved successfully!');

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Error approving application: '.$e->getMessage());
        }
    }

    public function reject(Request $request, PaymentApplication $application)
    {
        if ($application->aop_type !== 'owner') {
            return redirect()->back()->with('error', 'Invalid application type.');
        }

        if ($application->status !== 'pending_owner_approval') {
            return redirect()->back()->with('error', 'Only pending applications can be rejected.');
        }

        $request->validate([
            'rejection_reason' => 'required|string|max:1000',
        ]);

        try {
            $application->status = 'rejected';
            $application->rejection_reason = $request->rejection_reason;
            $application->save();

            $application->loadMissing('project.creator');
            Notifier::send(
                [$application->project?->creator],
                "Owner Rejected Payment Application #{$application->application_number}",
                $request->rejection_reason,
                fn ($u) => route("{$u->type}.aop.show", $application),
                'fa-circle-xmark',
                'danger'
            );

            return redirect()
                ->back()
                ->with('success', 'Payment Application rejected. General Contractor notified.');

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Error rejecting application: '.$e->getMessage());
        }
    }
}
