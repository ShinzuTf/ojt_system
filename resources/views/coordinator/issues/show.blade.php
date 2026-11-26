@extends('layouts.app')

@section('title', 'Issue Details - OJT System')
@section('page-title', 'Issue Details')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5><i class="bi bi-shield-exclamation"></i> {{ ucfirst($issue->issue_type) }} Issue</h5>
                        <span class="badge badge-{{ $issue->status === 'resolved' ? 'success' : 'warning' }}">
                            {{ ucfirst($issue->status) }}
                        </span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <label class="form-label text-muted">Student</label>
                            <p class="h6">{{ $issue->student->fname ?? 'N/A' }} {{ $issue->student->lname ?? '' }}</p>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted">Issue Date</label>
                            <p class="h6">{{ $issue->issue_date ? $issue->issue_date->format('M d, Y') : 'N/A' }}</p>
                        </div>
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-6">
                            <label class="form-label text-muted">Issue Type</label>
                            <p class="h6"><span class="badge">{{ ucfirst($issue->issue_type) }}</span></p>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted">Reported By</label>
                            <p class="h6">{{ $issue->reportedBy->fname ?? 'N/A' }} {{ $issue->reportedBy->lname ?? '' }}</p>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label text-muted">Description</label>
                        <div class="p-3" style="background: #f8f9fa; border-radius: 0.375rem;">
                            <p>{{ $issue->description ?? 'No description provided' }}</p>
                        </div>
                    </div>

                    @if($issue->action_taken)
                    <div class="mb-4">
                        <label class="form-label text-muted">Action Taken</label>
                        <div class="p-3" style="background: #f8f9fa; border-radius: 0.375rem;">
                            <p>{{ $issue->action_taken }}</p>
                        </div>
                    </div>
                    @endif

                    @if($issue->resolution_notes)
                    <div class="mb-4">
                        <label class="form-label text-muted">Resolution Notes</label>
                        <div class="p-3" style="background: #e8f5e9; border-radius: 0.375rem;">
                            <p>{{ $issue->resolution_notes }}</p>
                        </div>
                    </div>
                    @endif

                    @if($issue->transfer_certificate_path)
                    {{-- Transfer certificate hidden --}}
                    @endif

                    <div class="row mb-4">
                        <div class="col-md-6">
                            <label class="form-label text-muted">Assigned To</label>
                            <p class="h6">{{ $issue->assignedTo->fname ?? 'Unassigned' }} {{ $issue->assignedTo->lname ?? '' }}</p>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted">Student Status</label>
                            <p class="h6"><span class="badge badge-{{ $issue->student_status === 'dropped' ? 'danger' : 'info' }}">
                                {{ ucfirst($issue->student_status ?? 'active') }}
                            </span></p>
                        </div>
                    </div>

                    @if($issue->status !== 'resolved')
                    <div class="mt-4 pt-4 border-top">
                        <h6 class="mb-3">Resolution</h6>
                        <form method="POST" action="{{ route('coordinator.issues.update', $issue->id) }}" enctype="multipart/form-data">
                            @csrf
                            @method('PUT')
                            <div class="mb-3">
                                <label for="resolution_notes" class="form-label">Resolution Notes</label>
                                <textarea name="resolution_notes" id="resolution_notes" class="form-control" rows="4" required></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="student_status" class="form-label">Student Status Update</label>
                                <select name="student_status" id="student_status" class="form-control">
                                    <option value="active" {{ $issue->student_status === 'active' ? 'selected' : '' }}>Active</option>
                                    <option value="dropped" {{ $issue->student_status === 'dropped' ? 'selected' : '' }}>Dropped</option>
                                    <option value="transferred" {{ $issue->student_status === 'transferred' ? 'selected' : '' }}>Transferred to another company</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-success">
                                <i class="bi bi-check"></i> Mark as Resolved
                            </button>
                        </form>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="mt-3">
        <a href="{{ route('coordinator.issues.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Back to Issues
        </a>
    </div>
</div>
@endsection
