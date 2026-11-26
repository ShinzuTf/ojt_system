@extends('layouts.app')

@section('title', 'Trainee Report Details - OJT System')
@section('page-title', 'Trainee Progress Report')

@section('content')
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
                    <div>
                        <h5 class="mb-0 text-primary fw-semibold">
                            <i class="bi bi-file-earmark-text me-1"></i>
                            {{ ucfirst($report->report_type) }} Report &mdash; {{ $report->submittedBy?->full_name ?? ($report->submittedBy?->fname . ' ' . $report->submittedBy?->lname) }}
                        </h5>
                        <small class="text-muted">
                            Period: {{ $report->report_period_start ? $report->report_period_start->format('M d, Y') : 'N/A' }} &mdash; {{ $report->report_period_end ? $report->report_period_end->format('M d, Y') : 'N/A' }}
                        </small>
                    </div>
                    <a href="{{ route('supervisor.reports.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-left"></i> Back to Reports
                    </a>
                </div>
                <div class="card-body p-4">
                    <!-- Trainee & Report Meta -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-3 col-sm-6">
                            <div class="p-3 bg-light rounded-3 border">
                                <small class="text-muted d-block fw-semibold mb-1">Trainee</small>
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
                        <label class="form-label text-muted fw-bold small text-uppercase mb-2">Submitted Report Document</label>
                        
                        @if($report->hasFile())
                            <div class="p-3 rounded-3 border bg-light d-flex flex-wrap justify-content-between align-items-center gap-3">
                                <div class="d-flex align-items-center gap-3">
                                    <div style="font-size: 2.5rem;">
                                        @if($report->isPdf())
                                            <i class="bi bi-file-earmark-pdf-fill text-danger"></i>
                                        @else
                                            <i class="bi bi-file-earmark-word-fill text-primary"></i>
                                        @endif
                                    </div>
                                    <div>
                                        <h6 class="mb-0 fw-bold text-dark">{{ $report->original_file_name }}</h6>
                                        <div class="text-muted small">
                                            <span class="badge bg-secondary-subtle text-secondary border uppercase">{{ strtoupper($report->file_type ?? 'DOC') }}</span>
                                            Uploaded by trainee
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex gap-2">
                                    <a href="{{ route('supervisor.reports.download', $report->id) }}" class="btn btn-primary btn-sm px-3">
                                        <i class="bi bi-download me-1"></i> Download Document
                                    </a>
                                    @if($report->file_url && $report->isPdf())
                                        <a href="{{ $report->file_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary btn-sm">
                                            <i class="bi bi-box-arrow-up-right me-1"></i> Open in Tab
                                        </a>
                                    @endif
                                </div>
                            </div>

                            <!-- PDF Inline Document Preview -->
                            @if($report->isPdf() && $report->file_url)
                                <div class="mt-3">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="small fw-semibold text-muted"><i class="bi bi-eye"></i> Document Preview</span>
                                    </div>
                                    <div class="rounded border overflow-hidden shadow-sm" style="height: 550px;">
                                        <iframe src="{{ $report->file_url }}" width="100%" height="100%" style="border: none;"></iframe>
                                    </div>
                                </div>
                            @endif
                        @else
                            <div class="alert alert-warning py-2 mb-0">
                                <i class="bi bi-exclamation-triangle me-1"></i> No file attachment found on the server for this report.
                            </div>
                        @endif
                    </div>

                    <!-- Trainee Remarks if any -->
                    @if($report->accomplishments && !str_starts_with($report->accomplishments, 'Submitted file:'))
                        <div class="mb-4 pb-4 border-bottom">
                            <label class="form-label text-muted fw-bold small text-uppercase mb-2">Trainee Notes / Remarks</label>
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
                    @if($report->status === 'submitted')
                        <div class="mt-4 pt-2">
                            <h6 class="fw-bold text-dark mb-3">Supervisor Evaluation</h6>
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <form method="POST" action="{{ route('supervisor.reports.approve', $report->id) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-success w-100 py-2 fw-semibold">
                                            <i class="bi bi-check-lg me-1"></i> Approve Report
                                        </button>
                                    </form>
                                </div>
                                <div class="col-md-6">
                                    <button type="button" class="btn btn-danger w-100 py-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#rejectModal">
                                        <i class="bi bi-x-lg me-1"></i> Reject with Feedback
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
        <form method="POST" action="{{ route('supervisor.reports.reject', $report->id) }}" class="modal-content">
            @csrf
            <div class="modal-header bg-danger text-white py-2">
                <h6 class="modal-title fw-bold"><i class="bi bi-x-circle me-1"></i> Reject Report Submission</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="comments" class="form-label fw-semibold small">Feedback for Trainee <span class="text-danger">*</span></label>
                    <textarea name="reviewer_comments" id="comments" class="form-control" rows="4" placeholder="Explain what revisions or details are needed..." required></textarea>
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
