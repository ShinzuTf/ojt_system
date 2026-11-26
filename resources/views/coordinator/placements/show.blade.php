@extends('layouts.app')

@section('title', 'Placement Details - OJT System')
@section('page-title', 'Placement Details')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}">Dashboard</a>
    <span>/</span>
    <span class="current">Placement Details</span>
@endsection

@section('content')
<div class="container-fluid">
    {{-- Header Banner --}}
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h3 class="fw-bold mb-1" style="color:var(--gray-900, #0f172a); letter-spacing:-0.02em;">OJT Placement Record</h3>
            <p class="text-muted mb-0" style="font-size:0.88rem;">Detailed status, supervisor assignment, and progress metrics</p>
        </div>
        <div>
            <a href="javascript:history.back()" class="btn btn-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back
            </a>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <!-- Placement Info Card -->
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <div style="width:32px; height:32px; border-radius:8px; background:#f5f3ff; color:#6d28d9; display:flex; align-items:center; justify-content:center; border:1px solid #ddd6fe;">
                            <i class="bi bi-briefcase-fill"></i>
                        </div>
                        <h5 class="mb-0 card-title">Placement Information</h5>
                    </div>
                    <div>
                        @if($placement->status === 'active')
                            <span class="badge badge-approved"><span class="badge-dot"></span> Active</span>
                        @elseif($placement->status === 'pending')
                            <span class="badge badge-pending"><span class="badge-dot"></span> Pending</span>
                        @else
                            <span class="badge badge-submitted"><span class="badge-dot"></span> {{ ucfirst($placement->status ?? 'Completed') }}</span>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-3 mb-4">
                        <div class="col-sm-6">
                            <div style="background:#f8fafc; border:1px solid #f1f5f9; border-radius:10px; padding:14px;">
                                <div style="font-size:0.75rem; color:#64748b; font-weight:600; text-transform:uppercase;">Student Name</div>
                                <div style="font-size:1.05rem; font-weight:700; color:#0f172a; margin-top:2px;">{{ $placement->student->full_name ?? 'N/A' }}</div>
                                <div style="font-size:0.8rem; color:#64748b;">{{ $placement->student->student_number ?? $placement->student->id_number ?? 'No Student ID' }}</div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div style="background:#f8fafc; border:1px solid #f1f5f9; border-radius:10px; padding:14px;">
                                <div style="font-size:0.75rem; color:#64748b; font-weight:600; text-transform:uppercase;">Course / Year</div>
                                <div style="font-size:1.05rem; font-weight:700; color:#0f172a; margin-top:2px;">{{ $placement->student->course ?? 'BSIT' }}</div>
                                <div style="font-size:0.8rem; color:#64748b;">Year Level: {{ $placement->student->year_level ?? '4th Year' }}</div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div style="background:#f8fafc; border:1px solid #f1f5f9; border-radius:10px; padding:14px;">
                                <div style="font-size:0.75rem; color:#64748b; font-weight:600; text-transform:uppercase;">Host Company</div>
                                <div style="font-size:1.05rem; font-weight:700; color:#0f172a; margin-top:2px;">{{ $placement->company->company_name ?? $placement->company_name ?? 'N/A' }}</div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div style="background:#f8fafc; border:1px solid #f1f5f9; border-radius:10px; padding:14px;">
                                <div style="font-size:0.75rem; color:#64748b; font-weight:600; text-transform:uppercase;">Supervisor / Coordinator</div>
                                <div style="font-size:1.05rem; font-weight:700; color:#0f172a; margin-top:2px;">{{ $placement->supervisor->full_name ?? $placement->supervisor_name ?? 'Unassigned' }}</div>
                            </div>
                        </div>
                    </div>

                    <h6 class="fw-bold mb-3" style="color:#0f172a;">OJT Progress Metrics</h6>
                    @php
                        $req = $placement->total_required_hours ?? 720;
                        $pct = round($placement->getProgressPercentage(), 1);
                    @endphp
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-2">
                            <span style="font-size:0.85rem; color:#64748b; font-weight:600;">Completion Progress</span>
                            <span style="font-size:0.85rem; font-weight:700; color:#0f172a;">{{ $pct }}%</span>
                        </div>
                        <div class="progress" style="height: 10px; background:#e2e8f0; border-radius:999px;">
                            <div class="progress-bar" role="progressbar" style="width: {{ $pct }}%; background: linear-gradient(90deg, #7c3aed, #6d28d9); border-radius:999px;"></div>
                        </div>
                    </div>

                    <div class="row g-3 text-center mt-2">
                        <div class="col-4">
                            <div style="background:#f8fafc; border:1px solid #f1f5f9; border-radius:10px; padding:10px;">
                                <div style="font-size:0.72rem; color:#64748b; font-weight:600; text-transform:uppercase;">Days Elapsed</div>
                                <div style="font-size:1.25rem; font-weight:800; color:#0f172a; margin-top:2px;">{{ $placement->getDaysElapsed() }}</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div style="background:#f8fafc; border:1px solid #f1f5f9; border-radius:10px; padding:10px;">
                                <div style="font-size:0.72rem; color:#64748b; font-weight:600; text-transform:uppercase;">Days Left</div>
                                <div style="font-size:1.25rem; font-weight:800; color:#0f172a; margin-top:2px;">{{ $placement->getDaysRemaining() }}</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div style="background:#f8fafc; border:1px solid #f1f5f9; border-radius:10px; padding:10px;">
                                <div style="font-size:0.72rem; color:#64748b; font-weight:600; text-transform:uppercase;">Required Hours</div>
                                <div style="font-size:1.25rem; font-weight:800; color:#0f172a; margin-top:2px;">{{ $req }} hrs</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Side: Completion & Summary -->
        <div class="col-lg-4">
            <div class="card mb-4">
                <div class="card-header d-flex align-items-center gap-2">
                    <div style="width:32px; height:32px; border-radius:8px; background:#d1fae5; color:#047857; display:flex; align-items:center; justify-content:center; border:1px solid #a7f3d0;">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>
                    <h5 class="mb-0 card-title">Completion Status</h5>
                </div>
                <div class="card-body">
                    @if($placement->completionRecords && $placement->completionRecords->count() > 0)
                        @foreach($placement->completionRecords as $record)
                            <div style="background:#f8fafc; border:1px solid #f1f5f9; border-radius:10px; padding:12px 14px; margin-bottom:10px;">
                                <div style="font-weight:700; color:#0f172a; font-size:0.88rem;">{{ $record->student->short_name ?? $placement->student->full_name }}</div>
                                <div style="font-size:0.8rem; color:#64748b; margin-top:2px;">Hours Completed: <strong style="color:var(--purple-700);">{{ $record->total_hours_completed }}</strong></div>
                                <div style="font-size:0.8rem; color:#64748b;">Final Grade: {{ $record->final_grade ?? 'N/A' }}</div>
                                <div class="mt-2">
                                    @if($record->is_completed)
                                        <span class="badge badge-approved"><span class="badge-dot"></span> Completed</span>
                                    @else
                                        <span class="badge badge-pending"><span class="badge-dot"></span> Pending Requirements</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    @else
                        <div class="empty-state" style="padding:24px 12px;">
                            <i class="bi bi-hourglass-split text-muted fs-3 mb-2"></i>
                            <h3 style="font-size:0.9rem;">No Completion Records Yet</h3>
                            <p style="font-size:0.8rem;">Placement is currently in progress.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
