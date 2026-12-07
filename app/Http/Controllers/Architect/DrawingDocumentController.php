<?php

namespace App\Http\Controllers\Architect;

use App\Http\Controllers\Controller;
use App\Models\DrawingDocument;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DrawingDocumentController extends Controller
{
    public function index(Request $request)
    {
        $pageTitle = 'Drawing & Architectural Documents';
        $description = 'Upload drawings and documents. Anything not restricted to specific people is visible to your whole project team.';

        $userId = auth()->id();
        $assignedProjectIds = Project::assignedToArchitect($userId)->pluck('id');

        $query = DrawingDocument::with(['project', 'uploader', 'routedUsers'])
            ->where(function ($q) use ($userId, $assignedProjectIds) {
                $q->where('uploaded_by', $userId)
                    ->orWhereHas('routedUsers', fn ($q2) => $q2->where('users.id', $userId))
                    ->orWhere(function ($q3) use ($assignedProjectIds) {
                        $q3->whereDoesntHave('routedUsers')->whereIn('project_id', $assignedProjectIds);
                    });
            })
            ->latest();

        if ($request->filled('project_id')) {
            $query->where('project_id', $request->project_id);
        }

        $documents = $query->paginate(12);
        $projects = Project::assignedToArchitect($userId)->where('status', 'active')->get();

        return view('architect.drawing-documents.index', compact('pageTitle', 'description', 'documents', 'projects'));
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

        if (! Project::assignedToArchitect(auth()->id())->where('id', $request->project_id)->exists()) {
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

    public function downloadAttachment(DrawingDocument $drawingDocument)
    {
        $userId = auth()->id();
        $isOpenToProjectTeam = ! $drawingDocument->routedUsers()->exists()
            && Project::assignedToArchitect($userId)->where('id', $drawingDocument->project_id)->exists();

        if ($drawingDocument->uploaded_by !== $userId && ! $drawingDocument->isRoutedTo($userId) && ! $isOpenToProjectTeam) {
            abort(403, 'Unauthorized access to this document.');
        }

        if (! Storage::disk('public')->exists($drawingDocument->file_path)) {
            return redirect()->back()->with('error', 'File not found on server.');
        }

        return Storage::disk('public')->download($drawingDocument->file_path, $drawingDocument->file_name);
    }
}
