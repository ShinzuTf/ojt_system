@extends('layouts.app')

@section('title', 'Review Student Report - OJT System')
@section('page-title', 'Review Progress Report')

@section('content')
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
                    <div>
                        <h5 class="mb-0 text-primary fw-semibold">
                            <i class="bi bi-file-earmark-text me-1"></i>
                            {{ ucfirst($report->report_type) }} Progress Report &mdash; {{ $report->submittedBy?->full_name ?? ($report->submittedBy?->fname . ' ' . $report->submittedBy?->lname) }}
                        </h5>
                        <small class="text-muted">
                            Period: {{ $report->report_period_start ? $report->report_period_start->format('M d, Y') : 'N/A' }} &mdash; {{ $report->report_period_end ? $report->report_period_end->format('M d, Y') : 'N/A' }}
                        </small>
                    </div>
                    <a href="{{ route('coordinator.reports.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-left"></i> Back to Reports
                    </a>
                </div>
                <div class="card-body p-4">
                    <!-- Student & Report Meta -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-3 col-sm-6">
                            <div class="p-3 bg-light rounded-3 border">
                                <small class="text-muted d-block fw-semibold mb-1">Student</small>
                                <strong class="text-dark">{{ $report->submittedBy?->full_name ?? ($report->submittedBy?->fname . ' ' . $report->submittedBy?->lname) }}</strong>
                                <div class="small text-muted">{{ $report->submittedBy?->student_number }}</div>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <div class="p-3 bg-light rounded-3 border">
                                <small class="text-muted d-block fw-semibold mb-1">Status</small>
                                @if($report->status === 'approved')
                                    <span class="badge bg-success px-2 py-1"><i class="bi bi-check-circle-fill me-1"></i> Approved</span>
                                @elseif($report->status === 'rejected')
                                    <span class="badge bg-danger px-2 py-1"><i class="bi bi-x-circle-fill me-1"></i> Rejected</span>
                                @elseif($report->status === 'submitted')
                                    <span class="badge bg-warning text-dark px-2 py-1"><i class="bi bi-clock-history me-1"></i> Under Review</span>
                                @else
                                    <span class="badge bg-secondary px-2 py-1">{{ ucfirst($report->status) }}</span>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <div class="p-3 bg-light rounded-3 border">
                                <small class="text-muted d-block fw-semibold mb-1">Period Covered</small>
                                <strong class="text-dark">{{ $report->report_period_start ? $report->report_period_start->format('M d') : '' }} &mdash; {{ $report->report_period_end ? $report->report_period_end->format('M d, Y') : '' }}</strong>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <div class="p-3 bg-light rounded-3 border">
                                <small class="text-muted d-block fw-semibold mb-1">Submitted On</small>
                                <strong class="text-dark">{{ $report->created_at ? $report->created_at->format('M d, Y h:i A') : 'N/A' }}</strong>
                            </div>
                        </div>
                    </div>

                    <!-- Submitted Document File Card -->
                    <div class="mb-4 pb-4 border-bottom">
                        <label class="form-label text-muted fw-bold small text-uppercase mb-2">Submitted Report File</label>

                        @if($report->hasFile())
                            {{-- File info bar --}}
                            <div class="p-3 rounded-3 border bg-light d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                                <div class="d-flex align-items-center gap-3">
                                    <div style="font-size: 2.2rem;">
                                        @if($report->isPdf())
                                            <i class="bi bi-file-earmark-pdf-fill text-danger"></i>
                                        @else
                                            <i class="bi bi-file-earmark-word-fill text-primary"></i>
                                        @endif
                                    </div>
                                    <div>
                                        <h6 class="mb-0 fw-bold text-dark">{{ $report->original_file_name }}</h6>
                                        <div class="text-muted small">
                                            <span class="badge bg-secondary-subtle text-secondary border">{{ strtoupper($report->file_type ?? 'DOC') }}</span>
                                            Uploaded by trainee
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex gap-2 flex-wrap">
                                    {{-- Preview toggle button --}}
                                    <button type="button" class="btn btn-primary btn-sm px-3"
                                            id="btnTogglePreview"
                                            onclick="togglePreview()">
                                        <i class="bi bi-eye-slash me-1"></i> Hide Preview
                                    </button>
                                    {{-- Open in new tab (PDF only) --}}
                                    @if($report->isPdf())
                                        <a href="{{ route('coordinator.reports.preview', $report->id) }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary btn-sm">
                                            <i class="bi bi-box-arrow-up-right me-1"></i> Open in Tab
                                        </a>
                                    @endif
                                    {{-- Download --}}
                                    <a href="{{ route('coordinator.reports.download', $report->id) }}" class="btn btn-secondary btn-sm px-3">
                                        <i class="bi bi-download me-1"></i> Download
                                    </a>
                                </div>
                            </div>

                            {{-- ===== Inline Document Preview Panel (Open by default) ===== --}}
                            <div id="docPreviewPanel" class="mt-3">
                                {{-- Preview toolbar --}}
                                <div class="d-flex justify-content-between align-items-center px-3 py-2 bg-dark text-white rounded-top"
                                     style="border-radius: 8px 8px 0 0;">
                                    <span class="small fw-semibold text-truncate me-2" style="max-width: 60%;">
                                        <i class="bi bi-file-earmark-text me-1 text-primary"></i>
                                        {{ $report->original_file_name }}
                                    </span>
                                    <div class="d-flex gap-2 align-items-center">
                                        @if($report->isPdf())
                                            <a href="{{ route('coordinator.reports.preview', $report->id) }}" target="_blank" class="btn btn-sm btn-outline-light py-0 px-2" title="Open in new tab">
                                                <i class="bi bi-box-arrow-up-right me-1"></i> New Tab
                                            </a>
                                        @endif
                                        <a href="{{ route('coordinator.reports.download', $report->id) }}" class="btn btn-sm btn-outline-light py-0 px-2" title="Download original file">
                                            <i class="bi bi-download me-1"></i> Download
                                        </a>
                                        <button class="btn btn-sm btn-outline-light py-0 px-2" onclick="toggleFullscreen()" title="Toggle fullscreen" id="btnFullscreen">
                                            <i class="bi bi-fullscreen" id="fullscreenIcon"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-light py-0 px-2" onclick="togglePreview()" title="Close preview">
                                            <i class="bi bi-x-lg"></i>
                                        </button>
                                    </div>
                                </div>

                                {{-- Preview container --}}
                                <div id="previewContainer"
                                     class="border border-top-0 rounded-bottom bg-white position-relative overflow-hidden"
                                     style="height: 680px; border-radius: 0 0 8px 8px;">

                                    {{-- Loading spinner --}}
                                    <div id="previewLoader" class="position-absolute top-0 start-0 w-100 h-100 d-flex flex-column align-items-center justify-content-center bg-light" style="z-index:10;">
                                        <div class="spinner-border text-primary mb-3" role="status" style="width:3rem;height:3rem;"></div>
                                        <div class="text-muted small">Loading document preview…</div>
                                    </div>

                                    @if($report->isPdf())
                                        {{-- PDF: served via our preview route (inline Content-Disposition) --}}
                                        <iframe
                                            id="docFrame"
                                            src="{{ route('coordinator.reports.preview', $report->id) }}#toolbar=1&navpanes=0"
                                            width="100%" height="100%"
                                            style="border:none; display:block;"
                                            onload="hideLoader()">
                                        </iframe>
                                    @elseif($report->isImage())
                                        {{-- Image file: JPG, PNG, WEBP, GIF --}}
                                        <div class="d-flex align-items-center justify-content-center h-100 bg-secondary-subtle p-3 overflow-auto">
                                            <img src="{{ route('coordinator.reports.preview', $report->id) }}"
                                                 alt="{{ $report->original_file_name }}"
                                                 class="img-fluid rounded shadow-sm"
                                                 style="max-height: 100%; object-fit: contain;"
                                                 onload="hideLoader()">
                                        </div>
                                    @elseif($report->isDocx())
                                        {{-- DOCX: rendered client-side by docx-preview and mammoth libraries --}}
                                        <div id="docxContainer" style="height:100%; overflow:auto; padding: 20px; background: #eaedf1;"></div>
                                    @else
                                        {{-- Legacy .doc or other format --}}
                                        <div class="h-100 d-flex flex-column align-items-center justify-content-center p-4 text-center bg-light">
                                            <i class="bi bi-file-earmark-word text-primary mb-2" style="font-size: 3.5rem;"></i>
                                            <h5 class="fw-bold">Legacy Word Document (.doc)</h5>
                                            <p class="text-muted small" style="max-width: 460px;">
                                                This report is uploaded in legacy Microsoft Word (.doc) format. Modern browsers can only render .docx and .pdf files inline. Click below to download and view it directly.
                                            </p>
                                            <a href="{{ route('coordinator.reports.download', $report->id) }}" class="btn btn-primary btn-sm px-4">
                                                <i class="bi bi-download me-1"></i> Download {{ $report->original_file_name }}
                                            </a>
                                        </div>
                                    @endif
                                </div>

                                {{-- DOCX notice --}}
                                @if($report->isDocx())
                                    <div class="alert alert-info py-2 px-3 mt-2 d-flex align-items-center gap-2 mb-0 small">
                                        <i class="bi bi-info-circle-fill text-info fs-5"></i>
                                        <span>Word document (.docx) preview rendered in browser. Click <em>Download</em> if you want to inspect or edit the original file.</span>
                                    </div>
                                @endif
                            </div>

                        @else
                            <div class="alert alert-warning py-2 mb-0">
                                <i class="bi bi-exclamation-triangle me-1"></i> No file attachment found on the server for this report.
                            </div>
                        @endif
                    </div>


                    <!-- Student Summary / Remarks if any -->
                    @if($report->accomplishments && !str_starts_with($report->accomplishments, 'Submitted file:'))
                        <div class="mb-4 pb-4 border-bottom">
                            <label class="form-label text-muted fw-bold small text-uppercase mb-2">Student Notes / Remarks</label>
                            <div class="p-3 bg-light rounded border text-dark" style="line-height: 1.6; white-space: pre-line;">
                                {{ $report->accomplishments }}
                            </div>
                        </div>
                    @endif

                    <!-- Reviewer Comments if existing -->
                    @if($report->reviewer_comments)
                        <div class="mb-4 pb-4 border-bottom">
                            <label class="form-label text-muted fw-bold small text-uppercase mb-2">Reviewer Feedback</label>
                            <div class="p-3 rounded border {{ $report->status === 'approved' ? 'bg-success-subtle border-success-subtle' : 'bg-danger-subtle border-danger-subtle' }}">
                                <div class="mb-1">
                                    <strong>Reviewed By:</strong> {{ $report->reviewedBy?->full_name ?? ($report->reviewedBy?->fname . ' ' . $report->reviewedBy?->lname) }}
                                    <span class="text-muted ms-2 small">({{ $report->reviewed_at?->format('M d, Y h:i A') }})</span>
                                </div>
                                <p class="mb-0 mt-1">{{ $report->reviewer_comments }}</p>
                            </div>
                        </div>
                    @endif

                    <!-- Review Decision Actions -->
                    @if(in_array($report->status, ['submitted', 'pending']))
                        <div class="mt-4 pt-2">
                            <h6 class="fw-bold text-dark mb-3">Evaluation Decision</h6>
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <form method="POST" action="{{ route('coordinator.reports.approve', $report->id) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-success w-100 py-2 fw-semibold">
                                            <i class="bi bi-check-lg me-1"></i> Approve Report
                                        </button>
                                    </form>
                                </div>
                                <div class="col-md-6">
                                    <button type="button" class="btn btn-danger w-100 py-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#rejectModal">
                                        <i class="bi bi-x-lg me-1"></i> Reject with Remarks
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Reject Modal --}}
<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('coordinator.reports.reject', $report->id) }}" class="modal-content">
            @csrf
            <div class="modal-header bg-danger text-white py-2">
                <h6 class="modal-title fw-bold"><i class="bi bi-x-circle me-1"></i> Reject Report Submission</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="comments" class="form-label fw-semibold small">Feedback / Reason for Rejection <span class="text-danger">*</span></label>
                    <textarea name="reviewer_comments" id="comments" class="form-control" rows="4" placeholder="Explain what revisions are needed..." required></textarea>
                </div>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger btn-sm">Confirm Rejection</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/jszip@3.10.1/dist/jszip.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/docx-preview@0.3.3/dist/docx-preview.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/mammoth@1.6.0/mammoth.browser.min.js"></script>
<script>
    const previewPanel = document.getElementById('docPreviewPanel');
    const btnToggle    = document.getElementById('btnTogglePreview');
    const container    = document.getElementById('previewContainer');
    let previewOpen    = true;
    let isFullscreen   = false;
    let docxRendered   = false;

    const isPdf   = {{ $report->hasFile() && $report->isPdf() ? 'true' : 'false' }};
    const isDocx  = {{ $report->hasFile() && $report->isDocx() ? 'true' : 'false' }};
    const isImage = {{ $report->hasFile() && $report->isImage() ? 'true' : 'false' }};
    const previewUrl = "{{ $report->hasFile() ? route('coordinator.reports.preview', $report->id) : '' }}";

    function hideLoader() {
        const loader = document.getElementById('previewLoader');
        if (loader) {
            setTimeout(() => loader.classList.add('d-none'), 250);
        }
    }

    function togglePreview() {
        if (!previewPanel) return;
        previewOpen = !previewOpen;

        if (previewOpen) {
            previewPanel.classList.remove('d-none');
            previewPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
            if (btnToggle) {
                btnToggle.innerHTML = '<i class="bi bi-eye-slash me-1"></i> Hide Preview';
                btnToggle.className = 'btn btn-primary btn-sm px-3';
            }
            if (isDocx && !docxRendered) {
                loadDocxPreview();
            }
        } else {
            previewPanel.classList.add('d-none');
            if (btnToggle) {
                btnToggle.innerHTML = '<i class="bi bi-eye me-1"></i> Preview Document';
                btnToggle.className = 'btn btn-outline-primary btn-sm px-3';
            }
            if (isFullscreen) toggleFullscreen();
        }
    }

    function toggleFullscreen() {
        isFullscreen = !isFullscreen;
        const icon   = document.getElementById('fullscreenIcon');
        const panel  = document.getElementById('docPreviewPanel');

        if (isFullscreen) {
            panel.style.position   = 'fixed';
            panel.style.top        = '0';
            panel.style.left       = '0';
            panel.style.width      = '100vw';
            panel.style.height     = '100vh';
            panel.style.zIndex     = '9999';
            panel.style.background = '#1a1d20';
            panel.style.padding    = '15px';
            if (container) container.style.height = 'calc(100vh - 75px)';
            if (icon) { icon.classList.remove('bi-fullscreen'); icon.classList.add('bi-fullscreen-exit'); }
            document.body.style.overflow = 'hidden';
        } else {
            panel.style.position   = '';
            panel.style.top        = '';
            panel.style.left       = '';
            panel.style.width      = '';
            panel.style.height     = '';
            panel.style.zIndex     = '';
            panel.style.background = '';
            panel.style.padding    = '';
            if (container) container.style.height = '680px';
            if (icon) { icon.classList.remove('bi-fullscreen-exit'); icon.classList.add('bi-fullscreen'); }
            document.body.style.overflow = '';
        }
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && isFullscreen) toggleFullscreen();
    });

    function loadDocxPreview() {
        if (!previewUrl) return;
        const docxTarget = document.getElementById('docxContainer');
        if (!docxTarget) return;

        fetch(previewUrl)
            .then(res => {
                if (!res.ok) throw new Error('HTTP error ' + res.status);
                return res.arrayBuffer();
            })
            .then(buffer => {
                docxRendered = true;
                if (window.docx && typeof docx.renderAsync === 'function') {
                    docx.renderAsync(buffer, docxTarget, null, {
                        className: "docx-doc-page",
                        inWrapper: true,
                        ignoreWidth: false,
                        ignoreHeight: false,
                        breakPages: true,
                        experimental: true
                    }).then(() => {
                        hideLoader();
                    }).catch(err => {
                        console.warn("docx-preview failed, falling back to mammoth:", err);
                        renderMammothFallback(buffer);
                    });
                } else {
                    renderMammothFallback(buffer);
                }
            })
            .catch(err => {
                console.error("Docx load error:", err);
                showDocxError("Failed to fetch document: " + err.message);
            });
    }

    function renderMammothFallback(buffer) {
        const docxTarget = document.getElementById('docxContainer');
        if (window.mammoth && typeof mammoth.convertToHtml === 'function') {
            mammoth.convertToHtml({ arrayBuffer: buffer })
                .then(result => {
                    docxTarget.innerHTML = `
                        <div class="mx-auto bg-white p-5 shadow-sm rounded my-2" style="max-width: 850px; min-height: 500px; color: #212529; font-family: Calibri, Arial, sans-serif; line-height: 1.7;">
                            ${result.value}
                        </div>
                    `;
                    hideLoader();
                })
                .catch(err => {
                    showDocxError("Could not render document. Please click Download to view.");
                });
        } else {
            showDocxError("Document preview library unavailable. Please click Download to view.");
        }
    }

    function showDocxError(msg) {
        const docxTarget = document.getElementById('docxContainer');
        if (docxTarget) {
            docxTarget.innerHTML = `
                <div class="alert alert-warning m-4 d-flex align-items-center gap-3">
                    <i class="bi bi-exclamation-circle-fill text-warning fs-3"></i>
                    <div>
                        <strong class="d-block">Browser preview unavailable for this file</strong>
                        <span class="small text-muted">${msg}</span>
                    </div>
                </div>
            `;
        }
        hideLoader();
    }

    // Initialize immediately on DOM ready
    document.addEventListener('DOMContentLoaded', function () {
        if (isDocx) {
            loadDocxPreview();
        } else if (!isPdf && !isImage) {
            hideLoader();
        } else if (isPdf) {
            setTimeout(hideLoader, 3000);
        }
    });
</script>
<style>
    /* Styling docx-preview paper pages */
    .docx-wrapper {
        background: transparent !important;
        padding: 15px 0 !important;
    }
    .docx-wrapper > section.docx {
        background: #ffffff !important;
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.12) !important;
        margin: 0 auto 25px auto !important;
        padding: 50px 60px !important;
        border-radius: 4px;
    }
    #docxContainer table {
        border-collapse: collapse;
        width: 100%;
        margin-bottom: 1rem;
    }
    #docxContainer table, #docxContainer th, #docxContainer td {
        border: 1px solid #dee2e6;
        padding: 6px 10px;
    }
</style>
@endpush
