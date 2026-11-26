@extends('layouts.app')

@section('title', 'OJT Hours Monitoring - School Coordinator')
@section('page-title', 'OJT Completed Hours')

@section('content')
<div class="container-fluid">
    {{-- Metric Stat Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card shadow-sm border-0" style="border-radius:12px; background:linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%); color:#fff;">
                <div class="card-body p-4">
                    <span class="small opacity-85">Total Students Monitored</span>
                    <h2 class="fw-bold mb-0 mt-1">{{ $totalStudents }}</h2>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0" style="border-radius:12px; background:linear-gradient(135deg, #059669 0%, #047857 100%); color:#fff;">
                <div class="card-body p-4">
                    <span class="small opacity-85">Total Verified Hours Logged</span>
                    <h2 class="fw-bold mb-0 mt-1">{{ number_format($totalVerifiedHours, 1) }} hrs</h2>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0" style="border-radius:12px; background:linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%); color:#fff;">
                <div class="card-body p-4">
                    <span class="small opacity-85">Target Hours Met (720+ hrs)</span>
                    <h2 class="fw-bold mb-0 mt-1">{{ $completedStudents }} students</h2>
                </div>
            </div>
        </div>
    </div>

    {{-- Hours Table Card --}}
    <div class="card shadow-sm border-0 mb-4" style="border-radius:12px;">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom flex-wrap gap-2">
            <div>
                <h5 class="mb-0 text-primary fw-bold"><i class="bi bi-clock-history me-2"></i> Student OJT Hours Completion Tracker</h5>
                <small class="text-muted">Monitor daily time record hours completed against required training hours</small>
            </div>
            <span class="badge bg-light text-secondary border px-3 py-2">
                Total: {{ $students->total() }}
            </span>
        </div>
        <div class="card-body p-4">
            {{-- Search and Filter Form --}}
            <form method="GET" action="{{ route('school-coordinator.hours.index') }}" class="row g-2 mb-4">
                <div class="col-md-6">
                    <input type="text" name="search" class="form-control" placeholder="Search student name, email, or student #..." value="{{ $search }}">
                </div>
                <div class="col-md-4">
                    <select name="course" class="form-select">
                        <option value="">All Courses</option>
                        <option value="BSIT" {{ $course === 'BSIT' ? 'selected' : '' }}>BSIT (720 hrs)</option>
                        <option value="BSCS" {{ $course === 'BSCS' ? 'selected' : '' }}>BSCS (240 hrs)</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-fill"><i class="bi bi-search me-1"></i> Filter</button>
                    <a href="{{ route('school-coordinator.hours.index') }}" class="btn btn-outline-secondary" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>

            @if($students && $students->count())
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Student</th>
                                <th>Course</th>
                                <th>Assigned Company</th>
                                <th>Verified Hours</th>
                                <th style="min-width: 200px;">Progress</th>
                                <th>Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($students as $student)
                                @php
                                    $verified = $student->verifiedHours ?? 0;
                                    $required = $student->requiredHours ?? 720;
                                    $pending = $student->pendingHours ?? 0;
                                    $pct = $student->progressPercentage ?? 0;
                                @endphp
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $student->full_name }}</div>
                                        <small class="text-muted">{{ $student->ojtInfo?->student_number ?? $student->email }}</small>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border">{{ $student->ojtInfo?->course ?? 'BSIT' }}</span>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $student->ojtInfo?->company_name ?? ($student->currentPlacement?->company_name ?? 'Unassigned') }}</div>
                                    </td>
                                    <td>
                                        <strong class="text-success">{{ formatHoursMinutes($verified) }}</strong> <small class="text-muted">/ {{ $required }} hrs</small>
                                    </td>
                                    <td>
                                        <div class="d-flex justify-content-between small fw-bold mb-1">
                                            <span>{{ $pct }}%</span>
                                            <span class="text-muted">{{ formatHoursMinutes(max(0, $required - $verified)) }} left</span>
                                        </div>
                                        <div class="progress" style="height: 8px;">
                                            <div class="progress-bar {{ $pct >= 100 ? 'bg-success' : ($pct >= 75 ? 'bg-primary' : ($pct >= 40 ? 'bg-info' : 'bg-warning')) }}" role="progressbar" style="width: {{ $pct }}%"></div>
                                        </div>
                                    </td>
                                    <td>
                                        @if($verified >= $required)
                                            <span class="badge bg-success"><i class="bi bi-check-circle-fill me-1"></i> Completed</span>
                                        @elseif($pct >= 50)
                                            <span class="badge bg-primary"><i class="bi bi-arrow-repeat me-1"></i> In Progress</span>
                                        @else
                                            <span class="badge bg-secondary"><i class="bi bi-hourglass-split me-1"></i> Ongoing</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('school-coordinator.students.show', $student->id) }}" class="btn btn-sm btn-outline-primary" title="View Full Details">
                                            <i class="bi bi-eye"></i> Details
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    {{ $students->links('pagination::bootstrap-5') }}
                </div>
            @else
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-clock-history fs-1 d-block mb-3 text-secondary"></i>
                    <h5>No student records found</h5>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
