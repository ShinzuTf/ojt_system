@extends('layouts.app')

@section('title', 'Student Progress Reports - School Coordinator')
@section('page-title', 'Student Reports Review')

@section('content')
<div class="container-fluid">
    <div class="card shadow-sm border-0 mb-4" style="border-radius:12px;">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom flex-wrap gap-2">
            <div>
                <h5 class="mb-0 text-primary fw-bold"><i class="bi bi-file-earmark-check me-2"></i> Student Progress Reports</h5>
                <small class="text-muted">View weekly and monthly progress report statuses (accepted or rejected by Company Coordinator)</small>
            </div>
            <span class="badge bg-light text-secondary border px-3 py-2">
                Total Submissions: {{ $reports->total() }}
            </span>
        </div>
        <div class="card-body p-4">
            {{-- Filters and Search Form --}}
            <form method="GET" action="{{ route('school-coordinator.reports.index') }}" class="row g-2 mb-4">
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control" placeholder="Search by student name..." value="{{ $search }}">
                </div>
                <div class="col-md-3">
                    <select name="report_type" class="form-select">
                        <option value="">All Report Types</option>
                        <option value="weekly" {{ $reportType === 'weekly' ? 'selected' : '' }}>Weekly Progress Reports</option>
                        <option value="monthly" {{ $reportType === 'monthly' ? 'selected' : '' }}>Monthly Progress Reports</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">All Statuses</option>
                        <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="approved" {{ $status === 'approved' ? 'selected' : '' }}>Accepted</option>
                        <option value="rejected" {{ $status === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search"></i></button>
                </div>
                <div class="col-md-1">
                    <a href="{{ route('school-coordinator.reports.index') }}" class="btn btn-outline-secondary w-100" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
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
                                <th>Attachment</th>
                                <th>Submitted On</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($reports as $report)
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $report->submittedBy?->full_name ?? ($report->submittedBy?->fname . ' ' . $report->submittedBy?->lname) }}</div>
                                        <small class="text-muted">{{ $report->submittedBy?->ojtInfo?->student_number ?? $report->submittedBy?->email }}</small>
                                    </td>
                                    <td>
                                        @if($report->report_type === 'weekly')
                                            <span class="badge bg-info-subtle text-info border border-info-subtle px-2 py-1">
                                                <i class="bi bi-calendar-week me-1"></i> Weekly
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
                                                <div class="text-truncate" style="max-width: 180px;" title="{{ $report->original_file_name }}">
                                                    <a href="{{ route('school-coordinator.reports.download', $report->id) }}" class="small fw-semibold text-dark text-decoration-none">
                                                        {{ $report->original_file_name }}
                                                    </a>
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
                                        <div class="d-flex justify-content-end gap-1">
                                            <a href="{{ route('school-coordinator.reports.show', $report->id) }}" class="btn btn-sm btn-outline-primary" title="View Report Details">
                                                <i class="bi bi-eye me-1"></i> View
                                            </a>
                                            @if($report->hasFile())
                                                <a href="{{ route('school-coordinator.reports.download', $report->id) }}" class="btn btn-sm btn-outline-secondary" title="Download Document">
                                                    <i class="bi bi-download"></i>
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    {{ $reports->links('pagination::bootstrap-5') }}
                </div>
            @else
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-file-earmark-x fs-1 d-block mb-3 text-secondary"></i>
                    <h5>No reports found</h5>
                    <p class="small">No progress reports match the current filter selection.</p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
