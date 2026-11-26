@extends('layouts.app')

@section('title', 'Evaluate Students - OJT System')
@section('page-title', 'Evaluate Students')

@section('content')
<div class="container-fluid">
    <div class="card mb-4"><div class="card-header"><h5 class="mb-0">Students Ready for Evaluation</h5></div><div class="card-body">
        @forelse($placements as $placement)
            <div class="d-flex justify-content-between align-items-center border-bottom py-3">
                <div><strong>{{ $placement->student->full_name }}</strong><br><small class="text-muted">{{ $placement->student->ojtInfo?->student_number ?? 'No student number' }}</small></div>
                <a class="btn btn-primary btn-sm" href="{{ route('coordinator.evaluations.create', $placement->student) }}">Evaluate</a>
            </div>
        @empty
            <p class="text-muted mb-0">No students have completed the required OJT hours yet.</p>
        @endforelse
    </div></div>

    <div class="card"><div class="card-header"><h5 class="mb-0">Saved Evaluations</h5></div><div class="card-body">
        @forelse($evaluations as $evaluation)
            <div class="d-flex justify-content-between align-items-center border-bottom py-3">
                <div>
                    <strong>{{ $evaluation->trainee?->full_name }}</strong> 
                    <span class="badge bg-success ms-2">{{ ucfirst($evaluation->status) }}</span><br>
                    <small class="text-muted">
                        {{ $evaluation->evaluation_date?->format('M d, Y') }} · 
                        @if($evaluation->final_numerical_rating)
                            <strong>{{ number_format($evaluation->final_numerical_rating, 2) }}%</strong> ({{ $evaluation->adjectival_rating }})
                        @else
                            Rating {{ number_format($evaluation->average_rating, 1) }}/5
                        @endif
                    </small>
                </div>
                <div>
                    <a href="{{ route('coordinator.evaluations.show', $evaluation->id) }}" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-eye me-1"></i> View Form
                    </a>
                </div>
            </div>
        @empty <p class="text-muted mb-0">No evaluations saved.</p> @endforelse
        @if(method_exists($evaluations, 'hasPages') && $evaluations->hasPages())
            <div class="mt-3">{{ $evaluations->links('pagination::bootstrap-5') }}</div>
        @endif
    </div></div>
</div>
@endsection
