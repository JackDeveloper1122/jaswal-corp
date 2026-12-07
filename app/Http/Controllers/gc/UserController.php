<?php

namespace App\Http\Controllers\gc;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\ProjectTeam;
use App\Models\UserComplianceDocument;
use App\Services\SubcontractorInviteService;
use App\Support\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $pageTitle = 'Users';
        $description = 'Manage team members, sub-contractors, architects, and owners.';

        $query = User::query();

        if ($request->has('search') && ! empty($request->search)) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            });
        }

        if ($request->has('type') && ! empty($request->type)) {
            $query->where('type', $request->type);
        }

        $sortBy = $request->get('sort_by', 'latest');
        switch ($sortBy) {
            case 'oldest':
                $query->oldest();
                break;
            case 'name_asc':
                $query->orderBy('name', 'asc');
                break;
            case 'name_desc':
                $query->orderBy('name', 'desc');
                break;
            case 'latest':
            default:
                $query->latest();
                break;
        }

        $perPage = $request->get('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 100])) {
            $perPage = 10;
        }

        $users = $query->paginate($perPage)->withQueryString();

        $typeCounts = User::select('type')
            ->selectRaw('count(*) as count')
            ->groupBy('type')
            ->pluck('count', 'type');

        return view('gc.users.index', compact(
            'pageTitle',
            'description',
            'users',
            'typeCounts'
        ));
    }

    public function create()
    {
        $pageTitle   = 'Add New User';
        $description = 'Create a new team member account and configure their access.';

        return view('gc.users.create', compact('pageTitle', 'description'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'         => 'required|string|max:255',
            'email'        => 'required|email|unique:users,email',
            // Sub-contractors set their own password via the emailed invite
            // link — the GC never sets or sees it.
            'password'     => [Rule::requiredIf($request->type !== 'sub-contractor'), 'nullable', 'confirmed', 'min:8'],
            'type'         => ['required', Rule::in(['sub-contractor', 'architect', 'owner', 'staff'])],
            'compliance.*.name' => 'nullable|string|max:255',
            'compliance.*.type' => 'nullable|string',
        ]);

        if ($request->type === 'sub-contractor') {
            $user = app(SubcontractorInviteService::class)->createAndInvite(
                $request->name,
                $request->email,
                $request->compliance ?? [],
                Auth::id()
            );

            return redirect()->back()->with('success', 'User "'.$user->name.'" created successfully — an invite to set their password has been emailed to them.');
        }

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'type'     => $request->type,
        ]);

        Notifier::send(
            [$user],
            'Welcome to Jaswal Corp',
            'An account has been created for you. Log in with your email address to get started.',
            fn ($u) => route('login'),
            'fa-user-plus',
            'success'
        );

        return redirect()->back()->with('success', 'User "' . $user->name . '" created successfully.');
    }

    public function edit(User $user)
    {
        if ($user->type === 'gc') {
            return back()->with('error', 'GC accounts cannot be edited.');
        }

        $pageTitle   = 'Edit User';
        $description = 'Update account details and access for ' . $user->name . '.';

        $complianceDocuments = $user->complianceDocuments()->get();

        return view('gc.users.edit', compact('pageTitle', 'description', 'user', 'complianceDocuments'));
    }

    public function update(Request $request, User $user)
    {
        if ($user->type === 'gc') {
            return back()->with('error', 'GC accounts cannot be edited.');
        }

        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => 'nullable|confirmed|min:8',
            'type'     => ['required', Rule::in(['sub-contractor', 'architect', 'owner', 'staff'])],
            'compliance.*.id'   => 'nullable|exists:user_compliance_documents,id',
            'compliance.*.name' => 'nullable|string|max:255',
            'compliance.*.type' => 'nullable|string',
        ]);

        $user->name  = $request->name;
        $user->email = $request->email;
        $user->type  = $request->type;

        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        $user->save();

        if ($request->type === 'sub-contractor') {
            $keptIds = [];

            foreach ($request->input('compliance', []) as $cert) {
                if (empty($cert['name'])) {
                    continue;
                }

                if (! empty($cert['id'])) {
                    $doc = UserComplianceDocument::where('id', $cert['id'])
                        ->where('user_id', $user->id)
                        ->first();

                    if ($doc) {
                        $doc->update([
                            'name' => $cert['name'],
                            'type' => $cert['type'] ?? 'other',
                        ]);
                        $keptIds[] = $doc->id;
                        continue;
                    }
                }

                $newDoc = UserComplianceDocument::create([
                    'user_id'    => $user->id,
                    'created_by' => Auth::id(),
                    'name'       => $cert['name'],
                    'type'       => $cert['type'] ?? 'other',
                    'file_path'  => null,
                    'issue_date' => null,
                    'expiry_date'=> null,
                ]);
                $keptIds[] = $newDoc->id;
            }

            UserComplianceDocument::where('user_id', $user->id)
                ->whereNotIn('id', $keptIds)
                ->delete();
        }

        return redirect()->route('gc.users.index')->with('success', 'User "' . $user->name . '" updated successfully.');
    }

    public function toggleStatus(User $user)
    {
        if ($user->type === 'gc') {
            return back()->with('error', 'GC accounts cannot be deactivated.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        $status = $user->is_active ? 'activated' : 'deactivated';

        Notifier::send(
            [$user],
            'Your Account Has Been '.ucfirst($status),
            $user->is_active
                ? 'Your account has been reactivated. You can log in again.'
                : 'Your account has been deactivated. Contact your GC if you believe this is a mistake.',
            fn ($u) => route('login'),
            $user->is_active ? 'fa-circle-check' : 'fa-ban',
            $user->is_active ? 'success' : 'warning'
        );

        return back()->with('success', "User \"{$user->name}\" {$status} successfully.");
    }

    public function projects(User $user)
    {
        $teams = ProjectTeam::with('project')
            ->where('user_id', $user->id)
            ->get();

        return response()->json([
            'projects' => $teams->map(function ($team) {
                return [
                    'team_id' => $team->id,
                    'project_id' => $team->project->id,
                    'project_name' => $team->project->name,
                    'role' => $team->role,
                ];
            }),
        ]);
    }

    public function revokeProject(Request $request, User $user)
    {
        $request->validate([
            'team_id' => 'required|exists:project_teams,id',
        ]);

        $team = ProjectTeam::where('id', $request->team_id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $projectName = $team->project->name;
        $team->delete();

        Notifier::send(
            [$user],
            'Removed from Project',
            "You've been removed from \"{$projectName}\".",
            fn ($u) => route('login'),
            'fa-user-minus',
            'warning'
        );

        return response()->json([
            'success' => true,
            'message' => "Removed \"{$user->name}\" from \"{$projectName}\".",
        ]);
    }
}
