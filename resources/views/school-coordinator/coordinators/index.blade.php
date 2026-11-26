@extends('layouts.app')

@section('title', 'Company Coordinators - School Coordinator')
@section('page-title', 'Company Coordinators')

@section('content')
<div class="container-fluid">
    {{-- Alerts --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <strong><i class="bi bi-check-circle me-1"></i> Success!</strong> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if(isset($errors) && $errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong><i class="bi bi-exclamation-triangle me-1"></i> Please fix the following errors:</strong>
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h3 class="fw-bold mb-1 text-dark">Company Coordinators Directory</h3>
            <p class="text-muted mb-0">View company coordinators and assign student trainees to companies</p>
        </div>
    </div>

    {{-- Coordinators Table Card --}}
    <div class="card shadow-sm border-0 mb-4" style="border-radius:12px;">
        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mb-0 fw-bold text-dark">
                <i class="bi bi-people me-2 text-primary"></i> Company Coordinators ({{ $coordinators->count() }})
            </h5>
            <span class="badge bg-light text-secondary border px-3 py-2">
                Active Records
            </span>
        </div>
        <div class="card-body p-4">
            @if($coordinators && $coordinators->count())
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Name</th>
                                <th>Email Address</th>
                                <th>Company</th>
                                <th>Assigned Students</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($coordinators as $coord)
                                @php
                                    $initials = strtoupper(substr($coord->fname, 0, 1) . substr($coord->lname, 0, 1));
                                    $displayName = $coord->full_name;
                                @endphp
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div style="width:36px; height:36px; border-radius:50%; background:var(--blue-100, #dbeafe); color:var(--blue-700, #1d4ed8); display:flex; align-items:center; justify-content:center; font-weight:700; font-size:0.8rem; flex-shrink:0;">
                                                {{ $initials }}
                                            </div>
                                            <div>
                                                <div class="fw-bold text-dark">{{ $displayName }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="text-dark">{{ $coord->email }}</span>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border px-3 py-1">
                                            <i class="bi bi-building me-1 text-secondary"></i> {{ $coord->company_name ?? 'N/A' }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-primary px-2 py-1" style="font-size:0.85rem; cursor:pointer;" onclick="openViewCoordinatorModal({{ $coord->id }})" title="Click to view assigned students">
                                            <i class="bi bi-people-fill me-1"></i> {{ $coord->active_assigned_placements->count() }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                            <i class="bi bi-circle-fill me-1" style="font-size:6px;"></i> Active
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="openViewCoordinatorModal({{ $coord->id }})" title="View Coordinator Info & Assigned Students">
                                                <i class="bi bi-eye"></i> View
                                            </button>
                                            <button type="button" class="btn btn-sm btn-primary" onclick='openAssignStudentsModal({{ $coord->id }}, @json($displayName))'>
                                                <i class="bi bi-person-plus me-1"></i> Assign Students
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-people fs-1 d-block mb-3 text-secondary"></i>
                    <h5>No active company coordinators found</h5>
                    <p class="small">Company coordinators are registered and managed by system administrators.</p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@section('modals')
{{-- View Company Coordinator Info & Assigned Students Modals --}}
@if($coordinators && $coordinators->count())
    @foreach($coordinators as $coord)
        @php
            $displayName = $coord->full_name ?: ('Coordinator #' . $coord->id);
            $assignedPlacements = $coord->active_assigned_placements;
            $dtrSchedText = $coord->hasDtrScheduleSet()
                ? (\Carbon\Carbon::createFromFormat('H:i', substr($coord->dtr_start_time, 0, 5))->format('g:i A') . ' – ' . \Carbon\Carbon::createFromFormat('H:i', substr($coord->dtr_end_time, 0, 5))->format('g:i A') . ' (Max ' . ($coord->max_hours_per_day ?? 8) . ' hrs/day)')
                : 'Not configured yet';
            $geofenceText = $coord->hasOfficeLocationSet()
                ? ('Configured (Radius: ' . ($coord->office_radius_meters ?? 150) . 'm)')
                : 'Not configured yet';
        @endphp
        <div class="modal fade" id="viewCoordinatorModal-{{ $coord->id }}" tabindex="-1" aria-hidden="true" style="z-index: 10500;">
            <div class="modal-dialog modal-lg modal-dialog-scrollable" style="z-index: 10501;">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header" style="background: linear-gradient(135deg, #4c1d95, #6d28d9); color: #fff;">
                        <div>
                            <h5 class="modal-title fw-bold mb-0">
                                <i class="bi bi-person-vcard me-2"></i> {{ $displayName }}
                            </h5>
                            <small style="opacity: 0.85;">Company Coordinator &bull; {{ $coord->company_name ?? 'No Company Specified' }}</small>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <h6 class="fw-bold text-uppercase mb-3" style="font-size: 0.78rem; color: #64748b; letter-spacing: 0.05em;">
                            <i class="bi bi-building me-1"></i> Coordinator &amp; Company Information
                        </h6>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:12px 14px;">
                                    <div style="font-size:0.72rem; color:#64748b; font-weight:600; text-transform:uppercase;">Coordinator Name</div>
                                    <div style="font-size:0.95rem; font-weight:700; color:#0f172a; margin-top:2px;">{{ $displayName }}</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:12px 14px;">
                                    <div style="font-size:0.72rem; color:#64748b; font-weight:600; text-transform:uppercase;">Coordinator Email</div>
                                    <div style="font-size:0.95rem; font-weight:600; color:#0f172a; margin-top:2px;">{{ $coord->email }}</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:12px 14px;">
                                    <div style="font-size:0.72rem; color:#64748b; font-weight:600; text-transform:uppercase;">Company Name</div>
                                    <div style="font-size:0.95rem; font-weight:700; color:#4c1d95; margin-top:2px;">{{ $coord->company_name ?: 'Not set' }}</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:12px 14px;">
                                    <div style="font-size:0.72rem; color:#64748b; font-weight:600; text-transform:uppercase;">Head of the Company</div>
                                    <div style="font-size:0.95rem; font-weight:700; color:#0f172a; margin-top:2px;">{{ $coord->company_head ?: 'Not specified' }}</div>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:12px 14px;">
                                    <div style="font-size:0.72rem; color:#64748b; font-weight:600; text-transform:uppercase;">Company Address</div>
                                    <div style="font-size:0.9rem; font-weight:600; color:#0f172a; margin-top:2px;">{{ $coord->company_address ?: 'Not specified' }}</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:12px 14px;">
                                    <div style="font-size:0.72rem; color:#64748b; font-weight:600; text-transform:uppercase;">Daily OJT DTR Schedule</div>
                                    <div style="font-size:0.88rem; font-weight:600; color:#0f172a; margin-top:2px;">{{ $dtrSchedText }}</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:12px 14px;">
                                    <div style="font-size:0.72rem; color:#64748b; font-weight:600; text-transform:uppercase;">Office Geofence Verification</div>
                                    <div style="font-size:0.88rem; font-weight:600; color:#0f172a; margin-top:2px;">{{ $geofenceText }}</div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="fw-bold text-uppercase mb-0" style="font-size: 0.78rem; color: #64748b; letter-spacing: 0.05em;">
                                <i class="bi bi-people-fill me-1"></i> Assigned Students ({{ $assignedPlacements->count() }})
                            </h6>
                        </div>

                        @if($assignedPlacements->isNotEmpty())
                            <div class="table-responsive" style="border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden;">
                                <table class="table table-hover align-middle mb-0" style="font-size: 0.88rem;">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Student Number</th>
                                            <th>Student Name</th>
                                            <th>Course</th>
                                            <th>Hours Progress</th>
                                            <th>Start Date</th>
                                            <th class="text-end">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($assignedPlacements as $placement)
                                            @php
                                                $st = $placement->student;
                                                $sn = $st->student_number ?? $st->ojtInfo?->student_number ?? 'N/A';
                                                $course = $st->course ?? $st->ojtInfo?->course ?? 'BSIT';
                                                $defaultHrs = in_array(strtoupper($course), ['BSCS', 'CS']) ? 240 : 720;
                                                $reqHrs = (float) ($placement->total_required_hours ?: ($st->ojtInfo?->required_hours ?: $defaultHrs));
                                                $rendHrs = (float) ($st->verified_hours ?? ($st->ojtInfo?->rendered_hours ?? 0));
                                                $pct = $reqHrs > 0 ? min(100, round(($rendHrs / $reqHrs) * 100, 1)) : 0;
                                            @endphp
                                            <tr>
                                                <td>
                                                    <code style="background:#ede9fe; color:#5b21b6; padding:3px 8px; border-radius:6px; font-size:0.8rem; font-weight:600;">{{ $sn }}</code>
                                                </td>
                                                <td>
                                                    <div class="fw-bold text-dark">{{ $st->full_name }}</div>
                                                    <small class="text-muted">{{ $st->email }}</small>
                                                </td>
                                                <td>
                                                    <span class="badge bg-light text-dark border">{{ $course }}</span>
                                                </td>
                                                <td style="min-width: 140px;">
                                                    <div class="d-flex justify-content-between" style="font-size: 0.78rem;">
                                                        <span class="fw-semibold">{{ number_format($rendHrs, 1) }} / {{ number_format($reqHrs, 0) }} hrs</span>
                                                        <span class="text-muted">{{ $pct }}%</span>
                                                    </div>
                                                    <div class="progress mt-1" style="height: 6px; background:#e2e8f0;">
                                                        <div class="progress-bar" style="width: {{ $pct }}%; background:#6d28d9;"></div>
                                                    </div>
                                                </td>
                                                <td>
                                                    {{ $placement->start_date ? $placement->start_date->format('M d, Y') : '—' }}
                                                </td>
                                                <td class="text-end">
                                                    <a href="{{ route('school-coordinator.students.show', $st->id) }}" class="btn btn-sm btn-outline-primary">
                                                        <i class="bi bi-eye"></i> View
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="alert alert-light border text-center py-4 mb-0">
                                <i class="bi bi-people text-muted d-block mb-1" style="font-size: 1.5rem;"></i>
                                <span class="text-muted">No active students are currently assigned to this coordinator.</span>
                            </div>
                        @endif
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
@endif

{{-- Assign Students Modal --}}
<div class="modal fade" id="assignStudentsModal" tabindex="-1" aria-labelledby="assignStudentsModalLabel" aria-hidden="true" style="z-index: 10500;">
    <div class="modal-dialog modal-lg" style="z-index: 10501; pointer-events: auto;">
        <div class="modal-content border-0 shadow" style="pointer-events: auto;">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold" id="assignStudentsModalLabel">
                    <i class="bi bi-person-plus me-2"></i> Assign Students to <span id="supervisorName" class="text-warning"></span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="assignStudentsForm" method="POST" action="{{ route('school-coordinator.company-coordinators.bulk-assign') }}">
                @csrf
                <input type="hidden" name="supervisor_id" id="supervisorId">
                
                <div class="modal-body p-4">
                    {{-- Student Selection --}}
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                            <label class="form-label fw-bold mb-0">
                                <input type="checkbox" id="selectAllCheckbox" class="form-check-input me-1" onchange="toggleAllStudents()">
                                Select All Available Students
                            </label>
                            <div style="max-width: 250px;">
                                <input type="text" id="studentSearchFilter" class="form-control form-control-sm" placeholder="Search student..." oninput="filterStudentsList()">
                            </div>
                        </div>

                        <div id="studentsList" style="max-height: 280px; overflow-y: auto; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; background: #fafafa;">
                            <div class="text-center text-muted py-4">
                                <div class="spinner-border spinner-border-sm text-primary me-1" role="status"></div>
                                Loading available students...
                            </div>
                        </div>
                        <small class="text-muted mt-1 d-block">Only students who are currently unplaced or do not have an active placement appear here.</small>
                    </div>

                    {{-- Date & Hours Configuration --}}
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="startDate">Start Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="startDate" name="start_date" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="endDate">End Date (Optional)</label>
                            <input type="date" class="form-control" id="endDate" name="end_date">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold" for="totalHours">Total Required Hours <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="totalHours" name="total_required_hours" value="720" min="100" required>
                            <small class="text-muted">Standard requirement is typically 720 hours (or department requirement).</small>
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-semibold" id="confirmAssignBtn">
                        <i class="bi bi-check-circle me-1"></i> Assign Selected Students
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let assignModalInstance = null;
let allAvailableStudents = [];

document.addEventListener('DOMContentLoaded', function() {
    const modalEl = document.getElementById('assignStudentsModal');
    if (modalEl) {
        if (modalEl.parentElement !== document.body) {
            document.body.appendChild(modalEl);
        }
        modalEl.addEventListener('show.bs.modal', function () {
            modalEl.style.zIndex = '10500';
            setTimeout(() => {
                document.querySelectorAll('.modal-backdrop').forEach(b => {
                    b.style.zIndex = '9990';
                });
            }, 10);
        });
        assignModalInstance = new bootstrap.Modal(modalEl);
    }
});

function openViewCoordinatorModal(id) {
    const el = document.getElementById('viewCoordinatorModal-' + id);
    if (el) {
        if (el.parentElement !== document.body) {
            document.body.appendChild(el);
        }
        bootstrap.Modal.getOrCreateInstance(el).show();
    }
}

function openAssignStudentsModal(supervisorId, supervisorName) {
    document.getElementById('supervisorId').value = supervisorId;
    document.getElementById('supervisorName').textContent = supervisorName;
    
    // Clear list & search
    document.getElementById('studentsList').innerHTML = `
        <div class="text-center text-muted py-4">
            <div class="spinner-border spinner-border-sm text-primary me-1" role="status"></div>
            Loading available students...
        </div>
    `;
    document.getElementById('selectAllCheckbox').checked = false;
    document.getElementById('studentSearchFilter').value = '';
    
    // Set default start date to today
    const today = new Date().toISOString().split('T')[0];
    const startDateInput = document.getElementById('startDate');
    if (!startDateInput.value) {
        startDateInput.value = today;
    }
    
    // Fetch available students
    fetch(`{{ route('school-coordinator.company-coordinators.get-company-students') }}?supervisor_id=${supervisorId}`)
        .then(response => response.json())
        .then(data => {
            allAvailableStudents = data.students || [];
            renderStudentsList(allAvailableStudents);
        })
        .catch(error => {
            console.error('Error loading students:', error);
            document.getElementById('studentsList').innerHTML = `
                <div class="alert alert-danger mb-0 py-2">
                    <i class="bi bi-exclamation-triangle me-1"></i> Error loading available students.
                </div>
            `;
        });
    
    if (assignModalInstance) {
        assignModalInstance.show();
    }
}

function renderStudentsList(students) {
    const container = document.getElementById('studentsList');
    if (!students || students.length === 0) {
        container.innerHTML = `
            <div class="alert alert-info mb-0 py-2">
                <i class="bi bi-info-circle me-1"></i> No unplaced students available for assignment.
            </div>
        `;
        return;
    }

    let html = '';
    students.forEach(student => {
        html += `
            <div class="form-check p-2 mb-2 bg-white rounded border student-item" data-search="${(student.full_name + ' ' + (student.student_number || '') + ' ' + student.email).toLowerCase()}">
                <input class="form-check-input student-checkbox ms-1 me-2" type="checkbox" name="student_ids[]" value="${student.id}" id="student_${student.id}">
                <label class="form-check-label w-100" for="student_${student.id}" style="cursor:pointer;">
                    <div class="d-flex justify-content-between align-items-center flex-wrap">
                        <strong class="text-dark">${student.full_name}</strong>
                        ${student.student_number ? `<span class="badge bg-secondary-subtle text-secondary border">${student.student_number}</span>` : ''}
                    </div>
                    <small class="text-muted d-block">${student.email}</small>
                </label>
            </div>
        `;
    });
    container.innerHTML = html;
}

function toggleAllStudents() {
    const selectAll = document.getElementById('selectAllCheckbox').checked;
    const checkboxes = document.querySelectorAll('.student-checkbox');
    checkboxes.forEach(cb => {
        const parent = cb.closest('.student-item');
        if (!parent || parent.style.display !== 'none') {
            cb.checked = selectAll;
        }
    });
}

function filterStudentsList() {
    const query = document.getElementById('studentSearchFilter').value.toLowerCase().trim();
    const items = document.querySelectorAll('.student-item');
    items.forEach(item => {
        const text = item.getAttribute('data-search') || '';
        if (text.includes(query)) {
            item.style.display = '';
        } else {
            item.style.display = 'none';
        }
    });
}

document.getElementById('assignStudentsForm')?.addEventListener('submit', function(e) {
    const checked = document.querySelectorAll('.student-checkbox:checked');
    if (checked.length === 0) {
        e.preventDefault();
        alert('Please select at least one student to assign.');
        return false;
    }
});
</script>
@endpush
