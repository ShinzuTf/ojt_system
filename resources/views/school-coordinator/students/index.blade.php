@extends('layouts.app')

@section('title', 'Students - School Coordinator')
@section('page-title', 'Students List')

@section('content')
<div class="container-fluid">
    <div class="card shadow-sm border-0 mb-4" style="border-radius:12px;">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom flex-wrap gap-2">
            <div>
                <h5 class="mb-0 text-primary fw-bold"><i class="bi bi-people me-2"></i> All Students</h5>
                <small class="text-muted">System-wide list of student trainees and their OJT placement status</small>
            </div>
            <span class="badge bg-light text-secondary border px-3 py-2">
                Total Students: {{ $students->total() }}
            </span>
        </div>
        <div class="card-body p-4">
            {{-- Filters Form --}}
            <form method="GET" action="{{ route('school-coordinator.students.index') }}" class="row g-2 mb-4">
                <div class="col-md-6">
                    <input type="text" name="search" class="form-control" placeholder="Search by name, email, student #..." value="{{ $search }}">
                </div>
                <div class="col-md-4">
                    <select name="course" class="form-select">
                        <option value="">All Courses</option>
                        <option value="BSIT" {{ $course === 'BSIT' ? 'selected' : '' }}>BSIT</option>
                        <option value="BSCS" {{ $course === 'BSCS' ? 'selected' : '' }}>BSCS</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search"></i></button>
                </div>
                <div class="col-md-1">
                    <a href="{{ route('school-coordinator.students.index') }}" class="btn btn-outline-secondary w-100" title="Reset Filters"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>

            {{-- Students Table --}}
            @if($students && $students->count())
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Student</th>
                                <th>Student ID</th>
                                <th>Course & Year</th>
                                <th>Assigned Company</th>
                                <th>Completed Hours</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($students as $student)
                                @php
                                    $reqHours = $student->currentPlacement?->total_required_hours
                                        ?? $student->requiredHours
                                        ?? (in_array($student->ojtInfo?->course, ['BSCS', 'CS']) ? 240 : 720);
                                    $completedHours = $student->hoursCompleted ?? 0;
                                    $pct = $reqHours > 0 ? min(100, round(($completedHours / $reqHours) * 100)) : 0;
                                @endphp
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div style="width:36px; height:36px; border-radius:50%; background:var(--purple-100, #ede9fe); color:var(--purple-700, #6d28d9); display:flex; align-items:center; justify-content:center; font-weight:700; font-size:0.8rem; flex-shrink:0;">
                                                {{ strtoupper(substr($student->fname, 0, 1) . substr($student->lname, 0, 1)) }}
                                            </div>
                                            <div>
                                                <div class="fw-bold text-dark">{{ $student->full_name }}</div>
                                                <small class="text-muted">{{ $student->email }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="fw-semibold text-dark">{{ $student->ojtInfo?->student_number ?? '—' }}</span>
                                    </td>
                                    <td>
                                        <div>{{ $student->ojtInfo?->course ?? '—' }}</div>
                                        <small class="text-muted">{{ $student->ojtInfo?->year_level ? ordinal($student->ojtInfo->year_level) . ' Year' : '' }}</small>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $student->ojtInfo?->company_name ?? ($student->currentPlacement?->company_name ?? 'Not Assigned') }}</div>
                                        <small class="text-muted">{{ $student->ojtInfo?->supervisor_name ?? ($student->currentPlacement?->supervisor?->full_name ?? '') }}</small>
                                    </td>
                                    <td style="min-width: 160px;">
                                        <div class="d-flex justify-content-between small fw-semibold mb-1">
                                            <span>{{ formatHoursMinutes($completedHours) }} / {{ $reqHours }} hrs</span>
                                            <span class="text-muted">{{ $pct }}%</span>
                                        </div>
                                        <div class="progress" style="height: 6px;">
                                            <div class="progress-bar {{ $pct >= 100 ? 'bg-success' : ($pct >= 50 ? 'bg-primary' : 'bg-warning') }}" role="progressbar" style="width: {{ $pct }}%"></div>
                                        </div>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end gap-1">
                                            <a href="{{ route('school-coordinator.students.show', $student->id) }}" class="btn btn-sm btn-outline-primary" title="View Full Details">
                                                <i class="bi bi-eye me-1"></i> View
                                            </a>
                                        </div>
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
                    <i class="bi bi-people fs-1 d-block mb-3 text-secondary"></i>
                    <h5>No students found</h5>
                    <p class="small">Try adjusting your search criteria or filter options.</p>
                </div>
            @endif
        </div>
    </div>
</div>

{{-- ================================================== --}}
{{-- Transfer Student to Another Company Modal --}}
{{-- ================================================== --}}
<div id="transferStudentModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.55); z-index:9999; align-items:center; justify-content:center; padding:16px;">
    <div style="background:#fff; border-radius:14px; width:100%; max-width:620px; max-height:92vh; display:flex; flex-direction:column; box-shadow:0 20px 60px rgba(0,0,0,0.3); overflow:hidden;">

        {{-- Header --}}
        <div style="background:linear-gradient(135deg,#4c1d95,#6d28d9); padding:20px 24px; display:flex; align-items:center; justify-content:space-between;">
            <div style="display:flex; align-items:center; gap:12px;">
                <div style="width:40px;height:40px;background:rgba(255,255,255,0.18);border-radius:10px;display:flex;align-items:center;justify-content:center;">
                    <svg width="22" height="22" fill="none" stroke="white" stroke-width="2.2" viewBox="0 0 24 24"><path d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                </div>
                <div>
                    <div style="color:#fff; font-size:1.05rem; font-weight:700;">Transfer Student Trainee</div>
                    <div style="color:rgba(255,255,255,0.85); font-size:0.78rem;">Reassign student to another company &amp; configure hours rule</div>
                </div>
            </div>
            <button type="button" onclick="closeTransferModal()" style="background:rgba(255,255,255,0.15);border:none;color:#fff;border-radius:6px;width:32px;height:32px;display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:1.2rem;line-height:1;">&times;</button>
        </div>

        {{-- Form --}}
        <form method="POST" id="transferStudentForm" action="" style="display:flex; flex-direction:column; flex:1; overflow:hidden;">
            @csrf
            <div style="flex:1; overflow-y:auto; padding:22px;">

                {{-- Trainee Profile Card --}}
                <div style="background:linear-gradient(135deg,#f5f3ff,#ede9fe); border:1.5px solid #c4b5fd; border-radius:10px; padding:16px 18px; margin-bottom:18px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                        <span style="font-size:0.75rem; font-weight:700; color:#5b21b6; text-transform:uppercase; letter-spacing:0.5px;">Student Trainee Details</span>
                        <code id="tr-studentNumber" style="background:#fff; color:#5b21b6; border:1px solid #c4b5fd; padding:2px 8px; border-radius:6px; font-size:0.78rem; font-weight:700;">-</code>
                    </div>
                    <div style="font-size:1.15rem; font-weight:700; color:#3b0764;" id="tr-studentName">-</div>
                    
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-top:12px; padding-top:10px; border-top:1px dashed #c4b5fd;">
                        <div>
                            <div style="font-size:0.72rem; color:#6d28d9; text-transform:uppercase; font-weight:600;">Current Company:</div>
                            <div style="font-size:0.88rem; font-weight:700; color:#1f2937;" id="tr-currentCompany">-</div>
                        </div>
                        <div>
                            <div style="font-size:0.72rem; color:#6d28d9; text-transform:uppercase; font-weight:600;">Rendered Hours:</div>
                            <div style="font-size:0.88rem; font-weight:700; color:#6d28d9;">
                                <span id="tr-renderedHours">0.00</span> / <span id="tr-requiredHours">720</span> hrs
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Select New Company / Coordinator --}}
                <div style="margin-bottom:18px;">
                    <label style="display:block; font-size:0.82rem; font-weight:700; color:#374151; margin-bottom:6px;">
                        New Company &amp; Coordinator <span style="color:#dc2626;">*</span>
                    </label>
                    <select name="new_supervisor_id" id="tr-newSupervisorId" required style="width:100%; padding:10px 12px; border:1.5px solid #d1d5db; border-radius:8px; font-size:0.88rem; outline:none; background:#fff;">
                        <option value="">-- Select Company / Coordinator --</option>
                        @if(isset($availableCoordinators))
                            @foreach($availableCoordinators as $coord)
                                <option value="{{ $coord->id }}">
                                    {{ $coord->company_name ?: 'No Company Specified' }} — {{ $coord->fname }} {{ $coord->lname }} ({{ ucfirst($coord->role) }})
                                </option>
                            @endforeach
                        @endif
                    </select>
                    <div style="font-size:0.75rem; color:#6b7280; margin-top:4px;">
                        The student trainee will be reassigned to the selected company and coordinator.
                    </div>
                </div>

                {{-- Hours Rule Option: Keep vs Back to Zero --}}
                <div style="margin-bottom:18px;">
                    <label style="display:block; font-size:0.82rem; font-weight:700; color:#374151; margin-bottom:8px;">
                        Rendered Hours Rule <span style="color:#dc2626;">*</span>
                    </label>

                    {{-- Option 1: Keep --}}
                    <label style="display:flex; align-items:flex-start; gap:12px; background:#f5f3ff; border:1.5px solid #c4b5fd; border-radius:10px; padding:14px; margin-bottom:10px; cursor:pointer;" class="transfer-action-card">
                        <input type="radio" name="transfer_action" value="keep" checked style="margin-top:3px; width:18px; height:18px; accent-color:#7c3aed; cursor:pointer;">
                        <div style="flex:1;">
                            <div style="display:flex; align-items:center; justify-content:space-between; gap:6px;">
                                <span style="font-weight:700; font-size:0.9rem; color:#4c1d95;">
                                    Retain Rendered Hours (Keep Hours)
                                </span>
                                <span style="background:#ede9fe; color:#5b21b6; font-size:0.7rem; font-weight:700; padding:2px 8px; border-radius:12px; border:1px solid #c4b5fd;">
                                    RECOMMENDED
                                </span>
                            </div>
                            <div style="font-size:0.79rem; color:#4c1d95; margin-top:3px; line-height:1.4;">
                                Keep the <strong id="tr-keepHoursText">0.00 hrs</strong> already completed by the student. Their rendered hours will carry over to the new company based on previously verified DTRs.
                            </div>
                        </div>
                    </label>

                    {{-- Option 2: Reset to 0 --}}
                    <label style="display:flex; align-items:flex-start; gap:12px; background:#fef2f2; border:1.5px solid #fca5a5; border-radius:10px; padding:14px; cursor:pointer;" class="transfer-action-card">
                        <input type="radio" name="transfer_action" value="reset" style="margin-top:3px; width:18px; height:18px; accent-color:#dc2626; cursor:pointer;">
                        <div style="flex:1;">
                            <div style="display:flex; align-items:center; justify-content:space-between; gap:6px;">
                                <span style="font-weight:700; font-size:0.9rem; color:#991b1b;">
                                    Back to Zero (Reset to 0.00 hrs)
                                </span>
                                <span style="background:#fee2e2; color:#b91c1c; font-size:0.7rem; font-weight:700; padding:2px 8px; border-radius:12px; border:1px solid #fca5a5;">
                                    START FRESH
                                </span>
                            </div>
                            <div style="font-size:0.79rem; color:#7f1d1d; margin-top:3px; line-height:1.4;">
                                Reset the student's rendered hours back to <strong>0.00 hrs</strong>. The student will start fresh at the new company and previous DTR records will be cleared.
                            </div>
                        </div>
                    </label>
                </div>

                {{-- Effective Start Date --}}
                <div style="margin-bottom:16px;">
                    <label style="display:block; font-size:0.82rem; font-weight:700; color:#374151; margin-bottom:6px;">
                        Effective Start Date at New Company <span style="color:#dc2626;">*</span>
                    </label>
                    <input type="date" name="start_date" id="tr-startDate" required value="{{ date('Y-m-d') }}" style="width:100%; padding:9px 12px; border:1.5px solid #d1d5db; border-radius:8px; font-size:0.88rem; outline:none; background:#fff;">
                </div>

                {{-- Transfer Notes (Optional) --}}
                <div style="margin-bottom:10px;">
                    <label style="display:block; font-size:0.82rem; font-weight:600; color:#374151; margin-bottom:6px;">
                        Reason / Transfer Notes (Optional)
                    </label>
                    <textarea name="notes" placeholder="e.g., Student relocation, coordinator endorsement, company reassignment..." rows="2" style="width:100%; padding:8px 12px; border:1.5px solid #d1d5db; border-radius:8px; font-size:0.82rem; resize:vertical; outline:none;"></textarea>
                </div>

            </div>

            {{-- Footer --}}
            <div style="border-top:1px solid #e5e7eb; padding:14px 22px; background:#f9fafb; display:flex; gap:10px; justify-content:flex-end; align-items:center;">
                <button type="button" onclick="closeTransferModal()" style="padding:8px 18px; background:#fff; border:1.5px solid #d1d5db; border-radius:8px; font-size:0.84rem; font-weight:600; color:#374151; cursor:pointer;">Cancel</button>
                <button type="submit" id="tr-submitBtn" style="display:inline-flex; align-items:center; gap:8px; padding:8px 20px; background:linear-gradient(135deg,#5b21b6,#7c3aed); border:none; border-radius:8px; font-size:0.85rem; font-weight:600; color:#fff; cursor:pointer; box-shadow:0 2px 8px rgba(109,40,217,0.3); transition:all 0.2s;">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                    Confirm &amp; Transfer Trainee
                </button>
                <div id="tr-loading" style="display:none; align-items:center; gap:7px; color:#6d28d9; font-size:0.83rem; font-weight:600;">
                    <div style="width:16px;height:16px;border:2px solid #e9d5ff;border-top:2px solid #6d28d9;border-radius:50%;animation:spin 0.7s linear infinite;"></div> Processing transfer...
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function openTransferModal(btn) {
    var studentId     = btn.getAttribute('data-student-id');
    var studentName   = btn.getAttribute('data-student-name');
    var studentNumber = btn.getAttribute('data-student-number');
    var currentComp   = btn.getAttribute('data-current-company');
    var renderedHours = btn.getAttribute('data-rendered-hours');
    var requiredHours = btn.getAttribute('data-required-hours');
    var currentSupId  = btn.getAttribute('data-current-supervisor-id');

    document.getElementById('tr-studentName').textContent     = studentName;
    document.getElementById('tr-studentNumber').textContent   = studentNumber;
    document.getElementById('tr-currentCompany').textContent  = currentComp;
    document.getElementById('tr-renderedHours').textContent   = renderedHours;
    document.getElementById('tr-requiredHours').textContent   = requiredHours;
    document.getElementById('tr-keepHoursText').textContent   = renderedHours + ' hrs';

    document.getElementById('transferStudentForm').action = '/school-coordinator/students/' + studentId + '/transfer';

    var select = document.getElementById('tr-newSupervisorId');
    select.value = '';
    Array.from(select.options).forEach(function(opt) {
        if (currentSupId && opt.value === currentSupId) {
            opt.disabled = true;
            opt.text = opt.text.replace(' (Current)', '') + ' (Current)';
        } else {
            opt.disabled = false;
            opt.text = opt.text.replace(' (Current)', '');
        }
    });

    var keepRadio = document.querySelector('input[name="transfer_action"][value="keep"]');
    if (keepRadio) keepRadio.checked = true;

    var submitBtn = document.getElementById('tr-submitBtn');
    var loading   = document.getElementById('tr-loading');
    if (submitBtn) submitBtn.style.display = 'inline-flex';
    if (loading) loading.style.display = 'none';

    document.getElementById('transferStudentModal').style.display = 'flex';
}

function closeTransferModal() {
    var modal = document.getElementById('transferStudentModal');
    if (modal) modal.style.display = 'none';
}

document.addEventListener('DOMContentLoaded', function () {
    var transferModal = document.getElementById('transferStudentModal');
    if (transferModal) {
        transferModal.addEventListener('click', function(e) {
            if (e.target === this) closeTransferModal();
        });
    }

    var transferForm = document.getElementById('transferStudentForm');
    if (transferForm) {
        transferForm.addEventListener('submit', function (e) {
            var select = document.getElementById('tr-newSupervisorId');
            if (!select.value) {
                e.preventDefault();
                alert('Please select the new company to transfer the student to.');
                select.focus();
                return false;
            }

            var actionEl = document.querySelector('input[name="transfer_action"]:checked');
            var action = actionEl ? actionEl.value : 'keep';
            var msg = action === 'reset'
                ? 'WARNING: You selected "Back to Zero". All previously rendered hours of this student will be cleared and reset to 0.00 hrs at the new company. Do you want to proceed?'
                : 'Are you sure you want to transfer this student to the selected company? Their rendered hours will be retained.';

            if (!confirm(msg)) {
                e.preventDefault();
                return false;
            }

            document.getElementById('tr-submitBtn').style.display = 'none';
            document.getElementById('tr-loading').style.display   = 'flex';
        });
    }
});
</script>
@endsection
