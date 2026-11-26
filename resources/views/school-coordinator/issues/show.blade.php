@extends('layouts.app')

@section('title', 'Issue Details - School Coordinator')
@section('page-title', 'Trainee Issue Details')

@section('content')
<div class="container-fluid">
    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <a href="{{ route('school-coordinator.issues.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                <i class="bi bi-arrow-left me-1"></i> Back to Issues
            </a>
            <h3 class="fw-bold mb-0 text-dark">
                Issue Log #{{ $issue->id }} &mdash; {{ $issue->student?->full_name }}
            </h3>
        </div>
        <div>
            @if($issue->status === 'resolved')
                <span class="badge bg-success fs-6 px-3 py-2"><i class="bi bi-check-circle-fill me-1"></i> Resolved</span>
            @elseif($issue->status === 'unresolved')
                <span class="badge bg-danger fs-6 px-3 py-2"><i class="bi bi-x-circle-fill me-1"></i> Unresolved</span>
            @elseif($issue->status === 'notified')
                <span class="badge bg-primary fs-6 px-3 py-2"><i class="bi bi-envelope-check-fill me-1"></i> Notified</span>
            @elseif($issue->status === 'closed')
                <span class="badge bg-secondary fs-6 px-3 py-2">Closed</span>
            @elseif($issue->status === 'under_review')
                <span class="badge bg-info text-dark fs-6 px-3 py-2">Under Review</span>
            @else
                <span class="badge bg-warning text-dark fs-6 px-3 py-2"><i class="bi bi-exclamation-triangle-fill me-1"></i> Reported / Pending</span>
            @endif
        </div>
    </div>

    <div class="row g-4">
        {{-- Left: Issue Information & Description --}}
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 mb-4" style="border-radius:12px;">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="mb-0 fw-bold text-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i> Issue Details</h5>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3 mb-4">
                        <div class="col-sm-6">
                            <label class="text-muted small d-block">Issue Type</label>
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle fs-6 text-capitalize px-3 py-1">
                                {{ str_replace('_', ' ', $issue->issue_type) }}
                            </span>
                        </div>
                        <div class="col-sm-6">
                            <label class="text-muted small d-block">Date Reported</label>
                            <span class="fw-semibold text-dark">{{ \Carbon\Carbon::parse($issue->issue_date)->format('F d, Y') }}</span>
                        </div>
                        <div class="col-sm-6">
                            <label class="text-muted small d-block">Reported By</label>
                            <span class="fw-bold text-dark">{{ $issue->reporter?->full_name ?? 'System' }}</span>
                            <small class="text-muted d-block">{{ ucfirst(str_replace('_', ' ', $issue->reporter?->role ?? 'User')) }}</small>
                        </div>
                        <div class="col-sm-6">
                            <label class="text-muted small d-block">Assigned Coordinator / Supervisor</label>
                            <span class="fw-semibold text-dark">{{ $issue->assignedTo?->full_name ?? 'Company Coordinator' }}</span>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h6 class="fw-bold text-dark mb-2">Issue Description</h6>
                        <div class="p-3 bg-light rounded-3 text-dark border">
                            {!! nl2br(e($issue->description)) !!}
                        </div>
                    </div>

                    {{-- Resolution Details if resolved --}}
                    @if($issue->status === 'resolved')
                        <div class="card border-success-subtle bg-success-subtle p-3 rounded-3 mt-4">
                            <h6 class="fw-bold text-success mb-2"><i class="bi bi-check-circle-fill me-1"></i> Resolution Details</h6>
                            <div class="mb-2">
                                <label class="text-muted small d-block">Resolution Date</label>
                                <span class="fw-semibold text-dark">{{ $issue->resolution_date ? \Carbon\Carbon::parse($issue->resolution_date)->format('F d, Y - h:i A') : 'N/A' }}</span>
                            </div>
                            <div class="mb-2">
                                <label class="text-muted small d-block">Student Status Decision</label>
                                <span class="badge bg-success text-capitalize">{{ $issue->student_status ?? 'Active' }}</span>
                            </div>
                            <div class="mb-2">
                                <label class="text-muted small d-block">Resolution Notes</label>
                                <div class="p-3 bg-white rounded-3 border text-dark">
                                    {!! nl2br(e($issue->resolution_notes)) !!}
                                </div>
                            </div>
                            @if($issue->transfer_certificate_path)
                                <div class="mt-3">
                                    <label class="text-muted small d-block">Transfer Certificate</label>
                                    <a href="{{ asset('storage/' . $issue->transfer_certificate_path) }}" target="_blank" class="btn btn-sm btn-outline-success">
                                        <i class="bi bi-paperclip me-1"></i> View Transfer Certificate
                                    </a>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Right: Student Profile & Company Info --}}
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 mb-4" style="border-radius:12px;">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="mb-0 fw-bold"><i class="bi bi-person-badge me-2 text-primary"></i> Trainee Profile</h5>
                </div>
                <div class="card-body p-4">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div style="width:48px; height:48px; border-radius:50%; background:var(--purple-100, #ede9fe); color:var(--purple-700, #6d28d9); display:flex; align-items:center; justify-content:center; font-weight:700;">
                            {{ strtoupper(substr($issue->student?->fname ?? 'S', 0, 1) . substr($issue->student?->lname ?? 'T', 0, 1)) }}
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0 text-dark">{{ $issue->student?->full_name }}</h6>
                            <small class="text-muted">{{ $issue->student?->email }}</small>
                        </div>
                    </div>

                    <div class="small">
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">Student No:</span>
                            <span class="fw-semibold text-dark">{{ $issue->student?->ojtInfo?->student_number ?? 'N/A' }}</span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">Course:</span>
                            <span class="fw-semibold text-dark">{{ $issue->student?->ojtInfo?->course ?? 'BSIT' }}</span>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-bottom">
                            <span class="text-muted">Assigned Company:</span>
                            <span class="fw-semibold text-dark">{{ $issue->student?->ojtInfo?->company_name ?? 'N/A' }}</span>
                        </div>
                        <div class="d-flex justify-content-between py-2">
                            <span class="text-muted">Supervisor:</span>
                            <span class="fw-semibold text-dark">{{ $issue->student?->ojtInfo?->supervisor_name ?? 'N/A' }}</span>
                        </div>
                    </div>

                    <div class="mt-4 d-grid gap-2">
                        @if($issue->status === 'notified')
                            <form method="POST" action="{{ route('school-coordinator.issues.update-status', $issue->id) }}" onsubmit="return confirm('Mark this issue as Resolved?')">
                                @csrf
                                <input type="hidden" name="status" value="resolved">
                                <button type="submit" class="btn btn-success w-100 btn-sm">
                                    <i class="bi bi-check-lg me-1"></i> Mark as Resolved
                                </button>
                            </form>
                            <form method="POST" action="{{ route('school-coordinator.issues.update-status', $issue->id) }}" onsubmit="return confirm('Mark this issue as Unresolved?')">
                                @csrf
                                <input type="hidden" name="status" value="unresolved">
                                <button type="submit" class="btn btn-outline-danger w-100 btn-sm">
                                    <i class="bi bi-x-lg me-1"></i> Mark as Unresolved
                                </button>
                            </form>
                        @elseif(!in_array($issue->status, ['resolved', 'unresolved', 'closed']) && $issue->student?->email)
                            <form method="POST" action="{{ route('school-coordinator.issues.notify', $issue->id) }}" onsubmit="return confirm('Send email notification to {{ addslashes($issue->student?->full_name) }} about this issue?')">
                                @csrf
                                <button type="submit" class="btn btn-warning w-100 btn-sm">
                                    <i class="bi bi-envelope-fill me-1"></i> Notify Student
                                </button>
                            </form>
                        @endif
                        <a href="{{ route('school-coordinator.students.show', $issue->student_id) }}" class="btn btn-outline-primary w-100 btn-sm">
                            <i class="bi bi-person me-1"></i> View Full Student Profile
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
