@extends('layouts.app')

@section('title', 'Student Dashboard - OJT System')
@section('page-title', 'Dashboard')

@section('content')
<div class="dashboard-wrapper">
    <!-- Quick Stats -->
    @php
        $hasEvaluations = ($evaluationCount ?? 0) > 0;
    @endphp
    <div class="row g-3 mb-3">
        <div class="{{ $hasEvaluations ? 'col-md-4' : 'col-md-6' }} col-sm-6">
            <div class="stat-card">
                <div class="stat-icon purple"><i class="bi bi-clock-history"></i></div>
                <div class="stat-content">
                    <div class="stat-label">DTR Entries</div>
                    <div class="stat-value">{{ $dtrCount ?? 0 }}</div>
                </div>
            </div>
        </div>
        <div class="{{ $hasEvaluations ? 'col-md-4' : 'col-md-6' }} col-sm-6">
            <div class="stat-card">
                <div class="stat-icon blue"><i class="bi bi-file-earmark-text"></i></div>
                <div class="stat-content">
                    <div class="stat-label">Reports</div>
                    <div class="stat-value">{{ $reportCount ?? 0 }}</div>
                </div>
            </div>
        </div>
        @if($hasEvaluations)
        <div class="col-md-4 col-sm-12">
            <a href="{{ route('student.evaluations.index') }}" style="text-decoration:none; color:inherit; display:block;">
                <div class="stat-card" style="cursor:pointer;">
                    <div class="stat-icon amber"><i class="bi bi-star-fill"></i></div>
                    <div class="stat-content">
                        <div class="stat-label">Company Evaluation</div>
                        <div class="stat-value">{{ $evaluationCount }}</div>
                    </div>
                </div>
            </a>
        </div>
        @endif
    </div>

    <!-- Main Dashboard Row -->
    <div class="row g-3 mb-3">
        <!-- Current Placement Status -->
        <div class="col-lg-8">
            <div class="card h-100 mb-0">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-briefcase text-purple" style="color:var(--purple-600); font-size:1.05rem;"></i>
                        <span class="card-title mb-0">Current OJT Placement</span>
                    </div>
                    @if($placement)
                        <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:0.75rem; padding:3px 8px;">Active</span>
                    @endif
                </div>
                <div class="card-body">
                    @if($placement)
                        <!-- Placement Meta Grid -->
                        <div class="placement-meta-grid mb-3">
                            <div class="meta-item">
                                <span class="meta-label">Company</span>
                                <span class="meta-value fw-semibold text-truncate">{{ $placement->company?->company_name ?? $placement->company_name ?? 'N/A' }}</span>
                            </div>
                            <div class="meta-item">
                                <span class="meta-label">Coordinator / Supervisor</span>
                                <span class="meta-value fw-semibold text-truncate">{{ $placement->supervisor?->full_name ?? $placement->coordinator?->full_name ?? $placement->supervisor_name ?? 'N/A' }}</span>
                            </div>
                            <div class="meta-item">
                                <span class="meta-label">Start Date</span>
                                <span class="meta-value fw-semibold">{{ $placement->start_date?->format('M d, Y') ?? 'Not set' }}</span>
                            </div>
                        </div>

                        @php
                            $userCourse = auth()->user()->course ?? auth()->user()->ojtInfo?->course ?? 'BSIT';
                            $defaultTargetHours = in_array($userCourse, ['BSCS', 'CS']) ? 240 : 720;
                            $targetHours = $placement->total_required_hours ?? $defaultTargetHours;
                        @endphp

                        <!-- Progress Bar & Hours -->
                        <div class="placement-progress-box mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="text-muted small fw-semibold">Hours Completed</span>
                                <span class="small">
                                    <strong class="text-purple" style="color:var(--purple-700);">{{ formatHoursMinutes($hoursLogged ?? 0) }}</strong>
                                    <span class="text-muted"> / {{ $targetHours }} hrs</span>
                                    <span class="badge bg-purple-light ms-1" style="background:rgba(124,58,237,0.1); color:var(--purple-700); font-size:0.72rem;">
                                        {{ number_format(($hoursLogged ?? 0) / max($targetHours, 1) * 100, 0) }}%
                                    </span>
                                </span>
                            </div>
                            <div class="progress" style="height: 8px; border-radius: 4px; background: var(--gray-200);">
                                <div class="progress-bar" role="progressbar" 
                                     style="width: {{ min(($hoursLogged ?? 0) / max($targetHours, 1) * 100, 100) }}%; background: linear-gradient(90deg, var(--purple-500), #10b981); border-radius: 4px;" 
                                     aria-valuenow="{{ min(($hoursLogged ?? 0) / max($targetHours, 1) * 100, 100) }}" aria-valuemin="0" aria-valuemax="100">
                                </div>
                            </div>
                        </div>

                        <!-- 3 Stat Metrics -->
                        <div class="row g-2 text-center">
                            <div class="col-4">
                                <div class="metric-pill">
                                    <span class="metric-num">{{ $placement->getDaysElapsed() }}</span>
                                    <span class="metric-txt">Days Elapsed</span>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="metric-pill">
                                    <span class="metric-num">{{ $placement->getDaysRemaining() }}</span>
                                    <span class="metric-txt">Days Left</span>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="metric-pill">
                                    <span class="metric-num">{{ number_format(($hoursLogged ?? 0) / max($placement->getDaysElapsed(), 1), 1) }}</span>
                                    <span class="metric-txt">Avg Hrs/Day</span>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="text-center py-3">
                            <i class="bi bi-briefcase text-muted" style="font-size: 2rem; opacity: 0.4;"></i>
                            <p class="text-muted small mt-2 mb-1"><strong>No active OJT placement found</strong></p>
                            <span class="text-secondary" style="font-size:0.78rem;">Contact your school coordinator to set up your placement.</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Today's DTR -->
        <div class="col-lg-4">
            <div class="card h-100 mb-0">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-clock-history text-purple" style="color:var(--purple-600); font-size:1.05rem;"></i>
                        <span class="card-title mb-0">Today's Time Record</span>
                    </div>
                </div>
                <div class="card-body d-flex flex-column justify-content-center">
                    @if($todayDtr)
                        @php
                            $todayNextAction = $todayDtr->nextAction();
                        @endphp
                        <div class="dtr-today-info mb-3">
                            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                                <span class="text-muted small">Time In</span>
                                <span class="fw-bold">
                                    @if($todayDtr->time_in)
                                        {{ $todayDtr->time_in->format('h:i A') }}
                                    @elseif($todayDtr->pm_time_in)
                                        {{ $todayDtr->pm_time_in->format('h:i A') }} <small class="text-muted">(PM)</small>
                                    @else
                                        —
                                    @endif
                                </span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                                <span class="text-muted small">Time Out</span>
                                <span class="fw-bold">
                                    @if($todayDtr->pm_time_out)
                                        {{ $todayDtr->pm_time_out->format('h:i A') }}
                                    @elseif($todayDtr->time_out)
                                        {{ $todayDtr->time_out->format('h:i A') }} <small class="text-muted">(AM)</small>
                                    @else
                                        Pending
                                    @endif
                                </span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                                <span class="text-muted small">Hours Logged</span>
                                <span class="fw-bold text-success">{{ formatHoursMinutes($todayDtr->hours_worked ?? 0) }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center py-2">
                                <span class="text-muted small">Status</span>
                                @if($todayDtr->status === 'verified')
                                    <span class="badge bg-success" style="font-size:0.72rem;">Verified</span>
                                @elseif($todayDtr->status === 'pending')
                                    <span class="badge bg-warning text-dark" style="font-size:0.72rem;">Pending</span>
                                @else
                                    <span class="badge bg-danger" style="font-size:0.72rem;">{{ ucfirst($todayDtr->status) }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="mt-auto">
                            @if($todayNextAction === 'pm_in')
                                <a href="{{ route('student.dtr.show', $todayDtr->id) }}" class="btn btn-warning text-dark btn-sm w-100 fw-semibold">
                                    <i class="bi bi-sun me-1"></i> PM Clock In Now
                                </a>
                            @elseif(in_array($todayNextAction, ['am_out', 'pm_out']))
                                <a href="{{ route('student.dtr.show', $todayDtr->id) }}" class="btn btn-success btn-sm w-100">
                                    <i class="bi bi-box-arrow-right me-1"></i> Clock Out Now
                                </a>
                            @else
                                <a href="{{ route('student.dtr.show', $todayDtr->id) }}" class="btn btn-outline-primary btn-sm w-100">
                                    <i class="bi bi-eye me-1"></i> View Record &amp; Map
                                </a>
                            @endif
                        </div>
                    @else
                        <div class="text-center py-2 my-auto">
                            <div class="dtr-empty-icon mb-2">
                                <i class="bi bi-plus-circle-dotted"></i>
                            </div>
                            <p class="text-muted fw-semibold small mb-1">No DTR entry for today</p>
                            @if(auth()->user()->hasAssignedCompany())
                                <p class="text-muted mb-3" style="font-size:0.75rem;">Log your attendance and daily work hours</p>
                                <a href="{{ route('student.dtr.create') }}" class="btn btn-primary btn-sm">
                                    <i class="bi bi-plus-lg me-1"></i> Create DTR Entry
                                </a>
                            @else
                                <p class="text-muted mb-3" style="font-size:0.75rem;">You need an assigned company before creating DTR entries</p>
                                <button class="btn btn-secondary btn-sm" disabled title="Company assignment required by coordinator">
                                    <i class="bi bi-lock-fill me-1"></i> Awaiting Company Assignment
                                </button>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activity -->
    <div class="row g-3">
        <div class="col-12">
            <div class="card mb-0">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-file-earmark-text text-purple" style="color:var(--purple-600); font-size:1.05rem;"></i>
                        <span class="card-title mb-0">Recent Reports</span>
                    </div>
                    <a href="{{ route('student.reports.index') }}" class="btn btn-ghost btn-sm" style="font-size:0.8rem; padding:3px 10px;">View All</a>
                </div>
                <div class="card-body p-0">
                    @if($recentReports && $recentReports->count())
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0" style="font-size:0.85rem;">
                                <thead class="table-light">
                                    <tr>
                                        <th style="font-weight:600; font-size:0.75rem; text-transform:uppercase; color:var(--gray-500);">Date Submitted</th>
                                        <th style="font-weight:600; font-size:0.75rem; text-transform:uppercase; color:var(--gray-500);">Status</th>
                                        <th class="pe-3 text-end" style="font-weight:600; font-size:0.75rem; text-transform:uppercase; color:var(--gray-500);">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($recentReports->take(4) as $report)
                                        <tr>
                                            <td class="ps-3 text-muted" style="font-size:0.8rem;">
                                                {{ $report->created_at->format('M d, Y') }} ({{ $report->created_at->diffForHumans() }})
                                            </td>
                                            <td>
                                                @if($report->status === 'approved')
                                                    <span class="badge bg-success-subtle text-success" style="font-size:0.72rem;">Approved</span>
                                                @elseif($report->status === 'submitted')
                                                    <span class="badge bg-info-subtle text-info" style="font-size:0.72rem;">Submitted</span>
                                                @elseif($report->status === 'rejected')
                                                    <span class="badge bg-danger-subtle text-danger" style="font-size:0.72rem;">Rejected</span>
                                                @else
                                                    <span class="badge bg-secondary-subtle text-secondary" style="font-size:0.72rem;">{{ ucfirst($report->status) }}</span>
                                                @endif
                                            </td>
                                            <td class="pe-3 text-end">
                                                <a href="{{ route('student.reports.index') }}" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size:0.75rem;">View</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="d-flex flex-column align-items-center justify-content-center text-center py-4 px-3">
                            <i class="bi bi-file-earmark text-muted d-block mb-2" style="font-size: 2rem; opacity: 0.4;"></i>
                            <p class="text-muted small mb-2">No progress reports submitted yet</p>
                            @if(auth()->user()->hasAssignedCompany())
                                <a href="{{ route('student.reports.create') }}" class="btn btn-outline-primary btn-sm px-3" style="font-size:0.8rem;">
                                    <i class="bi bi-plus-lg me-1"></i> Submit a Report
                                </a>
                            @else
                                <button class="btn btn-secondary btn-sm px-3" disabled style="font-size:0.8rem;" title="Company assignment required">
                                    <i class="bi bi-lock-fill me-1"></i> Awaiting Company Assignment
                                </button>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if($hasEvaluations && isset($evaluations) && $evaluations->count() > 0)
    <!-- Company Performance Evaluation Section (Visible only once evaluated) -->
    <div class="row g-3 mt-1">
        <div class="col-12">
            <div class="card mb-0">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-award-fill" style="color:#6d28d9; font-size:1.05rem;"></i>
                        <span class="card-title mb-0">Company Performance Evaluation</span>
                    </div>
                    <a href="{{ route('student.evaluations.index') }}" class="btn btn-sm btn-outline-primary" style="font-size:0.8rem; padding:3px 12px;">
                        <i class="bi bi-eye me-1"></i> View Full Evaluation
                    </a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size:0.85rem;">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3" style="font-weight:600; font-size:0.75rem; text-transform:uppercase; color:var(--gray-500);">Company &amp; Evaluator</th>
                                    <th style="font-weight:600; font-size:0.75rem; text-transform:uppercase; color:var(--gray-500);">Evaluation Date</th>
                                    <th style="font-weight:600; font-size:0.75rem; text-transform:uppercase; color:var(--gray-500);">Rating</th>
                                    <th class="pe-3 text-end" style="font-weight:600; font-size:0.75rem; text-transform:uppercase; color:var(--gray-500);">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($evaluations as $eval)
                                    <tr>
                                        <td class="ps-3">
                                            <div class="fw-bold text-dark">{{ $eval->supervisor?->company_name ?? ($placement?->company?->company_name ?? $placement?->company_name ?? 'Company') }}</div>
                                            <small class="text-muted">Evaluated by: {{ $eval->supervisor?->full_name ?? 'Company Coordinator' }}</small>
                                        </td>
                                        <td class="text-muted">
                                            {{ $eval->evaluation_date ? $eval->evaluation_date->format('M d, Y') : 'N/A' }}
                                        </td>
                                        <td>
                                            <span class="badge bg-primary px-2 py-1">
                                                {{ $eval->average_percentage ? number_format($eval->average_percentage, 2) . '%' : number_format(($eval->average_rating / 5) * 100, 2) . '%' }}
                                            </span>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 ms-1">
                                                {{ $eval->computed_adjectival_rating }}
                                            </span>
                                        </td>
                                        <td class="pe-3 text-end">
                                            <a href="{{ route('student.evaluations.index') }}" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size:0.75rem;">View Details</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>

<style>
.dashboard-wrapper {
    max-width: 100%;
}

.placement-meta-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 8px 16px;
    background: var(--gray-50);
    padding: 10px 14px;
    border-radius: 8px;
    border: 1px solid var(--gray-100);
}

.meta-item {
    display: flex;
    flex-direction: column;
}

.meta-label {
    font-size: 0.7rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--gray-400);
    margin-bottom: 2px;
}

.meta-value {
    font-size: 0.85rem;
    color: var(--gray-800);
}

.metric-pill {
    background: var(--gray-50);
    border: 1px solid var(--gray-200);
    border-radius: 8px;
    padding: 8px 10px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
}

.metric-num {
    font-size: 1.25rem;
    font-weight: 700;
    color: var(--gray-900);
    line-height: 1.1;
}

.metric-txt {
    font-size: 0.7rem;
    font-weight: 500;
    color: var(--gray-500);
    margin-top: 2px;
}

.dtr-empty-icon {
    font-size: 2.2rem;
    color: var(--purple-400);
    line-height: 1;
}

.btn-ghost {
    background: transparent;
    border: none;
    color: var(--purple-600);
    font-weight: 500;
}
.btn-ghost:hover {
    background: rgba(124, 58, 237, 0.08);
    color: var(--purple-700);
}
</style>
@endsection
