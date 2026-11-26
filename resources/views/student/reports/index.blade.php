@extends('layouts.app')

@section('title', 'Progress Reports - OJT System')
@section('page-title', 'My Progress Reports')

@section('content')
<div class="container-fluid">
    <!-- Header with Action -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h4 class="mb-0 text-primary fw-bold"><i class="bi bi-file-earmark-pdf me-1"></i> Weekly & Monthly Progress Reports</h4>
            <small class="text-muted">Submit and manage your regular OJT progress reports for supervisor review</small>
        </div>
        <div class="col-md-4 text-end">
            @if(auth()->user()->status !== 'inactive')
                @if(!isset($hasCompany) || $hasCompany)
                    <a href="{{ route('student.reports.create') }}" class="btn btn-primary btn-sm px-3 shadow-sm">
                        <i class="bi bi-plus-circle me-1"></i> Submit Progress Report
                    </a>
                @else
                    <button class="btn btn-secondary btn-sm px-3 shadow-sm" disabled title="Company assignment required">
                        <i class="bi bi-lock-fill me-1"></i> Awaiting Company Assignment
                    </button>
                @endif
            @endif
        </div>
    </div>

    @if(isset($hasCompany) && !$hasCompany)
        <div class="alert alert-warning d-flex align-items-center mb-4" style="background-color: #fff8e6; border-left: 4px solid #f59e0b; padding: 14px 18px; border-radius: 8px;">
            <i class="bi bi-exclamation-triangle-fill text-warning fs-4 me-3"></i>
            <div>
                <strong style="color: #92400e;">Company Assignment Required</strong>
                <p class="mb-0 text-muted small">You are not currently assigned to an OJT partner company. You will be able to submit weekly/monthly progress reports once your coordinator assigns your company placement.</p>
            </div>
        </div>
    @endif

    @if($reports && $reports->count())
        <div class="card shadow-sm border-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="padding: 12px 16px;">Type</th>
                            <th style="padding: 12px 16px;">Period Covered</th>
                            <th style="padding: 12px 16px;">Submitted On</th>
                            <th style="padding: 12px 16px;">Submitted Document</th>
                            <th style="padding: 12px 16px;">Status</th>
                            <th style="padding: 12px 16px;" class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($reports as $report)
                            <tr>
                                <td style="padding: 12px 16px;">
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
                                <td style="padding: 12px 16px;">
                                    @if($report->report_period_start && $report->report_period_end)
                                        <span class="fw-semibold">{{ $report->report_period_start->format('M d') }} &mdash; {{ $report->report_period_end->format('M d, Y') }}</span>
                                    @else
                                        <span class="text-muted">N/A</span>
                                    @endif
                                </td>
                                <td style="padding: 12px 16px;">
                                    <span class="text-muted small">{{ $report->created_at->format('M d, Y') }}</span>
                                </td>
                                <td style="padding: 12px 16px;">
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
                                        <small class="text-muted">{{ Str::limit($report->accomplishments, 40) }}</small>
                                    @endif
                                </td>
                                <td style="padding: 12px 16px;">
                                    @if($report->status === 'approved')
                                        <span class="badge bg-success"><i class="bi bi-check-circle-fill me-1"></i> Approved</span>
                                    @elseif($report->status === 'rejected')
                                        <span class="badge bg-danger"><i class="bi bi-x-circle-fill me-1"></i> Rejected</span>
                                    @elseif($report->status === 'submitted')
                                        <span class="badge bg-info text-dark"><i class="bi bi-clock-history me-1"></i> Under Review</span>
                                    @else
                                        <span class="badge bg-secondary">{{ ucfirst($report->status) }}</span>
                                    @endif
                                </td>
                                <td style="padding: 12px 16px;" class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <a href="{{ route('student.reports.show', $report->id) }}" class="btn btn-sm btn-outline-primary" title="View Details">
                                            <i class="bi bi-eye"></i> View
                                        </a>
                                        @if($report->hasFile())
                                            <a href="{{ route('student.reports.download', $report->id) }}" class="btn btn-sm btn-outline-secondary" title="Download Document">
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
        </div>
    @else
        <div class="card text-center py-5 border-0 shadow-sm">
            <div class="card-body">
                <i class="bi bi-file-earmark-arrow-up text-primary" style="font-size: 3.5rem;"></i>
                <h5 class="text-dark fw-bold mt-3">No Progress Reports Submitted Yet</h5>
                <p class="text-muted small">Upload your weekly or monthly progress reports as PDF or DOCX files for your supervisor and coordinator to review.</p>
                <div class="mt-3">
                    @if(!isset($hasCompany) || $hasCompany)
                        <a href="{{ route('student.reports.create') }}" class="btn btn-primary px-4">
                            <i class="bi bi-plus-circle me-1"></i> Submit First Report
                        </a>
                    @else
                        <button class="btn btn-secondary px-4" disabled title="Company assignment required">
                            <i class="bi bi-lock-fill me-1"></i> Awaiting Company Assignment
                        </button>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
