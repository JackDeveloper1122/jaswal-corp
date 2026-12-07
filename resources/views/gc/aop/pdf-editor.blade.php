@extends('gc.layouts.app')

@section('content')
    {{-- Error / Success Notifications --}}
    @if ($errors->has('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-3" role="alert">
            <i class="fa-solid fa-circle-exclamation me-2"></i> {{ $errors->first('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-3" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="pdf-editor-container">

        <!-- Toolbar -->
        <div class="pdf-toolbar">
            <div>
                <h5>AOP #{{ $application->application_number }} -
                    {{ $application->subcontractor->name ?? ($application->project->general_contractor_name ?? \App\Models\SiteSetting::get('company_name', 'Jaswal Corp')) }}
                </h5>
                <small style="opacity: 0.85;">{{ $application->project->name ?? 'Project' }} | Current Due:
                    <strong>${{ number_format($application->current_payment_due, 2) }}</strong></small>
            </div>

            <div class="toolbar-group">
                <!-- Navigation back to details -->
                <a href="{{ route('gc.aop.show', $application) }}" class="toolbar-btn" title="View Application Details">
                    <i class="fas fa-arrow-left"></i> Details
                </a>

                <div class="toolbar-divider"></div>

                <!-- Zoom Controls -->
                <button class="toolbar-btn" id="zoomOut" title="Zoom Out">
                    <i class="fas fa-search-minus"></i>
                </button>
                <select id="zoomLevel" class="toolbar-select">
                    <option value="50">50%</option>
                    <option value="75">75%</option>
                    <option value="100" selected>100%</option>
                    <option value="125">125%</option>
                    <option value="150">150%</option>
                    <option value="200">200%</option>
                </select>
                <button class="toolbar-btn" id="zoomIn" title="Zoom In">
                    <i class="fas fa-search-plus"></i>
                </button>

                <div class="toolbar-divider"></div>

                <!-- Tools -->
                <button class="toolbar-btn" id="toolHighlight" title="Highlight Text">
                    <i class="fas fa-highlighter"></i> Highlight
                </button>
                <button class="toolbar-btn" id="toolAnnotate" title="Add Note">
                    <i class="fas fa-sticky-note"></i> Note
                </button>

                <div class="toolbar-divider"></div>

                <!-- Page Navigation -->
                <button class="toolbar-btn" id="prevPage" title="Previous Page">
                    <i class="fas fa-chevron-left"></i>
                </button>
                <div class="page-counter">
                    <input type="number" id="currentPage" value="1" min="1" max="1">
                    <span>of <span id="totalPages">1</span></span>
                </div>
                <button class="toolbar-btn" id="nextPage" title="Next Page">
                    <i class="fas fa-chevron-right"></i>
                </button>

                <div class="toolbar-divider"></div>

                <!-- Download -->
                <a href="{{ route('gc.aop.download-pdf', $application) }}" class="toolbar-btn" title="Download PDF">
                    <i class="fas fa-download"></i> Download
                </a>
            </div>
        </div>

        <!-- Content -->
        <div class="pdf-content">
            <!-- PDF Canvas Viewer -->
            <div class="pdf-viewer-wrapper">
                <div id="pdf-container">
                    <div id="pdf-loading-spinner">
                        <i class="fas fa-spinner fa-spin fa-2x text-primary"></i>
                        <span class="text-muted small font-semibold">Loading G702 Document...</span>
                    </div>
                    <canvas id="pdf-canvas" style="display: none;"></canvas>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="pdf-sidebar">
                <div class="sidebar-tabs">
                    <button class="sidebar-tab active" data-tab="annotations">
                        <i class="fas fa-highlighter me-1"></i> Notes
                    </button>
                    <button class="sidebar-tab" data-tab="tools">
                        <i class="fas fa-tools me-1"></i> Palette
                    </button>
                </div>

                <div class="sidebar-content">
                    <!-- Annotations Tab -->
                    <div class="tab-content active" data-tab="annotations">
                        <div class="sidebar-section-title">Reviewer Annotations</div>
                        <div id="annotationsList" style="font-size: 12px; color: #64748b;">
                            No review notes added yet.
                        </div>
                    </div>

                    <!-- Tools Tab -->
                    <div class="tab-content" data-tab="tools" style="display: none;">
                        <div class="sidebar-section-title">Highlight Color</div>
                        <div class="color-picker">
                            <div class="color-option selected" style="background: #FFFF00;" data-color="#FFFF00"
                                title="Yellow"></div>
                            <div class="color-option" style="background: #FF6B6B;" data-color="#FF6B6B" title="Red">
                            </div>
                            <div class="color-option" style="background: #4ECDC4;" data-color="#4ECDC4" title="Cyan">
                            </div>
                            <div class="color-option" style="background: #95E1D3;" data-color="#95E1D3" title="Green">
                            </div>
                        </div>

                        <div class="sidebar-section-title">Quick Actions</div>
                        <button class="btn btn-sm btn-outline-danger w-100" id="clearAnnotations">
                            <i class="fas fa-trash me-1"></i> Clear Review Notes
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer Bar with Workflow Actions -->
        <div class="pdf-footer">
            <div class="footer-info d-flex align-items-center gap-2">
                <strong>Current Status:</strong>
                @if ($application->status === 'submitted')
                    <span class="badge bg-warning-subtle text-warning-emphasis fw-semibold px-2 py-1"><i
                            class="fa-solid fa-file-lines me-1"></i> Submitted</span>
                @elseif($application->status === 'under_review')
                    <span class="badge bg-info-subtle text-info-emphasis fw-semibold px-2 py-1"><i
                            class="fa-solid fa-hourglass-half me-1"></i> Under Review</span>
                @elseif($application->status === 'approved')
                    <span class="badge bg-success-subtle text-success-emphasis fw-semibold px-2 py-1"><i
                            class="fa-solid fa-check me-1"></i> Approved & Forwarded to Owner</span>
                @elseif($application->status === 'paid')
                    <span class="badge bg-primary-subtle text-primary-emphasis fw-semibold px-2 py-1"><i
                            class="fa-solid fa-dollar-sign me-1"></i> Paid</span>
                @elseif($application->status === 'rejected')
                    <span class="badge bg-danger-subtle text-danger-emphasis fw-semibold px-2 py-1"><i
                            class="fa-solid fa-xmark me-1"></i> Rejected</span>
                @endif
            </div>

            <div class="action-buttons">
                @if (in_array($application->status, ['submitted', 'under_review']))
                    {{-- Mark Under Review Action --}}
                    @if ($application->status === 'submitted')
                        <form action="{{ route('gc.aop.mark-under-review', $application) }}" method="POST"
                            class="d-inline" onsubmit="return handleActionSubmit(this, 'Marking under review...');">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-secondary action-submit-btn">
                                <i class="fas fa-hourglass-half me-1"></i> Mark Under Review
                            </button>
                        </form>
                    @endif

                    {{-- Reject Trigger Modal --}}
                    <button class="btn btn-sm btn-danger px-3" data-bs-toggle="modal" data-bs-target="#rejectModal">
                        <i class="fas fa-times-circle me-1"></i> Reject
                    </button>

                    {{-- Approve Trigger Modal --}}
                    <button class="btn btn-sm btn-success px-3" data-bs-toggle="modal" data-bs-target="#approveModal">
                        <i class="fas fa-check-circle me-1"></i> Approve
                    </button>
                @endif
            </div>
        </div>

    </div>

    <!-- Approve Modal -->
    <div class="modal fade" id="approveModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 0.75rem;">
                <div class="modal-header" style="background: #001867; color: #fff; border-radius: 0.75rem 0.75rem 0 0;">
                    <h5 class="modal-title font-semibold text-white" style="font-size: 1.05rem;">Approve Application
                        #{{ $application->application_number }}</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="{{ route('gc.aop.approve', $application) }}" method="POST" onsubmit="return handleActionSubmit(this, 'Approving...');">
                    @csrf
                    <div class="modal-body p-4">

                        <div class="alert alert-info border-0 mb-0"
                            style="background: #e0f2fe; color: #0369a1; border-radius: 0.5rem; font-size: 0.85rem;">
                            <i class="fas fa-info-circle me-1"></i> Current Payment Due to Vendor:
                            <strong>${{ number_format($application->current_payment_due, 2) }}</strong>
                            <div class="mt-1" style="font-size: 0.78rem;">This just approves the subcontractor's
                                application — it does not send anything to the owner. Bill the owner separately from
                                the <strong>Bill Owner</strong> page whenever you're ready.</div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light"
                        style="border-top: 1px solid #e2e8f0; border-radius: 0 0 0.75rem 0.75rem;">
                        <button type="submit" class="btn btn-sm btn-success px-3 action-submit-btn" style="background: #001867; color: #fff; ">
                            <i class="fas fa-check-circle me-1"></i> Approve
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Reject Modal -->
    <div class="modal fade" id="rejectModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 0.75rem;">
                <div class="modal-header bg-danger text-white" style="border-radius: 0.75rem 0.75rem 0 0;">
                    <h5 class="modal-title font-semibold text-white" style="font-size: 1.05rem;">Reject Payment Application
                        #{{ $application->application_number }}</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="{{ route('gc.aop.reject', $application) }}" method="POST" onsubmit="return handleActionSubmit(this, 'Rejecting Application...');">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-600" style="font-size: 0.85rem;">Reason for Rejection <span
                                    class="text-danger">*</span></label>
                            <textarea class="form-control" name="rejection_reason" rows="4" required
                                placeholder="Explain why this application is rejected so the subcontractor can adjust and resubmit..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer bg-light"
                        style="border-top: 1px solid #e2e8f0; border-radius: 0 0 0.75rem 0.75rem;">
                        <button type="submit" class="btn btn-sm btn-danger px-3 action-submit-btn">
                            <i class="fas fa-times-circle me-1"></i> Reject Application
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- PDF.js Scripts --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>

    <script>
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

        const pdfUrl = '{{ $pdfUrl }}';
        let pdfDoc = null;
        let currentPage = 1;
        let totalPages = 0;
        let zoom = 1;
        let selectedColor = '#FFFF00';
        let annotations = [];

        const canvas = document.getElementById('pdf-canvas');
        const ctx = canvas.getContext('2d');
        const loadingSpinner = document.getElementById('pdf-loading-spinner');

        async function init() {
            try {
                pdfDoc = await pdfjsLib.getDocument(pdfUrl).promise;
                totalPages = pdfDoc.numPages;
                document.getElementById('totalPages').textContent = totalPages;
                document.getElementById('currentPage').max = totalPages;
                
                await renderPage(currentPage);
                
                // Hide spinner and show canvas when fully rendered
                if (loadingSpinner) loadingSpinner.style.display = 'none';
                canvas.style.display = 'block';
            } catch (error) {
                console.error('Error loading PDF document:', error);
                if (loadingSpinner) {
                    loadingSpinner.innerHTML = '<span class="text-danger small fw-semibold"><i class="fas fa-exclamation-triangle me-1"></i> Failed to render PDF document.</span>';
                }
            }
        }

        async function renderPage(pageNum) {
            try {
                const page = await pdfDoc.getPage(pageNum);
                const viewport = page.getViewport({
                    scale: zoom
                });

                canvas.width = viewport.width;
                canvas.height = viewport.height;

                const renderContext = {
                    canvasContext: ctx,
                    viewport: viewport
                };

                await page.render(renderContext).promise;
            } catch (error) {
                console.error('Error rendering PDF page:', error);
            }
        }

        // Form Submit Loading State Handler
        function handleActionSubmit(form, loadingText) {
            if (!confirm('Are you sure you want to proceed with this action?')) {
                return false;
            }
            const btn = form.querySelector('.action-submit-btn');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = `<i class="fas fa-spinner fa-spin me-1"></i> ${loadingText}`;
            }
            return true;
        }

        // Zoom Listeners
        document.getElementById('zoomOut').addEventListener('click', async () => {
            zoom = Math.max(0.5, zoom - 0.2);
            await renderPage(currentPage);
        });

        document.getElementById('zoomIn').addEventListener('click', async () => {
            zoom = Math.min(2.5, zoom + 0.2);
            await renderPage(currentPage);
        });

        document.getElementById('zoomLevel').addEventListener('change', async (e) => {
            zoom = parseInt(e.target.value) / 100;
            await renderPage(currentPage);
        });

        // Navigation Listeners
        document.getElementById('prevPage').addEventListener('click', async () => {
            if (currentPage > 1) {
                currentPage--;
                document.getElementById('currentPage').value = currentPage;
                await renderPage(currentPage);
            }
        });

        document.getElementById('nextPage').addEventListener('click', async () => {
            if (currentPage < totalPages) {
                currentPage++;
                document.getElementById('currentPage').value = currentPage;
                await renderPage(currentPage);
            }
        });

        document.getElementById('currentPage').addEventListener('change', async (e) => {
            const page = Math.min(totalPages, Math.max(1, parseInt(e.target.value) || 1));
            currentPage = page;
            e.target.value = page;
            await renderPage(currentPage);
        });

        // Tab Navigation
        document.querySelectorAll('.sidebar-tab').forEach(tab => {
            tab.addEventListener('click', () => {
                document.querySelectorAll('.sidebar-tab').forEach(t => t.classList.remove('active'));
                document.querySelectorAll('.tab-content').forEach(c => c.style.display = 'none');

                tab.classList.add('active');
                const target = document.querySelector(`[data-tab="${tab.dataset.tab}"]`);
                if (target) target.style.display = 'block';
            });
        });

        // Color Picker Choice
        document.querySelectorAll('.color-option').forEach(option => {
            option.addEventListener('click', () => {
                document.querySelectorAll('.color-option').forEach(o => o.classList.remove('selected'));
                option.classList.add('selected');
                selectedColor = option.dataset.color;
            });
        });

        // Notes / Annotations
        document.getElementById('toolAnnotate').addEventListener('click', function() {
            const note = prompt('Add review note for this page:');
            if (note) {
                annotations.push({
                    page: currentPage,
                    text: note,
                    color: selectedColor
                });
                updateAnnotationsList();
            }
        });

        function updateAnnotationsList() {
            const list = document.getElementById('annotationsList');
            if (annotations.length === 0) {
                list.innerHTML = 'No review notes added yet.';
                return;
            }

            list.innerHTML = annotations.map((ann) => `
                <div class="annotation-item" onclick="goToPage(${ann.page})">
                    <div style="color: ${ann.color}; font-weight: 700;">
                        Page ${ann.page}
                    </div>
                    <div>${ann.text}</div>
                </div>
            `).join('');
        }

        function goToPage(page) {
            currentPage = page;
            document.getElementById('currentPage').value = page;
            renderPage(currentPage);
        }

        document.getElementById('clearAnnotations').addEventListener('click', () => {
            if (confirm('Clear all review notes?')) {
                annotations = [];
                updateAnnotationsList();
            }
        });

        // Init on ready
        init();
    </script>
@endsection