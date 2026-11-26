@extends('layouts.app')

@section('title', 'OJT Progress Reports - OJT System')
@section('page-title', 'OJT Progress Reports')

@section('content')
<div class="container-fluid">
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
            <div>
                <h5 class="mb-0 text-primary fw-semibold"><i class="bi bi-file-earmark-text me-1"></i> Student Progress Reports</h5>
                <small class="text-muted">Review weekly and monthly document submissions from trainees</small>
            </div>
            <span class="badge bg-light text-secondary border px-3 py-2">
                Total: {{ $reports->total() }}
            </span>
        </div>
        <div class="card-body p-4">
            <!-- Filters and Search -->
            <form method="GET" action="{{ route('coordinator.reports.index') }}" class="row g-2 mb-4" data-auto-submit="true">
                <div class="col-md-3">
                    <input type="text" name="search" class="form-control" placeholder="Search by student name..." value="{{ request('search') }}">
                </div>
                <div class="col-md-3">
                    <select name="report_type" class="form-select">
                        <option value="">All Report Types</option>
                        <option value="weekly" {{ request('report_type') === 'weekly' ? 'selected' : '' }}>Weekly Progress Reports</option>
                        <option value="monthly" {{ request('report_type') === 'monthly' ? 'selected' : '' }}>Monthly Progress Reports</option>
                        <option value="compilation" {{ request('report_type') === 'compilation' ? 'selected' : '' }}>OJT Compilation Reports</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">All Statuses</option>
                        <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Accepted</option>
                        <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search me-1"></i> Filter</button>
                </div>
                <div class="col-md-1">
                    <a href="{{ route('coordinator.reports.index') }}" class="btn btn-outline-secondary w-100">Reset</a>
                </div>
            </form>

            @if($reports && $reports->count())
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Student</th>
                                <th>Report Type</th>
                                <th>Period Covered</th>
                                <th>Submitted Document</th>
                                <th>Submitted On</th>
                                <th>Status</th>
                                <th class="text-end" style="min-width: 140px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($reports as $report)
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $report->submittedBy?->full_name ?? ($report->submittedBy?->fname . ' ' . $report->submittedBy?->lname) }}</div>
                                        <small class="text-muted">{{ $report->submittedBy?->student_number }}</small>
                                    </td>
                                    <td>
                                        @if($report->report_type === 'weekly')
                                            <span class="badge bg-info-subtle text-info border border-info-subtle px-2 py-1">
                                                <i class="bi bi-calendar-week me-1"></i> Weekly
                                            </span>
                                        @elseif($report->report_type === 'compilation')
                                            <span class="badge bg-primary px-2 py-1">
                                                <i class="bi bi-patch-check-fill me-1"></i> Compilation
                                            </span>
                                        @else
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1">
                                                <i class="bi bi-calendar-month me-1"></i> Monthly
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="fw-semibold">{{ $report->report_period_start ? $report->report_period_start->format('M d') : 'N/A' }} &mdash; {{ $report->report_period_end ? $report->report_period_end->format('M d, Y') : 'N/A' }}</span>
                                    </td>
                                    <td>
                                        @if($report->hasFile())
                                            <div class="d-flex align-items-center gap-2">
                                                @if($report->isPdf())
                                                    <i class="bi bi-file-earmark-pdf-fill text-danger fs-5"></i>
                                                @else
                                                    <i class="bi bi-file-earmark-word-fill text-primary fs-5"></i>
                                                @endif
                                                <div class="text-truncate" style="max-width: 220px;" title="{{ $report->original_file_name }}">
                                                    <span class="small fw-semibold text-dark">{{ $report->original_file_name }}</span>
                                                </div>
                                            </div>
                                        @else
                                            <span class="text-muted small">No file</span>
                                        @endif
                                    </td>
                                    <td>
                                        <small class="text-muted">{{ $report->created_at->format('M d, Y') }}</small>
                                    </td>
                                    <td>
                                        @if($report->status === 'approved')
                                            <span class="badge bg-success"><i class="bi bi-check-circle-fill me-1"></i> Accepted</span>
                                        @elseif($report->status === 'rejected')
                                            <span class="badge bg-danger"><i class="bi bi-x-circle-fill me-1"></i> Rejected</span>
                                        @else
                                            <span class="badge bg-warning text-dark"><i class="bi bi-clock-history me-1"></i> Pending</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            <a href="{{ route('coordinator.reports.show', $report) }}" class="btn btn-sm btn-outline-primary" title="Review Report Details">
                                                <i class="bi bi-eye me-1"></i> Review
                                            </a>
                                            @if(in_array($report->status, ['submitted', 'pending']))
                                                <form action="{{ route('coordinator.reports.approve', $report->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Approve this student report?');">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-success" title="Approve Report">
                                                        <i class="bi bi-check-lg"></i>
                                                    </button>
                                                </form>
                                                <button type="button" class="btn btn-sm btn-outline-danger" title="Reject Report" data-bs-toggle="modal" data-bs-target="#rejectModal{{ $report->id }}">
                                                    <i class="bi bi-x-lg"></i>
                                                </button>
                                            @endif
                                            @if($report->hasFile())
                                                <a href="{{ route('coordinator.reports.download', $report) }}" class="btn btn-sm btn-outline-secondary" title="Download Document">
                                                    <i class="bi bi-download"></i>
                                                </a>
                                            @endif
                                        </div>

                                        {{-- Quick Reject Modal --}}
                                        @if(in_array($report->status, ['submitted', 'pending']))
                                            <div class="modal fade" id="rejectModal{{ $report->id }}" tabindex="-1" aria-hidden="true">
                                                <div class="modal-dialog text-start">
                                                    <form method="POST" action="{{ route('coordinator.reports.reject', $report->id) }}" class="modal-content">
                                                        @csrf
                                                        <div class="modal-header bg-danger text-white py-2">
                                                            <h6 class="modal-title fw-bold"><i class="bi bi-x-circle me-1"></i> Reject Report Submission</h6>
                                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <p class="small text-muted mb-2">Provide feedback for why this report is being rejected:</p>
                                                            <div class="mb-3">
                                                                <label class="form-label fw-semibold small">Feedback / Reason for Rejection <span class="text-danger">*</span></label>
                                                                <textarea name="reviewer_comments" class="form-control" rows="4" placeholder="Explain what is missing or needs revision (min 10 characters)..." required minlength="10"></textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer py-2">
                                                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="submit" class="btn btn-danger btn-sm">Confirm Rejection</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                
                <div class="p-3 border-top">
                    {{ $reports->links('pagination::bootstrap-5') }}
                </div>
            @else
                <div class="text-center text-muted py-5">
                    <i class="bi bi-file-earmark-x fs-1 text-secondary"></i>
                    <h6 class="mt-3 fw-bold">No progress reports found</h6>
                    <p class="text-muted small mb-0">Trainee weekly and monthly report uploads will appear here.</p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
