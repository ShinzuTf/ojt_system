@extends('layouts.app')

@section('title', 'Admin Dashboard - OJT System')
@section('page-title', 'Dashboard')

@section('content')
<div class="container-fluid">
    {{-- Header Banner --}}
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h3 class="fw-bold mb-1" style="color:var(--gray-900, #0f172a); letter-spacing:-0.02em;">Admin Control Center</h3>
            <p class="text-muted mb-0" style="font-size:0.88rem;">System-wide overview of student progress, placements, and monitoring</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.trainees.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-people me-1"></i> Trainees List
            </a>
            <a href="{{ route('admin.users') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-person-gear me-1"></i> Manage UsersZZZzZZzxxc
            </a>
        </div>
    </div>

    <!-- Quick Stats - OJT Monitoring -->
    <div class="stat-row">
        <div class="stat-card">
            <div class="stat-icon purple">
                <i class="bi bi-mortarboard-fill"></i>
            </div>
            <div class="stat-content">
                <div class="stat-label">Total Students</div>
                <div class="stat-value">{{ $studentCount ?? 0 }}</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon green">
                <i class="bi bi-briefcase-fill"></i>
            </div>
            <div class="stat-content">
                <div class="stat-label">Active Placements</div>
                <div class="stat-value">{{ $activePlacementCount ?? 0 }}</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon red">
                <i class="bi bi-exclamation-triangle-fill"></i>
            </div>
            <div class="stat-content">
                <div class="stat-label">Open Issues</div>
                <div class="stat-value">{{ $openIssueCount ?? 0 }}</div>
            </div>
        </div>
    </div>

    <!-- At-Risk Students & System Overview -->
    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <div style="width:32px; height:32px; border-radius:8px; background:#fffbeb; color:#d97706; display:flex; align-items:center; justify-content:center; border:1px solid #fde68a;">
                            <i class="bi bi-exclamation-circle-fill"></i>
                        </div>
                        <h5 class="mb-0 card-title">Students Requiring Attention</h5>
                    </div>
                    <a href="{{ route('admin.trainees.index') }}" class="btn btn-sm btn-ghost">View All</a>
                </div>
                <div class="card-body p-0">
                    @if($atRiskStudents && $atRiskStudents->count())
                        <div class="table-wrapper">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Student Name</th>
                                        <th>Company</th>
                                        <th>Hours Completed</th>
                                        <th style="min-width:140px;">Progress</th>
                                        <th style="text-align:right;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($atRiskStudents as $student)
                                        @php
                                            $req = $student->currentPlacement->total_required_hours ?? 720;
                                            $done = $student->totalHours ?? 0;
                                            $pct = $req > 0 ? min(100, round(($done / $req) * 100)) : 0;
                                        @endphp
                                        <tr>
                                            <td>
                                                <div class="fw-bold" style="color:#0f172a;">{{ $student->full_name }}</div>
                                            </td>
                                            <td>
                                                <span class="text-muted" style="font-size:0.85rem;">{{ $student->currentPlacement->company_display_name }}</span>
                                            </td>
                                            <td>
                                                <strong style="color:var(--purple-700);">{{ formatHoursMinutes($done) }}</strong> <span class="text-muted" style="font-size:0.78rem;">/ {{ $req }} hrs</span>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="progress flex-grow-1" style="height: 7px; background:#e2e8f0; border-radius:999px;">
                                                        <div class="progress-bar" style="width: {{ $pct }}%; background: linear-gradient(90deg, #7c3aed, #6d28d9); border-radius:999px;"></div>
                                                    </div>
                                                    <span style="font-size:0.75rem; font-weight:700; color:var(--gray-600);">{{ $pct }}%</span>
                                                </div>
                                            </td>
                                            <td style="text-align:right;">
                                                <a href="{{ route('admin.placements.show', $student->currentPlacement->id ?? 0) }}" class="btn btn-sm btn-primary">
                                                    <i class="bi bi-eye me-1"></i> View
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="empty-state">
                            <i class="bi bi-check-circle text-success fs-2 mb-2"></i>
                            <h3>All Students On Track</h3>
                            <p>No trainees currently requiring urgent attention.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- System Overview -->
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header d-flex align-items-center gap-2">
                    <div style="width:32px; height:32px; border-radius:8px; background:#eff6ff; color:#1d4ed8; display:flex; align-items:center; justify-content:center; border:1px solid #bfdbfe;">
                        <i class="bi bi-graph-up-arrow"></i>
                    </div>
                    <h5 class="mb-0 card-title">OJT Overview</h5>
                </div>
                <div class="card-body" style="display:flex; flex-direction:column; gap:12px;">
                    <div style="background:#f8fafc; border:1px solid #f1f5f9; border-radius:10px; padding:12px 14px; display:flex; align-items:center; justify-content:space-between;">
                        <div>
                            <div class="text-muted" style="font-size:0.75rem; font-weight:600; text-transform:uppercase; letter-spacing:0.04em;">Reports Submitted</div>
                            <div style="font-size:1.25rem; font-weight:800; color:#0f172a; margin-top:2px;">{{ $reportCount ?? 0 }}</div>
                        </div>
                        <div style="width:36px; height:36px; border-radius:50%; background:#dbeafe; color:#1d4ed8; display:flex; align-items:center; justify-content:center;">
                            <i class="bi bi-file-earmark-text-fill"></i>
                        </div>
                    </div>

                    <div style="background:#f8fafc; border:1px solid #f1f5f9; border-radius:10px; padding:12px 14px; display:flex; align-items:center; justify-content:space-between;">
                        <div>
                            <div class="text-muted" style="font-size:0.75rem; font-weight:600; text-transform:uppercase; letter-spacing:0.04em;">Issues Resolved</div>
                            <div style="font-size:1.25rem; font-weight:800; color:#0f172a; margin-top:2px;">{{ $resolvedIssueCount ?? 0 }}</div>
                        </div>
                        <div style="width:36px; height:36px; border-radius:50%; background:#fef3c7; color:#b45309; display:flex; align-items:center; justify-content:center;">
                            <i class="bi bi-shield-check"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Issue Resolution & Daily Activity -->
    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header d-flex align-items-center gap-2">
                    <div style="width:32px; height:32px; border-radius:8px; background:#fee2e2; color:#b91c1c; display:flex; align-items:center; justify-content:center; border:1px solid #fecaca;">
                        <i class="bi bi-shield-exclamation"></i>
                    </div>
                    <h5 class="mb-0 card-title">Issues Requiring Resolution</h5>
                </div>
                <div class="card-body">
                    @if($pendingIssues && $pendingIssues->count())
                        <div style="display:flex; flex-direction:column; gap:10px;">
                            @foreach($pendingIssues->take(5) as $issue)
                                <div style="background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:12px 14px; display:flex; align-items:center; justify-content:space-between; gap:12px;">
                                    <div>
                                        <div style="font-weight:700; color:#0f172a; font-size:0.88rem;">{{ ucfirst($issue->issue_type) }}</div>
                                        <div style="font-size:0.8rem; color:#64748b; margin-top:2px;">{{ $issue->student->full_name }} • <span style="font-size:0.75rem;">{{ $issue->created_at->diffForHumans() }}</span></div>
                                    </div>
                                    <a href="{{ route('admin.ojt-issues.show', $issue->id) }}" class="btn btn-sm btn-primary">
                                        Review
                                    </a>
                                </div>
                            @endforeach
                        </div>
                        @if($openIssueCount > 5)
                            <a href="{{ route('admin.ojt-issues.index') }}" class="btn btn-outline-primary btn-sm mt-3 w-100 justify-content-center">View All Issues ({{ $openIssueCount }})</a>
                        @endif
                    @else
                        <div class="empty-state">
                            <i class="bi bi-shield-check text-success fs-2 mb-2"></i>
                            <h3>No Pending Issues</h3>
                            <p>All reported student & coordinator issues are cleared.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header d-flex align-items-center gap-2">
                    <div style="width:32px; height:32px; border-radius:8px; background:#f5f3ff; color:#6d28d9; display:flex; align-items:center; justify-content:center; border:1px solid #ddd6fe;">
                        <i class="bi bi-activity"></i>
                    </div>
                    <h5 class="mb-0 card-title">System Activity (Today)</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-6">
                            <div style="background:#f8fafc; border:1px solid #f1f5f9; border-radius:10px; padding:12px 14px;">
                                <div style="font-size:0.75rem; color:#64748b; font-weight:600; text-transform:uppercase;">DTR Entries</div>
                                <div style="font-size:1.4rem; font-weight:800; color:#0f172a; margin-top:2px;">{{ $dtrToday ?? 0 }}</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div style="background:#f8fafc; border:1px solid #f1f5f9; border-radius:10px; padding:12px 14px;">
                                <div style="font-size:0.75rem; color:#64748b; font-weight:600; text-transform:uppercase;">Reports Submitted</div>
                                <div style="font-size:1.4rem; font-weight:800; color:#0f172a; margin-top:2px;">{{ $reportsToday ?? 0 }}</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div style="background:#f8fafc; border:1px solid #f1f5f9; border-radius:10px; padding:12px 14px;">
                                <div style="font-size:0.75rem; color:#64748b; font-weight:600; text-transform:uppercase;">Issues Reported</div>
                                <div style="font-size:1.4rem; font-weight:800; color:#0f172a; margin-top:2px;">{{ $issuesReportedToday ?? 0 }}</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div style="background:#f8fafc; border:1px solid #f1f5f9; border-radius:10px; padding:12px 14px;">
                                <div style="font-size:0.75rem; color:#64748b; font-weight:600; text-transform:uppercase;">Approvals Processed</div>
                                <div style="font-size:1.4rem; font-weight:800; color:#0f172a; margin-top:2px;">{{ $approvalsToday ?? 0 }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activity Log -->
    <div class="row g-4 mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <div style="width:32px; height:32px; border-radius:8px; background:#f8fafc; color:#475569; display:flex; align-items:center; justify-content:center; border:1px solid #e2e8f0;">
                            <i class="bi bi-journal-text"></i>
                        </div>
                        <h5 class="mb-0 card-title">Recent Activity Log</h5>
                    </div>
                    <a href="{{ route('admin.activity-logs') }}" class="btn btn-sm btn-ghost">View All Logs</a>
                </div>
                <div class="card-body">
                    @if($recentLogs && $recentLogs->count())
                        <div style="display:flex; flex-direction:column; gap:8px;">
                            @foreach($recentLogs->whereNotIn('user.role', ['admin'])->take(5) as $log)
                                <div style="display:flex; align-items:center; justify-content:space-between; padding:10px 12px; border-bottom:1px solid #f1f5f9;">
                                    <div class="d-flex align-items-center gap-3">
                                        <div style="width:34px; height:34px; border-radius:50%; background:var(--purple-100); color:var(--purple-700); font-weight:700; font-size:0.8rem; display:flex; align-items:center; justify-content:center;">
                                            {{ strtoupper(substr($log->user->fname ?? 'S', 0, 1)) }}
                                        </div>
                                        <div>
                                            <div style="font-weight:700; font-size:0.86rem; color:#0f172a;">
                                                {{ $log->user->fname ?? 'System' }} {{ $log->user->lname ?? '' }}
                                            </div>
                                            <div style="font-size:0.8rem; color:#64748b;">{{ $log->action ?? 'No action details' }}</div>
                                        </div>
                                    </div>
                                    <span style="font-size:0.75rem; color:#94a3b8; font-weight:500;">{{ $log->created_at->diffForHumans() }}</span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="empty-state">
                            <i class="bi bi-clock-history text-muted fs-2 mb-2"></i>
                            <h3>No Activity Logs Yet</h3>
                            <p>System activity will appear here as users perform actions.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
