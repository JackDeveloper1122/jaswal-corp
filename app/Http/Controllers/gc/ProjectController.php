<?php

namespace App\Http\Controllers\gc;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Subcontractor\Concerns\AnnotatesBudgetLineItems;
use App\Models\ChangeOrder;
use App\Models\ChangeOrderItem;
use App\Models\ChangeOrderLog;
use App\Models\ChangeOrderMessage;
use App\Models\ChangeOrderMessageAttachment;
use App\Models\DrawingDocument;
use App\Models\PaymentApplication;
use App\Models\PaymentApplicationAudit;
use App\Models\PaymentApplicationChangeOrder;
use App\Models\PaymentApplicationItem;
use App\Models\PaymentApplicationMessage;
use App\Models\PaymentApplicationMessageAttachment;
use App\Models\Project;
use App\Models\ProjectBudget;
use App\Models\ProjectBudgetSubItem;
use App\Models\ProjectTeam;
use App\Models\Rfi;
use App\Models\RfiAttachment;
use App\Models\RfiReply;
use App\Models\Submittal;
use App\Models\SubmittalAttachment;
use App\Models\SubmittalReply;
use App\Models\User;
use App\Services\SubcontractorInviteService;
use App\Support\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProjectController extends Controller
{
    use AnnotatesBudgetLineItems;

    public function index(Request $request)
    {
        $pageTitle = 'Projects';
        $description = 'Overview of all construction sites and development progress.';

        $query = Project::query();

        if ($request->has('search') && ! empty($request->search)) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('project_unique_id', 'like', '%'.$search.'%')
                    ->orWhere('address', 'like', '%'.$search.'%');
            });
        }

        if ($request->has('status') && ! empty($request->status)) {
            $query->where('status', $request->status);
        }

        if ($request->has('start_date') && ! empty($request->start_date)) {
            $query->whereDate('start_date', '>=', $request->start_date);
        }

        if ($request->has('end_date') && ! empty($request->end_date)) {
            $query->whereDate('start_date', '<=', $request->end_date);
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

        $perPage = (int) $request->get('per_page', 9);
        if (! in_array($perPage, [6, 9, 12, 18])) {
            $perPage = 9;
        }

        $projects = $query->with(['teams.user', 'budgets.vendor'])->paginate($perPage);

        $statusCounts = Project::select('status')
            ->selectRaw('count(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        return view('gc.projects.index', compact(
            'pageTitle',
            'description',
            'projects',
            'statusCounts'
        ));
    }

    public function create()
    {
        $pageTitle = 'Project Initialization';
        $description = 'Configure core details, billing, and initial budget for the new site.';

        $vendors = User::whereIn('type', ['sub-contractor'])
            ->orderBy('name', 'asc')
            ->get();

        return view('gc.projects.create', compact('pageTitle', 'description', 'vendors'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'owner_email' => 'nullable|email',
            'owner_contact' => 'nullable|string|max:255',
            'owner_company' => 'nullable|string|max:255',
            'project_custom_id' => 'nullable|string|max:100',
            'status' => 'nullable|string',
            'address' => 'nullable|string',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'retainage_rate' => 'nullable|numeric|min:0|max:100',
            'billing_cycle' => 'nullable|integer',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'budget_subcontractor' => 'nullable|array',
            'budget_subcontractor.*.code' => 'nullable|string|max:50',
            'budget_subcontractor.*.description' => 'nullable|string|max:255',
            'budget_subcontractor.*.vendor_id' => 'nullable|exists:users,id',
            'budget_subcontractor.*.amount' => 'nullable|numeric|min:0',
            'budget_owner' => 'nullable|array',
            'budget_owner.*.code' => 'nullable|string|max:50',
            'budget_owner.*.description' => 'nullable|string|max:255',
            'budget_owner.*.amount' => 'nullable|numeric|min:0',
        ]);

        try {
            return DB::transaction(function () use ($request) {
                $imagePath = null;
                if ($request->hasFile('cover_image')) {
                    $imagePath = $request->file('cover_image')->store('projects', 'public');
                }

                $project = Project::create([
                    'name' => $request->name,
                    'project_unique_id' => $request->project_custom_id,
                    'status' => $request->status ?? 'on_hold',
                    'address' => $request->address,
                    'start_date' => $request->start_date,
                    'end_date' => $request->end_date,
                    'cover_image' => $imagePath,
                    'retainage_rate' => $request->retainage_rate ?? 0.00,
                    'billing_cycle_day' => $request->billing_cycle,
                    'owner_visibility_mode' => $request->has('owner_visibility'),
                    'created_by' => auth()->id(),
                ]);

                // Owner is optional at creation — it can be added, edited, or
                // supplemented with additional owners later from the
                // project's Settings tab (see storeOwner/updateOwner below).
                if ($request->filled('owner_email')) {
                    $owner = $this->resolveOwnerUser($request->owner_email, $request->owner_contact);

                    $project->teams()->create([
                        'user_id' => $owner->id,
                        'role' => 'owner',
                        'company_name' => $request->owner_company,
                        'contact_person' => $request->owner_contact,
                        'email' => $request->owner_email,
                    ]);

                    $this->notifyOwnerAdded($owner, $project, $owner->wasRecentlyCreated);
                }

                $mergedBudgets = [];

                if ($request->has('budget_subcontractor') && is_array($request->budget_subcontractor)) {
                    foreach ($request->budget_subcontractor as $row) {
                        $code = trim($row['code'] ?? '');
                        $amount = ! empty($row['amount']) ? (float) $row['amount'] : 0.00;
                        $desc = $row['description'] ?? null;
                        $vendorId = ! empty($row['vendor_id']) ? $row['vendor_id'] : null;

                        if (empty($code) && $amount == 0.00 && empty($desc)) {
                            continue;
                        }

                        $key = ! empty($code) ? $code : 'N/A_SUB_'.Str::random(6);

                        $mergedBudgets[$key] = [
                            'cost_code' => ! empty($code) ? $code : 'N/A',
                            'description' => $desc,
                            'vendor_id' => $vendorId,
                            'amount_sub_contractor' => $amount,
                            'amount_owner' => 0.00,
                        ];
                    }
                }

                if ($request->has('budget_owner') && is_array($request->budget_owner)) {
                    foreach ($request->budget_owner as $row) {
                        $code = trim($row['code'] ?? '');
                        $amount = ! empty($row['amount']) ? (float) $row['amount'] : 0.00;
                        $desc = $row['description'] ?? null;

                        if (empty($code) && $amount == 0.00 && empty($desc)) {
                            continue;
                        }

                        $key = ! empty($code) ? $code : 'N/A_OWNER_'.Str::random(6);

                        if (isset($mergedBudgets[$key])) {
                            $mergedBudgets[$key]['amount_owner'] = $amount;
                            if (empty($mergedBudgets[$key]['description']) && ! empty($desc)) {
                                $mergedBudgets[$key]['description'] = $desc;
                            }
                        } else {
                            $mergedBudgets[$key] = [
                                'cost_code' => ! empty($code) ? $code : 'N/A',
                                'description' => $desc,
                                'vendor_id' => null,
                                'amount_sub_contractor' => 0.00,
                                'amount_owner' => $amount,
                            ];
                        }
                    }
                }

                $now = now();
                $insertPayload = [];

                foreach ($mergedBudgets as $budgetItem) {
                    $insertPayload[] = [
                        'project_id' => $project->id,
                        'vendor_id' => $budgetItem['vendor_id'],
                        'cost_code' => $budgetItem['cost_code'],
                        'description' => $budgetItem['description'],
                        'amount_sub_contractor' => $budgetItem['amount_sub_contractor'],
                        'amount_owner' => $budgetItem['amount_owner'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if (! empty($insertPayload)) {
                    ProjectBudget::insert($insertPayload);
                }

                $assignedVendorIds = collect($mergedBudgets)->pluck('vendor_id')->filter()->unique();

                Notifier::send(
                    User::whereIn('id', $assignedVendorIds)->get(),
                    "Assigned to Project — {$project->name}",
                    'You have been assigned budget line items on this new project.',
                    fn ($u) => route('sub-contractor.projects.show', $project),
                    'fa-building',
                    'success'
                );

                return redirect()->route('gc.projects.index')->with('success', 'Project created successfully!');
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Something went wrong: '.$e->getMessage())->withInput();
        }
    }

    /**
     * Find or create the User account behind an owner's email, used both
     * when a project is first created and when an owner is added/edited
     * later from Settings — so both paths resolve identity the same way.
     */
    private function resolveOwnerUser(string $email, ?string $contactName): User
    {
        return User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $contactName ?: 'Project Owner',
                'type' => 'owner',
                'password' => Hash::make('123456789'),
            ]
        );
    }

    /**
     * Notify an owner they've been added to a project. A brand-new account
     * (just created by resolveOwnerUser) gets the same "Welcome to Jaswal
     * Corp" message new users get elsewhere (see UserController::store),
     * since they have no other way of knowing an account now exists for
     * them. An owner who already had an account just gets a lighter
     * "you've been added to this project" notice.
     */
    private function notifyOwnerAdded(User $owner, Project $project, bool $isNewAccount): void
    {
        if ($isNewAccount) {
            Notifier::send(
                [$owner],
                'Welcome to Jaswal Corp',
                "An account has been created for you as an owner on \"{$project->name}\". Log in with your email address to get started.",
                fn ($u) => route('login'),
                'fa-user-plus',
                'success'
            );

            return;
        }

        Notifier::send(
            [$owner],
            "Added as Owner — {$project->name}",
            "You've been added as an owner on this project.",
            fn ($u) => route('owner.projects.show', $project),
            'fa-user-tie',
            'success'
        );
    }

    /**
     * Add an owner to a project. A project can have any number of owners —
     * each one is its own project_teams row with role "owner".
     */
    public function storeOwner(Request $request, Project $project)
    {
        $validated = $request->validate([
            'owner_email' => 'required|email',
            'owner_contact' => 'nullable|string|max:255',
            'owner_company' => 'nullable|string|max:255',
        ]);

        $owner = $this->resolveOwnerUser($validated['owner_email'], $validated['owner_contact'] ?? null);

        $alreadyOwner = $project->teams()
            ->where('role', 'owner')
            ->where('user_id', $owner->id)
            ->exists();

        if ($alreadyOwner) {
            return redirect()->back()->with('error', 'This person is already an owner on this project.');
        }

        $project->teams()->create([
            'user_id' => $owner->id,
            'role' => 'owner',
            'company_name' => $validated['owner_company'] ?? null,
            'contact_person' => $validated['owner_contact'] ?? null,
            'email' => $validated['owner_email'],
        ]);

        $this->notifyOwnerAdded($owner, $project, $owner->wasRecentlyCreated);

        return redirect()->back()->with('success', 'Owner added to the project.');
    }

    /**
     * Edit an existing owner assignment. Re-resolves identity by email —
     * fixing a typo keeps the same linked user, while changing the email
     * re-points this assignment at (or creates) a different user account,
     * so notifications always go to whoever the email now actually belongs to.
     */
    public function updateOwner(Request $request, ProjectTeam $team)
    {
        abort_unless($team->role === 'owner', 404);

        $validated = $request->validate([
            'owner_email' => 'required|email',
            'owner_contact' => 'nullable|string|max:255',
            'owner_company' => 'nullable|string|max:255',
        ]);

        $owner = $this->resolveOwnerUser($validated['owner_email'], $validated['owner_contact'] ?? null);

        $conflict = ProjectTeam::where('project_id', $team->project_id)
            ->where('role', 'owner')
            ->where('user_id', $owner->id)
            ->where('id', '!=', $team->id)
            ->exists();

        if ($conflict) {
            return redirect()->back()->with('error', 'This person is already an owner on this project.');
        }

        $team->update([
            'user_id' => $owner->id,
            'company_name' => $validated['owner_company'] ?? null,
            'contact_person' => $validated['owner_contact'] ?? null,
            'email' => $validated['owner_email'],
        ]);

        if ($owner->wasRecentlyCreated) {
            $this->notifyOwnerAdded($owner, $team->project, true);
        }

        return redirect()->back()->with('success', 'Owner details updated.');
    }

    /**
     * Remove an owner from a project (the underlying User account is left
     * untouched — only this project's assignment is removed).
     */
    public function destroyOwner(ProjectTeam $team)
    {
        abort_unless($team->role === 'owner', 404);

        $team->delete();

        return redirect()->back()->with('success', 'Owner removed from the project.');
    }

    /**
     * Permanently delete a project and everything tied to it (RFIs,
     * submittals, drawing documents, change orders, payment applications,
     * budgets, team assignments, and all their attachments/files).
     *
     * Children are removed explicitly, deepest-first, inside a single
     * transaction rather than relying on database-level cascades — several
     * of these tables were created directly via SQL outside of migrations,
     * so their FK behavior can't be assumed. If any step fails, the whole
     * deletion rolls back instead of leaving the project half-deleted.
     */
    public function destroy(Project $project)
    {
        $projectName = $project->name;
        $filesToDelete = [];

        DB::transaction(function () use ($project, &$filesToDelete) {
            $projectId = $project->id;

            // RFIs
            $rfiIds = Rfi::where('project_id', $projectId)->pluck('id');
            if ($rfiIds->isNotEmpty()) {
                RfiAttachment::whereIn('rfi_id', $rfiIds)->pluck('file_path')
                    ->each(function ($path) use (&$filesToDelete) {
                        $filesToDelete[] = $path;
                    });
                RfiAttachment::whereIn('rfi_id', $rfiIds)->delete();
                RfiReply::whereIn('rfi_id', $rfiIds)->delete();
                DB::table('rfi_user_routes')->whereIn('rfi_id', $rfiIds)->delete();
                Rfi::whereIn('id', $rfiIds)->delete();
            }

            // Submittals
            $submittalIds = Submittal::where('project_id', $projectId)->pluck('id');
            if ($submittalIds->isNotEmpty()) {
                SubmittalAttachment::whereIn('submittal_id', $submittalIds)->pluck('file_path')
                    ->each(function ($path) use (&$filesToDelete) {
                        $filesToDelete[] = $path;
                    });
                SubmittalAttachment::whereIn('submittal_id', $submittalIds)->delete();
                SubmittalReply::whereIn('submittal_id', $submittalIds)->delete();
                DB::table('submittal_user_routes')->whereIn('submittal_id', $submittalIds)->delete();
                Submittal::whereIn('id', $submittalIds)->delete();
            }

            // Drawing & Architectural Documents
            $drawingDocuments = DrawingDocument::where('project_id', $projectId)->get(['id', 'file_path']);
            if ($drawingDocuments->isNotEmpty()) {
                $drawingDocuments->each(function ($doc) use (&$filesToDelete) {
                    $filesToDelete[] = $doc->file_path;
                });
                $drawingDocumentIds = $drawingDocuments->pluck('id');
                DB::table('drawing_document_user_routes')->whereIn('drawing_document_id', $drawingDocumentIds)->delete();
                DrawingDocument::whereIn('id', $drawingDocumentIds)->delete();
            }

            // Change Orders
            $changeOrders = ChangeOrder::where('project_id', $projectId)->get(['id', 'attachments']);
            if ($changeOrders->isNotEmpty()) {
                $changeOrders->each(function ($co) use (&$filesToDelete) {
                    foreach ((array) $co->attachments as $attachment) {
                        if (! empty($attachment['path'])) {
                            $filesToDelete[] = $attachment['path'];
                        }
                    }
                });

                $changeOrderIds = $changeOrders->pluck('id');

                $messageIds = ChangeOrderMessage::whereIn('change_order_id', $changeOrderIds)->pluck('id');
                if ($messageIds->isNotEmpty()) {
                    ChangeOrderMessageAttachment::whereIn('change_order_message_id', $messageIds)->pluck('file_path')
                        ->each(function ($path) use (&$filesToDelete) {
                            $filesToDelete[] = $path;
                        });
                    ChangeOrderMessageAttachment::whereIn('change_order_message_id', $messageIds)->delete();
                    ChangeOrderMessage::whereIn('id', $messageIds)->delete();
                }

                ChangeOrderItem::whereIn('change_order_id', $changeOrderIds)->delete();
                ChangeOrderLog::whereIn('change_order_id', $changeOrderIds)->delete();
                DB::table('change_order_user_access')->whereIn('change_order_id', $changeOrderIds)->delete();
                PaymentApplicationChangeOrder::whereIn('change_order_id', $changeOrderIds)->delete();
                ChangeOrder::whereIn('id', $changeOrderIds)->delete();
            }

            // Payment Applications (AOPs) — include soft-deleted ones so nothing is left orphaned
            $paymentApplicationIds = PaymentApplication::withTrashed()->where('project_id', $projectId)->pluck('id');
            if ($paymentApplicationIds->isNotEmpty()) {
                $messageIds = PaymentApplicationMessage::whereIn('payment_application_id', $paymentApplicationIds)->pluck('id');
                if ($messageIds->isNotEmpty()) {
                    PaymentApplicationMessageAttachment::whereIn('payment_application_message_id', $messageIds)->pluck('file_path')
                        ->each(function ($path) use (&$filesToDelete) {
                            $filesToDelete[] = $path;
                        });
                    PaymentApplicationMessageAttachment::whereIn('payment_application_message_id', $messageIds)->delete();
                    PaymentApplicationMessage::whereIn('id', $messageIds)->delete();
                }

                PaymentApplication::withTrashed()->whereIn('id', $paymentApplicationIds)
                    ->get(['pdf_path', 'signed_pdf_path', 'contractor_signature_path'])
                    ->each(function ($pa) use (&$filesToDelete) {
                        foreach ([$pa->pdf_path, $pa->signed_pdf_path, $pa->contractor_signature_path] as $path) {
                            if ($path) {
                                $filesToDelete[] = $path;
                            }
                        }
                    });

                PaymentApplicationItem::whereIn('payment_application_id', $paymentApplicationIds)->delete();
                PaymentApplicationAudit::whereIn('payment_application_id', $paymentApplicationIds)->delete();
                PaymentApplicationChangeOrder::whereIn('payment_application_id', $paymentApplicationIds)->delete();
                PaymentApplication::withTrashed()->whereIn('id', $paymentApplicationIds)->forceDelete();
            }

            // Budget line items & their sub-item breakdowns
            $budgetIds = ProjectBudget::where('project_id', $projectId)->pluck('id');
            if ($budgetIds->isNotEmpty()) {
                ProjectBudgetSubItem::whereIn('project_budget_id', $budgetIds)->delete();
                ProjectBudget::whereIn('id', $budgetIds)->delete();
            }

            // Team assignments
            ProjectTeam::where('project_id', $projectId)->delete();

            // Project cover image
            if ($project->cover_image) {
                $filesToDelete[] = $project->cover_image;
            }

            // The project itself — forceDelete since Project uses SoftDeletes
            // and this action is meant to remove it permanently, not trash it.
            $project->forceDelete();
        });

        foreach (array_unique(array_filter($filesToDelete)) as $path) {
            Storage::disk('public')->delete($path);
        }

        return redirect()->route('gc.projects.index')
            ->with('success', "Project \"{$projectName}\" and all of its data have been permanently deleted.");
    }

    public function show(Project $project, Request $request)
    {
        $userView = $request->get('view', 'gc');
        if (! in_array($userView, ['gc', 'owner'])) {
            $userView = 'gc';
        }

        $isOwner = ($userView === 'owner');

        $pageTitle = $isOwner
            ? "{$project->name} - Owner View"
            : "{$project->name} - GC View";

        $description = $isOwner
            ? "Owner-specific details and budget for {$project->name}."
            : "General Contractor details and budget management for {$project->name}.";

        $currentTab = $request->get('tab', 'details');

        $project->load(['teams.user', 'budgets.vendor', 'budgets.subItems.approver']);

        $allBudgets = $project->budgets;
        $totalSub = (float) $allBudgets->sum('amount_sub_contractor');
        $totalOwner = (float) $allBudgets->sum('amount_owner');
        $masterTotal = $totalSub + $totalOwner;

        if ($isOwner) {
            $budgets = $allBudgets->filter(function ($item) {
                return (float) $item->amount_owner > 0;
            });
            $displayTotal = $totalOwner;
            $displayLabel = 'Owner Budget Total';
            $displaySubtitle = 'Owner view amount';
        } else {
            $budgets = $allBudgets->filter(function ($item) {
                return (float) $item->amount_sub_contractor > 0;
            });
            $displayTotal = $totalOwner > 0 ? $totalOwner : $totalSub;
            $displayLabel = 'GC Contract Total';
            $displaySubtitle = 'GC responsibility';
        }

        $billed = (float) ($project->contract_value ?? 0);
        $divisor = $displayTotal > 0 ? $displayTotal : 1;
        $remaining = max(0, $displayTotal - $billed);
        $percentage = min(100, round(($billed / $divisor) * 100, 1));

        $tabData = [
            'pageTitle' => $pageTitle,
            'description' => $description,
            'project' => $project,
            'budgets' => $budgets,
            'currentTab' => $currentTab,
            'userView' => $userView,
            'isOwner' => $isOwner,

            'projectTotalSub' => $totalSub,
            'projectTotalOwner' => $totalOwner,
            'projectMasterTotal' => $masterTotal,
            'displayTotal' => $displayTotal,
            'displayLabel' => $displayLabel,
            'displaySubtitle' => $displaySubtitle,

            'billed' => $billed,
            'remaining' => $remaining,
            'percentage' => $percentage,
        ];

        if ($currentTab === 'subcontractors') {
            $tabData['vendors'] = $project->getVendorStats();
        }
        if ($currentTab === 'budget') {
            $tabData['vendors'] = User::where('type', 'sub-contractor')
                ->orderBy('name', 'asc')
                ->get();
        }
        if ($currentTab === 'settings') {
            $tabData['projectOwners'] = $project->teams->where('role', 'owner')->values();

            $tabData['staffUsers'] = User::where('type', 'staff')
                ->orderBy('name', 'asc')
                ->get();
            $tabData['assignedStaffIds'] = $project->teams()
                ->where('role', 'staff')
                ->pluck('user_id')
                ->all();

            $tabData['architectUsers'] = User::where('type', 'architect')
                ->orderBy('name', 'asc')
                ->get();
            $tabData['assignedArchitectIds'] = $project->teams()
                ->where('role', 'architect')
                ->pluck('user_id')
                ->all();
        }

        return view('gc.projects.show', $tabData);
    }

    public function vendorDetails(Project $project, User $vendor)
    {
        $pageTitle = "{$vendor->name} - Contract Details";
        $description = "Review contract sums, billing history, and performance for {$vendor->name} on the {$project->name} project.";

        $project->load(['budgets' => function ($q) use ($vendor) {
            $q->where('vendor_id', $vendor->id)->with('subItems.approver')->orderBy('cost_code');
        }]);

        $assignments = $project->budgets;

        [$latestByBudget, $latestBySubItem] = $this->latestItemsFor($assignments->pluck('id'), $vendor->id);
        $assignments->each(fn ($budget) => $this->annotateBudgetItem($budget, $latestByBudget, $latestBySubItem));

        $vendor->total_contract_gc = $assignments->sum('amount_sub_contractor');
        $vendor->total_contract_owner = $assignments->sum('amount_owner');
        $vendor->total_contract = $vendor->total_contract_gc + $vendor->total_contract_owner;

        $totalBilled = $assignments->sum(function ($budget) {
            return $budget->subItems->isNotEmpty()
                ? $budget->subItems->sum('previous_completed')
                : $budget->previous_completed;
        });
        $billedPercent = $vendor->total_contract_gc > 0 ? round(($totalBilled / $vendor->total_contract_gc) * 100, 1) : 0;
        $remaining = max(0, $vendor->total_contract_gc - $totalBilled);
        $contractDate = $assignments->first()?->contract_date;

        return view('gc.projects.vendor_details', compact(
            'project',
            'pageTitle',
            'description',
            'vendor',
            'assignments',
            'totalBilled',
            'billedPercent',
            'remaining',
            'contractDate'
        ));
    }

    public function exportVendorStatement(Project $project, User $vendor)
    {
        $assignments = ProjectBudget::where('project_id', $project->id)
            ->where('vendor_id', $vendor->id)
            ->with('subItems')
            ->orderBy('cost_code')
            ->get();

        [$latestByBudget, $latestBySubItem] = $this->latestItemsFor($assignments->pluck('id'), $vendor->id);
        $assignments->each(fn ($budget) => $this->annotateBudgetItem($budget, $latestByBudget, $latestBySubItem));

        $filename = Str::slug($vendor->name.'-'.$project->name.'-statement').'.csv';

        return response()->streamDownload(function () use ($assignments) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Cost Code', 'Description', 'Contract Sum', 'Billed to Date', 'Remaining Balance', 'Status']);

            foreach ($assignments as $item) {
                if ($item->subItems->isNotEmpty()) {
                    fputcsv($handle, [
                        $item->cost_code,
                        $item->description,
                        number_format((float) $item->amount_sub_contractor, 2),
                        '', '', 'Split into '.$item->subItems->count().' sub-items',
                    ]);

                    foreach ($item->subItems as $sub) {
                        fputcsv($handle, [
                            '  '.($sub->cost_code ?: ''),
                            '  '.$sub->description,
                            number_format((float) $sub->amount, 2),
                            number_format((float) $sub->previous_completed, 2),
                            number_format(max(0, (float) $sub->amount - (float) $sub->previous_completed), 2),
                            ucfirst(str_replace('_', ' ', $sub->status)),
                        ]);
                    }
                } else {
                    fputcsv($handle, [
                        $item->cost_code,
                        $item->description,
                        number_format((float) $item->amount_sub_contractor, 2),
                        number_format((float) $item->previous_completed, 2),
                        number_format(max(0, (float) $item->amount_sub_contractor - (float) $item->previous_completed), 2),
                        '—',
                    ]);
                }
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /**
     * Quick-create (or reuse, by email) a vendor directly from the budget
     * line item UI, instead of requiring the GC to go to Users > Add New
     * User first. A brand-new vendor goes through the same invite-to-set-
     * password flow as one created from the Users page.
     */
    public function storeVendorQuick(Request $request, Project $project)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
        ]);

        $existing = User::where('email', $request->email)->first();

        if ($existing) {
            if ($existing->type !== 'sub-contractor') {
                return response()->json([
                    'success' => false,
                    'message' => 'A user with that email already exists as a "'.$existing->type.'" — pick a different email.',
                ], 422);
            }

            // If their invite link is missing or expired (including any
            // left stuck that way by the mass-assignment bug fixed above),
            // re-issue it rather than leaving them unable to ever log in.
            if (! $existing->invite_token || ($existing->invite_token_expires_at && $existing->invite_token_expires_at->isPast())) {
                app(SubcontractorInviteService::class)->sendInvite($existing);
            }

            return response()->json([
                'success' => true,
                'id' => $existing->id,
                'name' => $existing->name,
                'is_new' => false,
                'needs_compliance' => $existing->complianceDocuments()->count() === 0,
                'message' => 'An existing vendor with that email was found and selected.',
            ]);
        }

        $vendor = app(SubcontractorInviteService::class)->createAndInvite(
            $request->name,
            $request->email,
            [],
            auth()->id()
        );

        return response()->json([
            'success' => true,
            'id' => $vendor->id,
            'name' => $vendor->name,
            'is_new' => true,
            'needs_compliance' => true,
            'message' => 'Vendor "'.$vendor->name.'" created — an invite to set their password has been emailed to them.',
        ]);
    }

    public function updateVendorContractDate(Request $request, Project $project, User $vendor)
    {
        $request->validate([
            'contract_date' => 'nullable|date',
        ]);

        ProjectBudget::where('project_id', $project->id)
            ->where('vendor_id', $vendor->id)
            ->update(['contract_date' => $request->contract_date]);

        return redirect()->back()->with('success', 'Executed contract date updated.');
    }

    public function updateBudgetRow(Request $request, ProjectBudget $budget)
    {
        $request->validate([
            'cost_code' => 'required|string|max:50',
            'description' => 'nullable|string|max:255',
            'amount_sub_contractor' => 'nullable|numeric|min:0',
            'amount_owner' => 'nullable|numeric|min:0',
            'vendor_id' => 'nullable|exists:users,id',
        ]);

        $previousVendorId = $budget->vendor_id;

        $updateData = [
            'cost_code' => $request->cost_code,
            'description' => $request->description,
            'vendor_id' => $request->filled('vendor_id') ? $request->vendor_id : null,
        ];

        if ($request->has('amount_owner')) {
            $updateData['amount_owner'] = (float) $request->amount_owner;
        }
        if ($request->has('amount_sub_contractor')) {
            $updateData['amount_sub_contractor'] = (float) $request->amount_sub_contractor;
        }

        $budget->update($updateData);

        if ($budget->vendor_id && $budget->vendor_id != $previousVendorId) {
            Notifier::send(
                [User::find($budget->vendor_id)],
                "Assigned to Project — {$budget->project->name}",
                "Line item \"{$budget->cost_code}\" has been assigned to you.",
                fn ($u) => route('sub-contractor.projects.show', $budget->project_id),
                'fa-building',
                'success'
            );
        }

        $totalSub = $budget->project->budgets()->sum('amount_sub_contractor');
        $totalOwner = $budget->project->budgets()->sum('amount_owner');

        return response()->json([
            'success' => true,
            'message' => "Cost code \"{$budget->cost_code}\" updated successfully.",
            'amount_sub_contractor' => $budget->amount_sub_contractor,
            'amount_owner' => $budget->amount_owner,
            'total_sub' => $totalSub,
            'total_owner' => $totalOwner,
            'total_master' => $totalSub + $totalOwner,
        ]);
    }

    public function storeBudgetItem(Request $request, Project $project)
    {
        $request->validate([
            'cost_code' => 'required|string|max:50',
            'description' => 'nullable|string|max:255',
            'amount_sub_contractor' => 'nullable|numeric|min:0',
            'amount_owner' => 'nullable|numeric|min:0',
            'vendor_id' => 'nullable|exists:users,id',
        ]);

        $amountOwner = (float) $request->input('amount_owner', 0.00);
        $amountSub = (float) $request->input('amount_sub_contractor', 0.00);

        $budget = $project->budgets()->create([
            'cost_code' => $request->cost_code,
            'description' => $request->description,
            'amount_sub_contractor' => $amountSub,
            'amount_owner' => $amountOwner,
            'vendor_id' => $request->filled('vendor_id') ? $request->vendor_id : null,
        ]);

        if ($budget->vendor_id) {
            Notifier::send(
                [User::find($budget->vendor_id)],
                "Assigned to Project — {$project->name}",
                "Line item \"{$budget->cost_code}\" has been assigned to you.",
                fn ($u) => route('sub-contractor.projects.show', $project),
                'fa-building',
                'success'
            );
        }

        $totalSub = $project->budgets()->sum('amount_sub_contractor');
        $totalOwner = $project->budgets()->sum('amount_owner');

        return response()->json([
            'success' => true,
            'message' => "Cost code \"{$budget->cost_code}\" added successfully.",
            'budget_id' => $budget->id,
            'total_sub' => $totalSub,
            'total_owner' => $totalOwner,
            'total_master' => $totalSub + $totalOwner,
        ]);
    }

    public function destroyBudgetItem(ProjectBudget $budget)
    {
        $project = $budget->project;
        $costCode = $budget->cost_code;
        $budget->delete();

        $totalSub = $project->budgets()->sum('amount_sub_contractor');
        $totalOwner = $project->budgets()->sum('amount_owner');

        return response()->json([
            'success' => true,
            'message' => "Cost code \"{$costCode}\" deleted successfully.",
            'total_sub' => $totalSub,
            'total_owner' => $totalOwner,
            'total_master' => $totalSub + $totalOwner,
        ]);
    }

    public function approveBudgetSubItem(ProjectBudgetSubItem $subItem)
    {
        if ($subItem->isApproved()) {
            return response()->json([
                'success' => false,
                'message' => 'This sub-item is already approved.',
            ], 422);
        }

        $subItem->update([
            'status' => 'approved',
            'approved_at' => now(),
            'approved_by' => auth()->id(),
            'rejection_reason' => null,
            'rejected_at' => null,
        ]);

        $budget = $subItem->projectBudget()->with(['subItems', 'vendor'])->first();

        Notifier::send(
            [$budget->vendor],
            'Budget Split Approved — '.$subItem->description,
            'Your line item split has been approved.',
            fn ($u) => route('sub-contractor.projects.show', $budget->project_id),
            'fa-circle-check',
            'success'
        );

        return response()->json([
            'success' => true,
            'message' => "\"{$subItem->description}\" approved.",
            'approved_by' => auth()->user()->name,
            'approved_at' => $subItem->approved_at->format('M d, Y'),
            'all_approved' => $budget->subItemsAreApproved(),
        ]);
    }

    public function rejectBudgetSubItem(Request $request, ProjectBudgetSubItem $subItem)
    {
        $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        if ($subItem->isApproved()) {
            return response()->json([
                'success' => false,
                'message' => 'This sub-item is already approved and can\'t be rejected — ask the subcontractor to submit a change instead.',
            ], 422);
        }

        $subItem->update([
            'status' => 'rejected',
            'rejection_reason' => $request->input('reason'),
            'rejected_at' => now(),
            'approved_at' => null,
            'approved_by' => null,
        ]);

        $budget = $subItem->projectBudget()->with('vendor')->first();

        Notifier::send(
            [$budget->vendor],
            'Budget Split Rejected — '.$subItem->description,
            $subItem->rejection_reason ?: 'No reason provided.',
            fn ($u) => route('sub-contractor.projects.show', $budget->project_id),
            'fa-circle-xmark',
            'danger'
        );

        return response()->json([
            'success' => true,
            'message' => "\"{$subItem->description}\" rejected.",
            'reason' => $subItem->rejection_reason,
        ]);
    }

    public function getOwnerBudgetSummary(Project $project)
    {
        $budgets = $project->budgets()
            ->select('cost_code', 'description', 'amount_owner', 'vendor_id')
            ->with('vendor:id,name')
            ->get()
            ->map(function ($budget) {
                return [
                    'cost_code' => $budget->cost_code,
                    'description' => $budget->description,
                    'vendor_name' => $budget->vendor?->name ?? 'Unassigned',
                    'amount' => $budget->amount_owner,
                ];
            });

        $totalOwner = $project->budgets()->sum('amount_owner');

        return response()->json([
            'project_name' => $project->name,
            'project_id' => $project->id,
            'budgets' => $budgets,
            'total_budget' => $totalOwner,
            'owner_visibility_mode' => $project->owner_visibility_mode,
        ]);
    }

    public function getGCBudgetBreakdown(Project $project)
    {
        $budgets = $project->budgets()
            ->select('id', 'cost_code', 'description', 'amount_sub_contractor', 'amount_owner', 'vendor_id')
            ->with('vendor:id,name')
            ->get()
            ->map(function ($budget) {
                return [
                    'id' => $budget->id,
                    'cost_code' => $budget->cost_code,
                    'description' => $budget->description,
                    'vendor_name' => $budget->vendor?->name ?? 'Unassigned',
                    'amount_sub_contractor' => $budget->amount_sub_contractor,
                    'amount_owner' => $budget->amount_owner,
                    'difference' => $budget->amount_owner - $budget->amount_sub_contractor,
                ];
            });

        $totalSub = $project->budgets()->sum('amount_sub_contractor');
        $totalOwner = $project->budgets()->sum('amount_owner');

        return response()->json([
            'project_name' => $project->name,
            'project_id' => $project->id,
            'budgets' => $budgets,
            'summary' => [
                'total_sub' => $totalSub,
                'total_owner' => $totalOwner,
                'total_master' => $totalSub + $totalOwner,
                'total_margin' => $totalOwner - $totalSub,
                'margin_percentage' => $totalSub > 0 ? round((($totalOwner - $totalSub) / $totalSub) * 100, 2) : 0,
            ],
        ]);
    }

    public function updateSettings(Request $request, Project $project)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'project_unique_id' => 'nullable|string|max:100',
            'status' => 'required|in:draft,active,on_hold,completed,archived',
            'owner_visibility_mode' => 'nullable|boolean',
            'retainage_rate' => 'required|numeric|min:0|max:100',
            'owner_retainage_rate' => 'nullable|numeric|min:0|max:100',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ]);

        $validated['owner_visibility_mode'] = $request->has('owner_visibility_mode');

        if ($request->hasFile('cover_image')) {
            $oldImage = $project->cover_image;

            $validated['cover_image'] = $request->file('cover_image')->store('projects', 'public');

            if ($oldImage) {
                Storage::disk('public')->delete($oldImage);
            }
        } else {
            unset($validated['cover_image']);
        }

        $project->update($validated);

        return redirect()->back()->with('success', 'Project settings updated successfully.');
    }

    public function updateStaff(Request $request, Project $project)
    {
        $validated = $request->validate([
            'staff_ids' => 'nullable|array',
            'staff_ids.*' => 'exists:users,id',
        ]);

        $staffIds = $validated['staff_ids'] ?? [];
        $newlyAssignedIds = [];

        $project->teams()
            ->where('role', 'staff')
            ->whereNotIn('user_id', $staffIds)
            ->delete();

        foreach ($staffIds as $userId) {
            $team = $project->teams()->firstOrCreate([
                'role' => 'staff',
                'user_id' => $userId,
            ]);

            if ($team->wasRecentlyCreated) {
                $newlyAssignedIds[] = $userId;
            }
        }

        Notifier::send(
            User::whereIn('id', $newlyAssignedIds)->get(),
            "Assigned to Project — {$project->name}",
            "You've been added to the project team as Staff.",
            fn ($u) => route('staff.dashboard'),
            'fa-user-check',
            'success'
        );

        return redirect()->back()->with('success', 'Staff assignments updated successfully.');
    }

    public function updateArchitects(Request $request, Project $project)
    {
        $validated = $request->validate([
            'architect_ids' => 'nullable|array',
            'architect_ids.*' => 'exists:users,id',
        ]);

        $architectIds = $validated['architect_ids'] ?? [];
        $newlyAssignedIds = [];

        $project->teams()
            ->where('role', 'architect')
            ->whereNotIn('user_id', $architectIds)
            ->delete();

        foreach ($architectIds as $userId) {
            $team = $project->teams()->firstOrCreate([
                'role' => 'architect',
                'user_id' => $userId,
            ]);

            if ($team->wasRecentlyCreated) {
                $newlyAssignedIds[] = $userId;
            }
        }

        Notifier::send(
            User::whereIn('id', $newlyAssignedIds)->get(),
            "Assigned to Project — {$project->name}",
            "You've been added to the project team as Architect.",
            fn ($u) => route('architect.home'),
            'fa-user-check',
            'success'
        );

        return redirect()->back()->with('success', 'Architect assignments updated successfully.');
    }
}
