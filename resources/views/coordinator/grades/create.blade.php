@extends('layouts.app')

@section('title', 'Compute Grade - OJT System')
@section('page-title', 'Compute Student Grade')

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="h4"><i class="bi bi-calculator"></i> Compute Final Grade</h2>
            <p class="text-muted">{{ $student->fname }} {{ $student->lname }}</p>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('coordinator.grades.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back
            </a>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <!-- Placement Info -->
            <div class="card mb-4">
                <div class="card-header bg-light border-bottom">
                    <h6 class="mb-0"><i class="bi bi-briefcase"></i> Placement Information</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p class="mb-2"><strong>Company:</strong></p>
                            <p class="text-muted">{{ $placement->company->fname }} {{ $placement->company->lname }}</p>
                        </div>
                        <div class="col-md-6">
                            <p class="mb-2"><strong>Supervisor:</strong></p>
                            <p class="text-muted">{{ $placement->supervisor->fname }} {{ $placement->supervisor->lname }}</p>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-md-6">
                            <p class="mb-2"><strong>Start Date:</strong></p>
                            <p class="text-muted">{{ $placement->start_date->format('M d, Y') }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Check Evaluations -->
            @if(!$hasAllEvaluations)
            <div class="alert alert-warning" role="alert">
                <h6 class="mb-2"><i class="bi bi-exclamation-triangle"></i> Missing Evaluations</h6>
                <p class="mb-0">Cannot compute grade. The following evaluations are missing or not approved:</p>
                <ul class="mb-0 mt-2">
                    @foreach($missingEvaluations as $missing)
                    <li>{{ $missing }}</li>
                    @endforeach
                </ul>
            </div>
            @else
            <!-- Grade Computation Form -->
            <div class="card">
                <div class="card-header bg-light border-bottom">
                    <h6 class="mb-0"><i class="bi bi-pencil-square"></i> Grade Components</h6>
                </div>
                <div class="card-body">
                    <form action="{{ route('coordinator.grades.store', $placement->id) }}" method="POST">
                        @csrf

                        <!-- Info Box -->
                        <div class="alert alert-info" role="alert">
                            <h6 class="mb-2">Grading Formula</h6>
                            <p class="mb-0">Final Grade = (Supervisor Evaluation × 50%) + (Coordinator Evaluation × 50%)</p>
                        </div>

                        <!-- Submission Buttons -->
                        <div class="d-grid gap-2 d-md-flex">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-circle"></i> Compute & Save Grade
                            </button>
                            <a href="{{ route('coordinator.grades.index') }}" class="btn btn-outline-secondary">
                                Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
            @endif
        </div>

        <!-- Summary Card -->
        <div class="col-lg-4">
            <div class="card sticky-top" style="top: 20px;">
                <div class="card-header bg-light border-bottom">
                    <h6 class="mb-0"><i class="bi bi-info-circle"></i> About Grading</h6>
                </div>
                <div class="card-body">
                    <div class="mb-4">
                        <h6 class="text-primary">Passing Score</h6>
                        <p class="text-muted mb-0">75/100 is required to pass the OJT</p>
                    </div>

                    <div class="mb-4">
                        <h6 class="text-primary">Grade Breakdown</h6>
                        <div class="d-flex justify-content-between mb-2">
                            <small>Supervisor Evaluation</small>
                            <small class="badge bg-info">50%</small>
                        </div>
                        <div class="d-flex justify-content-between">
                            <small>Coordinator Evaluation</small>
                            <small class="badge bg-info">50%</small>
                        </div>
                    </div>

                    <div class="alert alert-note p-3 bg-light border-0" role="alert">
                        <small><strong>Note:</strong> All evaluations must be approved before computing the final grade.</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
