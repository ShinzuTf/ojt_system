@extends('layouts.app')

@section('title', 'Coordinator Dashboard - OJT System')
@section('page-title', 'Dashboard')

@section('content')
<div class="container-fluid">
    {{-- Header Banner --}}
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h3 class="fw-bold mb-1" style="color:var(--gray-900, #0f172a); letter-spacing:-0.02em;">Coordinator Portal</h3>
            <p class="text-muted mb-0" style="font-size:0.88rem;">Monitor assigned trainees, verify DTRs, and resolve issues</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('coordinator.dtr.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-geo-alt-fill text-danger me-1"></i> Office Location &amp; DTR Schedule
            </a>
            <a href="{{ route('coordinator.students.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-people me-1"></i> My Trainees
            </a>
            <a href="{{ route('coordinator.evaluations.index') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-star me-1"></i> Evaluations
            </a>
        </div>
    </div>

    <!-- Assigned Students -->
    <div class="row g-4 mb-4 align-items-start">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <div style="width:32px; height:32px; border-radius:8px; background:#f5f3ff; color:#6d28d9; display:flex; align-items:center; justify-content:center; border:1px solid #ddd6fe;">
                            <i class="bi bi-people-fill"></i>
                        </div>
                        <h5 class="mb-0 card-title">Assigned Students</h5>
                    </div>
                    <a href="{{ route('coordinator.students.index') }}" class="btn btn-sm btn-ghost">View All</a>
                </div>
                <div class="card-body p-0">
                    @if($atRiskStudents && $atRiskStudents->count())
                        <div class="table-wrapper">
                            <table class="data-table mb-0">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Company</th>
                                        <th>Hours</th>
                                        <th style="min-width:160px;">Progress</th>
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
                                            <td><strong>{{ $student->full_name }}</strong></td>
                                            <td><span class="text-muted" style="font-size:0.85rem;">{{ $student->currentPlacement->company_display_name }}</span></td>
                                            <td><strong style="color:var(--purple-700);">{{ $done }}</strong> <span class="text-muted" style="font-size:0.78rem;">/ {{ $req }} hrs</span></td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="progress flex-grow-1" style="height: 7px; background:#e2e8f0; border-radius:999px;">
                                                        <div class="progress-bar" style="width: {{ $pct }}%; background: linear-gradient(90deg, #7c3aed, #6d28d9); border-radius:999px;"></div>
                                                    </div>
                                                    <span style="font-size:0.75rem; font-weight:700; color:var(--gray-600);">{{ $pct }}%</span>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="empty-state" style="padding: 28px 20px;">
                            <i class="bi bi-people text-muted fs-2 mb-2"></i>
                            <h3>No Students Assigned</h3>
                            <p class="mb-0">No trainees are assigned to your supervision yet.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Issues -->
    <div class="row g-4 mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex align-items-center gap-2">
                    <div style="width:32px; height:32px; border-radius:8px; background:#fee2e2; color:#b91c1c; display:flex; align-items:center; justify-content:center; border:1px solid #fecaca;">
                        <i class="bi bi-shield-exclamation"></i>
                    </div>
                    <h5 class="mb-0 card-title">Issues</h5>
                </div>
                <div class="card-body">
                    @if($pendingIssues && $pendingIssues->count())
                        <div style="display:flex; flex-direction:column; gap:10px;">
                            @foreach($pendingIssues->take(5) as $issue)
                                <div style="background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:12px 14px; display:flex; align-items:center; justify-content:space-between; gap:12px;">
                                    <div>
                                        <div style="font-weight:700; color:#0f172a; font-size:0.88rem;">{{ ucfirst($issue->issue_type) }}</div>
                                        <div style="font-size:0.8rem; color:#64748b; margin-top:2px;">{{ $issue->student?->full_name ?? 'Unknown student' }} • <span style="font-size:0.75rem;">{{ $issue->created_at->diffForHumans() }}</span></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        @if($openIssueCount > 5)
                            <a href="{{ route('coordinator.issues.index') }}" class="btn btn-outline-primary btn-sm mt-3 w-100 justify-content-center">View All ({{ $openIssueCount }})</a>
                        @endif
                    @else
                        <div class="empty-state" style="padding: 24px 20px;">
                            <i class="bi bi-shield-check text-success fs-2 mb-2"></i>
                            <h3>No Pending Issues</h3>
                            <p class="mb-0">All reported student issues are resolved.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

</div>
@endsection
