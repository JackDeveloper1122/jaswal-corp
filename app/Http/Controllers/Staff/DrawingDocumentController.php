<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\DrawingDocument;
use App\Models\Project;
use App\Models\User;
use App\Support\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DrawingDocumentController extends Controller
{
    public function index(Request $request)
    {
        $pageTitle = 'Drawing & Architectural Documents';
        $description = 'Upload drawings and documents, and route them to any user.';

        $query = DrawingDocument::with(['project', 'uploader', 'routedUsers'])->latest();

        if ($request->filled('project_id')) {
            $query->where('project_id', $request->project_id);
        }

        $documents = $query->paginate(12);
        $projects = Project::assignedToStaff(auth()->id())->where('status', 'active')->get();
        $users = User::where('id', '!=', auth()->id())->orderBy('name')->get();

        return view('staff.drawing-documents.index', compact('pageTitle', 'description', 'documents', 'projects', 'users'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'project_id' => 'required|exists:projects,id',
            'title' => 'required|string|max:255',
            'category' => 'required|in:architectural,structural,mep,civil',
            'version' => 'nullable|string|max:50',
            'sheet_code' => 'nullable|string|max:100',
            'document' => 'required|file|max:51200',
        ]);

        if (! Project::assignedToStaff(auth()->id())->where('id', $request->project_id)->exists()) {
            return redirect()->back()->withInput()->with('error', 'You are not assigned to this project.');
        }

        $file = $request->file('document');
        $filePath = $file->store('drawing_documents', 'public');

        DrawingDocument::create([
            'project_id' => $request->project_id,
            'uploaded_by' => auth()->id(),
            'title' => $request->title,
            'category' => $request->category,
            'version' => $request->version ?: 'v1.0',
            'sheet_code' => $request->sheet_code,
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $filePath,
            'file_size' => $file->getSize(),
            'mime_type' => $file->getClientMimeType(),
            'status' => 'pending',
        ]);

        return redirect()->back()->with('success', 'Document uploaded successfully!');
    }

    public function routeUsers(Request $request, DrawingDocument $drawingDocument)
    {
        $request->validate([
            'user_ids' => 'required|array|min:1',
            'user_ids.*' => 'exists:users,id',
        ]);

        $syncData = collect($request->user_ids)
            ->mapWithKeys(fn ($id) => [(int) $id => ['routed_by' => auth()->id()]])
            ->all();

        $drawingDocument->routedUsers()->sync($syncData);
        $drawingDocument->update(['status' => 'routed', 'routed_at' => now()]);

        Notifier::send(
            User::whereIn('id', $request->user_ids)->get(),
            'Drawing Document Routed to You',
            $drawingDocument->title,
            fn ($u) => route("{$u->type}.drawing-documents.index", ['project_id' => $drawingDocument->project_id]),
            'fa-file-pen',
            'info',
            [[
                'path' => Storage::disk('public')->path($drawingDocument->file_path),
                'name' => $drawingDocument->file_name,
                'mime' => $drawingDocument->mime_type,
            ]]
        );

        return redirect()->back()->with('success', 'Document routed successfully!');
    }

    public function downloadAttachment(DrawingDocument $drawingDocument)
    {
        if (! Storage::disk('public')->exists($drawingDocument->file_path)) {
            return redirect()->back()->with('error', 'File not found on server.');
        }

        return Storage::disk('public')->download($drawingDocument->file_path, $drawingDocument->file_name);
    }
}
