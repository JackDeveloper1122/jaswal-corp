<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectPhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProgressPhotoController extends Controller
{
    /** The projects this user may see photos for: all for the GC, assigned ones for everyone else. */
    private function visibleProjects()
    {
        $user = auth()->user();

        return match ($user->type) {
            'gc' => Project::query(),
            'staff' => Project::assignedToStaff($user->id),
            'sub-contractor' => Project::assignedToVendor($user->id),
            'owner' => Project::assignedToOwner($user->id),
            'architect' => Project::assignedToArchitect($user->id),
            default => abort(403),
        };
    }

    private function canUpload(): bool
    {
        return in_array(auth()->user()->type, ['gc', 'staff', 'sub-contractor'], true);
    }

    public function index(Request $request)
    {
        $projects = $this->visibleProjects()->orderBy('name')->get(['id', 'name']);

        $photos = ProjectPhoto::with(['project:id,name', 'uploader:id,name'])
            ->whereIn('project_id', $projects->pluck('id'))
            ->when($request->filled('project_id'), fn ($q) => $q->where('project_id', $request->project_id))
            ->orderByRaw('COALESCE(taken_on, DATE(created_at)) DESC')
            ->latest('id')
            ->paginate(24)
            ->withQueryString();

        return view('progress_photos.index', [
            'pageTitle' => 'Progress Photos',
            'description' => 'Photos of the work on each project, newest first.',
            'projects' => $projects,
            'photos' => $photos,
            'canUpload' => $this->canUpload(),
            'layout' => match (auth()->user()->type) {
                'sub-contractor' => 'subcontractor.layouts.app',
                default => auth()->user()->type.'.layouts.app',
            },
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($this->canUpload(), 403);

        $validated = $request->validate([
            'project_id' => 'required|integer',
            'photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:15360',
            'caption' => 'nullable|string|max:255',
            'taken_on' => 'nullable|date|before_or_equal:tomorrow',
        ]);

        abort_unless($this->visibleProjects()->whereKey($validated['project_id'])->exists(), 403);

        ProjectPhoto::create([
            'project_id' => $validated['project_id'],
            'uploaded_by' => auth()->id(),
            'file_path' => $request->file('photo')->store('project_photos/'.$validated['project_id']),
            'caption' => $validated['caption'] ?? null,
            'taken_on' => $validated['taken_on'] ?? now(),
        ]);

        return $request->wantsJson()
            ? response()->json(['success' => true])
            : back()->with('success', 'Photo uploaded.');
    }

    public function image(ProjectPhoto $photo)
    {
        abort_unless($this->visibleProjects()->whereKey($photo->project_id)->exists(), 403);
        abort_unless(Storage::exists($photo->file_path), 404);

        return Storage::response($photo->file_path, null, ['Cache-Control' => 'private, max-age=604800']);
    }

    public function destroy(ProjectPhoto $photo)
    {
        abort_unless(auth()->user()->type === 'gc' || $photo->uploaded_by === auth()->id(), 403);

        Storage::delete($photo->file_path);
        $photo->delete();

        return back()->with('success', 'Photo deleted.');
    }
}
