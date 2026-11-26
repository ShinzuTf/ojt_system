@extends('layouts.app')

@section('title', isset($evaluation) ? 'Edit Performance Evaluation' : 'Create Performance Evaluation')

@section('breadcrumb')
    <a href="{{ route('supervisor.dashboard') }}">Dashboard</a>
    <span class="separator">/</span>
    <a href="{{ route('supervisor.trainees.index') }}">Trainees</a>
    <span class="separator">/</span>
    <a href="{{ route('supervisor.trainees.show', $trainee->id) }}">{{ $trainee->fname }}</a>
    <span class="separator">/</span>
    <span class="current">{{ isset($evaluation) ? 'Edit' : 'New' }} Performance Evaluation</span>
@endsection

@section('content')
<div class="page-header text-center mb-4">
    <h2 class="fw-bold mb-1" style="color:var(--primary-dark,#1e1b4b);">Evaluation Form On-the Job Training (OJT)</h2>
    <p class="text-muted small mb-0">(To be filled-up by the Company Representative)</p>
</div>

@if($errors->any())
    <div style="background:var(--danger-light); color:var(--danger); padding:16px 20px; border-radius:8px; margin-bottom:22px; border-left:4px solid var(--danger);">
        <div style="font-weight:600; margin-bottom:8px;">Please correct the validation errors below:</div>
        <ul style="margin:0; padding-left:20px;">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ isset($evaluation) ? route('supervisor.evaluations.update', $evaluation->id) : route('supervisor.evaluations.store') }}" id="evaluationForm">
    @csrf
    @if(isset($evaluation)) @method('PUT') @endif
    <input type="hidden" name="trainee_id" value="{{ $trainee->id }}">

    {{-- Program & Trainee Metadata Block --}}
    <div class="card mb-4 border shadow-sm">
        <div class="card-body p-4">
            <div class="row g-3 align-items-center mb-3">
                <div class="col-md-3 font-weight-bold text-dark">
                    <label class="form-label fw-bold mb-0">Program:</label>
                </div>
                <div class="col-md-9">
                    <input type="text" name="program" class="form-control"
                        value="{{ old('program', isset($evaluation) ? $evaluation->program : ($trainee->ojtInfo?->course ?? 'Bachelor of Science in Information Technology')) }}" required>
                </div>
            </div>

            <div class="table-responsive border rounded">
                <table class="table table-bordered mb-0 align-middle">
                    <tbody>
                        <tr>
                            <th style="width: 25%; background:#f8fafc;" class="fw-bold text-secondary">Name of Trainee:</th>
                            <td colspan="3" class="fw-bold text-dark fs-6">{{ $trainee->full_name }}</td>
                        </tr>
                        <tr>
                            <th style="background:#f8fafc;" class="fw-bold text-secondary">Period of Apprenticeship:</th>
                            <td colspan="3">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="text-muted fw-semibold">From:</span>
                                    <input type="date" name="period_from" class="form-control d-inline-block" style="width: auto;"
                                        value="{{ old('period_from', isset($evaluation) && $evaluation->period_from ? $evaluation->period_from->format('Y-m-d') : '') }}">
                                    <span class="text-muted fw-semibold ms-2">To:</span>
                                    <input type="date" name="period_to" class="form-control d-inline-block" style="width: auto;"
                                        value="{{ old('period_to', isset($evaluation) && $evaluation->period_to ? $evaluation->period_to->format('Y-m-d') : '') }}">
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <th style="background:#f8fafc;" class="fw-bold text-secondary">Total Hours Work:</th>
                            <td colspan="3">
                                <div class="d-flex align-items-center gap-2">
                                    <input type="number" name="total_hours_work" class="form-control" style="width: 140px;"
                                        value="{{ old('total_hours_work', isset($evaluation) ? $evaluation->total_hours_work : ($trainee->ojtInfo?->required_hours ?? 720)) }}" placeholder="e.g. 720">
                                    <span class="text-muted fw-semibold">hrs.</span>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <th style="background:#f8fafc;" class="fw-bold text-secondary">Name of Firm:</th>
                            <td colspan="3" class="fw-semibold text-dark">{{ $trainee->ojtInfo?->company_name ?? ($supervisor->company_name ?? 'N/A') }}</td>
                        </tr>
                        <tr>
                            <th style="background:#f8fafc;" class="fw-bold text-secondary">Address:</th>
                            <td colspan="3" class="text-muted">{{ $trainee->ojtInfo?->company_address ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                            <th style="background:#f8fafc;" class="fw-bold text-secondary">Department / Division / Section:</th>
                            <td colspan="3">
                                <input type="text" name="department" class="form-control" placeholder="e.g. IT Department / Software Development"
                                    value="{{ old('department', isset($evaluation) ? $evaluation->department : ($trainee->ojtInfo?->department ?? '')) }}">
                            </td>
                        </tr>
                        <tr>
                            <th style="background:#f8fafc;" class="fw-bold text-secondary">Evaluation Date:</th>
                            <td colspan="3">
                                <input type="date" name="evaluation_date" class="form-control" style="max-width: 220px;"
                                    value="{{ old('evaluation_date', isset($evaluation) ? $evaluation->evaluation_date->format('Y-m-d') : today()->format('Y-m-d')) }}" required>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Direction Notice --}}
    <div class="alert alert-info border-start border-4 border-info shadow-sm mb-4">
        <strong class="d-block mb-1 text-dark fs-6"><i class="bi bi-info-circle-fill me-1 text-info"></i> Direction:</strong>
        Please evaluate our Student trainee according to your company's rules and regulation and job specifications and individual performance. Kindly write the specific grade for each item in percentage.
    </div>

    {{-- 12 Indicators Table --}}
    <div class="card mb-4 border shadow-sm">
        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold text-primary"><i class="bi bi-journal-check me-2"></i> Performance Indicators</h5>
            <span class="badge bg-light text-dark border px-3 py-2">Percentage System (0% - 100%)</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" id="indicatorsTable">
                    <thead style="background:#f1f5f9;">
                        <tr>
                            <th style="width: 50px;" class="text-center">#</th>
                            <th>Indicators</th>
                            <th style="width: 170px;" class="text-center">Grade (Percentage)</th>
                            <th style="width: 220px;">Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $indicators = \App\Models\Evaluation::getIndicatorsList();
                            $existingScores = isset($evaluation) && is_array($evaluation->indicator_scores) ? $evaluation->indicator_scores : [];
                        @endphp

                        @foreach($indicators as $num => $ind)
                            @php
                                $val = old("indicator_{$num}", $existingScores[$num] ?? $existingScores[(string)$num] ?? 85);
                            @endphp
                            <tr>
                                <td class="text-center fw-bold text-secondary">{{ $num }}</td>
                                <td>
                                    <strong class="text-dark d-block mb-1">{{ $ind['title'] }}:</strong>
                                    <span class="text-muted small">{{ $ind['description'] }}</span>
                                </td>
                                <td class="text-center">
                                    <div class="input-group input-group-sm mx-auto" style="max-width: 130px;">
                                        <input type="number" step="0.1" min="0" max="100" name="indicator_{{ $num }}" 
                                            class="form-control text-center fw-bold indicator-input"
                                            value="{{ $val }}" required oninput="calculateEvaluationGrade()">
                                        <span class="input-group-text fw-bold">%</span>
                                    </div>
                                </td>
                                <td>
                                    <input type="text" name="indicator_remarks_{{ $num }}" class="form-control form-control-sm" placeholder="Optional remark">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Computed Average Percentage & Adjectival Rating --}}
    <div class="card mb-4 border shadow-sm bg-light">
        <div class="card-body p-4">
            <div class="row align-items-center g-3">
                <div class="col-md-6">
                    <div class="d-flex justify-content-between align-items-center p-3 bg-white border rounded shadow-sm">
                        <div>
                            <span class="text-muted fw-bold d-block small text-uppercase">Average Percentage</span>
                            <h3 class="fw-extrabold text-primary mb-0" id="displayAvgPct">0.00%</h3>
                        </div>
                        <i class="bi bi-calculator fs-1 text-primary opacity-50"></i>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="d-flex justify-content-between align-items-center p-3 bg-white border rounded shadow-sm">
                        <div>
                            <span class="text-muted fw-bold d-block small text-uppercase">Adjectival Rating</span>
                            <h3 class="fw-extrabold text-success mb-0" id="displayAdjectival">—</h3>
                            <small class="text-muted">(Refer to rating interpretation below)</small>
                        </div>
                        <i class="bi bi-award fs-1 text-success opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- General Remarks & Signatures Section --}}
    <div class="card mb-4 border shadow-sm">
        <div class="card-header bg-white py-3 border-bottom">
            <h5 class="mb-0 fw-bold text-primary"><i class="bi bi-pencil-square me-2"></i> General Remarks & Approvals</h5>
        </div>
        <div class="card-body p-4">
            <div class="mb-4">
                <label class="form-label fw-bold">Overall Remarks:</label>
                <textarea name="remarks" rows="3" class="form-control" placeholder="Enter specific observations, overall performance verdict or comments...">{{ old('remarks', isset($evaluation) ? $evaluation->remarks : '') }}</textarea>
            </div>

            <div class="row g-4 mt-2">
                <div class="col-md-6 border-end">
                    <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">Evaluated by (Company Representative):</h6>
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-semibold">Supervisor Name:</label>
                        <input type="text" class="form-control bg-light" value="{{ $supervisor->full_name }}" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-semibold">Designation / Position:</label>
                        <input type="text" name="supervisor_designation" class="form-control" placeholder="e.g. Senior IT Manager / OJT Supervisor"
                            value="{{ old('supervisor_designation', isset($evaluation) ? $evaluation->supervisor_designation : ($supervisor->job_title ?? 'Supervisor')) }}">
                    </div>
                </div>

                <div class="col-md-6">
                    <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">Approved (Head of Office):</h6>
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-semibold">Head of Office Name:</label>
                        <input type="text" name="head_of_office_name" class="form-control" placeholder="e.g. Engr. Juan Cruz"
                            value="{{ old('head_of_office_name', isset($evaluation) ? $evaluation->head_of_office_name : '') }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-secondary small fw-semibold">Head of Office Position:</label>
                        <input type="text" name="head_of_office_position" class="form-control" placeholder="e.g. Managing Director / Vice President"
                            value="{{ old('head_of_office_position', isset($evaluation) ? $evaluation->head_of_office_position : 'Department Head') }}">
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Scale Key Box --}}
    <div class="card mb-4 border shadow-sm">
        <div class="card-body p-3 bg-light">
            <strong class="d-block text-secondary small fw-bold mb-2">Rating Interpretation Guide:</strong>
            <div class="d-flex flex-wrap gap-3 small text-dark">
                <span><strong>95 & above</strong> – Excellent</span>
                <span><strong>88 – 94</strong> – Outstanding</span>
                <span><strong>82 – 87</strong> – Very Satisfactory</span>
                <span><strong>76 – 81</strong> – Satisfactory</span>
                <span><strong>70 – 75</strong> – Unsatisfactory</span>
            </div>
        </div>
    </div>

    {{-- Action Buttons --}}
    <div class="d-flex justify-content-end gap-3 mb-5">
        <a href="{{ route('supervisor.trainees.show', $trainee->id) }}" class="btn btn-secondary px-4 py-2">
            Cancel
        </a>
        <button type="submit" class="btn btn-primary px-5 py-2 fw-semibold">
            <i class="bi bi-check-circle me-1"></i> {{ isset($evaluation) ? 'Update Evaluation' : 'Submit Evaluation' }}
        </button>
    </div>
</form>

<script>
    function calculateEvaluationGrade() {
        const inputs = document.querySelectorAll('.indicator-input');
        let total = 0;
        let count = 0;

        inputs.forEach(input => {
            const val = parseFloat(input.value);
            if (!isNaN(val)) {
                total += val;
                count++;
            }
        });

        if (count > 0) {
            const avg = total / count;
            document.getElementById('displayAvgPct').innerText = avg.toFixed(2) + '%';
            
            let adjectival = 'Unsatisfactory';
            if (avg >= 95) adjectival = 'Excellent';
            else if (avg >= 88) adjectival = 'Outstanding';
            else if (avg >= 82) adjectival = 'Very Satisfactory';
            else if (avg >= 76) adjectival = 'Satisfactory';

            const adjEl = document.getElementById('displayAdjectival');
            adjEl.innerText = adjectival;
            
            if (avg >= 88) adjEl.className = 'fw-extrabold text-success mb-0';
            else if (avg >= 76) adjEl.className = 'fw-extrabold text-primary mb-0';
            else adjEl.className = 'fw-extrabold text-danger mb-0';
        }
    }

    document.addEventListener('DOMContentLoaded', calculateEvaluationGrade);
</script>
@endsection
