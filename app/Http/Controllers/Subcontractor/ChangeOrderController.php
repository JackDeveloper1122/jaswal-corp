<?php

namespace App\Http\Controllers\Subcontractor;

use App\Http\Controllers\Controller;
use App\Models\ChangeOrder;
use App\Models\ChangeOrderItem;
use App\Models\Project;
use App\Models\ProjectBudget;
use App\Support\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class ChangeOrderController extends Controller
{
    public function index(Request $request)
    {
        $pageTitle = 'Change Orders';
        $description = 'View and manage your change orders.';
        $vendorId = auth()->id();

        $projects = Project::assignedToVendor($vendorId)->get();

        $query = ChangeOrder::where(function ($q) use ($vendorId) {
                $q->where('created_by', $vendorId)
                    ->orWhereHas('accessibleUsers', function ($query) use ($vendorId) {
                        $query->where('user_id', $vendorId);
                    });
            })
            ->with(['project', 'items'])
            ->orderBy('created_at', 'desc');

        if ($request->filled('project_id')) {
            $query->where('project_id', $request->project_id);
        }

        $changeOrders = $query->get();

        $totalOrders = $changeOrders->count();
        $pendingOrders = $changeOrders->where('status', 'pending')->count();
        $approvedOrders = $changeOrders->where('status', 'approved')->count();
        $rejectedOrders = $changeOrders->where('status', 'rejected')->count();
        $totalAmount = $changeOrders->sum('amount');

        return view('subcontractor.change_orders.index', compact(
            'pageTitle',
            'description',
            'changeOrders',
            'totalOrders',
            'pendingOrders',
            'approvedOrders',
            'rejectedOrders',
            'projects',
            'totalAmount'
        ));
    }

    public function create(Request $request)
    {
        $pageTitle = 'Request Change Order';
        $description = 'Submit a detailed construction change order request.';

        $vendorId = auth()->id();
        $projects = Project::assignedToVendor($vendorId)->get();

        $selectedProject = null;
        $originalContractAmount = 0;
        $previousApprovedAmount = 0;
        $nextCoNumber = 'CO-001';

        if ($request->has('project_id') && $request->project_id != '') {
            $selectedProject = $projects->firstWhere('id', $request->project_id);

            if ($selectedProject) {
                $budgetItem = ProjectBudget::where('project_id', $selectedProject->id)
                    ->where('vendor_id', $vendorId)
                    ->first();

                $originalContractAmount = $budgetItem->amount_sub_contractor ?? 0;

                $previousApprovedAmount = ChangeOrder::where('project_id', $selectedProject->id)
                    ->where('created_by', $vendorId)
                    ->where('status', 'approved')
                    ->sum('amount');

                $coCount = ChangeOrder::where('project_id', $selectedProject->id)->count();
                $nextCoNumber = 'CO-'.str_pad($coCount + 1, 3, '0', STR_PAD_LEFT);
            }
        }

        return view('subcontractor.change_orders.create', compact(
            'pageTitle',
            'description',
            'projects',
            'selectedProject',
            'originalContractAmount',
            'previousApprovedAmount',
            'nextCoNumber'
        ));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'project_id' => 'required|exists:projects,id',
            'co_number' => 'required|string|max:100',
            'contract_no' => 'nullable|string|max:100',
            'title' => 'required|string|max:255',
            'reason' => 'required|string|max:255',
            'description' => 'required|string',

            'overhead_pct' => 'required|numeric|min:0',
            'profit_pct' => 'required|numeric|min:0',
            'bond_pct' => 'required|numeric|min:0',
            'tax_amount' => 'required|numeric|min:0',

            'days_requested' => 'required|integer',
            'new_completion_date' => 'nullable|date',

            'attachments.*' => 'nullable|file|mimes:pdf,png,jpg,jpeg,xlsx,csv,docx|max:10240',

            'items' => 'required|array|min:1',
            'items.*.description' => 'required|string|max:1000',
            'items.*.qty' => 'required|numeric|min:0.01',
            'items.*.unit' => 'nullable|string|max:50',
            'items.*.labor_cost' => 'nullable|numeric|min:0',
            'items.*.material_cost' => 'nullable|numeric|min:0',
            'items.*.subcontract_cost' => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed. Please check your form inputs.',
                    'errors' => $validator->errors(),
                ], 422);
            }

            return redirect()->back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();

        try {
            $vendorId = auth()->id();
            $projectId = $validated['project_id'];

            $budgetItem = ProjectBudget::where('project_id', $projectId)
                ->where('vendor_id', $vendorId)
                ->first();

            $originalContractAmount = $budgetItem->amount_sub_contractor ?? 0;

            $previousApprovedAmount = ChangeOrder::where('project_id', $projectId)
                ->where('created_by', $vendorId)
                ->where('status', 'approved')
                ->sum('amount');

            $uploadedAttachments = [];
            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $path = $file->store('change_order_attachments', 'public');
                    $uploadedAttachments[] = [
                        'name' => $file->getClientOriginalName(),
                        'path' => $path,
                        'mime' => $file->getClientMimeType(),
                        'size' => $file->getSize(),
                    ];
                }
            }

            DB::transaction(function () use ($validated, $projectId, $vendorId, $originalContractAmount, $previousApprovedAmount, $uploadedAttachments) {

                $directSubtotal = 0;
                foreach ($validated['items'] as $item) {
                    $qty = floatval($item['qty'] ?? 1);
                    $labor = floatval($item['labor_cost'] ?? 0);
                    $material = floatval($item['material_cost'] ?? 0);
                    $subcontract = floatval($item['subcontract_cost'] ?? 0);

                    $directSubtotal += $qty * ($labor + $material + $subcontract);
                }

                $overheadPct = floatval($validated['overhead_pct']);
                $profitPct = floatval($validated['profit_pct']);
                $bondPct = floatval($validated['bond_pct']);
                $taxAmount = floatval($validated['tax_amount']);

                $overheadVal = $directSubtotal * ($overheadPct / 100);
                $profitVal = ($directSubtotal + $overheadVal) * ($profitPct / 100);
                $bondVal = ($directSubtotal + $overheadVal + $profitVal) * ($bondPct / 100);

                $grandTotal = $directSubtotal + $overheadVal + $profitVal + $bondVal + $taxAmount;
                $revisedContractAmount = $originalContractAmount + $previousApprovedAmount + $grandTotal;

                $changeOrder = new ChangeOrder;
                $changeOrder->project_id = $projectId;
                $changeOrder->co_number = $validated['co_number'];
                $changeOrder->contract_no = $validated['contract_no'] ?? null;
                $changeOrder->title = $validated['title'];
                $changeOrder->reason = $validated['reason'];
                $changeOrder->description = $validated['description'];

                $changeOrder->amount = $grandTotal;
                $changeOrder->direct_subtotal = $directSubtotal;
                $changeOrder->overhead_pct = $overheadPct;
                $changeOrder->overhead_amount = $overheadVal;
                $changeOrder->profit_pct = $profitPct;
                $changeOrder->profit_amount = $profitVal;
                $changeOrder->bond_pct = $bondPct;
                $changeOrder->bond_amount = $bondVal;
                $changeOrder->tax_amount = $taxAmount;

                $changeOrder->original_contract_amount = $originalContractAmount;
                $changeOrder->previous_approved_amount = $previousApprovedAmount;
                $changeOrder->revised_contract_amount = $revisedContractAmount;

                $changeOrder->days_requested = $validated['days_requested'];
                $changeOrder->new_completion_date = $validated['new_completion_date'] ?? null;

                $changeOrder->attachments = ! empty($uploadedAttachments) ? json_encode($uploadedAttachments) : null;
                $changeOrder->status = 'pending';
                $changeOrder->created_by = $vendorId;

                $changeOrder->save();

                $accessUserIds = [$vendorId];
                $project = Project::find($projectId);
                if ($project && ! empty($project->gc_user_id)) {
                    $accessUserIds[] = $project->gc_user_id;
                }

                $changeOrder->accessibleUsers()->sync(array_unique($accessUserIds));

                foreach ($validated['items'] as $index => $item) {
                    $qty = floatval($item['qty'] ?? 1);
                    $labor = floatval($item['labor_cost'] ?? 0);
                    $material = floatval($item['material_cost'] ?? 0);
                    $subcontract = floatval($item['subcontract_cost'] ?? 0);
                    $lineTotal = $qty * ($labor + $material + $subcontract);

                    ChangeOrderItem::create([
                        'change_order_id' => $changeOrder->id,
                        'item_index' => $index + 1,
                        'description' => $item['description'],
                        'qty' => $qty,
                        'unit' => $item['unit'] ?? 'LS',
                        'labor_cost' => $labor,
                        'material_cost' => $material,
                        'subcontract_cost' => $subcontract,
                        'total_line_cost' => $lineTotal,
                    ]);
                }

                Notifier::send(
                    [$project?->creator],
                    "New Change Order Request — {$changeOrder->title}",
                    'Amount: $'.number_format($grandTotal, 2),
                    fn ($u) => route('change-orders.discussion.show', $changeOrder),
                    'fa-file-circle-plus'
                );
            });

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Change order request submitted successfully.',
                ], 200);
            }

            return redirect()->route('sub-contractor.change-orders.index')
                ->with('success', 'Change order request submitted successfully.');

        } catch (\Exception $e) {
            Log::error('Change Order Submission Error: '.$e->getMessage());

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to submit change order: '.$e->getMessage(),
                ], 500);
            }

            return redirect()->back()
                ->withErrors(['error' => 'Failed to submit change order: '.$e->getMessage()])
                ->withInput();
        }
    }
}
