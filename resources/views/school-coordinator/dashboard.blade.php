@extends('layouts.app')

@section('title', 'School Coordinator Dashboard - OJT System')
@section('page-title', 'Dashboard')

@section('content')
<div class="container-fluid">
    {{-- Header Banner --}}
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h3 class="fw-bold mb-1" style="color:var(--gray-900, #111827);">School Coordinator Portal</h3>
            <p class="text-muted mb-0">Overview of student OJT progress, report submissions, and monitoring</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('school-coordinator.reports.index') }}" class="btn btn-outline-primary">
                <i class="bi bi-file-earmark-text me-1"></i> Student Reports
            </a>
        </div>
    </div>

    {{-- Metric Stat Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card shadow-sm border-0 h-100" style="border-radius:12px; background:linear-gradient(135deg, #4f46e5 0%, #3730a3 100%); color:#fff;">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span style="font-size:0.88rem; font-weight:500; opacity:0.9;">Total Students</span>
                        <div style="width:40px; height:40px; border-radius:10px; background:rgba(255,255,255,0.2); display:flex; align-items:center; justify-content:center;">
                            <i class="bi bi-people-fill fs-5"></i>
                        </div>
                    </div>
                    <h2 class="fw-bold mb-1">{{ $studentCount }}</h2>
                    <small style="opacity:0.85;">{{ $activePlacementCount }} active in placement</small>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card shadow-sm border-0 h-100" style="border-radius:12px; background:linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color:#fff;">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span style="font-size:0.88rem; font-weight:500; opacity:0.9;">Pending Reports</span>
                        <div style="width:40px; height:40px; border-radius:10px; background:rgba(255,255,255,0.2); display:flex; align-items:center; justify-content:center;">
                            <i class="bi bi-file-earmark-check-fill fs-5"></i>
                        </div>
                    </div>
                    <h2 class="fw-bold mb-1">{{ $pendingReportCount }}</h2>
                    <small style="opacity:0.85;">Awaiting company coordinator review</small>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card shadow-sm border-0 h-100" style="border-radius:12px; background:linear-gradient(135deg, #10b981 0%, #047857 100%); color:#fff;">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span style="font-size:0.88rem; font-weight:500; opacity:0.9;">Total Verified Hours</span>
                        <div style="width:40px; height:40px; border-radius:10px; background:rgba(255,255,255,0.2); display:flex; align-items:center; justify-content:center;">
                            <i class="bi bi-clock-history fs-5"></i>
                        </div>
                    </div>
                    <h2 class="fw-bold mb-1">{{ number_format($totalHoursCompleted, 1) }}</h2>
                    <small style="opacity:0.85;">Avg completion: {{ $avgCompletion }}%</small>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card shadow-sm border-0 h-100" style="border-radius:12px; background:linear-gradient(135deg, #ef4444 0%, #b91c1c 100%); color:#fff;">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span style="font-size:0.88rem; font-weight:500; opacity:0.9;">Open Issues</span>
                        <div style="width:40px; height:40px; border-radius:10px; background:rgba(255,255,255,0.2); display:flex; align-items:center; justify-content:center;">
                            <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                        </div>
                    </div>
                    <h2 class="fw-bold mb-1">{{ $openIssueCount }}</h2>
                    <small style="opacity:0.85;">Student/coordinator reported</small>
                </div>
            </div>
        </div>
    </div>

    {{-- Main Content Grid --}}
    <div class="row g-4 align-items-stretch">
        {{-- Left Column: Pending Reports & Open Issues --}}
        <div class="col-lg-8 d-flex flex-column">
            {{-- Pending Reports Card --}}
            <div class="card shadow-sm border-0 mb-4" style="border-radius:12px;">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-clock-history text-warning fs-5"></i>
                        <h5 class="mb-0 fw-bold">Pending Student Reports</h5>
                    </div>
                    <a href="{{ route('school-coordinator.reports.index') }}" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body p-0">
                    @if($pendingReports && $pendingReports->count())
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Student</th>
                                        <th>Report Type</th>
                                        <th>Submitted On</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($pendingReports as $report)
                                        <tr>
                                            <td>
                                                <div class="fw-semibold text-dark">{{ $report->submittedBy?->full_name }}</div>
                                                <small class="text-muted">{{ $report->submittedBy?->ojtInfo?->student_number ?? $report->submittedBy?->email }}</small>
                                            </td>
                                            <td>
                                                @if($report->report_type === 'weekly')
                                                    <span class="badge bg-info-subtle text-info border border-info-subtle px-2 py-1">Weekly</span>
                                                @else
                                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1">Monthly</span>
                                                @endif
                                            </td>
                                            <td>
                                                <small class="text-muted">{{ $report->created_at->format('M d, Y') }}</small>
                                            </td>
                                            <td class="text-end">
                                                <a href="{{ route('school-coordinator.reports.show', $report->id) }}" class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-eye me-1"></i> View
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-4 text-muted">
                            <i class="bi bi-check2-circle fs-2 text-success d-block mb-2"></i>
                            No pending reports right now. All caught up!
                        </div>
                    @endif
                </div>
            </div>

            {{-- Recent Issues --}}
            <div class="card shadow-sm border-0 flex-grow-1 mb-0" style="border-radius:12px;">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-shield-exclamation text-danger fs-5"></i>
                        <h5 class="mb-0 fw-bold">Active OJT Issues</h5>
                    </div>
                    <a href="{{ route('school-coordinator.issues.index') }}" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body p-0">
                    @if($pendingIssues && $pendingIssues->count())
                        <div class="list-group list-group-flush">
                            @foreach($pendingIssues as $issue)
                                <div class="list-group-item p-3 d-flex justify-content-between align-items-start gap-3">
                                    <div>
                                        <div class="d-flex align-items-center gap-2 mb-1">
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle text-capitalize">{{ str_replace('_', ' ', $issue->issue_type) }}</span>
                                            <span class="fw-semibold text-dark">{{ $issue->student?->full_name }}</span>
                                        </div>
                                        <p class="text-muted small mb-1" style="max-width:500px;">{{ \Illuminate\Support\Str::limit($issue->description, 120) }}</p>
                                        <small class="text-muted">Reported {{ $issue->created_at->diffForHumans() }} by {{ $issue->reporter?->full_name ?? 'System' }}</small>
                                    </div>
                                    <a href="{{ route('school-coordinator.issues.show', $issue->id) }}" class="btn btn-sm btn-outline-secondary">View Details</a>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-4 text-muted">
                            <i class="bi bi-shield-check fs-2 text-success d-block mb-2"></i>
                            No open issues reported.
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Right Column: Students Needing Attention --}}
        <div class="col-lg-4 d-flex flex-column">
            {{-- Students At Risk Card --}}
            <div class="card shadow-sm border-0 flex-grow-1 mb-0 d-flex flex-column" style="border-radius:12px;">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-exclamation-circle text-warning fs-5"></i>
                        <h5 class="mb-0 fw-bold">Students Needing Attention</h5>
                    </div>
                    <a href="{{ route('school-coordinator.hours.index') }}" class="btn btn-sm btn-link text-decoration-none">Hours</a>
                </div>
                <div class="card-body p-3 flex-grow-1" style="max-height: 440px; overflow-y: auto;">
                    @if($atRiskStudents && $atRiskStudents->count())
                        <div class="d-flex flex-column gap-3">
                            @foreach($atRiskStudents->take(5) as $st)
                                @php
                                    $req = $st->currentPlacement?->total_required_hours
                                        ?? (in_array($st->ojtInfo?->course, ['BSCS', 'CS']) ? 240 : 720);
                                    $pct = $req > 0 ? min(100, round(($st->totalHours / $req) * 100)) : 0;
                                @endphp
                                <div class="p-3 bg-light rounded-3">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <strong class="text-dark">{{ $st->full_name }}</strong>
                                        <span class="badge bg-warning text-dark">{{ $pct }}%</span>
                                    </div>
                                    <div class="text-muted small mb-2">{{ $st->ojtInfo?->company_name ?? 'No Company' }}</div>
                                    <div class="progress" style="height: 6px;">
                                        <div class="progress-bar bg-warning" role="progressbar" style="width: {{ $pct }}%"></div>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mt-2">
                                        <small class="text-muted">{{ $st->totalHours }} / {{ $req }} hrs</small>
                                        <a href="{{ route('school-coordinator.students.show', $st->id) }}" class="small fw-semibold text-primary">View Student &rarr;</a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-4 text-muted">
                            <i class="bi bi-emoji-smile fs-2 text-success d-block mb-2"></i>
                            All active students are currently on track!
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
