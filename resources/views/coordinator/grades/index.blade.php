@extends('layouts.app')

@section('title', 'Student Grades - OJT System')
@section('page-title', 'Student Grades')

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-md-6">
            <h2 class="h4"><i class="bi bi-file-earmark-text"></i> Student Grades</h2>
            <p class="text-muted">Manage and compute final OJT grades</p>
        </div>
    </div>

    <!-- Alert Notifications -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-circle me-1"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Grades Table -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-light border-bottom py-3">
                    <h6 class="mb-0 fw-bold text-dark">Computed Grades</h6>
                </div>
                <div class="card-body p-0">
                    @if(isset($gradeItems) && $gradeItems->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Student Name</th>
                                    <th>Company</th>
                                    <th>Supervisor Evaluation</th>
                                    <th>{{ $isAdmin ? 'Admin Evaluation' : 'Coordinator Evaluation' }}</th>
                                    <th class="pe-3">Final Grade</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($gradeItems as $item)
                                <tr>
                                    <td class="ps-3">
                                        <div class="fw-bold text-dark">
                                            {{ $item->student->full_name ?? ($item->student->fname . ' ' . $item->student->lname) }}
                                        </div>
                                        <small class="text-muted">{{ $item->student->student_id ?? ($item->student->email) }}</small>
                                    </td>
                                    <td>
                                        <span class="text-dark">{{ $item->company_name }}</span>
                                    </td>
                                    <td>
                                        @if($item->supervisor_evaluation_score !== null)
                                            <div class="d-inline-flex align-items-center gap-2 flex-wrap">
                                                <span class="badge bg-primary fs-6 px-3 py-2">
                                                    {{ number_format($item->supervisor_evaluation_score, 2) }}
                                                </span>
                                                @if($item->supervisor_evaluation)
                                                    @php
                                                        $supEval = $item->supervisor_evaluation;
                                                        $supEvalPayload = [
                                                            'id' => $supEval->id,
                                                            'student_name' => $item->student->full_name ?? ($item->student->fname . ' ' . $item->student->lname),
                                                            'student_id_num' => $item->student->student_id ?? $item->student->email,
                                                            'course' => $supEval->program ?? ($item->student->ojtInfo?->course ?? 'BSIT'),
                                                            'company_name' => $item->company_name,
                                                            'company_address' => $item->student->ojtInfo?->company_address ?? ($supEval->supervisor?->company_address ?? 'N/A'),
                                                            'department' => $supEval->department ?? ($item->student->ojtInfo?->department ?? 'Information Technology'),
                                                            'evaluator_name' => $supEval->supervisor?->full_name ?? 'Company Coordinator',
                                                            'evaluator_designation' => $supEval->supervisor_designation ?? ($supEval->supervisor?->job_title ?? 'Company Representative'),
                                                            'head_of_office' => $supEval->head_of_office_name ?? ($supEval->supervisor?->company_head ?? 'N/A'),
                                                            'evaluation_date' => $supEval->evaluation_date ? \Carbon\Carbon::parse($supEval->evaluation_date)->format('M d, Y') : 'N/A',
                                                            'period_from' => $supEval->period_from ? \Carbon\Carbon::parse($supEval->period_from)->format('M d, Y') : 'N/A',
                                                            'period_to' => $supEval->period_to ? \Carbon\Carbon::parse($supEval->period_to)->format('M d, Y') : 'N/A',
                                                            'total_hours' => $supEval->total_hours_work ?? 720,
                                                            'average_percentage' => number_format($item->supervisor_evaluation_score, 2),
                                                            'adjectival_rating' => $supEval->computed_adjectival_rating ?? 'N/A',
                                                            'remarks' => $supEval->remarks ?? ($supEval->overall_comments ?? 'No additional remarks.'),
                                                            'indicator_scores' => is_array($supEval->indicator_scores) ? $supEval->indicator_scores : [],
                                                            'show_url' => route('admin.grades.evaluation.show', $supEval->id),
                                                        ];
                                                    @endphp
                                                    <button type="button"
                                                            class="btn btn-sm btn-outline-primary py-1 px-2"
                                                            onclick='openCompanyEvalViewModal(@json($supEvalPayload))'
                                                            title="View Company Evaluation">
                                                        <i class="bi bi-eye me-1"></i> View
                                                    </button>
                                                @endif
                                            </div>
                                        @else
                                            <span class="badge bg-light text-muted border px-2 py-1">
                                                <i class="bi bi-clock me-1"></i> Not Evaluated
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($item->coordinator_evaluation_score !== null)
                                            <div class="d-inline-flex align-items-center gap-2">
                                                <span class="badge bg-info text-dark fs-6 px-3 py-2">
                                                    {{ number_format($item->coordinator_evaluation_score, 2) }}
                                                </span>
                                                <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2"
                                                        onclick="openAdminEvaluationModal({{ $item->placement_id ?? 'null' }}, {{ $item->student_id }}, '{{ addslashes($item->student->full_name ?? ($item->student->fname . ' ' . $item->student->lname)) }}', {{ $item->interview_score ?? ($item->coordinator_evaluation_score ?? 'null') }}, {{ $item->soft_bound_grade ?? 'null' }}, '{{ addslashes($item->coordinator_evaluation?->overall_comments ?? '') }}')"
                                                        title="Edit Evaluation">
                                                    <i class="bi bi-pencil-square"></i>
                                                </button>
                                            </div>
                                        @else
                                            <button type="button" class="btn btn-sm btn-outline-primary px-3"
                                                    onclick="openAdminEvaluationModal({{ $item->placement_id ?? 'null' }}, {{ $item->student_id }}, '{{ addslashes($item->student->full_name ?? ($item->student->fname . ' ' . $item->student->lname)) }}')"
                                                    title="Add Evaluation">
                                                <i class="bi bi-plus-circle me-1"></i> Evaluate
                                            </button>
                                        @endif
                                    </td>
                                    <td class="pe-3">
                                        {{-- Final Grade is ONLY shown when supervisor evaluation is done --}}
                                        @if($item->supervisor_evaluation_score === null)
                                            <span class="badge bg-secondary-subtle text-secondary border px-2 py-1">
                                                <i class="bi bi-hourglass-split me-1 text-warning"></i> Pending Supervisor Evaluation
                                            </span>
                                        @elseif($item->coordinator_evaluation_score === null)
                                            <span class="badge bg-warning-subtle text-warning border px-2 py-1">
                                                <i class="bi bi-clock-history me-1"></i> Pending {{ $isAdmin ? 'Admin' : 'Coordinator' }} Evaluation
                                            </span>
                                        @else
                                            <span class="badge {{ $item->final_grade >= 75 ? 'bg-success' : 'bg-danger' }} fs-6 px-3 py-2">
                                                {{ number_format($item->final_grade, 2) }}/100
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @else
                    <div class="text-center p-5">
                        <i class="bi bi-inbox text-secondary" style="font-size: 3rem;"></i>
                        <h6 class="mt-3 fw-bold text-dark">No Student Records Found</h6>
                        <p class="text-muted small mb-0">Students and their OJT placement evaluation records will appear here.</p>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Admin / Coordinator Evaluation Modal -->
<div class="modal-overlay" id="adminEvaluationModal">
    <div class="modal" style="max-width:540px;">
        <div class="modal-header" style="padding:16px 20px; border-bottom:1px solid #e2e8f0; display:flex; align-items:center; justify-content:space-between;">
            <h3 class="modal-title" style="font-size:1.05rem; font-weight:700; color:var(--gray-800); margin:0;">
                <i class="bi bi-award me-1" style="color:var(--primary);"></i> {{ $isAdmin ? 'Admin' : 'Coordinator' }} Evaluation — Student Grades
            </h3>
            <button type="button" class="modal-close" onclick="closeAdminEvalModal()" style="background:none; border:none; cursor:pointer; color:var(--gray-500); padding:4px;">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <form id="adminEvalForm" onsubmit="submitAdminEvaluation(event)">
            @csrf
            <input type="hidden" id="evalStudentId" name="student_id">
            <input type="hidden" id="evalPlacementId" name="placement_id">
            <div class="modal-body" style="padding:20px;">
                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:12px 16px; margin-bottom:16px;">
                    <small style="color:var(--gray-500); display:block; font-size:0.75rem; margin-bottom:2px;">Evaluating Student:</small>
                    <strong id="evalStudentName" style="color:var(--gray-800); font-size:0.95rem;"></strong>
                </div>

                {{-- Interview Score Input --}}
                <div class="form-group mb-3">
                    <label class="form-label" style="font-weight:600; display:block; margin-bottom:6px;">
                        Interview Score (1 - 100) <span class="text-danger">*</span>
                    </label>
                    <input type="number" id="interviewScore" name="interview_score" class="form-input" min="1" max="100" step="0.01" 
                        placeholder="Enter interview score (e.g. 85)" oninput="updateCombinedModalScore()"
                        style="width:100%; padding:10px 14px; border:1px solid var(--gray-300); border-radius:8px;">
                    <small style="color:var(--gray-400); font-size:0.75rem; margin-top:3px; display:block;">Student's interview assessment score.</small>
                </div>

                {{-- Soft Bound Grade Input --}}
                <div class="form-group mb-3">
                    <label class="form-label" style="font-weight:600; display:block; margin-bottom:6px;">
                        Soft Bound Grade (1 - 100) <span class="text-danger">*</span>
                    </label>
                    <input type="number" id="softBoundGrade" name="soft_bound_grade" class="form-input" min="1" max="100" step="0.01" 
                        placeholder="Enter soft bound manuscript grade (e.g. 90)" oninput="updateCombinedModalScore()"
                        style="width:100%; padding:10px 14px; border:1px solid var(--gray-300); border-radius:8px;">
                    <small style="color:var(--gray-400); font-size:0.75rem; margin-top:3px; display:block;">Student's soft bound OJT report/manuscript grade.</small>
                </div>

                {{-- Combined Score Live Preview --}}
                <div id="combinedScoreBox" class="p-3 mb-3 border rounded" style="background:#f5f3ff; border-color:#ddd6fe !important;">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted small fw-bold text-uppercase d-block" style="font-size:0.72rem;">Computed Average Score</span>
                            <span class="text-secondary small" style="font-size:0.75rem;">(Interview + Soft Bound) / 2</span>
                        </div>
                        <div class="text-end">
                            <span class="fs-5 fw-bold text-primary" id="displayCombinedScore">—</span>
                        </div>
                    </div>
                </div>

                {{-- Remarks --}}
                <div class="form-group" style="margin-bottom:8px;">
                    <label class="form-label" style="font-weight:600; display:block; margin-bottom:6px;">Evaluator Remarks / Comments</label>
                    <textarea id="remarks" name="remarks" class="form-input" rows="2" placeholder="Add evaluation feedback or remarks..." style="width:100%; padding:10px 14px; border:1px solid var(--gray-300); border-radius:8px; min-height:65px;"></textarea>
                </div>
            </div>
            <div class="modal-footer" style="padding:16px 20px; background:#f8fafc; border-top:1px solid #e2e8f0; display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" class="btn btn-secondary" onclick="closeAdminEvalModal()">Cancel</button>
                <button type="submit" class="btn btn-primary" id="btnSubmitEval" style="background:linear-gradient(135deg,#6d28d9,#4c1d95); border:none;">
                    Save Evaluation
                </button>
            </div>
        </form>
    </div>
</div>

@php
    $officialIndicatorsList = \App\Models\Evaluation::getIndicatorsList();
@endphp

<!-- View Company / Supervisor Evaluation Modal -->
<div class="modal-overlay" id="viewCompanyEvaluationModal">
    <div class="modal" style="max-width:780px; width:95%;">
        <div class="modal-header" style="padding:16px 22px; border-bottom:1px solid #e2e8f0; display:flex; align-items:center; justify-content:space-between; background:linear-gradient(135deg,#4c1d95,#6d28d9); color:#fff; border-radius:12px 12px 0 0;">
            <div>
                <h3 class="modal-title" style="font-size:1.05rem; font-weight:700; color:#fff; margin:0;">
                    <i class="bi bi-clipboard2-check me-1"></i> Company Performance Evaluation
                </h3>
                <small id="compEvalSubtitle" style="color:rgba(255,255,255,0.85); font-size:0.78rem;"></small>
            </div>
            <button type="button" class="modal-close" onclick="closeCompanyEvalViewModal()" style="background:rgba(255,255,255,0.15); border:none; border-radius:6px; cursor:pointer; color:#fff; padding:4px 8px;">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="modal-body" style="padding:20px 22px; max-height:74vh; overflow-y:auto;">
            {{-- Summary Info Cards --}}
            <div class="row g-2 mb-3">
                <div class="col-md-6">
                    <div class="p-3 rounded border" style="background:#f8fafc;">
                        <div class="text-muted small fw-semibold text-uppercase" style="font-size:0.7rem;">Student Trainee</div>
                        <div class="fw-bold text-dark fs-6" id="compEvalStudentName">—</div>
                        <div class="small text-secondary" id="compEvalCourse">—</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-3 rounded border" style="background:#f8fafc;">
                        <div class="text-muted small fw-semibold text-uppercase" style="font-size:0.7rem;">Company & Evaluator</div>
                        <div class="fw-bold text-dark" id="compEvalCompanyName">—</div>
                        <div class="small text-secondary">
                            Evaluated by: <strong id="compEvalEvaluator">—</strong>
                        </div>
                        <div class="small text-secondary">
                            Head of the Company: <strong id="compEvalHeadOfOffice">—</strong>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Score Summary Banner --}}
            <div class="p-3 mb-3 rounded border d-flex justify-content-between align-items-center flex-wrap gap-2" style="background:#f5f3ff; border-color:#ddd6fe !important;">
                <div>
                    <span class="text-muted small fw-bold text-uppercase d-block" style="font-size:0.72rem;">Company Evaluation Rating</span>
                    <span class="small text-secondary">Date Evaluated: <strong id="compEvalDate">—</strong> | Hours: <strong id="compEvalHours">—</strong> hrs</span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-primary fs-6 px-3 py-2" id="compEvalAvgScore">0.00%</span>
                    <span class="badge bg-success fs-6 px-3 py-2" id="compEvalAdjRating">—</span>
                </div>
            </div>

            {{-- 12 Indicators Breakdown Table --}}
            <h6 class="fw-bold text-dark mb-2" style="font-size:0.88rem;">
                <i class="bi bi-list-check me-1 text-primary"></i> Performance Indicators Breakdown
            </h6>
            <div class="table-responsive border rounded mb-3">
                <table class="table table-sm table-bordered align-middle mb-0" style="font-size:0.83rem;">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" style="width:42px;">#</th>
                            <th>Indicator</th>
                            <th class="text-center" style="width:120px;">Grade (%)</th>
                        </tr>
                    </thead>
                    <tbody id="compEvalIndicatorsBody">
                    </tbody>
                </table>
            </div>

            {{-- Remarks --}}
            <div>
                <label class="fw-bold text-dark small mb-1 d-block">Company Remarks / Comments:</label>
                <div id="compEvalRemarks" class="p-3 rounded border bg-light text-dark small" style="min-height:48px; white-space:pre-line;">—</div>
            </div>
        </div>

        <div class="modal-footer" style="padding:14px 22px; background:#f8fafc; border-top:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
            <a href="#" id="compEvalFullFormBtn" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-printer me-1"></i> Open Full Printable Evaluation Form
            </a>
            <button type="button" class="btn btn-secondary btn-sm" onclick="closeCompanyEvalViewModal()">Close</button>
        </div>
    </div>
</div>

<script>
const OFFICIAL_INDICATORS = @json($officialIndicatorsList);

function openCompanyEvalViewModal(data) {
    document.querySelectorAll('.modal-backdrop').forEach(el => el.remove());
    document.body.classList.remove('modal-open');

    document.getElementById('compEvalStudentName').textContent = data.student_name || '—';
    document.getElementById('compEvalCourse').textContent = (data.student_id_num ? data.student_id_num + ' • ' : '') + (data.course || '');
    document.getElementById('compEvalCompanyName').textContent = data.company_name || '—';
    document.getElementById('compEvalEvaluator').textContent = (data.evaluator_name || '—') + (data.evaluator_designation ? ' (' + data.evaluator_designation + ')' : '');
    document.getElementById('compEvalHeadOfOffice').textContent = data.head_of_office || '—';
    document.getElementById('compEvalDate').textContent = data.evaluation_date || '—';
    document.getElementById('compEvalHours').textContent = data.total_hours || '720';
    document.getElementById('compEvalAvgScore').textContent = (data.average_percentage || '0.00') + '%';
    document.getElementById('compEvalAdjRating').textContent = data.adjectival_rating || '—';
    document.getElementById('compEvalRemarks').textContent = data.remarks || 'No additional remarks.';
    document.getElementById('compEvalSubtitle').textContent = (data.company_name || '') + ' — Evaluated on ' + (data.evaluation_date || 'N/A');

    const fullFormBtn = document.getElementById('compEvalFullFormBtn');
    if (fullFormBtn && data.show_url) {
        fullFormBtn.href = data.show_url;
    }

    const tbody = document.getElementById('compEvalIndicatorsBody');
    tbody.innerHTML = '';

    const scores = data.indicator_scores || {};
    Object.keys(OFFICIAL_INDICATORS).forEach(num => {
        const ind = OFFICIAL_INDICATORS[num];
        let rawScore = scores[num] !== undefined ? scores[num] : (scores[String(num)] !== undefined ? scores[String(num)] : null);
        if (rawScore === null && data.average_percentage) {
            rawScore = data.average_percentage;
        }
        const formattedScore = rawScore !== null && !isNaN(parseFloat(rawScore))
            ? parseFloat(rawScore).toFixed(1) + '%'
            : '—';

        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td class="text-center fw-bold">${num}</td>
            <td><strong>${ind.title}:</strong> <span class="text-secondary">${ind.description}</span></td>
            <td class="text-center fw-bold text-primary">${formattedScore}</td>
        `;
        tbody.appendChild(tr);
    });

    const modal = document.getElementById('viewCompanyEvaluationModal');
    if (modal) {
        modal.classList.add('show');
        modal.style.display = 'flex';
        modal.style.opacity = '1';
        modal.style.pointerEvents = 'auto';
        document.body.style.overflow = 'hidden';
    }
}

function closeCompanyEvalViewModal() {
    const modal = document.getElementById('viewCompanyEvaluationModal');
    if (modal) {
        modal.classList.remove('show');
        modal.style.display = 'none';
        modal.style.opacity = '0';
        modal.style.pointerEvents = 'none';
        document.body.style.overflow = '';
    }
}

function updateCombinedModalScore() {
    const interviewVal = parseFloat(document.getElementById('interviewScore').value);
    const softBoundVal = parseFloat(document.getElementById('softBoundGrade').value);
    const display = document.getElementById('displayCombinedScore');

    if (!isNaN(interviewVal) && !isNaN(softBoundVal)) {
        const avg = ((interviewVal + softBoundVal) / 2).toFixed(2);
        display.textContent = avg + '%';
    } else if (!isNaN(interviewVal)) {
        display.textContent = interviewVal.toFixed(2) + '%';
    } else if (!isNaN(softBoundVal)) {
        display.textContent = softBoundVal.toFixed(2) + '%';
    } else {
        display.textContent = '—';
    }
}

function openAdminEvaluationModal(placementId, studentId, studentName, existingInterviewScore = null, existingSoftBoundGrade = null, existingRemarks = '') {
    document.querySelectorAll('.modal-backdrop').forEach(el => el.remove());
    document.body.classList.remove('modal-open');

    document.getElementById('evalStudentName').textContent = studentName;
    document.getElementById('evalStudentId').value = studentId;
    document.getElementById('evalPlacementId').value = placementId || '';
    document.getElementById('interviewScore').value = (existingInterviewScore !== null && existingInterviewScore !== undefined) ? existingInterviewScore : '';
    document.getElementById('softBoundGrade').value = (existingSoftBoundGrade !== null && existingSoftBoundGrade !== undefined) ? existingSoftBoundGrade : '';
    document.getElementById('remarks').value = existingRemarks || '';

    updateCombinedModalScore();

    const modal = document.getElementById('adminEvaluationModal');
    if (modal) {
        modal.classList.add('show');
        modal.style.display = 'flex';
        modal.style.opacity = '1';
        modal.style.pointerEvents = 'auto';
        document.body.style.overflow = 'hidden';
    }
}

function closeAdminEvalModal() {
    const modal = document.getElementById('adminEvaluationModal');
    if (modal) {
        modal.classList.remove('show');
        modal.style.display = 'none';
        modal.style.opacity = '0';
        modal.style.pointerEvents = 'none';
        document.body.style.overflow = '';
    }
}

function submitAdminEvaluation(e) {
    e.preventDefault();
    const btn = document.getElementById('btnSubmitEval');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving…';

    const placementId = document.getElementById('evalPlacementId').value || 0;
    const form = document.getElementById('adminEvalForm');
    const formData = new FormData(form);

    const postUrl = "{{ route('admin.grades.evaluate', ':id') }}".replace(':id', placementId);

    fetch(postUrl, {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        },
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            window.location.reload();
        } else {
            alert(data.message || 'Error saving evaluation.');
            btn.disabled = false;
            btn.innerHTML = 'Save Evaluation';
        }
    })
    .catch(err => {
        console.error(err);
        form.action = postUrl;
        form.method = 'POST';
        form.submit();
    });
}
</script>
@endsection
