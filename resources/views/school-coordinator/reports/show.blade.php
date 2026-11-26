@extends('layouts.app')

@section('title', 'Review Report - School Coordinator')
@section('page-title', 'Report Details')

@section('content')
<div class="container-fluid">
    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <a href="{{ route('school-coordinator.reports.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                <i class="bi bi-arrow-left me-1"></i> Back to Reports
            </a>
            <h3 class="fw-bold mb-0 text-dark">
                {{ ucfirst($report->report_type) }} Progress Report &mdash; {{ $report->submittedBy?->full_name }}
            </h3>
        </div>
        <div>
            @if($report->status === 'approved')
                <span class="badge bg-success fs-6 px-3 py-2"><i class="bi bi-check-circle-fill me-1"></i> Accepted</span>
            @elseif($report->status === 'rejected')
                <span class="badge bg-danger fs-6 px-3 py-2"><i class="bi bi-x-circle-fill me-1"></i> Rejected</span>
            @else
                <span class="badge bg-warning text-dark fs-6 px-3 py-2"><i class="bi bi-clock-history me-1"></i> Pending</span>
            @endif
        </div>
    </div>

    <div class="row g-4">
        {{-- Left: Report Details & Narrative --}}
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 mb-4" style="border-radius:12px;">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="mb-0 fw-bold text-primary"><i class="bi bi-file-earmark-text me-2"></i> Report Overview</h5>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3 mb-4">
                        <div class="col-sm-6">
                            <label class="text-muted small d-block">Student Name</label>
                            <span class="fw-bold text-dark">{{ $report->submittedBy?->full_name }}</span>
                        </div>
                        <div class="col-sm-6">
                            <label class="text-muted small d-block">Student Number</label>
                            <span class="fw-semibold text-dark">{{ $report->submittedBy?->ojtInfo?->student_number ?? 'N/A' }}</span>
                        </div>
                        <div class="col-sm-6">
                            <label class="text-muted small d-block">Course & Year</label>
                            <span class="fw-semibold text-dark">{{ $report->submittedBy?->ojtInfo?->course ?? 'BSIT' }}</span>
                        </div>
                        <div class="col-sm-6">
                            <label class="text-muted small d-block">Assigned Company</label>
                            <span class="fw-semibold text-dark">{{ $report->submittedBy?->ojtInfo?->company_name ?? 'N/A' }}</span>
                        </div>
                        <div class="col-sm-6">
                            <label class="text-muted small d-block">Report Period Covered</label>
                            <span class="fw-semibold text-dark">
                                {{ $report->report_period_start ? $report->report_period_start->format('M d, Y') : 'N/A' }} &mdash; 
                                {{ $report->report_period_end ? $report->report_period_end->format('M d, Y') : 'N/A' }}
                            </span>
                        </div>
                        <div class="col-sm-6">
                            <label class="text-muted small d-block">Submission Date</label>
                            <span class="fw-semibold text-dark">{{ $report->created_at->format('F d, Y - h:i A') }}</span>
                        </div>
                    </div>

                    @if($report->summary || $report->tasks_completed)
                        <div class="mb-4">
                            <h6 class="fw-bold text-dark mb-2">Summary of Activities / Tasks</h6>
                            <div class="p-3 bg-light rounded-3 text-dark">
                                {!! nl2br(e($report->summary ?? $report->tasks_completed)) !!}
                            </div>
                        </div>
                    @endif

                    @if($report->learning_points)
                        <div class="mb-4">
                            <h6 class="fw-bold text-dark mb-2">Key Learnings & Reflections</h6>
                            <div class="p-3 bg-light rounded-3 text-dark">
                                {!! nl2br(e($report->learning_points)) !!}
                            </div>
                        </div>
                    @endif

                    {{-- Attached File --}}
                    @if($report->hasFile())
                        <div class="border rounded-3 p-3 bg-light d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div class="d-flex align-items-center gap-3">
                                @if($report->isPdf())
                                    <i class="bi bi-file-earmark-pdf-fill text-danger fs-2"></i>
                                @else
                                    <i class="bi bi-file-earmark-word-fill text-primary fs-2"></i>
                                @endif
                                <div>
                                    <strong class="d-block text-dark">{{ $report->original_file_name ?? basename($report->file_path) }}</strong>
                                    <small class="text-muted">{{ strtoupper($report->file_type ?? 'DOC') }} Document</small>
                                </div>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="{{ route('school-coordinator.reports.preview', $report->id) }}" target="_blank" class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-eye me-1"></i> Preview
                                </a>
                                <a href="{{ route('school-coordinator.reports.download', $report->id) }}" class="btn btn-primary btn-sm">
                                    <i class="bi bi-download me-1"></i> Download
                                </a>
                            </div>
                        </div>
                    @else
                        <div class="alert alert-secondary mb-0">No document attachment uploaded with this report submission.</div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Right: Decision / Review Status Box (View Only) --}}
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 mb-4" style="border-radius:12px;">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="mb-0 fw-bold"><i class="bi bi-clipboard-check me-2 text-primary"></i> Report Status</h5>
                </div>
                <div class="card-body p-4">
                    @if(in_array($report->status, ['pending', 'submitted']))
                        <div class="alert alert-warning mb-0">
                            <i class="bi bi-clock-history me-1"></i> This report is currently <strong>Pending</strong> review by the Company Coordinator.
                        </div>
                    @else
                        <div class="alert {{ $report->status === 'approved' ? 'alert-success' : 'alert-danger' }} mb-3">
                            <i class="bi {{ $report->status === 'approved' ? 'bi-check-circle-fill' : 'bi-x-circle-fill' }} me-1"></i>
                            {{ $report->status === 'approved' ? 'Accepted by Company Coordinator' : 'Rejected by Company Coordinator' }}
                        </div>
                        <div class="mb-3">
                            <label class="text-muted small d-block">Reviewed By</label>
                            <span class="fw-bold text-dark">{{ $report->reviewedBy?->full_name ?? 'Company Coordinator' }}</span>
                        </div>
                        <div class="mb-3">
                            <label class="text-muted small d-block">Reviewed On</label>
                            <span class="fw-semibold text-dark">{{ $report->reviewed_at ? \Carbon\Carbon::parse($report->reviewed_at)->format('F d, Y - h:i A') : 'N/A' }}</span>
                        </div>
                        @if($report->reviewer_comments)
                            <div class="mb-0">
                                <label class="text-muted small d-block">Company Coordinator Remarks</label>
                                <div class="p-3 bg-light rounded-3 text-dark small">
                                    {{ $report->reviewer_comments }}
                                </div>
                            </div>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
