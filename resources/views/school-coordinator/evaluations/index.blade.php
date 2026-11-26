@extends('layouts.app')

@section('title', 'Evaluations - School Coordinator')
@section('page-title', 'OJT Evaluations')

@section('content')
<div class="container-fluid">
    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h3 class="fw-bold mb-1 text-dark">OJT Performance Evaluations</h3>
            <p class="text-muted mb-0">Evaluate student performance and view evaluation records from company coordinators</p>
        </div>
        <div>
            <a href="#evaluateStudentSection" class="btn btn-primary">
                <i class="bi bi-star-fill me-1"></i> New Student Evaluation
            </a>
        </div>
    </div>

    {{-- Evaluations History Table Card --}}
    <div class="card shadow-sm border-0 mb-4" style="border-radius:12px;">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom flex-wrap gap-2">
            <div>
                <h5 class="mb-0 text-primary fw-bold"><i class="bi bi-journal-check me-2"></i> All Completed Evaluations</h5>
                <small class="text-muted">Records from School Coordinators and Company Supervisors</small>
            </div>
            <span class="badge bg-light text-secondary border px-3 py-2">
                Total: {{ $evaluations->total() }}
            </span>
        </div>
        <div class="card-body p-4">
            {{-- Filter Form --}}
            <form method="GET" action="{{ route('school-coordinator.evaluations.index') }}" class="row g-2 mb-4">
                <div class="col-md-5">
                    <input type="text" name="search" class="form-control" placeholder="Search by student name or email..." value="{{ $search }}">
                </div>
                <div class="col-md-4">
                    <select name="role" class="form-select">
                        <option value="">All Evaluator Roles</option>
                        <option value="school_coordinator" {{ $evaluatorRole === 'school_coordinator' ? 'selected' : '' }}>School Coordinators</option>
                        <option value="coordinator" {{ $evaluatorRole === 'coordinator' ? 'selected' : '' }}>Company Coordinators</option>
                        <option value="supervisor" {{ $evaluatorRole === 'supervisor' ? 'selected' : '' }}>Supervisors</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill"><i class="bi bi-search me-1"></i> Filter</button>
                    <a href="{{ route('school-coordinator.evaluations.index') }}" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>

            @if($evaluations && $evaluations->count())
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Student</th>
                                <th>Evaluated By</th>
                                <th>Evaluation Date</th>
                                <th>Rating Summary</th>
                                <th>Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($evaluations as $evaluation)
                                @php
                                    $avgScore = round((
                                        ($evaluation->technical_skills_rating ?? 0) +
                                        ($evaluation->communication_rating ?? 0) +
                                        ($evaluation->teamwork_rating ?? 0) +
                                        ($evaluation->professionalism_rating ?? 0) +
                                        ($evaluation->initiative_rating ?? 0)
                                    ) / 5, 1);
                                @endphp
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $evaluation->trainee?->full_name }}</div>
                                        <small class="text-muted">{{ $evaluation->trainee?->ojtInfo?->student_number ?? $evaluation->trainee?->email }}</small>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $evaluation->supervisor?->full_name }}</div>
                                        <span class="badge bg-light text-secondary border text-capitalize">
                                            {{ str_replace('_', ' ', $evaluation->supervisor?->role ?? 'Supervisor') }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="fw-semibold">{{ $evaluation->evaluation_date ? \Carbon\Carbon::parse($evaluation->evaluation_date)->format('M d, Y') : '—' }}</span>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="fw-bold fs-6 text-primary">{{ $avgScore }} / 5.0</div>
                                            <div class="small text-warning">
                                                @for($i = 1; $i <= 5; $i++)
                                                    <i class="bi bi-star{{ $i <= round($avgScore) ? '-fill' : '' }}"></i>
                                                @endfor
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-success"><i class="bi bi-check-circle-fill me-1"></i> Recorded</span>
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('school-coordinator.evaluations.show', $evaluation->id) }}" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-eye me-1"></i> View Form
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    {{ $evaluations->links('pagination::bootstrap-5') }}
                </div>
            @else
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-star fs-1 d-block mb-3 text-secondary"></i>
                    <h5>No evaluations found</h5>
                    <p class="small">No evaluation records match your filter criteria.</p>
                </div>
            @endif
        </div>
    </div>

    {{-- Eligible Students to Evaluate Section --}}
    <div class="card shadow-sm border-0" id="evaluateStudentSection" style="border-radius:12px;">
        <div class="card-header bg-white py-3 border-bottom">
            <h5 class="mb-0 text-dark fw-bold"><i class="bi bi-pencil-square me-2 text-primary"></i> Create Evaluation for Student</h5>
            <small class="text-muted">Select a student from the list to begin filling out an evaluation</small>
        </div>
        <div class="card-body p-4">
            <div class="row g-3">
                @forelse($eligibleStudents->take(12) as $st)
                    <div class="col-md-6 col-lg-4">
                        <div class="p-3 border rounded-3 bg-light h-100 d-flex flex-between justify-content-between align-items-center">
                            <div>
                                <strong class="d-block text-dark">{{ $st->full_name }}</strong>
                                <small class="text-muted d-block">{{ $st->ojtInfo?->course ?? 'BSIT' }} &bull; {{ $st->ojtInfo?->company_name ?? 'N/A' }}</small>
                                <small class="text-primary fw-semibold">{{ number_format($st->hoursCompleted, 1) }} hrs completed</small>
                            </div>
                            <a href="{{ route('school-coordinator.evaluations.create', $st->id) }}" class="btn btn-sm btn-primary ms-2">
                                Evaluate
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="col-12 text-center py-4 text-muted">No students available for evaluation.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
