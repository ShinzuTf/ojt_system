@extends('layouts.app')

@section('title', 'Evaluate ' . $student->full_name . ' - School Coordinator')
@section('page-title', 'Student Performance Evaluation')

@section('content')
<div class="container-fluid">
    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <a href="{{ route('school-coordinator.evaluations.index') }}" class="btn btn-sm btn-outline-secondary mb-2">
                <i class="bi bi-arrow-left me-1"></i> Back to Evaluations
            </a>
            <h3 class="fw-bold mb-0 text-dark">Performance Evaluation Form</h3>
        </div>
    </div>

    {{-- Student Summary Banner --}}
    <div class="card shadow-sm border-0 mb-4 bg-primary text-white" style="border-radius:12px; background:linear-gradient(135deg, #3730a3 0%, #4f46e5 100%);">
        <div class="card-body p-4">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <div class="d-flex align-items-center gap-3">
                        <div style="width:54px; height:54px; border-radius:50%; background:rgba(255,255,255,0.2); display:flex; align-items:center; justify-content:center; font-weight:700; font-size:1.3rem;">
                            {{ strtoupper(substr($student->fname, 0, 1) . substr($student->lname, 0, 1)) }}
                        </div>
                        <div>
                            <h4 class="fw-bold mb-1">{{ $student->full_name }}</h4>
                            <p class="mb-0 opacity-90 small">
                                {{ $student->ojtInfo?->course ?? 'BSIT' }} &bull; {{ $student->ojtInfo?->student_number ?? 'No ID' }} &bull; {{ $student->ojtInfo?->company_name ?? ($placement?->company_name ?? 'N/A') }}
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 text-md-end mt-3 mt-md-0">
                    <span class="badge bg-white text-primary fs-6 px-3 py-2">
                        <i class="bi bi-clock-history me-1"></i> {{ number_format($hoursCompleted, 1) }} Hours Completed
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- Form --}}
    <form action="{{ route('school-coordinator.evaluations.store') }}" method="POST">
        @csrf
        <input type="hidden" name="student_id" value="{{ $student->id }}">

        <div class="card shadow-sm border-0 mb-4" style="border-radius:12px;">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="mb-0 fw-bold text-primary"><i class="bi bi-calendar-event me-2"></i> Evaluation Period & Date</h5>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Evaluation Date <span class="text-danger">*</span></label>
                        <input type="date" name="evaluation_date" class="form-control @error('evaluation_date') is-invalid @enderror" value="{{ old('evaluation_date', date('Y-m-d')) }}" max="{{ date('Y-m-d') }}" required>
                        @error('evaluation_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Performance Criteria Ratings --}}
        <div class="card shadow-sm border-0 mb-4" style="border-radius:12px;">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="mb-0 fw-bold text-primary"><i class="bi bi-star me-2"></i> Performance Competency Ratings (1 to 5)</h5>
                <small class="text-muted">1 = Unsatisfactory, 2 = Needs Improvement, 3 = Satisfactory, 4 = Very Good, 5 = Excellent</small>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table class="table table-bordered align-middle">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 45%;">Performance Criteria</th>
                                <th class="text-center" style="width: 11%;">1<br><small class="text-muted fw-normal">Poor</small></th>
                                <th class="text-center" style="width: 11%;">2<br><small class="text-muted fw-normal">Fair</small></th>
                                <th class="text-center" style="width: 11%;">3<br><small class="text-muted fw-normal">Good</small></th>
                                <th class="text-center" style="width: 11%;">4<br><small class="text-muted fw-normal">V.Good</small></th>
                                <th class="text-center" style="width: 11%;">5<br><small class="text-muted fw-normal">Excellent</small></th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $criteria = [
                                    'technical_skills_rating' => [
                                        'title' => 'Technical Skills & Competency',
                                        'desc' => 'Demonstrates technical knowledge, problem-solving, quality of work, and ability to handle assigned technical tasks.'
                                    ],
                                    'communication_rating' => [
                                        'title' => 'Communication Skills',
                                        'desc' => 'Communicates effectively, listens attentively, articulates ideas clearly in written reports and verbal interactions.'
                                    ],
                                    'teamwork_rating' => [
                                        'title' => 'Teamwork & Cooperation',
                                        'desc' => 'Works collaboratively with peers and supervisors, contributes constructively to team objectives and workplace dynamics.'
                                    ],
                                    'professionalism_rating' => [
                                        'title' => 'Professionalism & Work Ethics',
                                        'desc' => 'Exhibits punctuality, responsibility, appropriate workplace conduct, and adherence to company policies and guidelines.'
                                    ],
                                    'initiative_rating' => [
                                        'title' => 'Initiative & Self-Management',
                                        'desc' => 'Demonstrates proactive attitude, self-direction, willingness to learn new skills, and readiness to take on challenges.'
                                    ],
                                ];
                            @endphp

                            @foreach($criteria as $field => $data)
                                <tr>
                                    <td>
                                        <strong class="text-dark d-block">{{ $data['title'] }}</strong>
                                        <small class="text-muted">{{ $data['desc'] }}</small>
                                        @error($field)
                                            <div class="text-danger small mt-1">{{ $message }}</div>
                                        @enderror
                                    </td>
                                    @for($rating = 1; $rating <= 5; $rating++)
                                        <td class="text-center">
                                            <input class="form-check-input" type="radio" name="{{ $field }}" value="{{ $rating }}" id="{{ $field }}_{{ $rating }}" {{ old($field) == $rating ? 'checked' : ($rating === 4 && !old($field) ? 'checked' : '') }} required>
                                        </td>
                                    @endfor
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Qualitative Feedback --}}
        <div class="card shadow-sm border-0 mb-4" style="border-radius:12px;">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="mb-0 fw-bold text-primary"><i class="bi bi-chat-left-text me-2"></i> Qualitative Feedback & Assessment</h5>
            </div>
            <div class="card-body p-4">
                <div class="row g-4">
                    <div class="col-12">
                        <label class="form-label fw-semibold">Key Strengths & Notable Accomplishments <span class="text-danger">*</span></label>
                        <textarea name="strengths" class="form-control @error('strengths') is-invalid @enderror" rows="3" placeholder="Highlight the student's key strengths and positive performance traits (min 10 characters)..." required minlength="10">{{ old('strengths') }}</textarea>
                        @error('strengths')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Areas for Improvement <span class="text-danger">*</span></label>
                        <textarea name="areas_for_improvement" class="form-control @error('areas_for_improvement') is-invalid @enderror" rows="3" placeholder="Identify specific aspects where the student can improve performance or work habits (min 10 characters)..." required minlength="10">{{ old('areas_for_improvement') }}</textarea>
                        @error('areas_for_improvement')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Skills Recommended for Future Development <span class="text-danger">*</span></label>
                        <textarea name="skills_to_develop" class="form-control @error('skills_to_develop') is-invalid @enderror" rows="3" placeholder="Suggest technical or soft skills the student should focus on cultivating (min 10 characters)..." required minlength="10">{{ old('skills_to_develop') }}</textarea>
                        @error('skills_to_develop')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Overall Summary Comments / Recommendation</label>
                        <textarea name="overall_comments" class="form-control @error('overall_comments') is-invalid @enderror" rows="3" placeholder="Additional observations, general remarks, or overall evaluation verdict...">{{ old('overall_comments') }}</textarea>
                        @error('overall_comments')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Action Buttons --}}
        <div class="d-flex justify-content-end gap-3 mb-5">
            <a href="{{ route('school-coordinator.evaluations.index') }}" class="btn btn-secondary px-4 py-2">
                Cancel
            </a>
            <button type="submit" class="btn btn-primary px-5 py-2 fw-semibold">
                <i class="bi bi-check-circle me-1"></i> Submit Evaluation
            </button>
        </div>
    </form>
</div>
@endsection
