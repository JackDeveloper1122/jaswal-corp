


@extends(auth()->user()->type === 'staff' ? 'staff.layouts.app' : (auth()->user()->type === 'sub-contractor' ? 'subcontractor.layouts.app' : (auth()->user()->type === 'owner' ? 'owner.layouts.app' : (auth()->user()->type === 'architect' ? 'architect.layouts.app' : 'gc.layouts.app'))))

@section('content')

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
        $statusMeta = match ($application->status) {
            'pending_signature' => ['label' => 'Awaiting Signature', 'bg' => '#fef3c7', 'color' => '#92400e'],
            'submitted' => ['label' => 'Submitted', 'bg' => '#dbeafe', 'color' => '#1e40af'],
            'under_review' => ['label' => 'Under Review', 'bg' => '#fef3c7', 'color' => '#92400e'],
            'approved' => ['label' => 'Approved', 'bg' => '#dcfce7', 'color' => '#166534'],
            'rejected' => ['label' => 'Rejected', 'bg' => '#fee2e2', 'color' => '#991b1b'],
            'paid' => ['label' => 'Paid', 'bg' => '#dcfce7', 'color' => '#166534'],
            default => ['label' => ucfirst($application->status), 'bg' => '#f1f5f9', 'color' => '#64748b'],
        };
    @endphp

    <style>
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
            width: 75vw !important;
        }
    </style>

    <div class="aop-disc-wrapper">
        <div class="co-doc-card mb-4">

            <!-- Header Controls -->
            <div class="co-doc-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <span class="badge bg-secondary-subtle text-secondary-emphasis font-monospace border px-2 py-1 me-2">
                        AOP #{{ $application->application_number }}
                    </span>
                    <span class="co-status-pill" style="background: {{ $statusMeta['bg'] }}; color: {{ $statusMeta['color'] }};">
                        {{ $statusMeta['label'] }}
                    </span>
                    <span class="text-muted small fw-bold d-block mt-1">Project: {{ $application->project->name ?? 'N/A' }}</span>
                    <h4 class="fw-bold text-dark mt-1 mb-0">Payment Application Discussion</h4>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <button class="btn btn-primary fw-bold px-3 py-2" type="button" data-bs-toggle="offcanvas"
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
                            <span class="text-muted small d-block">Submitted By</span>
                            <span class="fw-bold text-dark fs-7 d-block">{{ $application->subcontractor->name ?? 'Subcontractor' }}</span>
                        </div>
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <div class="co-meta-box">
                            <span class="text-muted small d-block">Billing Period</span>
                            <span class="fw-bold text-dark fs-7 d-block">
                                {{ optional($application->period_start)->format('M d') }} – {{ optional($application->period_end)->format('M d, Y') }}
                            </span>
                        </div>
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <div class="co-meta-box">
                            <span class="text-muted small d-block">Contract Sum</span>
                            <span class="fw-bold text-dark fs-7 d-block">${{ number_format($application->original_contract_sum, 2) }}</span>
                        </div>
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <div class="co-meta-box">
                            <span class="text-muted small d-block">Payment Due</span>
                            <span class="fw-bold text-dark fs-7 d-block">${{ number_format($application->current_payment_due, 2) }}</span>
                        </div>
                    </div>
                </div>

                <!-- Financial Summary -->
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <div class="co-financial-summary h-100">
                            <h6 class="fw-bold text-dark border-bottom pb-2 fs-7 mb-3">Certified for Payment</h6>
                            <div class="d-flex justify-content-between align-items-center mb-2 fs-8">
                                <span class="text-muted">Completed & Stored to Date:</span>
                                <span class="font-monospace fw-semibold">${{ number_format($application->total_completed_and_stored_to_date, 2) }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2 fs-8">
                                <span class="text-muted">Retainage ({{ $application->retainage_rate }}%):</span>
                                <span class="font-monospace fw-semibold">${{ number_format($application->total_retainage, 2) }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2 fs-8">
                                <span class="text-muted">Less Previous Certificates:</span>
                                <span class="font-monospace fw-semibold">${{ number_format($application->less_previous_certificates, 2) }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center pt-2 border-top fw-bold text-primary">
                                <span>Current Payment Due:</span>
                                <span class="font-monospace fs-6">${{ number_format($application->current_payment_due, 2) }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="co-financial-summary h-100 bg-light-subtle">
                            <h6 class="fw-bold text-dark border-bottom pb-2 fs-7 mb-3">Documents</h6>
                            <p class="text-muted small mb-3">Review the certified G702/G703 payment application PDF.</p>
                            <div class="d-flex gap-2">
                                @php
                                    $viewRoute = match (auth()->user()->type) {
                                        'staff' => 'staff.aop.view-pdf',
                                        'sub-contractor' => 'sub-contractor.aop.view-pdf',
                                        'owner' => 'owner.aop.view-pdf',
                                        default => 'gc.aop.pdf-editor',
                                    };
                                @endphp
                                @if ($application->activePdfPath())
                                    <a href="{{ route($viewRoute, $application) }}" target="_blank" class="btn btn-sm btn-outline-primary fw-bold">
                                        <i class="fa-solid fa-file-pdf me-1"></i> View PDF
                                    </a>
                                @else
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">PDF not ready yet</span>
                                @endif
                                @if ($application->supporting_document_path)
                                    <a href="{{ route('payment-applications.supporting-document', $application) }}" class="btn btn-sm btn-outline-secondary fw-bold" title="Second document: {{ $application->supporting_document_name }}">
                                        <i class="fa-solid fa-paperclip"></i> {{ $application->supporting_document_name }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Activity Log (GC only) -->
                @if ((auth()->user()->role ?? auth()->user()->type) === 'gc' && $application->audits && $application->audits->count() > 0)
                    <div class="mt-4 pt-3 border-top">
                        <h6 class="fw-bold text-dark mb-3 fs-7">
                            <i class="fa-solid fa-clock-rotate-left me-2 text-primary"></i>Payment Application Activity
                        </h6>

                        <div class="timeline-feed pe-1" style="max-height: 350px; overflow-y: auto;">
                            @foreach ($application->audits as $log)
                                <div class="d-flex align-items-start gap-3 mb-3">
                                    <div class="mt-1">
                                        @if ($log->action === 'created')
                                            <i class="fa-solid fa-circle-plus text-primary fs-7"></i>
                                        @elseif ($log->action === 'approved')
                                            <i class="fa-solid fa-circle-check text-success fs-7"></i>
                                        @elseif ($log->action === 'rejected')
                                            <i class="fa-solid fa-circle-xmark text-danger fs-7"></i>
                                        @elseif ($log->action === 'message_posted')
                                            <i class="fa-solid fa-comment text-info fs-7"></i>
                                        @else
                                            <i class="fa-solid fa-circle-info text-secondary fs-7"></i>
                                        @endif
                                    </div>
                                    <div class="w-100 bg-light p-3 rounded border">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <strong class="text-dark fs-7">{{ $log->getActionLabel() }}</strong>
                                            <span class="text-muted fs-8 font-monospace">{{ $log->created_at->format('M d, Y — g:i A') }}</span>
                                        </div>
                                        @if ($log->notes)
                                            <p class="mb-0 fs-8 text-secondary mt-1">{{ $log->notes }}</p>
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

    <!-- OFFCANVAS DRAWER: Activity & Discussion Stream -->
    <div class="offcanvas offcanvas-end offcanvas-discussion" tabindex="-1" id="discussionOffcanvas"
        aria-labelledby="discussionOffcanvasLabel">
        <div class="offcanvas-header bg-light border-bottom">
            <div>
                <h6 class="offcanvas-title fw-bold text-dark" id="discussionOffcanvasLabel">
                    <i class="fa-solid fa-comments text-primary me-2"></i>Discussion Thread
                </h6>
                <span class="text-muted fs-8 font-monospace">AOP #{{ $application->application_number }} —
                    {{ count($messages) }} Responses</span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>

        <div class="offcanvas-body p-3">

            <!-- Reply Submission Entry -->
            <form action="{{ route('payment-applications.discussion.reply', $application->id) }}" method="POST"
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

                        <p class="mb-2 text-dark fs-7 leading-relaxed" style="white-space: pre-line;">{{ $msg->message }}</p>

                        @if ($msg->attachments && $msg->attachments->count() > 0)
                            <div class="d-flex flex-wrap gap-1 mb-2">
                                @foreach ($msg->attachments as $att)
                                    <a href="{{ route('payment-applications.discussion.download', $att->id) }}"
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
                                        <p class="mb-1 text-dark fs-8" style="white-space: pre-line;">{{ $reply->message }}</p>

                                        @if ($reply->attachments && $reply->attachments->count() > 0)
                                            <div class="d-flex flex-wrap gap-1">
                                                @foreach ($reply->attachments as $rAtt)
                                                    <a href="{{ route('payment-applications.discussion.download', $rAtt->id) }}"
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
