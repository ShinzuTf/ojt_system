@extends('layouts.app')

@section('title', 'Report Trainee Issue - OJT System')
@section('page-title', 'Report Trainee Issue')

@section('content')
<div class="container-fluid"><div class="card"><div class="card-header"><h5 class="mb-0">Report an Issue for an Assigned Student</h5></div><div class="card-body">
    <form method="POST" action="{{ route('coordinator.issues.store') }}">@csrf
        <div class="mb-3"><label class="form-label">Student</label><select class="form-select" name="student_id" required><option value="">Select student</option>@foreach($students as $student)<option value="{{ $student->id }}">{{ $student->full_name }}</option>@endforeach</select></div>
        <div class="mb-3"><label class="form-label">Issue Type</label><select class="form-select" name="issue_type" required><option value="">Select issue type</option><option value="absence">Absence</option><option value="performance">Performance</option><option value="workplace_issue">Workplace Issue</option><option value="health_safety">Health and Safety</option><option value="other">Other</option></select></div>
        <div class="mb-3"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="5" required minlength="10"></textarea></div>
        <button class="btn btn-primary">Submit Issue Report</button>
        <a class="btn btn-outline-secondary" href="{{ route('coordinator.issues.index') }}">Cancel</a>
    </form>
</div></div></div>
@endsection
