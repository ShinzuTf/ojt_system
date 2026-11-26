@extends('layouts.app')

@section('title', 'Trainee Issues - School Coordinator')
@section('page-title', 'OJT Trainee Issues')

@section('content')
<div class="container-fluid">
    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm mb-3" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Issues Table Card --}}
    <div class="card shadow-sm border-0 mb-4" style="border-radius:12px;">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom flex-wrap gap-2">
            <div>
                <h5 class="mb-0 text-primary fw-bold"><i class="bi bi-shield-exclamation me-2"></i> All Trainee Issues (Monitoring & Review)</h5>
                <small class="text-muted">Read-only monitoring of issues logged between trainees and company supervisors</small>
            </div>
            <span class="badge bg-light text-secondary border px-3 py-2">
                Total: {{ $issues->total() }}
            </span>
        </div>
        <div class="card-body p-4">
            {{-- Filter Form --}}
            <form method="GET" action="{{ route('school-coordinator.issues.index') }}" class="row g-2 mb-4">
                <div class="col-md-9">
                    <input type="text" name="search" class="form-control" placeholder="Search by student name or issue description..." value="{{ $search }}">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill"><i class="bi bi-search me-1"></i> Search</button>
                    <a href="{{ route('school-coordinator.issues.index') }}" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>

            @if($issues && $issues->count())
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Student</th>
                                <th>Issue Type</th>
                                <th>Description</th>
                                <th>Reported By</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($issues as $issue)
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $issue->student?->full_name }}</div>
                                        <small class="text-muted">{{ $issue->student?->ojtInfo?->student_number ?? $issue->student?->email }}</small>
                                    </td>
                                    <td>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle text-capitalize px-2 py-1">
                                            {{ str_replace('_', ' ', $issue->issue_type) }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="text-truncate" style="max-width: 260px;" title="{{ $issue->description }}">
                                            <span class="small text-dark">{{ $issue->description }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="small text-dark fw-semibold">{{ $issue->reporter?->full_name ?? 'System' }}</span>
                                    </td>
                                    <td>
                                        <small class="text-muted">{{ \Carbon\Carbon::parse($issue->issue_date)->format('M d, Y') }}</small>
                                    </td>
                                    <td>
                                        @if($issue->status === 'resolved')
                                            <span class="badge bg-success"><i class="bi bi-check-circle-fill me-1"></i> Resolved</span>
                                        @elseif($issue->status === 'unresolved')
                                            <span class="badge bg-danger"><i class="bi bi-x-circle-fill me-1"></i> Unresolved</span>
                                        @elseif($issue->status === 'notified')
                                            <span class="badge bg-primary"><i class="bi bi-envelope-check-fill me-1"></i> Notified</span>
                                        @elseif($issue->status === 'closed')
                                            <span class="badge bg-secondary">Closed</span>
                                        @elseif($issue->status === 'under_review')
                                            <span class="badge bg-info text-dark">Under Review</span>
                                        @else
                                            <span class="badge bg-warning text-dark"><i class="bi bi-exclamation-circle-fill me-1"></i> Reported</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end gap-2">
                                            <a href="{{ route('school-coordinator.issues.show', $issue->id) }}" class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-eye me-1"></i> View
                                            </a>
                                            @if($issue->status === 'notified')
                                                <form method="POST" action="{{ route('school-coordinator.issues.update-status', $issue->id) }}" class="d-inline" onsubmit="return confirm('Mark this issue as Resolved?')">
                                                    @csrf
                                                    <input type="hidden" name="status" value="resolved">
                                                    <button type="submit" class="btn btn-sm btn-success" title="Mark as Resolved">
                                                        <i class="bi bi-check-lg me-1"></i> Resolved
                                                    </button>
                                                </form>
                                                <form method="POST" action="{{ route('school-coordinator.issues.update-status', $issue->id) }}" class="d-inline" onsubmit="return confirm('Mark this issue as Unresolved?')">
                                                    @csrf
                                                    <input type="hidden" name="status" value="unresolved">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Mark as Unresolved">
                                                        <i class="bi bi-x-lg me-1"></i> Unresolved
                                                    </button>
                                                </form>
                                            @elseif(!in_array($issue->status, ['resolved', 'unresolved', 'closed']) && $issue->student?->email)
                                                <form method="POST" action="{{ route('school-coordinator.issues.notify', $issue->id) }}" onsubmit="return confirm('Send email notification to {{ addslashes($issue->student?->full_name) }} about this issue?')">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-warning" title="Notify student via email">
                                                        <i class="bi bi-envelope-fill me-1"></i> Notify
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    {{ $issues->links('pagination::bootstrap-5') }}
                </div>
            @else
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-shield-check fs-1 d-block mb-3 text-success"></i>
                    <h5>No issues found</h5>
                    <p class="small">No trainee issues match your filter criteria.</p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
