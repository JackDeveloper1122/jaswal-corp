@extends(auth()->user()->type === 'staff' ? 'staff.layouts.app' : (auth()->user()->type === 'sub-contractor' ? 'subcontractor.layouts.app' : (auth()->user()->type === 'owner' ? 'owner.layouts.app' : 'gc.layouts.app')))

@section('content')

    {{-- System Alerts --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert"
            style="border-left: 4px solid #10b981 !important; border-radius: 8px;">
            <i class="fa-solid fa-circle-check me-2 text-success"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert"
            style="border-left: 4px solid #ef4444 !important; border-radius: 8px;">
            <i class="fa-solid fa-triangle-exclamation me-2 text-danger"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert"
            style="border-left: 4px solid #dc2626 !important; border-radius: 8px;">
            <ul class="mb-0 small text-danger">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @php
        $userLatestLog = $changeOrder->logs
            ? $changeOrder->logs
                ->where('user_id', auth()->id())
                ->whereIn('action', ['approved', 'rejected'])
                ->first()
            : null;
    @endphp

    <style>
        /* Document Layout Styling */
        .co-doc-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03);
            overflow: hidden;
        }

        .co-doc-header {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding: 20px 24px;
        }

        .co-status-pill {
            font-weight: 700;
            font-size: 0.8rem;
            padding: 6px 14px;
            border-radius: 20px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .co-meta-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px 16px;
        }

        .co-financial-summary {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 16px;
        }

        /* Offcanvas Discussion Thread Drawer */
        .offcanvas-discussion {
            width: 500px !important;
            border-left: 1px solid #cbd5e1;
            box-shadow: -10px 0 30px rgba(0, 0, 0, 0.08);
        }

        .discussion-feed {
            max-height: calc(100vh - 220px);
            overflow-y: auto;
            padding-right: 4px;
        }

        .discussion-bubble {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 14px 16px;
            margin-bottom: 14px;
        }

        .reply-bubble {
            background: #f8fafc;
            border-left: 3px solid #2563eb;
            border-radius: 6px;
            padding: 10px 14px;
            margin-top: 8px;
        }

        .avatar-circle {
            width: 36px;
            height: 36px;
            background: #0d1b44;
            color: #ffffff;
            font-weight: 700;
            font-size: 0.8rem;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        div#discussionOffcanvas {
            WIDTH: 75vw !important;
        }
    </style>

    <div class="chao-disbbd">
        <div class="co-doc-card mb-4">

            <!-- Header Controls -->
            <div class="co-doc-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <span class="badge bg-secondary-subtle text-secondary-emphasis font-monospace border px-2 py-1 me-2">
                        {{ $changeOrder->co_number ?? 'CO-' . $changeOrder->id }}
                    </span>
                    @if ($changeOrder->contract_no)
                        <span class="badge bg-light text-muted border font-monospace me-2">Contract #:
                            {{ $changeOrder->contract_no }}</span>
                    @endif
                    <span class="text-muted small fw-bold">Project: {{ $changeOrder->project->name ?? 'N/A' }}</span>
                    <h4 class="fw-bold text-dark mt-1 mb-0">{{ $changeOrder->title }}</h4>
                </div>

                <!-- Global Status & Per-User Action Controls -->
                <div class="d-flex align-items-center gap-2">

                    {{-- Global Master Status Stamp --}}
                    {{-- @if ($changeOrder->status === 'approved')
                    <span class="co-status-pill bg-success-subtle text-success border border-success-subtle me-2">
                        <i class="fa-solid fa-circle-check me-1"></i> Global: Approved
                    </span>
                @elseif ($changeOrder->status === 'rejected')
                    <span class="co-status-pill bg-danger-subtle text-danger border border-danger-subtle me-2">
                        <i class="fa-solid fa-circle-xmark me-1"></i> Global: Rejected
                    </span>
                @else
                    <span class="co-status-pill bg-warning-subtle text-warning border border-warning-subtle me-2">
                        <i class="fa-solid fa-clock me-1"></i> Pending Your Decision
                    </span>
                @endif --}}

                    @if ($userLatestLog)
                        @if ($userLatestLog->action === 'approved')
                            <span class="badge bg-success py-2 px-3 fw-bold rounded-pill fs-8 me-1">
                                <i class="fa-solid fa-check-double me-1"></i> You Recommended Approval
                            </span>
                        @elseif ($userLatestLog->action === 'rejected')
                            <span class="badge bg-danger py-2 px-3 fw-bold rounded-pill fs-8 me-1">
                                <i class="fa-solid fa-xmark me-1"></i> You Recommended Rejection
                            </span>
                        @endif
                    @else
                        {{-- User has not logged a decision yet; display voting options --}}
                        @can('change-order.approve')
                            <form action="{{ route('change-orders.discussion.approve', $changeOrder->id) }}" method="POST"
                                class="d-inline"
                                onsubmit="return confirm('Log your approval recommendation for this Change Order?')">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-success fw-bold px-3 py-2">
                                    <i class="fa-solid fa-check me-1"></i> Approve
                                </button>
                            </form>
                        @endcan

                        @can('change-order.reject')
                            <button type="button" class="btn btn-sm btn-outline-danger fw-bold px-3 py-2"
                                data-bs-toggle="modal" data-bs-target="#rejectModal">
                                <i class="fa-solid fa-xmark me-1"></i> Reject
                            </button>
                        @endcan
                    @endif

                    <!-- Offcanvas Discussion Drawer Trigger Button -->
                    <button class="btn btn-primary fw-bold px-3 py-2 ms-2" type="button" data-bs-toggle="offcanvas"
                        data-bs-target="#discussionOffcanvas">
                        <i class="fa-solid fa-comments me-1"></i> Activity & Stream
                        <span class="badge bg-white text-primary rounded-circle ms-1">{{ count($messages) }}</span>
                    </button>
                </div>
            </div>

            <div class="card-body p-4">

                <!-- Overview KPI Metadata Cards -->
                <div class="row g-3 mb-4">
                    <div class="col-sm-6 col-md-3">
                        <div class="co-meta-box">
                            <span class="text-muted small d-block">Requested Reason</span>
                            <span class="fw-bold text-dark fs-7 d-block text-truncate"
                                title="{{ $changeOrder->reason }}">{{ $changeOrder->reason }}</span>
                        </div>
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <div class="co-meta-box">
                            <span class="text-muted small d-block">Submitted By</span>
                            <span
                                class="fw-bold text-dark fs-7 d-block">{{ $changeOrder->creator->name ?? 'GC Admin' }}</span>
                        </div>
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <div class="co-meta-box">
                            <span class="text-muted small d-block">Schedule Impact</span>
                            <span class="fw-bold text-dark fs-7 d-block">{{ $changeOrder->days_requested ?? 0 }} Days
                                Requested</span>
                        </div>
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <div class="co-meta-box">
                            <span class="text-muted small d-block">New Completion Target</span>
                            <span class="fw-bold text-dark fs-7 d-block">
                                {{ $changeOrder->new_completion_date ? \Carbon\Carbon::parse($changeOrder->new_completion_date)->format('M d, Y') : 'N/A' }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Scope Rationale Narrative -->
                <div class="mb-4">
                    <h6 class="fw-bold text-dark border-bottom pb-2">
                        <i class="fa-solid fa-file-text me-2 text-primary"></i>Description & Scope Rationale
                    </h6>
                    <p class="text-secondary small leading-relaxed mb-0" style="white-space: pre-line;">
                        {{ $changeOrder->description }}</p>
                </div>

                <!-- Itemized Construction Costs Table -->
                @if ($changeOrder->items && $changeOrder->items->count() > 0)
                    <div class="mb-4">
                        <h6 class="fw-bold text-dark border-bottom pb-2">
                            <i class="fa-solid fa-list-check me-2 text-primary"></i>Itemized Construction Line Items
                        </h6>
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle mb-0" style="font-size: 0.85rem;">
                                <thead class="table-light">
                                    <tr class="text-uppercase text-muted fw-bold">
                                        <th style="width: 40px;">#</th>
                                        <th>Description</th>
                                        <th class="text-center" style="width: 80px;">Qty</th>
                                        <th class="text-center" style="width: 70px;">Unit</th>
                                        <th class="text-end" style="width: 110px;">Labor</th>
                                        <th class="text-end" style="width: 110px;">Material</th>
                                        <th class="text-end" style="width: 110px;">Subcontract</th>
                                        <th class="text-end" style="width: 130px;">Line Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($changeOrder->items as $index => $item)
                                        <tr>
                                            <td class="text-muted text-center">{{ $index + 1 }}</td>
                                            <td class="fw-semibold text-dark">{{ $item->description }}</td>
                                            <td class="text-center font-monospace">{{ number_format($item->qty, 2) }}</td>
                                            <td class="text-center text-muted font-monospace">{{ $item->unit ?? 'LS' }}
                                            </td>
                                            <td class="text-end font-monospace">${{ number_format($item->labor_cost, 2) }}
                                            </td>
                                            <td class="text-end font-monospace">
                                                ${{ number_format($item->material_cost, 2) }}</td>
                                            <td class="text-end font-monospace">
                                                ${{ number_format($item->subcontract_cost, 2) }}</td>
                                            <td class="text-end font-monospace fw-bold text-dark">
                                                ${{ number_format($item->total_line_cost, 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr class="table-light fw-bold">
                                        <td colspan="7" class="text-end text-uppercase fs-8">Direct Construction
                                            Subtotal:</td>
                                        <td class="text-end font-monospace text-dark">
                                            ${{ number_format($changeOrder->direct_subtotal, 2) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                @endif

                <!-- Markups & Contract Progression Grid -->
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <div class="co-financial-summary h-100">
                            <h6 class="fw-bold text-dark border-bottom pb-2 fs-7 mb-3">Markups & Financial Additions</h6>
                            <div class="d-flex justify-content-between align-items-center mb-2 fs-8">
                                <span class="text-muted">Overhead ({{ $changeOrder->overhead_pct }}%):</span>
                                <span
                                    class="font-monospace fw-semibold">${{ number_format($changeOrder->overhead_amount, 2) }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2 fs-8">
                                <span class="text-muted">Profit ({{ $changeOrder->profit_pct }}%):</span>
                                <span
                                    class="font-monospace fw-semibold">${{ number_format($changeOrder->profit_amount, 2) }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2 fs-8">
                                <span class="text-muted">Bond ({{ $changeOrder->bond_pct }}%):</span>
                                <span
                                    class="font-monospace fw-semibold">${{ number_format($changeOrder->bond_amount, 2) }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2 fs-8">
                                <span class="text-muted">Tax Amount:</span>
                                <span
                                    class="font-monospace fw-semibold">${{ number_format($changeOrder->tax_amount, 2) }}</span>
                            </div>
                            <div
                                class="d-flex justify-content-between align-items-center pt-2 border-top fw-bold text-primary">
                                <span>Grand Proposed Total:</span>
                                <span class="font-monospace fs-6">${{ number_format($changeOrder->amount, 2) }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="co-financial-summary h-100 bg-light-subtle">
                            <h6 class="fw-bold text-dark border-bottom pb-2 fs-7 mb-3">Contract Summary Progression</h6>
                            <div class="d-flex justify-content-between align-items-center mb-2 fs-8">
                                <span class="text-muted">Original Contract:</span>
                                <span
                                    class="font-monospace fw-semibold">${{ number_format($changeOrder->original_contract_amount, 2) }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2 fs-8">
                                <span class="text-muted">Previous Approved Change Orders:</span>
                                <span
                                    class="font-monospace fw-semibold">${{ number_format($changeOrder->previous_approved_amount, 2) }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2 fs-8">
                                <span class="text-muted">This Change Order Proposal:</span>
                                <span
                                    class="font-monospace fw-semibold text-primary">+${{ number_format($changeOrder->amount, 2) }}</span>
                            </div>
                            <div
                                class="d-flex justify-content-between align-items-center pt-2 border-top fw-bold text-dark">
                                <span>Revised Contract Value:</span>
                                <span
                                    class="font-monospace fs-6">${{ number_format($changeOrder->revised_contract_amount, 2) }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Proposal Attachments -->
                @php
                    $attachmentsList = [];
                    if (!empty($changeOrder->attachments)) {
                        $attachmentsList = is_string($changeOrder->attachments)
                            ? json_decode($changeOrder->attachments, true)
                            : $changeOrder->attachments;
                    }
                @endphp
                @if (!empty($attachmentsList) && count($attachmentsList) > 0)
                    <div class="mb-4">
                        <h6 class="fw-bold text-dark border-bottom pb-2">
                            <i class="fa-solid fa-paperclip me-2 text-primary"></i>Proposal Attachments
                        </h6>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($attachmentsList as $att)
                                <a href="{{ asset('storage/' . ($att['path'] ?? '')) }}" target="_blank"
                                    class="btn btn-sm btn-light border text-dark fs-8 py-1 px-3">
                                    <i class="fa-solid fa-file-arrow-down text-primary me-2"></i>
                                    {{ $att['name'] ?? 'Attachment' }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Main Page Audit Trail & System Activity Log (GC only) -->
                @if ((auth()->user()->role ?? auth()->user()->type) === 'gc' && isset($changeOrder->logs) && $changeOrder->logs->count() > 0)
                    <div class="mt-4 pt-3 border-top">
                        <h6 class="fw-bold text-dark mb-3 fs-7">
                            <i class="fa-solid fa-clock-rotate-left me-2 text-primary"></i>Change Order Activity
                        </h6>

                        <div class="timeline-feed pe-1" style="max-height: 350px; overflow-y: auto;">
                            @foreach ($changeOrder->logs as $log)
                                <div class="d-flex align-items-start gap-3 mb-3">
                                    <div class="mt-1">
                                        @if ($log->action === 'created')
                                            <i class="fa-solid fa-circle-plus text-primary fs-7"></i>
                                        @elseif ($log->action === 'approved')
                                            <i class="fa-solid fa-circle-check text-success fs-7"></i>
                                        @elseif ($log->action === 'rejected')
                                            <i class="fa-solid fa-circle-xmark text-danger fs-7"></i>
                                        @else
                                            <i class="fa-solid fa-circle-info text-secondary fs-7"></i>
                                        @endif
                                    </div>
                                    <div class="w-100 bg-light p-3 rounded border">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <strong class="text-dark fs-7">{{ $log->title }}</strong>
                                            <span
                                                class="text-muted fs-8 font-monospace">{{ $log->created_at->format('M d, Y — g:i A') }}</span>
                                        </div>
                                        @if ($log->description)
                                            <p class="mb-0 fs-8 text-secondary mt-1">{{ $log->description }}</p>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

            </div>
        </div>
    </div>

    <!-- Modal: Rejection Rationale Form -->
    <div class="modal fade" id="rejectModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold text-danger fs-6">
                        <i class="fa-solid fa-triangle-exclamation me-2"></i>Rejection Reason
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="{{ route('change-orders.discussion.reject', $changeOrder->id) }}" method="POST">
                    @csrf
                    <div class="modal-body p-4">
                        <p class="small text-muted mb-3">Provide a rationale for recommending rejection.</p>
                        <div class="mb-3">
                            <label class="form-label fw-bold fs-7 text-dark">Rejection Reason</label>
                            <textarea name="rejection_reason" class="form-control" rows="3"
                                placeholder="e.g. Scope overlapping with original contract, pricing needs revision..." required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-light border fw-bold"
                            data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger fw-bold px-4">Submit</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- OFFCANVAS DRAWER: Activity & Discussion Stream -->
    <div class="offcanvas offcanvas-end offcanvas-discussion" tabindex="-1" id="discussionOffcanvas"
        aria-labelledby="discussionOffcanvasLabel">
        <div class="offcanvas-header bg-light border-bottom">
            <div>
                <h6 class="offcanvas-title fw-bold text-dark" id="discussionOffcanvasLabel">
                    <i class="fa-solid fa-comments text-primary me-2"></i>Activity Stream & Thread
                </h6>
                <span class="text-muted fs-8 font-monospace">{{ $changeOrder->co_number ?? 'CO-' . $changeOrder->id }} —
                    {{ count($messages) }} Responses</span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>

        <div class="offcanvas-body p-3">

            <!-- Reply Submission Entry -->
            <form action="{{ route('change-orders.discussion.reply', $changeOrder->id) }}" method="POST"
                enctype="multipart/form-data" class="mb-4 pb-3 border-bottom">
                @csrf
                <input type="hidden" name="parent_id" id="parent_id_input" value="">

                <div id="reply_indicator"
                    class="alert alert-info py-2 px-3 mb-2 d-none d-flex justify-content-between align-items-center fs-8">
                    <span class="fw-semibold">Replying to thread message...</span>
                    <button type="button" class="btn-close btn-sm" onclick="cancelReply()"></button>
                </div>

                <div class="mb-3">
                    <textarea name="message" class="form-control fs-7" rows="3"
                        placeholder="Post a response, status update, or question..." required></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label fs-8 fw-bold text-muted mb-1">Attach Discussion Files:</label>
                    <input type="file" name="attachments[]" class="form-control form-control-sm" multiple>
                    <div class="form-text fs-9">Supported formats: PDF, PNG, JPG, DOCX, XLSX (Max 10MB)</div>
                </div>

                <button type="submit" class="btn btn-primary btn-sm fw-bold w-100 py-2">
                    <i class="fa-solid fa-paper-plane me-1"></i> Post Response
                </button>
            </form>

            <!-- Messages Feed Stream -->
            <div class="discussion-feed">
                @forelse ($messages as $msg)
                    <div class="discussion-bubble">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <div class="d-flex align-items-center gap-2">
                                <div class="avatar-circle">
                                    {{ strtoupper(substr($msg->user->name ?? 'U', 0, 2)) }}
                                </div>
                                <div>
                                    <span class="fw-bold text-dark fs-7 d-block">{{ $msg->user->name ?? 'User' }}</span>
                                    <span class="text-muted fs-8">{{ $msg->created_at->diffForHumans() }}</span>
                                </div>
                            </div>

                            <button type="button"
                                class="btn btn-sm btn-link text-primary p-0 text-decoration-none fs-8 fw-semibold"
                                onclick="setReplyTo({{ $msg->id }}, '{{ addslashes($msg->user->name ?? 'User') }}')">
                                <i class="fa-solid fa-reply me-1"></i> Reply
                            </button>
                        </div>

                        <p class="mb-2 text-dark fs-7 leading-relaxed" style="white-space: pre-line;">{{ $msg->message }}
                        </p>

                        @if ($msg->attachments && $msg->attachments->count() > 0)
                            <div class="d-flex flex-wrap gap-1 mb-2">
                                @foreach ($msg->attachments as $att)
                                    <a href="{{ route('change-orders.discussion.download', $att->id) }}"
                                        class="btn btn-sm btn-light border text-dark fs-8 py-1 px-2">
                                        <i class="fa-solid fa-paperclip text-primary me-1"></i> {{ $att->file_name }}
                                    </a>
                                @endforeach
                            </div>
                        @endif

                        @if ($msg->replies && $msg->replies->count() > 0)
                            <div class="mt-2 pt-2 border-top">
                                @foreach ($msg->replies as $reply)
                                    <div class="reply-bubble">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="fw-bold text-dark fs-8">{{ $reply->user->name ?? 'User' }}</span>
                                            <span class="text-muted fs-9">{{ $reply->created_at->diffForHumans() }}</span>
                                        </div>
                                        <p class="mb-1 text-dark fs-8" style="white-space: pre-line;">
                                            {{ $reply->message }}</p>

                                        @if ($reply->attachments && $reply->attachments->count() > 0)
                                            <div class="d-flex flex-wrap gap-1">
                                                @foreach ($reply->attachments as $rAtt)
                                                    <a href="{{ route('change-orders.discussion.download', $rAtt->id) }}"
                                                        class="btn btn-sm btn-white border text-dark fs-9 py-0 px-2">
                                                        <i class="fa-solid fa-paperclip text-primary me-1"></i>
                                                        {{ $rAtt->file_name }}
                                                    </a>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif

                    </div>
                @empty
                    <div class="text-center py-4 text-muted">
                        <i class="fa-solid fa-comments fa-2x mb-2 text-secondary"></i>
                        <h6 class="fw-bold text-dark mb-1">No Discussion Entries</h6>
                        <p class="small mb-0">Use the form above to add an official response or query.</p>
                    </div>
                @endforelse
            </div>

        </div>
    </div>

    <script>
        function setReplyTo(parentId, userName) {
            document.getElementById('parent_id_input').value = parentId;
            const indicator = document.getElementById('reply_indicator');
            indicator.querySelector('span').innerText = 'Replying to ' + userName;
            indicator.classList.remove('d-none');
        }

        function cancelReply() {
            document.getElementById('parent_id_input').value = '';
            document.getElementById('reply_indicator').classList.add('d-none');
        }
    </script>
@endsection
