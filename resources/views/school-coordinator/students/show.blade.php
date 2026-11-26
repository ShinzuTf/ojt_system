@extends('layouts.app')

@section('title', $student->full_name . ' - Student Profile')
@section('page-title', 'Student Profile')

@section('content')
<div class="container-fluid">
    {{-- Header Banner --}}
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-body p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <div class="d-flex align-items-center gap-2">
                    <h4 class="mb-0 text-dark fw-bold">
                        <i class="bi bi-person-badge text-primary me-1"></i>
                        {{ $student->full_name }}
                    </h4>
                    <span class="badge bg-{{ $placement?->status === 'active' ? 'success' : ($placement?->status === 'completed' ? 'primary' : 'secondary') }} px-2 py-1">
                        {{ ucfirst($placement?->status ?? 'Unassigned') }}
                    </span>
                </div>
                <div class="text-muted small mt-1">
                    Student Number: <code class="fw-semibold">{{ $student->ojtInfo?->student_number ?? 'Not set' }}</code>
                    <span class="mx-2">•</span>
                    Program: <span class="fw-semibold text-secondary">{{ $student->ojtInfo?->course ?? 'BSIT/BSCS' }}</span>
                    @if($student->ojtInfo?->year_level)
                        <span class="mx-2">•</span>
                        <span class="text-secondary">{{ $student->ojtInfo->year_level }}</span>
                    @endif
                    @if($student->email)
                        <span class="mx-2">•</span>
                        <span><i class="bi bi-envelope me-1"></i>{{ $student->email }}</span>
                    @endif
                </div>
            </div>
            <div>
                <a href="{{ url()->previous() != url()->current() ? url()->previous() : route('school-coordinator.students.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Back
                </a>
            </div>
        </div>
    </div>

    {{-- Main 3-Column Balanced Grid (Tight & Zero Excess Space) --}}
    <div class="row g-3 align-items-stretch">
        {{-- Column 1: Placement Info & Submitted Reports --}}
        <div class="col-lg-4 d-flex flex-column gap-3">
            {{-- Placement Info Card --}}
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-semibold text-primary">
                        <i class="bi bi-briefcase me-1"></i> Placement Information
                    </h6>
                    <div class="d-flex align-items-center gap-1">
                        <span class="badge bg-light text-secondary border">Company Info</span>
                    </div>
                </div>
                <div class="card-body p-3">
                    @if($placement)
                        <div class="mb-2 pb-2 border-bottom">
                            <small class="text-muted d-block" style="font-size:0.75rem;">Company Assigned</small>
                            <span class="fw-bold text-dark fs-6">{{ $placement->company_display_name }}</span>
                        </div>
                        <div class="mb-2 pb-2 border-bottom">
                            <small class="text-muted d-block" style="font-size:0.75rem;">Supervisor / Coordinator</small>
                            @php
                                $supDisplay = null;
                                if ($placement->supervisor && $placement->supervisor->role !== 'admin') {
                                    $supDisplay = $placement->supervisor->full_name;
                                } elseif ($placement->coordinator && in_array($placement->coordinator->role, ['coordinator', 'supervisor'])) {
                                    $supDisplay = $placement->coordinator->full_name;
                                } elseif ($placement->company && in_array($placement->company->role, ['coordinator', 'supervisor'])) {
                                    $supDisplay = $placement->company->full_name;
                                } elseif (!empty($student->ojtInfo?->supervisor_name)) {
                                    $supDisplay = $student->ojtInfo->supervisor_name;
                                } elseif ($placement->supervisor) {
                                    $supDisplay = $placement->supervisor->full_name;
                                } elseif ($placement->coordinator) {
                                    $supDisplay = $placement->coordinator->full_name;
                                }
                            @endphp
                            <span class="fw-semibold text-dark">{{ $supDisplay ?? 'N/A' }}</span>
                        </div>
                        <div class="mb-2 pb-2 border-bottom">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <small class="text-muted d-block" style="font-size:0.75rem;">Start Date</small>
                                    <span class="text-secondary fw-semibold">{{ $placement->start_date ? \Carbon\Carbon::parse($placement->start_date)->format('M d, Y') : 'N/A' }}</span>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size:0.74rem;" onclick="document.getElementById('editStartDateForm').classList.toggle('d-none')">
                                    <i class="bi bi-pencil-square me-1"></i> Edit
                                </button>
                            </div>
                            <form id="editStartDateForm" method="GET" action="{{ route('school-coordinator.students.show', $student->id) }}" class="mt-2 d-none">
                                <input type="hidden" name="update_start_date" value="1">
                                <div class="input-group input-group-sm">
                                    <input type="date" name="start_date" class="form-control"
                                           value="{{ $placement->start_date ? \Carbon\Carbon::parse($placement->start_date)->format('Y-m-d') : date('Y-m-d') }}" required>
                                    <button type="submit" class="btn btn-primary fw-semibold">
                                        <i class="bi bi-check-lg"></i> Save
                                    </button>
                                </div>
                            </form>
                        </div>
                        <div>
                            @php
                                $hoursReq = $requiredHours ?? 720;
                                $hoursDone = $hoursCompleted ?? 0;
                                $progressPct = $hoursReq > 0 ? min(100, round(($hoursDone / $hoursReq) * 100, 1)) : 0;
                            @endphp
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <small class="text-muted" style="font-size:0.75rem;">OJT Hours Progress</small>
                                <small class="fw-bold text-primary">{{ formatHoursMinutes($hoursDone) }} / {{ $hoursReq }} hrs ({{ $progressPct }}%)</small>
                            </div>
                            <div class="progress" style="height: 6px;">
                                <div class="progress-bar bg-success" role="progressbar" style="width: {{ $progressPct }}%" aria-valuenow="{{ $progressPct }}" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                        </div>
                    @else
                        <div class="text-center py-3 text-muted">
                            <i class="bi bi-building-slash fs-3 d-block mb-1 text-secondary"></i>
                            <span class="small">No active placement record</span>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Submitted Reports Card (Expanded to fill Column 1) --}}
            <div class="card shadow-sm border-0 flex-grow-1 d-flex flex-column">
                <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-semibold text-dark">
                        <i class="bi bi-file-earmark-text text-primary me-1"></i> Submitted Reports
                    </h6>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-light text-secondary border">Total {{ ($allReports ?? $reports)->count() }}</span>
                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 0.72rem;" data-bs-toggle="modal" data-bs-target="#allReportsModal">
                            <i class="bi bi-arrows-fullscreen me-1"></i> View All
                        </button>
                    </div>
                </div>
                <div class="card-body p-3 flex-grow-1" style="max-height: 320px; overflow-y: auto;">
                    @if($reports->isEmpty())
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-file-earmark-x fs-2 d-block mb-2 text-secondary"></i>
                            <span class="small d-block fw-semibold text-dark">No Reports Submitted Yet</span>
                            <small class="text-muted">Student's journal entries, weekly progress, and completion reports will appear here.</small>
                        </div>
                    @else
                        @foreach($reports as $report)
                            @php
                                $isCompletion = ($report->report_type === 'compilation') || str_contains(strtolower($report->file_name ?? ''), 'completion') || str_contains(strtolower($report->accomplishments ?? ''), 'completion');
                            @endphp
                            <div class="p-2 mb-2 border rounded {{ $isCompletion ? 'border-primary-subtle' : 'bg-light' }}" style="{{ $isCompletion ? 'background: #f5f3ff;' : '' }}">
                                <div class="d-flex justify-content-between align-items-start mb-1">
                                    <div>
                                        <div class="d-flex align-items-center gap-1">
                                            <i class="bi {{ $isCompletion ? 'bi-patch-check-fill text-primary' : 'bi-file-earmark-pdf-fill text-danger' }}" style="font-size:0.95rem;"></i>
                                            <span class="fw-bold text-dark text-truncate" style="font-size:0.86rem; max-width: 200px;" title="{{ $report->file_name ?? (ucfirst($report->report_type) . ' Report') }}">
                                                {{ $report->file_name ?? (ucfirst($report->report_type) . ' Report') }}
                                            </span>
                                        </div>
                                        <small class="text-muted" style="font-size:0.73rem;">
                                            <i class="bi bi-calendar3 me-1"></i>{{ $report->created_at->format('M d, Y') }}
                                            @if($report->report_period_start && $report->report_period_end)
                                                <span class="mx-1">•</span> {{ \Carbon\Carbon::parse($report->report_period_start)->format('M d') }} - {{ \Carbon\Carbon::parse($report->report_period_end)->format('M d, Y') }}
                                            @endif
                                        </small>
                                    </div>
                                    <div class="text-end">
                                        @if($isCompletion)
                                            <span class="badge bg-primary px-2 py-0" style="font-size:0.68rem;">Completion</span>
                                        @else
                                            <span class="badge bg-{{ $report->report_type === 'monthly' ? 'info' : 'secondary' }}-subtle text-{{ $report->report_type === 'monthly' ? 'info' : 'dark' }} border" style="font-size:0.68rem;">
                                                {{ ucfirst($report->report_type) }}
                                            </span>
                                        @endif
                                        <div>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle mt-1" style="font-size:0.68rem;">
                                                <i class="bi bi-check-circle me-1"></i>Approved
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                @if(!empty($report->accomplishments))
                                    <div class="text-secondary small mt-1" style="font-size:0.75rem;">
                                        {{ Str::limit($report->accomplishments, 85) }}
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    @endif
                </div>
                <div class="card-footer bg-white py-2 px-3 border-top small" style="font-size: 0.75rem;">
                    <span class="text-muted"><i class="bi bi-journal-check text-primary me-1"></i> Trainee submission tracking</span>
                </div>
            </div>
        </div>

        {{-- Column 2: Recent DTRs (Matches Column 1 & 3 Height) --}}
        <div class="col-lg-4 d-flex flex-column">
            <div class="card shadow-sm border-0 h-100 d-flex flex-column" style="max-height: 695px;">
                <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-semibold text-dark">
                        <i class="bi bi-clock-history text-primary me-1"></i> Recent DTRs
                    </h6>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-light text-secondary border">Total {{ ($allDtrs ?? $dtrs)->count() }}</span>
                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 0.72rem;" data-bs-toggle="modal" data-bs-target="#allDtrModal">
                            <i class="bi bi-arrows-fullscreen me-1"></i> View All
                        </button>
                    </div>
                </div>
                <div class="card-body p-3 flex-grow-1 overflow-y-auto" style="min-height: 0; max-height: 615px;">
                    @if($dtrs->isEmpty())
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-calendar-x fs-2 d-block mb-2"></i>
                            <span class="small">No DTR records logged yet</span>
                        </div>
                    @else
                        @foreach($dtrs as $record)
                            <div class="mb-3 pb-2 border-bottom {{ $loop->last ? 'border-0 mb-0 pb-0' : '' }}">
                                <div class="d-flex justify-content-between align-items-start mb-1">
                                    <div>
                                        <small class="text-muted fw-semibold">
                                            {{ $record->record_date ? \Carbon\Carbon::parse($record->record_date)->format('M d, Y (D)') : 'N/A' }}
                                        </small>
                                        <div class="fw-bold text-dark" style="font-size: 0.9rem;">
                                            @if($record->time_in && $record->time_out)
                                                {{ \Carbon\Carbon::parse($record->time_in)->format('g:i A') }} - {{ \Carbon\Carbon::parse($record->time_out)->format('g:i A') }}
                                            @elseif($record->time_in)
                                                {{ \Carbon\Carbon::parse($record->time_in)->format('g:i A') }} - <span class="text-muted">Active</span>
                                            @else
                                                <span class="text-warning">Incomplete</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge bg-info-subtle text-info border border-info-subtle">{{ number_format($record->hours_worked ?? 0, 1) }}h</span>
                                        <div>
                                            <span class="badge bg-{{ $record->status === 'verified' ? 'success' : ($record->status === 'rejected' ? 'danger' : 'warning') }}-subtle text-{{ $record->status === 'verified' ? 'success' : ($record->status === 'rejected' ? 'danger' : 'dark') }} border border-{{ $record->status === 'verified' ? 'success' : ($record->status === 'rejected' ? 'danger' : 'warning') }}-subtle" style="font-size: 0.7rem;">
                                                {{ ucfirst($record->status) }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                {{-- GPS / Location --}}
                                @if($record->hasTimeInLocation())
                                    <div class="small text-muted text-truncate mt-1" style="font-size: 0.78rem;" title="Time In: {{ $record->time_in_address }}">
                                        <i class="bi bi-geo-alt-fill text-danger me-1"></i>
                                        <strong>In:</strong> {{ Str::limit($record->time_in_address ?? 'GPS Logged', 28) }}
                                        @if($record->time_in_map_url)
                                            <a href="{{ $record->time_in_map_url }}" target="_blank" rel="noopener noreferrer" class="text-primary text-decoration-none ms-1">
                                                <i class="bi bi-box-arrow-up-right" style="font-size: 0.7rem;"></i>
                                            </a>
                                        @endif
                                    </div>
                                @endif

                                @if($record->hasTimeOutLocation())
                                    <div class="small text-muted text-truncate" style="font-size: 0.78rem;" title="Time Out: {{ $record->time_out_address }}">
                                        <i class="bi bi-geo-alt-fill text-success me-1"></i>
                                        <strong>Out:</strong> {{ Str::limit($record->time_out_address ?? 'GPS Logged', 28) }}
                                        @if($record->time_out_map_url)
                                            <a href="{{ $record->time_out_map_url }}" target="_blank" rel="noopener noreferrer" class="text-primary text-decoration-none ms-1">
                                                <i class="bi bi-box-arrow-up-right" style="font-size: 0.7rem;"></i>
                                            </a>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    @endif
                </div>
                <div class="card-footer bg-white py-2 px-3 border-top small" style="font-size: 0.75rem;">
                    <span class="text-muted"><i class="bi bi-geo-alt-fill text-danger me-1"></i> Geolocation-tracked logs</span>
                </div>
            </div>
        </div>

        {{-- Column 3: OJT Grades & Trainee Issues --}}
        <div class="col-lg-4 d-flex flex-column gap-3">
            {{-- OJT Grades Card --}}
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-semibold text-dark">
                        <i class="bi bi-award-fill text-warning me-1"></i> OJT Grades &amp; Evaluation
                    </h6>
                    <span class="badge bg-purple-subtle text-primary border" style="font-size:0.7rem;">Official</span>
                </div>
                <div class="card-body p-3">
                    {{-- Final Grade Banner --}}
                    @if($finalGrade !== null)
                        <div class="p-3 rounded text-center mb-3" style="background:#f0fdf4; border:1px solid #bbf7d0;">
                            <small class="text-muted fw-bold text-uppercase d-block" style="font-size:0.72rem;">Final Computed Grade</small>
                            <div class="fs-2 fw-bold text-success my-1">{{ number_format($finalGrade, 2) }} <span class="fs-6 text-muted fw-normal">/ 100</span></div>
                            <span class="badge bg-{{ $finalGrade >= 75 ? 'success' : 'danger' }} px-3 py-1">
                                <i class="bi bi-{{ $finalGrade >= 75 ? 'check-circle' : 'x-circle' }} me-1"></i>
                                {{ $finalGrade >= 75 ? 'PASSED' : 'FAILED' }}
                            </span>
                        </div>
                    @elseif($supervisorScore !== null)
                        <div class="p-3 rounded text-center mb-3" style="background:#fffbeb; border:1px solid #fde68a;">
                            <small class="text-muted fw-bold text-uppercase d-block" style="font-size:0.72rem;">Final Grade</small>
                            <div class="fs-4 fw-bold text-warning my-1">Pending</div>
                            <span class="badge bg-warning text-dark px-2 py-1">
                                <i class="bi bi-hourglass-split me-1"></i> Awaiting School Evaluation
                            </span>
                        </div>
                    @else
                        <div class="p-3 rounded text-center mb-3" style="background:#f8fafc; border:1px solid #e2e8f0;">
                            <small class="text-muted fw-bold text-uppercase d-block" style="font-size:0.72rem;">Final Grade</small>
                            <div class="fs-5 fw-bold text-secondary my-1">Not Evaluated</div>
                            <span class="badge bg-light text-muted border px-2 py-1">
                                <i class="bi bi-clock me-1"></i> Pending Supervisor Evaluation
                            </span>
                        </div>
                    @endif

                    {{-- Evaluation Breakdown --}}
                    <div class="d-flex flex-column gap-2">
                        {{-- Supervisor / Company Evaluation --}}
                        <div class="p-2 border rounded bg-light">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <small class="fw-bold text-dark">
                                    <i class="bi bi-building me-1 text-primary"></i> Company Evaluation (50%)
                                </small>
                                @if($supervisorScore !== null)
                                    <span class="badge bg-primary fs-6 px-2 py-1">
                                        {{ number_format($supervisorScore, 2) }}%
                                    </span>
                                @else
                                    <span class="badge bg-light text-muted border">Not Evaluated</span>
                                @endif
                            </div>
                            <div class="text-muted small" style="font-size:0.76rem;">
                                @if($supervisorEval)
                                    Evaluator: <span class="text-dark">{{ $supervisorEval->supervisor->full_name ?? ($placement?->supervisor?->full_name ?? 'Company Evaluator') }}</span>
                                    @if($supervisorEval->evaluation_date)
                                        <span class="mx-1">•</span> {{ \Carbon\Carbon::parse($supervisorEval->evaluation_date)->format('M d, Y') }}
                                    @endif
                                @else
                                    Waiting for company supervisor/coordinator evaluation.
                                @endif
                            </div>
                        </div>

                        {{-- Admin / School Evaluation --}}
                        <div class="p-2 border rounded bg-light">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <small class="fw-bold text-dark">
                                    <i class="bi bi-mortarboard me-1 text-info"></i> School Evaluation (50%)
                                </small>
                                @if($adminScore !== null)
                                    <span class="badge bg-info text-dark fs-6 px-2 py-1">
                                        {{ number_format($adminScore, 2) }}%
                                    </span>
                                @else
                                    <span class="badge bg-light text-muted border">Not Evaluated</span>
                                @endif
                            </div>
                            <div class="text-muted small" style="font-size:0.76rem;">
                                @if($adminEval)
                                    Evaluator: <span class="text-dark">{{ $adminEval->supervisor->full_name ?? 'School Admin / Coordinator' }}</span>
                                    @if(isset($adminEval->indicator_scores['interview_score']) || isset($adminEval->indicator_scores['soft_bound_grade']))
                                        <span class="d-block mt-0 text-secondary">
                                            Interview: <strong>{{ $adminEval->indicator_scores['interview_score'] ?? '—' }}</strong> | 
                                            Soft Bound: <strong>{{ $adminEval->indicator_scores['soft_bound_grade'] ?? '—' }}</strong>
                                        </span>
                                    @endif
                                @else
                                    Interview &amp; soft bound manuscript assessment.
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Trainee Issues Card (Fills Column 3 bottom gap!) --}}
            <div class="card shadow-sm border-0 flex-grow-1">
                <div class="card-header bg-white py-2 px-3 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-semibold text-dark">
                        <i class="bi bi-exclamation-triangle text-danger me-1"></i> Trainee Issues
                    </h6>
                    <span class="badge bg-light text-secondary border">{{ $issues->count() }}</span>
                </div>
                <div class="card-body p-3">
                    @if($issues->isEmpty())
                        <div class="text-muted small py-2 d-flex align-items-center">
                            <i class="bi bi-shield-check text-success fs-5 me-2"></i>
                            <span>No disciplinary or attendance issues reported.</span>
                        </div>
                    @else
                        <div style="max-height: 140px; overflow-y: auto;">
                            @foreach($issues as $issue)
                                <div class="d-flex justify-content-between align-items-center small py-1 border-bottom">
                                    <span class="text-truncate fw-semibold text-dark" style="max-width: 170px;">{{ ucfirst(str_replace('_', ' ', $issue->issue_type)) }}</span>
                                    <span class="badge bg-{{ $issue->status === 'resolved' ? 'success' : 'warning' }}-subtle text-{{ $issue->status === 'resolved' ? 'success' : 'dark' }} border" style="font-size:0.68rem;">
                                        {{ ucfirst($issue->status) }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('modals')
<style>
    /* Ensure Bootstrap 5 modals float cleanly above sidebar (sidebar z-index: 2000) and backdrop */
    .modal {
        z-index: 10050 !important;
    }
    .modal-backdrop {
        z-index: 10040 !important;
    }
</style>

{{-- ========================================================================= --}}
{{-- MODAL: All Submitted Reports                                              --}}
{{-- ========================================================================= --}}
<div class="modal fade" id="allReportsModal" tabindex="-1" aria-labelledby="allReportsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light py-3 px-4 border-bottom">
                <div>
                    <h5 class="modal-title fw-bold text-dark d-flex align-items-center gap-2 mb-0" id="allReportsModalLabel">
                        <i class="bi bi-file-earmark-text-fill text-primary"></i>
                        All Submitted Reports &mdash; {{ $student->full_name }}
                    </h5>
                    <small class="text-muted">Total {{ ($allReports ?? $reports)->count() }} report submissions recorded</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                @php $modalReports = $allReports ?? $reports; @endphp
                @if($modalReports->isEmpty())
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-file-earmark-x fs-1 d-block mb-3 text-secondary"></i>
                        <h5>No reports submitted yet</h5>
                        <p class="text-muted small">The student has not submitted any weekly, monthly, or compilation reports.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light text-secondary small text-uppercase">
                                <tr>
                                    <th scope="col" style="width: 25%;">Report / Document</th>
                                    <th scope="col" style="width: 12%;">Type</th>
                                    <th scope="col" style="width: 15%;">Period Covered</th>
                                    <th scope="col" style="width: 13%;">Date Submitted</th>
                                    <th scope="col" style="width: 23%;">Summary / Accomplishments</th>
                                    <th scope="col" style="width: 12%;" class="text-end">Status &amp; Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($modalReports as $rep)
                                    @php
                                        $isComp = ($rep->report_type === 'compilation') || str_contains(strtolower($rep->file_name ?? ''), 'completion') || str_contains(strtolower($rep->accomplishments ?? ''), 'completion');
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="p-2 rounded {{ $isComp ? 'bg-primary-subtle text-primary' : 'bg-danger-subtle text-danger' }}">
                                                    <i class="bi {{ $isComp ? 'bi-patch-check-fill fs-5' : 'bi-file-earmark-pdf-fill fs-5' }}"></i>
                                                </div>
                                                <div>
                                                    <div class="fw-bold text-dark" style="font-size: 0.9rem;">
                                                        {{ $rep->file_name ?? (ucfirst($rep->report_type) . ' Report') }}
                                                    </div>
                                                    @if($rep->original_file_name ?? $rep->original_filename)
                                                        <small class="text-muted" style="font-size: 0.72rem;">{{ $rep->original_file_name ?? $rep->original_filename }}</small>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            @if($isComp)
                                                <span class="badge bg-primary px-2 py-1">Compilation</span>
                                            @else
                                                <span class="badge bg-{{ $rep->report_type === 'monthly' ? 'info' : ($rep->report_type === 'weekly' ? 'primary' : 'secondary') }}-subtle text-{{ $rep->report_type === 'monthly' ? 'info' : ($rep->report_type === 'weekly' ? 'primary' : 'dark') }} border px-2 py-1">
                                                    {{ ucfirst($rep->report_type) }}
                                                </span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($rep->report_period_start && $rep->report_period_end)
                                                <small class="fw-semibold text-dark d-block">
                                                    {{ \Carbon\Carbon::parse($rep->report_period_start)->format('M d, Y') }}
                                                </small>
                                                <small class="text-muted">to {{ \Carbon\Carbon::parse($rep->report_period_end)->format('M d, Y') }}</small>
                                            @else
                                                <span class="text-muted small">&mdash;</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="small fw-semibold text-dark">{{ $rep->created_at->format('M d, Y') }}</div>
                                            <small class="text-muted">{{ $rep->created_at->format('g:i A') }}</small>
                                        </td>
                                        <td>
                                            <div class="small text-muted" style="max-width: 260px;">
                                                {{ !empty($rep->accomplishments) ? Str::limit($rep->accomplishments, 120) : 'No summary provided.' }}
                                            </div>
                                        </td>
                                        <td class="text-end">
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 mb-1 d-inline-block">
                                                <i class="bi bi-check-circle me-1"></i>Approved
                                            </span>
                                            @if(Route::has('school-coordinator.reports.show'))
                                                <div>
                                                    <a href="{{ route('school-coordinator.reports.show', $rep->id) }}" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 0.75rem;" target="_blank">
                                                        <i class="bi bi-eye me-1"></i>Review
                                                    </a>
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
            <div class="modal-footer bg-light py-2 px-4 border-top d-flex justify-content-between">
                <span class="text-muted small">Viewing all submitted reports for {{ $student->full_name }}</span>
                <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

{{-- ========================================================================= --}}
{{-- MODAL: All Daily Time Records (DTR)                                       --}}
{{-- ========================================================================= --}}
<div class="modal fade" id="allDtrModal" tabindex="-1" aria-labelledby="allDtrModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light py-3 px-4 border-bottom">
                <div>
                    <h5 class="modal-title fw-bold text-dark d-flex align-items-center gap-2 mb-0" id="allDtrModalLabel">
                        <i class="bi bi-calendar-check-fill text-primary"></i>
                        Daily Time Records (DTR) &mdash; {{ $student->full_name }}
                    </h5>
                    <small class="text-muted">Total {{ ($allDtrs ?? $dtrs)->count() }} attendance records logged</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                @php
                    $modalDtrs = $allDtrs ?? $dtrs;
                    $totalHrs = $modalDtrs->where('status', 'verified')->sum('hours_worked');
                    $reqHrs = $requiredHours ?? 720;
                    $verifiedCount = $modalDtrs->where('status', 'verified')->count();
                    $pendingCount = $modalDtrs->where('status', 'pending')->count();
                @endphp

                {{-- Summary Stats Ribbon --}}
                <div class="row g-2 mb-3">
                    <div class="col-md-3">
                        <div class="p-2 border rounded bg-light text-center">
                            <small class="text-muted d-block" style="font-size: 0.75rem;">Total Logged Days</small>
                            <span class="fs-5 fw-bold text-dark">{{ $modalDtrs->count() }}</span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-2 border rounded bg-light text-center">
                            <small class="text-muted d-block" style="font-size: 0.75rem;">Verified Hours</small>
                            <span class="fs-5 fw-bold text-success">{{ number_format($totalHrs, 1) }} / {{ $reqHrs }}h</span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-2 border rounded bg-light text-center">
                            <small class="text-muted d-block" style="font-size: 0.75rem;">Verified Records</small>
                            <span class="fs-5 fw-bold text-primary">{{ $verifiedCount }}</span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="p-2 border rounded bg-light text-center">
                            <small class="text-muted d-block" style="font-size: 0.75rem;">Pending Approval</small>
                            <span class="fs-5 fw-bold {{ $pendingCount > 0 ? 'text-warning' : 'text-muted' }}">{{ $pendingCount }}</span>
                        </div>
                    </div>
                </div>

                @if($modalDtrs->isEmpty())
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-calendar-x fs-1 d-block mb-3 text-secondary"></i>
                        <h5>No DTR records logged yet</h5>
                        <p class="text-muted small">Daily time entries recorded by the student will appear here.</p>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light text-secondary small text-uppercase">
                                <tr>
                                    <th scope="col" style="width: 14%;">Date &amp; Day</th>
                                    <th scope="col" style="width: 14%;">AM Session</th>
                                    <th scope="col" style="width: 14%;">PM Session</th>
                                    <th scope="col" style="width: 8%;" class="text-center">Hours</th>
                                    <th scope="col" style="width: 32%;">Location / GPS Geotag</th>
                                    <th scope="col" style="width: 10%;" class="text-center">Status</th>
                                    <th scope="col" style="width: 8%;" class="text-end">Map</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($modalDtrs as $rec)
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark" style="font-size: 0.88rem;">
                                                {{ $rec->record_date ? \Carbon\Carbon::parse($rec->record_date)->format('M d, Y') : '&mdash;' }}
                                            </div>
                                            <small class="text-muted">{{ $rec->record_date ? \Carbon\Carbon::parse($rec->record_date)->format('l') : '' }}</small>
                                        </td>
                                        <td>
                                            @if($rec->time_in || $rec->time_out)
                                                <div class="small fw-semibold text-dark">
                                                    {{ $rec->time_in ? \Carbon\Carbon::parse($rec->time_in)->format('g:i A') : '&mdash;' }}
                                                    <span class="text-muted">-</span>
                                                    {{ $rec->time_out ? \Carbon\Carbon::parse($rec->time_out)->format('g:i A') : '&mdash;' }}
                                                </div>
                                                <span class="badge bg-light text-secondary border" style="font-size: 0.65rem;">AM</span>
                                            @else
                                                <span class="text-muted small">&mdash;</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($rec->pm_time_in || $rec->pm_time_out)
                                                <div class="small fw-semibold text-dark">
                                                    {{ $rec->pm_time_in ? \Carbon\Carbon::parse($rec->pm_time_in)->format('g:i A') : '&mdash;' }}
                                                    <span class="text-muted">-</span>
                                                    {{ $rec->pm_time_out ? \Carbon\Carbon::parse($rec->pm_time_out)->format('g:i A') : '&mdash;' }}
                                                </div>
                                                <span class="badge bg-light text-secondary border" style="font-size: 0.65rem;">PM</span>
                                            @else
                                                <span class="text-muted small">&mdash;</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-info-subtle text-info border border-info-subtle px-2 py-1 fw-bold">
                                                {{ number_format($rec->hours_worked ?? 0, 1) }}h
                                            </span>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column gap-1" style="font-size: 0.76rem;">
                                                @if($rec->time_in_address || $rec->hasTimeInLocation())
                                                    <div class="text-truncate" style="max-width: 280px;" title="Time In: {{ $rec->time_in_address }}">
                                                        <i class="bi bi-geo-alt-fill text-danger me-1"></i>
                                                        <span class="fw-semibold text-dark">In:</span> {{ $rec->time_in_address ?? 'GPS Coordinates Logged' }}
                                                    </div>
                                                @endif
                                                @if($rec->time_out_address || $rec->hasTimeOutLocation())
                                                    <div class="text-truncate" style="max-width: 280px;" title="Time Out: {{ $rec->time_out_address }}">
                                                        <i class="bi bi-geo-alt-fill text-success me-1"></i>
                                                        <span class="fw-semibold text-dark">Out:</span> {{ $rec->time_out_address ?? 'GPS Coordinates Logged' }}
                                                    </div>
                                                @endif
                                                @if(!$rec->time_in_address && !$rec->time_out_address && !$rec->hasTimeInLocation())
                                                    <span class="text-muted">&mdash;</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-{{ $rec->status === 'verified' ? 'success' : ($rec->status === 'rejected' ? 'danger' : 'warning') }}-subtle text-{{ $rec->status === 'verified' ? 'success' : ($rec->status === 'rejected' ? 'danger' : 'dark') }} border border-{{ $rec->status === 'verified' ? 'success' : ($rec->status === 'rejected' ? 'danger' : 'warning') }}-subtle px-2 py-1" style="font-size: 0.72rem;">
                                                <i class="bi bi-{{ $rec->status === 'verified' ? 'check-circle' : ($rec->status === 'rejected' ? 'x-circle' : 'hourglass-split') }} me-1"></i>
                                                {{ ucfirst($rec->status) }}
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            @php
                                                $mapUrl = $rec->time_in_map_url ?? $rec->time_out_map_url;
                                            @endphp
                                            @if($mapUrl)
                                                <a href="{{ $mapUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size: 0.72rem;" title="View on Google Maps">
                                                    <i class="bi bi-map me-1"></i>Map
                                                </a>
                                            @else
                                                <span class="text-muted small">&mdash;</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
            <div class="modal-footer bg-light py-2 px-4 border-top d-flex justify-content-between">
                <span class="text-muted small">Daily Time Record logs for {{ $student->full_name }}</span>
                <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

{{-- ================================================== --}}
{{-- Transfer Student to Another Company Modal --}}
{{-- ================================================== --}}
<div id="transferStudentModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.55); z-index:9999; align-items:center; justify-content:center; padding:16px;">
    <div style="background:#fff; border-radius:14px; width:100%; max-width:620px; max-height:92vh; display:flex; flex-direction:column; box-shadow:0 20px 60px rgba(0,0,0,0.3); overflow:hidden;">

        {{-- Header --}}
        <div style="background:linear-gradient(135deg,#4c1d95,#6d28d9); padding:20px 24px; display:flex; align-items:center; justify-content:space-between;">
            <div style="display:flex; align-items:center; gap:12px;">
                <div style="width:40px;height:40px;background:rgba(255,255,255,0.18);border-radius:10px;display:flex;align-items:center;justify-content:center;">
                    <svg width="22" height="22" fill="none" stroke="white" stroke-width="2.2" viewBox="0 0 24 24"><path d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                </div>
                <div>
                    <div style="color:#fff; font-size:1.05rem; font-weight:700;">Transfer Student Trainee</div>
                    <div style="color:rgba(255,255,255,0.85); font-size:0.78rem;">Reassign student to another company &amp; configure hours rule</div>
                </div>
            </div>
            <button type="button" onclick="closeTransferModal()" style="background:rgba(255,255,255,0.15);border:none;color:#fff;border-radius:6px;width:32px;height:32px;display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:1.2rem;line-height:1;">&times;</button>
        </div>

        {{-- Form --}}
        <form method="POST" id="transferStudentForm" action="" style="display:flex; flex-direction:column; flex:1; overflow:hidden;">
            @csrf
            <div style="flex:1; overflow-y:auto; padding:22px;">

                {{-- Trainee Profile Card --}}
                <div style="background:linear-gradient(135deg,#f5f3ff,#ede9fe); border:1.5px solid #c4b5fd; border-radius:10px; padding:16px 18px; margin-bottom:18px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                        <span style="font-size:0.75rem; font-weight:700; color:#5b21b6; text-transform:uppercase; letter-spacing:0.5px;">Student Trainee Details</span>
                        <code id="tr-studentNumber" style="background:#fff; color:#5b21b6; border:1px solid #c4b5fd; padding:2px 8px; border-radius:6px; font-size:0.78rem; font-weight:700;">-</code>
                    </div>
                    <div style="font-size:1.15rem; font-weight:700; color:#3b0764;" id="tr-studentName">-</div>
                    
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-top:12px; padding-top:10px; border-top:1px dashed #c4b5fd;">
                        <div>
                            <div style="font-size:0.72rem; color:#6d28d9; text-transform:uppercase; font-weight:600;">Current Company:</div>
                            <div style="font-size:0.88rem; font-weight:700; color:#1f2937;" id="tr-currentCompany">-</div>
                        </div>
                        <div>
                            <div style="font-size:0.72rem; color:#6d28d9; text-transform:uppercase; font-weight:600;">Rendered Hours:</div>
                            <div style="font-size:0.88rem; font-weight:700; color:#6d28d9;">
                                <span id="tr-renderedHours">0.00</span> / <span id="tr-requiredHours">720</span> hrs
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Select New Company / Coordinator --}}
                <div style="margin-bottom:18px;">
                    <label style="display:block; font-size:0.82rem; font-weight:700; color:#374151; margin-bottom:6px;">
                        New Company &amp; Coordinator <span style="color:#dc2626;">*</span>
                    </label>
                    <select name="new_supervisor_id" id="tr-newSupervisorId" required style="width:100%; padding:10px 12px; border:1.5px solid #d1d5db; border-radius:8px; font-size:0.88rem; outline:none; background:#fff;">
                        <option value="">-- Select Company / Coordinator --</option>
                        @if(isset($availableCoordinators))
                            @foreach($availableCoordinators as $coord)
                                <option value="{{ $coord->id }}">
                                    {{ $coord->company_name ?: 'No Company Specified' }} — {{ $coord->fname }} {{ $coord->lname }} ({{ ucfirst($coord->role) }})
                                </option>
                            @endforeach
                        @endif
                    </select>
                    <div style="font-size:0.75rem; color:#6b7280; margin-top:4px;">
                        The student trainee will be reassigned to the selected company and coordinator.
                    </div>
                </div>

                {{-- Hours Rule Option: Keep vs Back to Zero --}}
                <div style="margin-bottom:18px;">
                    <label style="display:block; font-size:0.82rem; font-weight:700; color:#374151; margin-bottom:8px;">
                        Rendered Hours Rule <span style="color:#dc2626;">*</span>
                    </label>

                    {{-- Option 1: Keep --}}
                    <label style="display:flex; align-items:flex-start; gap:12px; background:#f5f3ff; border:1.5px solid #c4b5fd; border-radius:10px; padding:14px; margin-bottom:10px; cursor:pointer;" class="transfer-action-card">
                        <input type="radio" name="transfer_action" value="keep" checked style="margin-top:3px; width:18px; height:18px; accent-color:#7c3aed; cursor:pointer;">
                        <div style="flex:1;">
                            <div style="display:flex; align-items:center; justify-content:space-between; gap:6px;">
                                <span style="font-weight:700; font-size:0.9rem; color:#4c1d95;">
                                    Retain Rendered Hours (Keep Hours)
                                </span>
                                <span style="background:#ede9fe; color:#5b21b6; font-size:0.7rem; font-weight:700; padding:2px 8px; border-radius:12px; border:1px solid #c4b5fd;">
                                    RECOMMENDED
                                </span>
                            </div>
                            <div style="font-size:0.79rem; color:#4c1d95; margin-top:3px; line-height:1.4;">
                                Keep the <strong id="tr-keepHoursText">0.00 hrs</strong> already completed by the student. Their rendered hours will carry over to the new company based on previously verified DTRs.
                            </div>
                        </div>
                    </label>

                    {{-- Option 2: Reset to 0 --}}
                    <label style="display:flex; align-items:flex-start; gap:12px; background:#fef2f2; border:1.5px solid #fca5a5; border-radius:10px; padding:14px; cursor:pointer;" class="transfer-action-card">
                        <input type="radio" name="transfer_action" value="reset" style="margin-top:3px; width:18px; height:18px; accent-color:#dc2626; cursor:pointer;">
                        <div style="flex:1;">
                            <div style="display:flex; align-items:center; justify-content:space-between; gap:6px;">
                                <span style="font-weight:700; font-size:0.9rem; color:#991b1b;">
                                    Back to Zero (Reset to 0.00 hrs)
                                </span>
                                <span style="background:#fee2e2; color:#b91c1c; font-size:0.7rem; font-weight:700; padding:2px 8px; border-radius:12px; border:1px solid #fca5a5;">
                                    START FRESH
                                </span>
                            </div>
                            <div style="font-size:0.79rem; color:#7f1d1d; margin-top:3px; line-height:1.4;">
                                Reset the student's rendered hours back to <strong>0.00 hrs</strong>. The student will start fresh at the new company and previous DTR records will be cleared.
                            </div>
                        </div>
                    </label>
                </div>

                {{-- Effective Start Date --}}
                <div style="margin-bottom:16px;">
                    <label style="display:block; font-size:0.82rem; font-weight:700; color:#374151; margin-bottom:6px;">
                        Effective Start Date at New Company <span style="color:#dc2626;">*</span>
                    </label>
                    <input type="date" name="start_date" id="tr-startDate" required value="{{ date('Y-m-d') }}" style="width:100%; padding:9px 12px; border:1.5px solid #d1d5db; border-radius:8px; font-size:0.88rem; outline:none; background:#fff;">
                </div>

                {{-- Transfer Notes (Optional) --}}
                <div style="margin-bottom:10px;">
                    <label style="display:block; font-size:0.82rem; font-weight:600; color:#374151; margin-bottom:6px;">
                        Reason / Transfer Notes (Optional)
                    </label>
                    <textarea name="notes" placeholder="e.g., Student relocation, coordinator endorsement, company reassignment..." rows="2" style="width:100%; padding:8px 12px; border:1.5px solid #d1d5db; border-radius:8px; font-size:0.82rem; resize:vertical; outline:none;"></textarea>
                </div>

            </div>

            {{-- Footer --}}
            <div style="border-top:1px solid #e5e7eb; padding:14px 22px; background:#f9fafb; display:flex; gap:10px; justify-content:flex-end; align-items:center;">
                <button type="button" onclick="closeTransferModal()" style="padding:8px 18px; background:#fff; border:1.5px solid #d1d5db; border-radius:8px; font-size:0.84rem; font-weight:600; color:#374151; cursor:pointer;">Cancel</button>
                <button type="submit" id="tr-submitBtn" style="display:inline-flex; align-items:center; gap:8px; padding:8px 20px; background:linear-gradient(135deg,#5b21b6,#7c3aed); border:none; border-radius:8px; font-size:0.85rem; font-weight:600; color:#fff; cursor:pointer; box-shadow:0 2px 8px rgba(109,40,217,0.3); transition:all 0.2s;">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                    Confirm &amp; Transfer Trainee
                </button>
                <div id="tr-loading" style="display:none; align-items:center; gap:7px; color:#6d28d9; font-size:0.83rem; font-weight:600;">
                    <div style="width:16px;height:16px;border:2px solid #e9d5ff;border-top:2px solid #6d28d9;border-radius:50%;animation:spin 0.7s linear infinite;"></div> Processing transfer...
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function openTransferModal(btn) {
    var studentId     = btn.getAttribute('data-student-id');
    var studentName   = btn.getAttribute('data-student-name');
    var studentNumber = btn.getAttribute('data-student-number');
    var currentComp   = btn.getAttribute('data-current-company');
    var renderedHours = btn.getAttribute('data-rendered-hours');
    var requiredHours = btn.getAttribute('data-required-hours');
    var currentSupId  = btn.getAttribute('data-current-supervisor-id');

    document.getElementById('tr-studentName').textContent     = studentName;
    document.getElementById('tr-studentNumber').textContent   = studentNumber;
    document.getElementById('tr-currentCompany').textContent  = currentComp;
    document.getElementById('tr-renderedHours').textContent   = renderedHours;
    document.getElementById('tr-requiredHours').textContent   = requiredHours;
    document.getElementById('tr-keepHoursText').textContent   = renderedHours + ' hrs';

    document.getElementById('transferStudentForm').action = '/school-coordinator/students/' + studentId + '/transfer';

    var select = document.getElementById('tr-newSupervisorId');
    select.value = '';
    Array.from(select.options).forEach(function(opt) {
        if (currentSupId && opt.value === currentSupId) {
            opt.disabled = true;
            opt.text = opt.text.replace(' (Current)', '') + ' (Current)';
        } else {
            opt.disabled = false;
            opt.text = opt.text.replace(' (Current)', '');
        }
    });

    var keepRadio = document.querySelector('input[name="transfer_action"][value="keep"]');
    if (keepRadio) keepRadio.checked = true;

    var submitBtn = document.getElementById('tr-submitBtn');
    var loading   = document.getElementById('tr-loading');
    if (submitBtn) submitBtn.style.display = 'inline-flex';
    if (loading) loading.style.display = 'none';

    document.getElementById('transferStudentModal').style.display = 'flex';
}

function closeTransferModal() {
    var modal = document.getElementById('transferStudentModal');
    if (modal) modal.style.display = 'none';
}

document.addEventListener('DOMContentLoaded', function () {
    var transferModal = document.getElementById('transferStudentModal');
    if (transferModal) {
        transferModal.addEventListener('click', function(e) {
            if (e.target === this) closeTransferModal();
        });
    }

    var transferForm = document.getElementById('transferStudentForm');
    if (transferForm) {
        transferForm.addEventListener('submit', function (e) {
            var select = document.getElementById('tr-newSupervisorId');
            if (!select.value) {
                e.preventDefault();
                alert('Please select the new company to transfer the student to.');
                select.focus();
                return false;
            }

            var actionEl = document.querySelector('input[name="transfer_action"]:checked');
            var action = actionEl ? actionEl.value : 'keep';
            var msg = action === 'reset'
                ? 'WARNING: You selected "Back to Zero". All previously rendered hours of this student will be cleared and reset to 0.00 hrs at the new company. Do you want to proceed?'
                : 'Are you sure you want to transfer this student to the selected company? Their rendered hours will be retained.';

            if (!confirm(msg)) {
                e.preventDefault();
                return false;
            }

            document.getElementById('tr-submitBtn').style.display = 'none';
            document.getElementById('tr-loading').style.display   = 'flex';
        });
    }
});
</script>
@endsection
