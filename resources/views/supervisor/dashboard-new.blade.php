@extends('layouts.app')

@section('title', 'Company Coordinator Dashboard - OJT System')
@section('page-title', 'Dashboard')

@section('content')
<div class="container-fluid">
    {{-- Header Banner --}}
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h3 class="fw-bold mb-1" style="color:var(--gray-900, #0f172a); letter-spacing:-0.02em;">Company Coordinator Portal</h3>
            <p class="text-muted mb-0" style="font-size:0.88rem;">Manage company trainees, verify daily time records (DTR), and evaluate performance</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('supervisor.dtr.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-clock-history me-1"></i> Verify DTR
            </a>
            <a href="{{ route('supervisor.evaluations') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-star me-1"></i> Evaluate Trainees
            </a>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="stat-row">
        <div class="stat-card">
            <div class="stat-icon purple">
                <i class="bi bi-people-fill"></i>
            </div>
            <div class="stat-content">
                <div class="stat-label">Trainees</div>
                <div class="stat-value">{{ $traineeCount ?? 0 }}</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon amber">
                <i class="bi bi-clock-history"></i>
            </div>
            <div class="stat-content">
                <div class="stat-label">Pending DTR</div>
                <div class="stat-value">{{ $pendingDtrCount ?? 0 }}</div>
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

    <!-- Trainees List -->
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2">
                <div style="width:32px; height:32px; border-radius:8px; background:#f5f3ff; color:#6d28d9; display:flex; align-items:center; justify-content:center; border:1px solid #ddd6fe;">
                    <i class="bi bi-people-fill"></i>
                </div>
                <h5 class="mb-0 card-title">Your Trainees</h5>
            </div>
            <span class="badge badge-review">{{ $trainees->count() }} active trainees</span>
        </div>
        <div class="card-body p-0">
            @if($trainees->count())
                <div class="table-wrapper">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Trainee Name</th>
                                <th style="min-width:160px;">Progress</th>
                                <th>Verified Hours</th>
                                <th style="text-align:right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($trainees as $trainee)
                                @php
                                    $pct = $trainee->currentPlacement ? round($trainee->currentPlacement->getProgressPercentage()) : 0;
                                @endphp
                                <tr>
                                    <td>
                                        <div class="fw-bold" style="color:#0f172a;">{{ $trainee->fname }} {{ $trainee->lname }}</div>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="progress flex-grow-1" style="height: 7px; background:#e2e8f0; border-radius:999px;">
                                                <div class="progress-bar" style="width: {{ $pct }}%; background: linear-gradient(90deg, #10b981, #059669); border-radius:999px;"></div>
                                            </div>
                                            <span style="font-size:0.75rem; font-weight:700; color:var(--gray-600);">{{ $pct }}%</span>
                                        </div>
                                    </td>
                                    <td><strong style="color:var(--purple-700);">{{ $trainee->verifiedHours ?? 0 }}</strong> <span class="text-muted" style="font-size:0.78rem;">hrs</span></td>
                                    <td style="text-align:right;">
                                        <a href="{{ route('supervisor.trainees.show', $trainee->id) }}" class="btn btn-sm btn-primary">
                                            <i class="bi bi-eye me-1"></i> View Details
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="empty-state">
                    <i class="bi bi-people text-muted fs-2 mb-2"></i>
                    <h3>No Trainees Assigned Yet</h3>
                    <p>Students assigned to your company will appear here.</p>
                </div>
            @endif
        </div>
    </div>

    <!-- Pending Approvals & Issues -->
    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header d-flex align-items-center gap-2">
                    <div style="width:32px; height:32px; border-radius:8px; background:#fffbeb; color:#d97706; display:flex; align-items:center; justify-content:center; border:1px solid #fde68a;">
                        <i class="bi bi-clock-history"></i>
                    </div>
                    <h5 class="mb-0 card-title">DTR Awaiting Verification</h5>
                </div>
                <div class="card-body">
                    @if($pendingDtr && $pendingDtr->count())
                        <div style="display:flex; flex-direction:column; gap:10px;">
                            @foreach($pendingDtr->take(5) as $dtr)
                                <div style="background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:12px 14px; display:flex; align-items:center; justify-content:space-between; gap:12px;">
                                    <div>
                                        <div style="font-weight:700; color:#0f172a; font-size:0.88rem;">{{ $dtr->student->fname }} {{ $dtr->student->lname }}</div>
                                        <div style="font-size:0.8rem; color:#64748b; margin-top:2px;">{{ $dtr->record_date ? $dtr->record_date->format('M d, Y') : 'N/A' }} • <strong style="color:var(--purple-700);">{{ $dtr->hours_worked ?? 0 }} hrs</strong></div>
                                    </div>
                                    <div class="d-flex gap-1">
                                        <form action="{{ route('supervisor.dtr.verify', $dtr->id) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success">
                                                <i class="bi bi-check-lg me-1"></i> Verify
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="empty-state">
                            <i class="bi bi-check-circle text-success fs-2 mb-2"></i>
                            <h3>All DTR Records Verified</h3>
                            <p>No pending daily time records awaiting verification.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header d-flex align-items-center gap-2">
                    <div style="width:32px; height:32px; border-radius:8px; background:#fee2e2; color:#b91c1c; display:flex; align-items:center; justify-content:center; border:1px solid #fecaca;">
                        <i class="bi bi-shield-exclamation"></i>
                    </div>
                    <h5 class="mb-0 card-title">Open Trainee Issues</h5>
                </div>
                <div class="card-body">
                    @if(isset($pendingIssues) && $pendingIssues->count())
                        <div style="display:flex; flex-direction:column; gap:10px;">
                            @foreach($pendingIssues->take(5) as $issue)
                                <div style="background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:12px 14px; display:flex; align-items:center; justify-content:space-between; gap:12px;">
                                    <div>
                                        <div style="font-weight:700; color:#0f172a; font-size:0.88rem;">{{ ucfirst($issue->issue_type) }}</div>
                                        <div style="font-size:0.8rem; color:#64748b; margin-top:2px;">{{ $issue->student?->full_name }} • {{ $issue->created_at->diffForHumans() }}</div>
                                    </div>
                                    <a href="{{ route('supervisor.issues.show', $issue->id) }}" class="btn btn-sm btn-primary">
                                        View
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="empty-state">
                            <i class="bi bi-shield-check text-success fs-2 mb-2"></i>
                            <h3>No Open Issues</h3>
                            <p>No active issues reported for your company's trainees.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
