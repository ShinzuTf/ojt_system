@extends('layouts.app')

@section('title', 'Report Details - OJT System')
@section('page-title', 'Progress Report Details')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
                    <div>
                        <h5 class="mb-0 text-primary fw-semibold">
                            @if($report->report_type === 'weekly')
                                <i class="bi bi-calendar-week me-1"></i> Weekly Progress Report
                            @else
                                <i class="bi bi-calendar-month me-1"></i> Monthly Progress Report
                            @endif
                        </h5>
                        <small class="text-muted">
                            Period: {{ $report->report_period_start->format('M d, Y') }} &mdash; {{ $report->report_period_end->format('M d, Y') }}
                        </small>
                    </div>
                    <a href="{{ route('student.reports.index') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-left"></i> Back to Reports
                    </a>
                </div>
                <div class="card-body p-4">
                    <!-- Status & Metadata Badges -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-3 col-sm-6">
                            <div class="p-3 bg-light rounded-3 border">
                                <small class="text-muted d-block fw-semibold mb-1">Status</small>
                                @if($report->status === 'approved')
                                    <span class="badge bg-success px-2 py-1"><i class="bi bi-check-circle-fill me-1"></i> Approved</span>
                                @elseif($report->status === 'rejected')
                                    <span class="badge bg-danger px-2 py-1"><i class="bi bi-x-circle-fill me-1"></i> Rejected</span>
                                @elseif($report->status === 'submitted')
                                    <span class="badge bg-info text-dark px-2 py-1"><i class="bi bi-clock-history me-1"></i> Under Review</span>
                                @else
                                    <span class="badge bg-secondary px-2 py-1">{{ ucfirst($report->status) }}</span>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <div class="p-3 bg-light rounded-3 border">
                                <small class="text-muted d-block fw-semibold mb-1">Report Type</small>
                                <strong class="text-dark">{{ ucfirst($report->report_type) }} Report</strong>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <div class="p-3 bg-light rounded-3 border">
                                <small class="text-muted d-block fw-semibold mb-1">Period Start</small>
                                <strong class="text-dark">{{ $report->report_period_start->format('M d, Y') }}</strong>
                            </div>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <div class="p-3 bg-light rounded-3 border">
                                <small class="text-muted d-block fw-semibold mb-1">Period End</small>
                                <strong class="text-dark">{{ $report->report_period_end->format('M d, Y') }}</strong>
                            </div>
                        </div>
                    </div>

                    <!-- Submitted File Section -->
                    <div class="mb-4 pb-4 border-bottom">
                        <label class="form-label text-muted fw-bold small text-uppercase mb-2">Submitted Report Document</label>
                        
                        @if($report->hasFile())
                            <div class="p-3 rounded-3 border bg-light d-flex flex-wrap justify-content-between align-items-center gap-3">
                                <div class="d-flex align-items-center gap-3">
                                    <div style="font-size: 2.4rem;">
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
                                            Submitted on {{ $report->created_at->format('M d, Y h:i A') }}
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex gap-2">
                                    <a href="{{ route('student.reports.download', $report->id) }}" class="btn btn-primary btn-sm px-3">
                                        <i class="bi bi-download me-1"></i> Download File
                                    </a>
                                    @if($report->file_url && $report->isPdf())
                                        <a href="{{ $report->file_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary btn-sm">
                                            <i class="bi bi-box-arrow-up-right me-1"></i> Open in New Tab
                                        </a>
                                    @endif
                                </div>
                            </div>

                            <!-- PDF Inline Document Viewer -->
                            @if($report->isPdf() && $report->file_url)
                                <div class="mt-3">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="small fw-semibold text-muted"><i class="bi bi-eye"></i> Document Preview</span>
                                    </div>
                                    <div class="rounded border overflow-hidden shadow-sm" style="height: 520px;">
                                        <iframe src="{{ $report->file_url }}" width="100%" height="100%" style="border: none;"></iframe>
                                    </div>
                                </div>
                            @endif
                        @else
                            <div class="alert alert-warning py-2 mb-0">
                                <i class="bi bi-exclamation-triangle me-1"></i> No file attachment found for this report.
                            </div>
                        @endif
                    </div>

                    <!-- Student Summary / Remarks if any -->
                    @if($report->accomplishments && !str_starts_with($report->accomplishments, 'Submitted file:'))
                        <div class="mb-4 pb-4 border-bottom">
                            <label class="form-label text-muted fw-bold small text-uppercase mb-2">Student Remarks / Summary</label>
                            <div class="p-3 bg-light rounded border text-dark" style="line-height: 1.6; white-space: pre-line;">
                                {{ $report->accomplishments }}
                            </div>
                        </div>
                    @endif

                    <!-- Reviewer Feedback -->
                    @if($report->reviewed_by)
                        <div class="mb-4 pb-4 border-bottom">
                            <label class="form-label text-muted fw-bold small text-uppercase mb-2">Reviewer Feedback</label>
                            <div class="p-3 rounded border {{ $report->status === 'approved' ? 'bg-success-subtle border-success-subtle' : 'bg-danger-subtle border-danger-subtle' }}">
                                <div class="mb-2">
                                    <strong>Reviewed By:</strong> {{ $report->reviewedBy?->full_name ?? ($report->reviewedBy?->fname . ' ' . $report->reviewedBy?->lname) }}
                                    <span class="text-muted ms-2 small">({{ $report->reviewed_at?->format('M d, Y h:i A') }})</span>
                                </div>
                                @if($report->reviewer_comments)
                                    <div>
                                        <strong>Comments:</strong>
                                        <p class="mt-1 mb-0">{{ $report->reviewer_comments }}</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif

                    <div class="d-flex justify-content-end">
                        <a href="{{ route('student.reports.index') }}" class="btn btn-outline-secondary">
                            Back to All Reports
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
