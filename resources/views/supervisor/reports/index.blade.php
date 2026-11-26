@extends('layouts.app')

@section('title', 'Report Review - OJT System')
@section('page-title', 'Progress Reports for Review')

@section('content')
<div class="container-fluid">
    <div class="card mb-4 border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
            <h5 class="mb-0 text-primary fw-semibold"><i class="bi bi-file-earmark-text me-1"></i> Trainee Progress Reports for Review</h5>
            <span class="badge bg-light text-secondary border px-3 py-2">
                Pending: {{ $reports->total() }}
            </span>
        </div>
        <div class="card-body p-0">
            @if($reports && $reports->count())
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Trainee</th>
                                <th>Report Type</th>
                                <th>Period Covered</th>
                                <th>Submitted File</th>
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
                                        <span class="badge bg-warning text-dark"><i class="bi bi-clock-history me-1"></i> Pending Review</span>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            <a href="{{ route('supervisor.reports.show', $report->id) }}" class="btn btn-sm btn-primary">
                                                <i class="bi bi-eye me-1"></i> Review
                                            </a>
                                            @if($report->hasFile())
                                                <a href="{{ route('supervisor.reports.download', $report->id) }}" class="btn btn-sm btn-outline-secondary" title="Download Document">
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
                
                <div class="p-3 border-top">
                    {{ $reports->links('pagination::bootstrap-5') }}
                </div>
            @else
                <div class="text-center text-muted py-5">
                    <i class="bi bi-check-circle text-success" style="font-size: 3rem;"></i>
                    <h6 class="mt-3 fw-bold">No pending progress reports</h6>
                    <small class="text-muted">All trainee weekly and monthly reports have been reviewed.</small>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
