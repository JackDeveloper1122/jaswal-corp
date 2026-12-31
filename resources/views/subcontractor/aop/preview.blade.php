@extends('subcontractor.layouts.app')

@section('content')
    @if (session('success'))
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'success',
                    title: 'Success',
                    text: @json(session('success')),
                    toast: true,
                    position: 'top-end',
                    timer: 4000,
                    showConfirmButton: false,
                    timerProgressBar: true
                });
            });
        </script>
    @endif

    @if ($errors->any())
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Something went wrong',
                    html: @json('<ul class="text-start ps-3 mb-0"><li>' . implode('</li><li>', $errors->all()) . '</li></ul>')
                });
            });
        </script>
    @endif

    <style>
        .aop-pv-back {
            font-size: 0.82rem;
            font-weight: 600;
            color: #64748b;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            margin-bottom: 1rem;
            transition: color 0.15s ease;
        }
        .aop-pv-back:hover { color: #0d1b44; }

        /* ---- Header ---- */
        .aop-pv-header {
            background: #0d1b44;
            border-radius: 16px;
            padding: 1.5rem 1.75rem;
            color: #fff;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 1.25rem;
        }
        .aop-pv-eyebrow {
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            color: rgba(255,255,255,0.55);
            margin-bottom: 0.3rem;
        }
        .aop-pv-title {
            font-size: 1.3rem;
            font-weight: 800;
            color: #fff;
            margin-bottom: 0.2rem;
        }
        .aop-pv-meta {
            font-size: 0.82rem;
            color: rgba(255,255,255,0.65);
        }
        .aop-status-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            font-weight: 700;
            font-size: 0.78rem;
            padding: 0.45rem 0.9rem;
            border-radius: 2rem;
            white-space: nowrap;
        }
        .aop-status-chip .dot { width: 7px; height: 7px; border-radius: 50%; background: currentColor; }

        /* ---- Stepper ---- */
        .aop-stepper {
            display: flex;
            align-items: center;
            background: #fff;
            border: 1px solid #e7eaf1;
            border-radius: 14px;
            padding: 1.1rem 1.5rem;
            margin-bottom: 1.5rem;
            overflow-x: auto;
        }
        .aop-step-node {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            flex-shrink: 0;
        }
        .aop-step-circle {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: 700;
            flex-shrink: 0;
            background: #f1f5f9;
            color: #94a3b8;
            border: 2px solid #f1f5f9;
        }
        .aop-step-node.is-done .aop-step-circle {
            background: #0d1b44;
            color: #fff;
            border-color: #0d1b44;
        }
        .aop-step-node.is-current .aop-step-circle {
            background: #fff;
            color: #0d1b44;
            border-color: #0d1b44;
        }
        .aop-step-node.is-rejected .aop-step-circle {
            background: #fee2e2;
            color: #b91c1c;
            border-color: #fee2e2;
        }
        .aop-step-label {
            font-size: 0.78rem;
            font-weight: 700;
            color: #94a3b8;
            white-space: nowrap;
        }
        .aop-step-node.is-done .aop-step-label,
        .aop-step-node.is-current .aop-step-label { color: #0f172a; }
        .aop-step-node.is-rejected .aop-step-label { color: #b91c1c; }
        .aop-step-connector {
            flex: 1;
            height: 2px;
            background: #eef1f6;
            margin: 0 0.85rem;
            min-width: 24px;
        }
        .aop-step-connector.is-done { background: #0d1b44; }

        /* ---- Stat strip ---- */
        .aop-pv-stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1px;
            background: #eef1f6;
            border: 1px solid #e7eaf1;
            border-radius: 14px;
            overflow: hidden;
            margin-bottom: 1.5rem;
        }
        .aop-pv-stat {
            background: #fff;
            padding: 1rem 1.25rem;
        }
        .aop-pv-stat-label {
            font-size: 0.66rem;
            font-weight: 700;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            color: #94a3b8;
            margin-bottom: 0.3rem;
        }
        .aop-pv-stat-value {
            font-size: 1.05rem;
            font-weight: 800;
            color: #0f172a;
            font-family: var(--bs-font-monospace, monospace);
        }

        /* ---- PDF viewer ---- */
        .aop-pdf-card {
            background: #fff;
            border: 1px solid #e7eaf1;
            border-radius: 16px;
            overflow: hidden;
            height: 100%;
        }
        .aop-pdf-card-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 1.25rem;
            border-bottom: 1px solid #eef1f6;
        }
        .aop-pdf-card-title {
            font-weight: 700;
            color: #0f172a;
            font-size: 0.92rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .aop-pdf-open-link {
            font-size: 0.78rem;
            font-weight: 600;
            color: #0d1b44;
            text-decoration: none;
        }
        .aop-pdf-open-link:hover { text-decoration: underline; }
        .aop-preview-frame {
            width: 100%;
            height: 76vh;
            min-height: 480px;
            border: none;
            display: block;
            background: #eef1f6;
        }
        .aop-pdf-empty {
            height: 76vh;
            min-height: 480px;
        }

        /* ---- Sidebar cards ---- */
        .aop-side-card {
            background: #fff;
            border: 1px solid #e7eaf1;
            border-radius: 16px;
            padding: 1.35rem;
        }
        .aop-side-card + .aop-side-card { margin-top: 1.25rem; }
        .aop-side-card-title {
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            color: #94a3b8;
            margin-bottom: 1rem;
        }

        /* ---- Finish & submit steps ---- */
        .aop-flow-step { position: relative; padding-left: 2.6rem; }
        .aop-flow-step + .aop-flow-step { margin-top: 1.4rem; padding-top: 1.4rem; border-top: 1px dashed #eef1f6; }
        .aop-flow-num {
            position: absolute;
            left: 0; top: 0;
            width: 30px; height: 30px;
            border-radius: 9px;
            background: rgba(13, 27, 68, 0.07);
            color: #0d1b44;
            font-weight: 800;
            font-size: 0.85rem;
            display: flex; align-items: center; justify-content: center;
        }
        .aop-flow-title { font-weight: 700; color: #0f172a; font-size: 0.92rem; margin-bottom: 0.2rem; }
        .aop-flow-desc { font-size: 0.8rem; color: #64748b; margin-bottom: 0.8rem; line-height: 1.4; }

        .aop-dropzone {
            border: 1.5px dashed #cbd5e1;
            border-radius: 10px;
            padding: 1rem;
            text-align: center;
            cursor: pointer;
            transition: border-color 0.15s ease, background 0.15s ease;
            background: #f8fafc;
            margin-bottom: 0.75rem;
            width:100%;
        }
        .aop-dropzone:hover, .aop-dropzone.is-dragover { border-color: #0d1b44; background: #f1f5f9; }
        .aop-dropzone i { font-size: 1.2rem; color: #94a3b8; margin-bottom: 0.35rem; display: block; }
        .aop-dropzone-text { font-size: 0.78rem; font-weight: 600; color: #475569; }
        .aop-dropzone-filename { font-size: 0.78rem; font-weight: 700; color: #0d1b44; margin-top: 0.3rem; word-break: break-all; }
        .aop-dropzone input[type="file"] { display: none; }

        .aop-btn-primary {
            border: none;
            background: #0d1b44;
            color: #fff;
            font-weight: 700;
            font-size: 0.85rem;
            padding: 0.65rem 1rem;
            border-radius: 9px;
            width: 100%;
            transition: background 0.15s ease;
        }
        .aop-btn-primary:hover { background: #16265c; color: #fff; }
        .aop-btn-outline {
            border: 1.5px solid #e2e8f0;
            background: #fff;
            color: #0f172a;
            font-weight: 700;
            font-size: 0.85rem;
            padding: 0.6rem 1rem;
            border-radius: 9px;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
            transition: border-color 0.15s ease, background 0.15s ease;
        }
        .aop-btn-outline:hover { border-color: #0d1b44; background: #f8fafc; color: #0f172a; }

        /* ---- Timeline ---- */
        .aop-timeline { position: relative; padding-left: 2rem; }
        .aop-timeline::before {
            content: '';
            position: absolute;
            left: 13px; top: 4px; bottom: 4px;
            width: 2px;
            background: #eef1f6;
        }
        .aop-timeline-item { position: relative; padding-bottom: 1.25rem; }
        .aop-timeline-item:last-child { padding-bottom: 0; }
        .aop-timeline-icon {
            position: absolute;
            left: -2rem; top: 0;
            width: 26px; height: 26px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 0.68rem;
            background: #eef1f6;
            color: #64748b;
            border: 2px solid #fff;
            box-shadow: 0 0 0 1px #eef1f6;
        }
        .aop-timeline-action { font-weight: 700; font-size: 0.85rem; color: #0f172a; }
        .aop-timeline-meta { font-size: 0.72rem; color: #94a3b8; margin-top: 0.05rem; }
        .aop-timeline-notes { font-size: 0.8rem; color: #475569; margin-top: 0.25rem; }
    </style>

    <a href="{{ route('sub-contractor.aop.index') }}" class="aop-pv-back">
        <i class="fa-solid fa-arrow-left"></i> Back to Payment Applications
    </a>

    @php
        $statusMeta = match ($application->status) {
            'pending_signature' => ['label' => 'Awaiting Your Signature', 'bg' => '#fef3c7', 'color' => '#92400e'],
            'submitted' => ['label' => 'Submitted for Review', 'bg' => '#dbeafe', 'color' => '#1e40af'],
            'under_review' => ['label' => 'Under Review', 'bg' => '#fef3c7', 'color' => '#92400e'],
            'approved' => ['label' => 'Approved', 'bg' => '#dcfce7', 'color' => '#166534'],
            'rejected' => ['label' => 'Rejected', 'bg' => '#fee2e2', 'color' => '#991b1b'],
            'paid' => ['label' => 'Paid', 'bg' => '#dcfce7', 'color' => '#166534'],
            default => ['label' => ucfirst($application->status), 'bg' => 'rgba(255,255,255,0.15)', 'color' => '#fff'],
        };

        $isRejected = $application->status === 'rejected';
        $stepOrder = ['created', 'pending_signature', 'submitted', 'review', 'approved'];
        $currentIndex = match ($application->status) {
            'draft' => 0,
            'pending_signature' => 1,
            'submitted' => 2,
            'under_review' => 3,
            'approved', 'paid' => 4,
            'rejected' => 3,
            default => 0,
        };
        $steps = [
            ['label' => 'Created'],
            ['label' => 'PDF Generated'],
            ['label' => 'Signed & Submitted'],
            ['label' => 'GC Review'],
            ['label' => 'Approved'],
        ];
    @endphp

    <div class="aop-pv-header">
        <div>
            <div class="aop-pv-eyebrow">Payment Application</div>
            <div class="aop-pv-title">#{{ $application->application_number }} — {{ $application->project->name ?? 'Project' }}</div>
            <div class="aop-pv-meta">
                Period {{ optional($application->period_start)->format('M d, Y') }}
                &nbsp;–&nbsp;
                {{ optional($application->period_end)->format('M d, Y') }}
            </div>
        </div>
        <div class="d-flex align-items-center flex-wrap gap-2">
            <a href="{{ route('payment-applications.discussion.show', $application) }}" class="btn btn-sm fw-bold px-3"
                style="background: rgba(255,255,255,0.12); color: #fff; border: 1px solid rgba(255,255,255,0.25);">
                <i class="fa-solid fa-comments me-1"></i> Discussion
            </a>
            <span class="aop-status-chip" style="background: {{ $statusMeta['bg'] }}; color: {{ $statusMeta['color'] }};">
                <span class="dot"></span>{{ $statusMeta['label'] }}
            </span>
        </div>
    </div>

    <div class="aop-stepper">
        @foreach ($steps as $i => $step)
            @php
                $nodeState = $isRejected && $i === 3 ? 'is-rejected' : ($i < $currentIndex ? 'is-done' : ($i === $currentIndex ? 'is-current' : ''));
                $connectorDone = $i < $currentIndex;
            @endphp
            <div class="aop-step-node {{ $nodeState }}">
                <div class="aop-step-circle">
                    @if ($nodeState === 'is-done')
                        <i class="fa-solid fa-check"></i>
                    @elseif ($nodeState === 'is-rejected')
                        <i class="fa-solid fa-xmark"></i>
                    @else
                        {{ $i + 1 }}
                    @endif
                </div>
                <span class="aop-step-label">{{ $isRejected && $i === 3 ? 'Rejected' : $step['label'] }}</span>
            </div>
            @if (!$loop->last)
                <div class="aop-step-connector {{ $connectorDone ? 'is-done' : '' }}"></div>
            @endif
        @endforeach
    </div>

    @php
        $pvPercentComplete = $application->original_contract_sum > 0
            ? round(($application->total_completed_and_stored_to_date / $application->original_contract_sum) * 100, 1)
            : 0;
    @endphp
    <div class="aop-pv-stats" style="grid-template-columns: repeat(2, 1fr);">
        <div class="aop-pv-stat">
            <div class="aop-pv-stat-label">Contract Sum</div>
            <div class="aop-pv-stat-value">${{ number_format($application->original_contract_sum, 2) }}</div>
        </div>
        <div class="aop-pv-stat">
            <div class="aop-pv-stat-label">Percent Complete</div>
            <div class="aop-pv-stat-value text-success">{{ $pvPercentComplete }}%</div>
        </div>
    </div>

    <div class="row g-4">
        <!-- PDF Viewer -->
        <div class="col-lg-8">
            <div class="aop-pdf-card">
                <div class="aop-pdf-card-head">
                    <div class="aop-pdf-card-title"><i class="fa-solid fa-file-pdf text-danger"></i>Payment Application PDF</div>
                    @if ($pdfReady)
                        <a href="{{ route('sub-contractor.aop.view-pdf', $application) }}" target="_blank" class="aop-pdf-open-link">
                            Open in New Tab <i class="fa-solid fa-up-right-from-square ms-1"></i>
                        </a>
                    @endif
                </div>

                @if ($pdfReady)
                    <iframe class="aop-preview-frame" src="{{ route('sub-contractor.aop.view-pdf', $application) }}"></iframe>
                @else
                    <div class="aop-pdf-empty d-flex flex-column align-items-center justify-content-center text-center p-4">
                        <i class="fa-solid fa-triangle-exclamation fs-1 text-warning mb-3"></i>
                        <h6 class="fw-bold text-dark mb-1">PDF Couldn't Be Generated</h6>
                        <p class="text-muted small mb-3" style="max-width: 360px;">
                            Something went wrong generating this application's PDF. This is usually temporary.
                        </p>
                        <a href="{{ route('sub-contractor.aop.preview', $application) }}" class="aop-btn-outline">
                            <i class="fa-solid fa-rotate"></i> Try Again
                        </a>
                    </div>
                @endif
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            @if ($application->isPendingSignature())
                <div class="aop-side-card">
                    <div class="aop-side-card-title">Finish &amp; Submit</div>

                    <div class="aop-flow-step">
                        <div class="aop-flow-num">1</div>
                        <div class="aop-flow-title">Download &amp; Sign</div>
                        <div class="aop-flow-desc">Download the PDF, sign it, and complete any required paperwork.</div>
                        @if ($pdfReady)
                            <a href="{{ route('sub-contractor.aop.download', $application) }}" class="aop-btn-outline">
                                <i class="fa-solid fa-download"></i> Download PDF
                            </a>
                        @else
                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">PDF not ready yet</span>
                        @endif
                    </div>

                    <div class="aop-flow-step">
                        <div class="aop-flow-num">2</div>
                        <div class="aop-flow-title">Upload Signed Copy</div>
                        <div class="aop-flow-desc">Upload the signed PDF to send this application to your GC for review.</div>

                        @if ($pdfReady)
                            <form method="POST" action="{{ route('sub-contractor.aop.upload-signed', $application) }}" enctype="multipart/form-data" id="uploadSignedForm">
                                @csrf
                                <label class="aop-dropzone" id="aopDropzone">
                                    <i class="fa-solid fa-cloud-arrow-up"></i>
                                    <div class="aop-dropzone-text">Click to choose file or drag &amp; drop</div>
                                    <div class="aop-dropzone-filename" id="aopFileName"></div>
                                    <input type="file" name="signed_pdf" id="aopFileInput" accept="application/pdf" required>
                                </label>
                                <label for="supportingDocument" class="form-label fw-semibold small mb-1">Second document (optional)</label>
                                <input type="file" name="supporting_document" id="supportingDocument" class="form-control form-control-sm mb-1"
                                    accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx">
                                <div class="text-muted mb-3" style="font-size: 0.75rem;">
                                    @if ($application->supporting_document_name)
                                        Current: {{ $application->supporting_document_name }}. Choose a file only to replace it.
                                    @else
                                        PDF, image, Word or Excel, up to 10 MB.
                                    @endif
                                </div>
                                <textarea name="certification_notes" rows="2" class="form-control form-control-sm mb-3"
                                    placeholder="Certification notes (optional)"></textarea>
                                <button type="submit" class="aop-btn-primary">
                                    <i class="fa-solid fa-paper-plane me-1"></i> Upload &amp; Submit for Review
                                </button>
                            </form>
                        @else
                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Available once the PDF is ready</span>
                        @endif
                    </div>
                </div>
            @else
                <div class="aop-side-card">
                    <div class="aop-side-card-title">Status</div>
                    <p class="small text-secondary mb-3">
                        This application has been {{ strtolower($statusMeta['label']) }}
                        @if ($application->contractor_signed_at)
                            on {{ $application->contractor_signed_at->format('M d, Y') }}
                        @endif.
                    </p>
                    @if ($application->rejection_reason && $isRejected)
                        <p class="small mb-3"><strong>Reason:</strong> {{ $application->rejection_reason }}</p>
                    @endif
                    @if ($application->canEdit())
                        <a href="{{ route('sub-contractor.aop.edit', $application) }}" class="aop-btn-primary text-decoration-none d-block text-center mb-2">
                            <i class="fa-solid fa-pen me-1"></i> {{ $isRejected ? 'Edit & Resubmit' : 'Continue Editing' }}
                        </a>
                    @endif
                    <a href="{{ route('sub-contractor.aop.download', $application) }}" class="aop-btn-outline">
                        <i class="fa-solid fa-download"></i> Download Signed PDF
                    </a>
                    @if ($application->supporting_document_path)
                        <a href="{{ route('payment-applications.supporting-document', $application) }}" class="aop-btn-outline mt-2">
                            <i class="fa-solid fa-paperclip"></i> {{ $application->supporting_document_name }}
                        </a>
                    @endif
                </div>
            @endif

            <div class="aop-side-card">
                <div class="aop-side-card-title">Tracking</div>
                @if ($application->audits->isEmpty())
                    <p class="small text-muted mb-0">No activity recorded yet.</p>
                @else
                    <div class="aop-timeline">
                        @foreach ($application->audits as $audit)
                            @php
                                $iconMeta = match ($audit->action) {
                                    'created' => ['icon' => 'fa-plus', 'bg' => '#eef1f6', 'color' => '#64748b'],
                                    'pdf_generated' => ['icon' => 'fa-file-pdf', 'bg' => '#fee2e2', 'color' => '#b91c1c'],
                                    'submitted' => ['icon' => 'fa-paper-plane', 'bg' => '#dbeafe', 'color' => '#1e40af'],
                                    'approved' => ['icon' => 'fa-check', 'bg' => '#dcfce7', 'color' => '#166534'],
                                    'rejected' => ['icon' => 'fa-xmark', 'bg' => '#fee2e2', 'color' => '#b91c1c'],
                                    'paid' => ['icon' => 'fa-dollar-sign', 'bg' => '#dcfce7', 'color' => '#166534'],
                                    default => ['icon' => 'fa-circle', 'bg' => '#eef1f6', 'color' => '#64748b'],
                                };
                            @endphp
                            <div class="aop-timeline-item">
                                <div class="aop-timeline-icon" style="background: {{ $iconMeta['bg'] }}; color: {{ $iconMeta['color'] }};">
                                    <i class="fa-solid {{ $iconMeta['icon'] }}"></i>
                                </div>
                                <div class="aop-timeline-action">{{ $audit->getActionLabel() }}</div>
                                <div class="aop-timeline-meta">
                                    {{ $audit->user->name ?? 'System' }} · {{ $audit->created_at->format('M d, Y g:i A') }}
                                </div>
                                @if ($audit->notes)
                                    <div class="aop-timeline-notes">{{ $audit->notes }}</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if ($application->isPendingSignature() && $pdfReady)
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const dropzone = document.getElementById('aopDropzone');
                const fileInput = document.getElementById('aopFileInput');
                const fileNameEl = document.getElementById('aopFileName');

                if (!dropzone || !fileInput) return;

                function showFileName() {
                    if (fileInput.files && fileInput.files.length > 0) {
                        fileNameEl.textContent = fileInput.files[0].name;
                    } else {
                        fileNameEl.textContent = '';
                    }
                }

                fileInput.addEventListener('change', showFileName);

                ['dragover', 'dragenter'].forEach(function(evt) {
                    dropzone.addEventListener(evt, function(e) {
                        e.preventDefault();
                        dropzone.classList.add('is-dragover');
                    });
                });

                ['dragleave', 'drop'].forEach(function(evt) {
                    dropzone.addEventListener(evt, function(e) {
                        e.preventDefault();
                        dropzone.classList.remove('is-dragover');
                    });
                });

                dropzone.addEventListener('drop', function(e) {
                    if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                        fileInput.files = e.dataTransfer.files;
                        showFileName();
                    }
                });
            });
        </script>
    @endif
@endsection
