<?php

namespace App\Http\Controllers\Subcontractor;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserComplianceDocument;
use App\Support\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ComplianceController extends Controller
{
    public function compliance()
    {
        $pageTitle = 'Compliance Certificate';
        $description = 'View and manage your compliance documents.';
        $complianceDocs = UserComplianceDocument::where('user_id', Auth::id())
            ->orderByDesc('created_at')
            ->get();

        return view('subcontractor.compliance.index', compact('pageTitle', 'description', 'complianceDocs'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'nullable|string|max:100',
            'issue_date' => 'nullable|date',
            'expiry_date' => 'nullable|date|after_or_equal:issue_date',
            'file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'notes' => 'nullable|string|max:1000',
        ]);

        $data['user_id'] = Auth::id();
        $data['created_by'] = Auth::id();
        $data['status'] = 1;

        if ($request->hasFile('file')) {
            $data['file_path'] = $request->file('file')
                ->store('compliance_docs/'.Auth::id(), 'public');
        }

        UserComplianceDocument::create($data);

        Notifier::send(
            User::where('type', 'gc')->get(),
            'New Compliance Document Uploaded',
            auth()->user()->name.' uploaded "'.$data['name'].'" for review.',
            fn ($u) => route('gc.compliance.index'),
            'fa-file-shield'
        );

        return redirect()->back()->with('success', 'Document uploaded successfully.');
    }

    public function update(Request $request, UserComplianceDocument $compliance)
    {
        abort_if($compliance->user_id !== Auth::id(), 403);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'nullable|string|max:100',
            'issue_date' => 'nullable|date',
            'expiry_date' => 'nullable|date|after_or_equal:issue_date',
            'file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'notes' => 'nullable|string|max:1000',
        ]);

        if ($request->hasFile('file')) {
            // Delete old file
            if ($compliance->file_path) {
                Storage::disk('public')->delete($compliance->file_path);
            }
            $data['file_path'] = $request->file('file')
                ->store('compliance_docs/'.Auth::id(), 'public');

            // Move to "Pending Review" whenever a new file is submitted
            if (in_array($compliance->status, [0, 3])) {
                $data['status'] = 1;
            }
        }

        $compliance->update($data);

        return redirect()->back()->with('success', 'Document updated successfully.');
    }

    public function file(UserComplianceDocument $compliance)
    {
        abort_if($compliance->user_id !== Auth::id(), 403);
        abort_unless($compliance->file_path && Storage::disk('public')->exists($compliance->file_path), 404);

        return request()->boolean('download')
            ? Storage::disk('public')->download($compliance->file_path)
            : Storage::disk('public')->response($compliance->file_path);
    }

    public function destroy(UserComplianceDocument $compliance)
    {
        abort_if($compliance->user_id !== Auth::id(), 403);

        if ($compliance->file_path) {
            Storage::disk('public')->delete($compliance->file_path);
        }

        $compliance->delete();

        return redirect()->back()->with('success', 'Document deleted.');
    }
}
