@extends('layouts.app')

@section('title', 'Student Grade - OJT System')
@section('page-title', 'Grade Report')

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="h4"><i class="bi bi-file-earmark-text"></i> Grade Report</h2>
            <p class="text-muted">{{ $grade->student->fname }} {{ $grade->student->lname }}</p>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('coordinator.grades.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to Grades
            </a>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <!-- Grade Summary -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="text-center py-4">
                        <h2 class="display-4" style="color: {{ $grade->final_grade >= 75 ? '#28a745' : '#dc3545' }};">
                            {{ number_format($grade->final_grade, 2) }}
                        </h2>
                        <p class="text-muted mb-0">/100</p>
                        <div class="mt-3">
                            <span class="badge bg-{{ $grade->final_grade >= 75 ? 'success' : 'danger' }} p-2" style="font-size: 1.1rem;">
                                {{ $grade->final_grade >= 75 ? 'PASSED' : 'FAILED' }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Grade Breakdown -->
            <div class="card mb-4">
                <div class="card-header bg-light border-bottom">
                    <h6 class="mb-0"><i class="bi bi-bar-chart"></i> Grade Breakdown</h6>
                </div>
                <div class="card-body">
                    <!-- Supervisor Evaluation Score -->
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="mb-0">Supervisor Evaluation Score</h6>
                            <small class="badge bg-info">50% Weight</small>
                        </div>
                        <div class="progress" style="height: 30px;">
                            <div class="progress-bar bg-secondary" role="progressbar" 
                                 style="width: {{ ($grade->supervisor_evaluation_score / 100) * 100 }}%"
                                 aria-valuenow="{{ $grade->supervisor_evaluation_score }}" aria-valuemin="0" aria-valuemax="100">
                                <strong>{{ number_format($grade->supervisor_evaluation_score, 2) }}/100</strong>
                            </div>
                        </div>
                        <small class="text-muted d-block mt-2">
                            Average of 5 ratings (Technical, Communication, Teamwork, Professionalism, Initiative) converted to percentage
                        </small>
                    </div>

                    <!-- Coordinator Evaluation Score -->
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="mb-0">Coordinator/Dean Evaluation Score</h6>
                            <small class="badge bg-info">50% Weight</small>
                        </div>
                        <div class="progress" style="height: 30px;">
                            <div class="progress-bar bg-success" role="progressbar" 
                                 style="width: {{ ($grade->coordinator_evaluation_score / 100) * 100 }}%"
                                 aria-valuenow="{{ $grade->coordinator_evaluation_score }}" aria-valuemin="0" aria-valuemax="100">
                                <strong>{{ number_format($grade->coordinator_evaluation_score, 2) }}/100</strong>
                            </div>
                        </div>
                        <small class="text-muted d-block mt-2">
                            Average of 5 ratings (Technical, Communication, Teamwork, Professionalism, Initiative) converted to percentage
                        </small>
                    </div>
                </div>
            </div>

            <!-- Placement Information -->
            <div class="card mb-4">
                <div class="card-header bg-light border-bottom">
                    <h6 class="mb-0"><i class="bi bi-briefcase"></i> Placement Information</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p class="mb-2"><strong>Company:</strong></p>
                            <p class="text-muted">{{ $grade->placement->company->fname }} {{ $grade->placement->company->lname }}</p>
                        </div>
                        <div class="col-md-6">
                            <p class="mb-2"><strong>Supervisor:</strong></p>
                            <p class="text-muted">{{ $grade->placement->supervisor->fname }} {{ $grade->placement->supervisor->lname }}</p>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-md-6">
                            <p class="mb-2"><strong>OJT Period:</strong></p>
                            <p class="text-muted">
                                Started {{ $grade->placement->start_date->format('M d, Y') }}
                            </p>
                        </div>
                        <div class="col-md-6">
                            <p class="mb-2"><strong>Required Hours:</strong></p>
                            <p class="text-muted">{{ $grade->placement->total_required_hours }} hours</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="card">
                <div class="card-body">
                    <div class="d-grid gap-2 d-md-flex">
                        <a href="{{ route('coordinator.grades.index') }}" class="btn btn-outline-secondary">
                            Back to List
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Summary Sidebar -->
        <div class="col-lg-4">
            <div class="card sticky-top" style="top: 20px;">
                <div class="card-header bg-light border-bottom">
                    <h6 class="mb-0"><i class="bi bi-info-circle"></i> Grade Summary</h6>
                </div>
                <div class="card-body">
                    <div class="mb-4">
                        <small class="text-muted d-block">Student</small>
                        <p class="mb-0"><strong>{{ $grade->student->fname }} {{ $grade->student->lname }}</strong></p>
                    </div>

                    <div class="mb-4">
                        <small class="text-muted d-block">Status</small>
                        <p class="mb-0">
                            <span class="badge bg-{{ $grade->final_grade >= 75 ? 'success' : 'danger' }}">
                                {{ $grade->pass_status }}
                            </span>
                        </p>
                    </div>

                    <div class="mb-4">
                        <small class="text-muted d-block">Computed by</small>
                        <p class="mb-0">{{ $grade->coordinator->fname }} {{ $grade->coordinator->lname }}</p>
                    </div>

                    <div class="mb-4">
                        <small class="text-muted d-block">Computed on</small>
                        <p class="mb-0">{{ $grade->created_at->format('M d, Y - g:i A') }}</p>
                    </div>

                    @if($grade->remarks)
                    <div class="alert alert-light p-3 border" role="alert">
                        <small class="text-muted d-block mb-2">Remarks</small>
                        <p class="mb-0">{{ $grade->remarks }}</p>
                    </div>
                    @endif

                    <div class="alert alert-info p-3 border-0 bg-light" role="alert">
                        <small>
                            <strong>Passing Grade:</strong> 75/100<br>
                            Grades are visible to coordinator only.
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
