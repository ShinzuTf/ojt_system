@extends('layouts.app')

@section('title', 'My Evaluations')

@section('breadcrumb')
    <a href="{{ route('student.dashboard') }}">Dashboard</a>
    <span class="separator">/</span>
    <span class="current">Evaluations</span>
@endsection

@section('content')
<div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h1 class="page-title mb-1">My Performance Evaluations</h1>
        <p class="page-subtitle mb-0">Official OJT performance evaluations from your company supervisor</p>
    </div>
</div>

{{-- Evaluation Statistics --}}
<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:16px; margin-bottom:22px;">
    <div class="card shadow-sm border-0">
        <div class="card-body p-3">
            <div style="font-size:0.75rem; color:var(--gray-500); font-weight:600; text-transform:uppercase; margin-bottom:6px;">Total Evaluations</div>
            <div style="font-size:1.6rem; font-weight:800; color:var(--primary);">{{ $stats['total_evaluations'] }}</div>
        </div>
    </div>

    @php
        $latestEval = $evaluations->first();
    @endphp

    <div class="card shadow-sm border-0">
        <div class="card-body p-3">
            <div style="font-size:0.75rem; color:var(--gray-500); font-weight:600; text-transform:uppercase; margin-bottom:6px;">Latest Grade</div>
            <div style="font-size:1.6rem; font-weight:800; color:var(--success);">
                {{ $latestEval && $latestEval->average_percentage !== null ? number_format((float)$latestEval->average_percentage, 1) . '%' : ($latestEval && $latestEval->average_rating !== null ? number_format(($latestEval->average_rating / 5) * 100, 1) . '%' : 'N/A') }}
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body p-3">
            <div style="font-size:0.75rem; color:var(--gray-500); font-weight:600; text-transform:uppercase; margin-bottom:6px;">Adjectival Rating</div>
            <div style="font-size:1.3rem; font-weight:800; color:var(--primary);">
                {{ $latestEval ? $latestEval->computed_adjectival_rating : 'N/A' }}
            </div>
        </div>
    </div>
</div>

{{-- Evaluations List --}}
<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
        <h5 class="mb-0 fw-bold text-primary"><i class="bi bi-file-earmark-check me-2"></i> Evaluation Records</h5>
    </div>
    <div class="card-body p-0">
        @forelse($evaluations as $eval)
            <div style="border-bottom:1px solid var(--gray-100); padding:20px 24px;">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                    <div>
                        <h5 class="fw-bold text-dark mb-1">
                            Evaluation Date: {{ $eval->evaluation_date ? \Carbon\Carbon::parse($eval->evaluation_date)->format('F d, Y') : 'N/A' }}
                        </h5>
                        <p class="text-muted small mb-0">
                            Evaluated by <strong>{{ $eval->supervisor?->full_name ?? 'Company Coordinator' }}</strong> 
                            ({{ $eval->supervisor_designation ?? ($eval->supervisor?->company_name ?? 'Company Representative') }})
                        </p>
                    </div>
                    <div class="text-end">
                        <span class="badge bg-primary text-white fs-6 px-3 py-2">
                            {{ $eval->average_percentage !== null ? number_format((float)$eval->average_percentage, 2) . '%' : ($eval->average_rating !== null ? number_format(($eval->average_rating / 5) * 100, 2) . '%' : 'N/A') }}
                        </span>
                        <span class="badge bg-success text-white fs-6 px-3 py-2 ms-1">
                            {{ $eval->computed_adjectival_rating }}
                        </span>
                        <div class="mt-2">
                            <a href="{{ route('student.evaluations.print', $eval->id) }}" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-printer me-1"></i> Print / Download PDF
                            </a>
                        </div>
                    </div>
                </div>

                {{-- Key Summary Breakdown --}}
                <div class="row g-3 mb-3 bg-light p-3 rounded">
                    <div class="col-md-3">
                        <small class="text-muted d-block font-weight-bold">Company:</small>
                        <span class="fw-semibold text-dark">{{ $eval->supervisor?->company_name ?? ($student->ojtInfo?->company_name ?? 'N/A') }}</span>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted d-block font-weight-bold">Program:</small>
                        <span class="fw-semibold text-dark">{{ $eval->program ?? ($student->ojtInfo?->course ?? 'BSIT') }}</span>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted d-block font-weight-bold">Apprenticeship Period:</small>
                        <span class="fw-semibold text-dark">
                            {{ $eval->period_from ? \Carbon\Carbon::parse($eval->period_from)->format('M d, Y') : 'N/A' }} &ndash; {{ $eval->period_to ? \Carbon\Carbon::parse($eval->period_to)->format('M d, Y') : 'N/A' }}
                        </span>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted d-block font-weight-bold">Total Work Hours &amp; Dept:</small>
                        <span class="fw-semibold text-dark">{{ $eval->total_hours_work ?? 720 }} hrs &bull; {{ $eval->department ?? 'IT' }}</span>
                    </div>
                </div>

                @php
                    $indicators = \App\Models\Evaluation::getIndicatorsList();
                    $scores = is_array($eval->indicator_scores) ? $eval->indicator_scores : [];
                    $hasIndicatorScores = false;
                    for ($idx = 1; $idx <= 12; $idx++) {
                        if (isset($scores[$idx]) || isset($scores[(string)$idx])) {
                            $hasIndicatorScores = true;
                            break;
                        }
                    }
                @endphp
                @if($hasIndicatorScores)
                    <div class="table-responsive mb-3">
                        <table class="table table-sm table-bordered align-middle mb-0" style="font-size:0.86rem;">
                            <thead style="background:#f5f3ff; color:#4c1d95;">
                                <tr>
                                    <th style="width:50px;" class="text-center">#</th>
                                    <th>Performance Indicator</th>
                                    <th style="width:120px;" class="text-center">Rating (%)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($indicators as $num => $ind)
                                    <tr>
                                        <td class="text-center fw-semibold text-muted">{{ $num }}</td>
                                        <td>
                                            <div class="fw-semibold text-dark">{{ $ind['title'] }}</div>
                                            <small class="text-muted">{{ $ind['description'] }}</small>
                                        </td>
                                        <td class="text-center fw-bold" style="color:#5b21b6;">
                                            {{ isset($scores[$num]) ? number_format((float)$scores[$num], 2) . '%' : '—' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @if($eval->remarks || $eval->overall_comments)
                    <div class="p-3 rounded border-start border-3 mb-2" style="background:#f5f3ff; border-color:#7c3aed !important;">
                        <strong class="small d-block mb-1" style="color:#4c1d95;"><i class="bi bi-chat-quote-fill me-1"></i> Supervisor Remarks:</strong>
                        <div class="text-dark small">{{ $eval->remarks ?? $eval->overall_comments }}</div>
                    </div>
                @endif
            </div>
        @empty
            <div style="padding:40px 24px; text-align:center; color:var(--gray-400);">
                <i class="bi bi-journal-x fs-1 opacity-50 mb-2 d-block"></i>
                <div style="font-size:1rem; font-weight:600; margin-bottom:4px;">No Evaluations Yet</div>
                <div style="font-size:0.9rem;">Your company supervisor hasn't submitted an official evaluation form yet.</div>
            </div>
        @endforelse

        @if(method_exists($evaluations, 'hasPages') && $evaluations->hasPages())
            <div style="padding:18px 24px; border-top:1px solid var(--gray-100);" class="d-flex justify-content-center">
                {{ $evaluations->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </div>
</div>

<div style="margin-top:22px;">
    <a href="{{ route('student.dashboard') }}" class="btn btn-ghost">← Back to Dashboard</a>
</div>
@endsection
