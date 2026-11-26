@extends('layouts.app')

@section('title', 'Coordinators Management - OJT System')
@section('page-title', 'Coordinators')

@section('content')
<div class="container-fluid">
    {{-- Success Message --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <strong><i class="bi bi-check-circle"></i> Success!</strong> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(isset($errors) && $errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong><i class="bi bi-exclamation-triangle"></i> Please fix the following:</strong>
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mb-0"><i class="bi bi-people-fill"></i> Coordinators</h5>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ request()->fullUrlWithQuery(['export' => 'excel']) }}" class="btn btn-success btn-sm fw-semibold" style="background:linear-gradient(135deg,#15803d,#16a34a); border:none;">
                    <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
                </a>
                <button type="button" class="btn btn-primary btn-sm" onclick="openAddSupervisorModal()">
                    <i class="bi bi-plus-circle"></i> Add Coordinator
                </button>
            </div>
        </div>
        <div class="card-body">
            @if($supervisors && $supervisors->count())
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Coordinator Name</th>
                                <th>Company</th>
                                <th>Email</th>
                                <th>Assigned Students</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($supervisors as $supervisor)
                                @php
                                    $fname = trim((string) ($supervisor->fname ?? ''));
                                    $lname = trim((string) ($supervisor->lname ?? ''));
                                    $supervisorDisplayName = trim($fname . ' ' . $lname);

                                    $badTokens = [
                                        'tech', 'technology', 'company', 'inc', 'corp', 'ltd', 'services',
                                        'electronics', 'insurance', 'office', 'department', 'agency',
                                        'printing', 'system', 'supervisor', 'supervisors', 'ojt'
                                    ];
                                    $nameLower = strtolower($supervisorDisplayName);
                                    $isCompanyLike = false;
                                    foreach ($badTokens as $token) {
                                        if ($nameLower !== '' && str_contains($nameLower, $token)) {
                                            $isCompanyLike = true;
                                            break;
                                        }
                                    }
                                    $isGenericLastName = in_array(strtolower($lname), ['supervisor', 'supervisors', 'coordinator', 'coordinators'], true);

                                    if ($supervisorDisplayName === '' || $isCompanyLike || $isGenericLastName) {
                                        $emailLocal = explode('@', (string) ($supervisor->email ?? ''))[0] ?? '';
                                        $nameParts = preg_split('/[._-]+/', $emailLocal) ?: [];
                                        $nameParts = array_values(array_filter($nameParts, fn($part) => $part !== ''));

                                        if (count($nameParts) >= 2) {
                                            $first = ucfirst(strtolower(preg_replace('/[^a-zA-Z]/', '', $nameParts[0])));
                                            $last = ucfirst(strtolower(preg_replace('/[^a-zA-Z]/', '', $nameParts[1])));
                                            $supervisorDisplayName = trim($first . ' ' . $last);
                                        } elseif (count($nameParts) === 1) {
                                            $first = ucfirst(strtolower(preg_replace('/[^a-zA-Z]/', '', $nameParts[0])));
                                            $supervisorDisplayName = $first !== '' ? ($first . ' Coordinator') : '';
                                        }
                                    }

                                    if ($supervisorDisplayName === '') {
                                        $supervisorDisplayName = 'Coordinator #' . $supervisor->id;
                                    }

                                    $assignedPlacements = $supervisor->active_assigned_placements;
                                @endphp
                                <tr>
                                    <td>
                                        <strong>{{ $supervisorDisplayName }}</strong>
                                    </td>
                                    <td>{{ $supervisor->company_name ?? '—' }}</td>
                                    <td>{{ $supervisor->email }}</td>
                                    <td>
                                        <span class="badge bg-primary" style="cursor:pointer;" onclick="openViewCoordinatorModal({{ $supervisor->id }})" title="Click to view assigned students">
                                            {{ $assignedPlacements->count() }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="openViewCoordinatorModal({{ $supervisor->id }})" title="View Coordinator Info & Assigned Students">
                                            <i class="bi bi-eye"></i> View
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                @if(method_exists($supervisors, 'links'))
                <nav>
                    {{ $supervisors->links('pagination::bootstrap-5') }}
                </nav>
                @endif
            @else
                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i> No coordinators found. Please create a coordinator account first.
                </div>
            @endif
        </div>
    </div>
</div>

{{-- School Coordinator Table --}}
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5><i class="bi bi-person-badge-fill"></i> School Coordinator</h5>
    </div>
    <div class="card-body">
        @if($schoolCoordinators && $schoolCoordinators->count())
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($schoolCoordinators as $sc)
                            <tr>
                                <td><strong>{{ $sc->full_name }}</strong></td>
                                <td>{{ $sc->email }}</td>
                                <td>
                                    <span class="badge bg-success">Active</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> No active school coordinator found.
            </div>
        @endif
    </div>
</div>

</div>
@endsection

@section('modals')
{{-- View Company Coordinator Info & Assigned Students Modals --}}
@if($supervisors && $supervisors->count())
    @foreach($supervisors as $supervisor)
        @php
            $fname = trim((string) ($supervisor->fname ?? ''));
            $lname = trim((string) ($supervisor->lname ?? ''));
            $supervisorDisplayName = trim($fname . ' ' . $lname) ?: ('Coordinator #' . $supervisor->id);
            $assignedPlacements = $supervisor->active_assigned_placements;
            $dtrSchedText = $supervisor->hasDtrScheduleSet()
                ? (\Carbon\Carbon::createFromFormat('H:i', substr($supervisor->dtr_start_time, 0, 5))->format('g:i A') . ' – ' . \Carbon\Carbon::createFromFormat('H:i', substr($supervisor->dtr_end_time, 0, 5))->format('g:i A') . ' (Max ' . ($supervisor->max_hours_per_day ?? 8) . ' hrs/day)')
                : 'Not configured yet';
            $geofenceText = $supervisor->hasOfficeLocationSet()
                ? ('Configured (Radius: ' . ($supervisor->office_radius_meters ?? 150) . 'm)')
                : 'Not configured yet';
        @endphp
        <div class="modal fade" id="viewCoordinatorModal-{{ $supervisor->id }}" tabindex="-1" aria-hidden="true" style="z-index: 10500;">
            <div class="modal-dialog modal-lg modal-dialog-scrollable" style="z-index: 10501;">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header" style="background: linear-gradient(135deg, #4c1d95, #6d28d9); color: #fff;">
                        <div>
                            <h5 class="modal-title fw-bold mb-0">
                                <i class="bi bi-person-vcard me-2"></i> {{ $supervisorDisplayName }}
                            </h5>
                            <small style="opacity: 0.85;">Company Coordinator &bull; {{ $supervisor->company_name ?? 'No Company Specified' }}</small>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        {{-- Coordinator & Company Details --}}
                        <h6 class="fw-bold text-uppercase mb-3" style="font-size: 0.78rem; color: #64748b; letter-spacing: 0.05em;">
                            <i class="bi bi-building me-1"></i> Coordinator &amp; Company Information
                        </h6>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:12px 14px;">
                                    <div style="font-size:0.72rem; color:#64748b; font-weight:600; text-transform:uppercase;">Coordinator Name</div>
                                    <div style="font-size:0.95rem; font-weight:700; color:#0f172a; margin-top:2px;">{{ $supervisorDisplayName }}</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:12px 14px;">
                                    <div style="font-size:0.72rem; color:#64748b; font-weight:600; text-transform:uppercase;">Coordinator Email</div>
                                    <div style="font-size:0.95rem; font-weight:600; color:#0f172a; margin-top:2px;">{{ $supervisor->email }}</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:12px 14px;">
                                    <div style="font-size:0.72rem; color:#64748b; font-weight:600; text-transform:uppercase;">Company Name</div>
                                    <div style="font-size:0.95rem; font-weight:700; color:#4c1d95; margin-top:2px;">{{ $supervisor->company_name ?: 'Not set' }}</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                @php
                                    $displayCompanyHead = $supervisor->company_head ?: (strtolower(trim((string) $supervisor->company_name)) === 'office' ? 'Rizal De Leon' : '');
                                @endphp
                                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:12px 14px;">
                                    <div style="font-size:0.72rem; color:#64748b; font-weight:600; text-transform:uppercase;">Head of the Company</div>
                                    <div style="font-size:0.95rem; font-weight:700; color:#0f172a; margin-top:2px;">
                                        {{ $displayCompanyHead !== '' ? $displayCompanyHead : 'Not specified' }}
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:12px 14px;">
                                    <div style="font-size:0.72rem; color:#64748b; font-weight:600; text-transform:uppercase;">Company Address</div>
                                    <div style="font-size:0.9rem; font-weight:600; color:#0f172a; margin-top:2px;">{{ $supervisor->company_address ?: 'Not specified' }}</div>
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

                        {{-- Assigned Students List --}}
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
                                                    <a href="{{ auth()->user()->role === 'admin' ? route('admin.trainees.show', $st->id) : route('coordinator.students.show', $st->id) }}" class="btn btn-sm btn-outline-primary">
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

{{-- Add Coordinator Modal --}}
<div class="modal fade" id="addSupervisorModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-person-plus"></i> Add Coordinator</h5>
            </div>
            <form method="POST" action="{{ route('admin.users.store') }}">
                @csrf
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Role <span class="text-danger">*</span></label>
                            <select name="role" id="modalRoleSelect" class="form-select" onchange="toggleModalCompanyField()" required>
                                <option value="school_coordinator">School Coordinator (College / Academic)</option>
                                <option value="supervisor" selected>Company Coordinator (Industry / Supervisor)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">First Name <span class="text-danger">*</span></label>
                            <input type="text" name="fname" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Middle Name <span class="text-muted">(Optional)</span></label>
                            <input type="text" name="mname" class="form-control" placeholder="Middle Name">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Last Name <span class="text-danger">*</span></label>
                            <input type="text" name="lname" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" placeholder="example@gmail.com" required>
                            <small class="text-muted">Use a company or corporate email (Gmail allowed).</small>
                        </div>
                        <div class="col-12" id="companyFieldGroup">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="supervisorCompanyName">Company Name <span class="text-danger" id="companyReqStar">*</span></label>
                                    <input
                                        type="text"
                                        name="company_name"
                                        id="supervisorCompanyName"
                                        class="form-control"
                                        list="supervisorCompanyNameList"
                                        placeholder="Type company name"
                                        required
                                    >
                                    <datalist id="supervisorCompanyNameList"></datalist>
                                    <small class="text-muted" id="companyFieldHelp">Choose an existing company from suggestions or type a new company name.</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="supervisorCompanyHead">Head of the Company <span class="text-danger" id="companyHeadReqStar">*</span></label>
                                    <input
                                        type="text"
                                        name="company_head"
                                        id="supervisorCompanyHead"
                                        class="form-control"
                                        placeholder="e.g. Juan Dela Cruz (Company Head / Manager)"
                                        required
                                    >
                                    <small class="text-muted">Full name of the head of the company (person).</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="supervisorCompanyEmail">Company Email <span class="text-muted">(Optional)</span></label>
                                    <input
                                        type="email"
                                        name="company_email"
                                        id="supervisorCompanyEmail"
                                        class="form-control"
                                        placeholder="contact@company.com"
                                    >
                                    <small class="text-muted">Official contact email of the company (for records).</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="supervisorCompanyAddress">Company Address <span class="text-muted">(Optional)</span></label>
                                    <input
                                        type="text"
                                        name="company_address"
                                        id="supervisorCompanyAddress"
                                        class="form-control"
                                        placeholder="e.g. 123 Main St, Brgy. Poblacion, City"
                                    >
                                    <small class="text-muted">This will appear as the Address in the student's Evaluation Form.</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Auto-Generated Temporary Password</label>
                            <div class="input-group">
                                <input type="text" name="password" id="autoGenCoordPassword" class="form-control bg-light fw-bold" style="font-family: monospace; letter-spacing: 1px; color: #4c1d95;" readonly required>
                                <input type="hidden" name="password_confirmation" id="autoGenCoordPasswordConfirm">
                                <button type="button" class="btn btn-outline-secondary" onclick="generateCoordinatorPassword()" title="Generate another password">
                                    <i class="bi bi-arrow-clockwise"></i> Regenerate
                                </button>
                            </div>
                            <small class="text-muted">Automatically generated password. This will also be sent to the coordinator's email and they will be prompted to change it on first login.</small>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle"></i> Create Coordinator
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
function openViewCoordinatorModal(id) {
    const el = document.getElementById('viewCoordinatorModal-' + id);
    if (el) {
        if (el.parentElement !== document.body) {
            document.body.appendChild(el);
        }
        bootstrap.Modal.getOrCreateInstance(el).show();
    }
}

function openViewSchoolCoordinatorModal(id) {
    const el = document.getElementById('viewSchoolCoordinatorModal-' + id);
    if (el) {
        if (el.parentElement !== document.body) {
            document.body.appendChild(el);
        }
        bootstrap.Modal.getOrCreateInstance(el).show();
    }
}

function generateCoordinatorPassword() {
    const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
    let randomPart = '';
    for (let i = 0; i < 4; i++) {
        randomPart += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    const digits = Math.floor(1000 + Math.random() * 9000);
    const pwd = 'Ojt' + randomPart + digits + '!';
    const pwdInput = document.getElementById('autoGenCoordPassword');
    const pwdConfirm = document.getElementById('autoGenCoordPasswordConfirm');
    if (pwdInput) pwdInput.value = pwd;
    if (pwdConfirm) pwdConfirm.value = pwd;
}

function openAddSupervisorModal() {
    loadSupervisorCompanies();
    generateCoordinatorPassword();
    toggleModalCompanyField();
    new bootstrap.Modal(document.getElementById('addSupervisorModal')).show();
}

function toggleModalCompanyField() {
    const roleSelect = document.getElementById('modalRoleSelect');
    const companyInput = document.getElementById('supervisorCompanyName');
    const companyHeadInput = document.getElementById('supervisorCompanyHead');
    const companyContainer = document.getElementById('companyFieldGroup');
    if (roleSelect && companyInput) {
        if (roleSelect.value === 'school_coordinator') {
            companyInput.required = false;
            companyInput.value = 'PHILCST CCS';
            if (companyHeadInput) companyHeadInput.required = false;
            if (companyContainer) companyContainer.style.display = 'none';
        } else {
            companyInput.required = true;
            if (companyInput.value === 'PHILCST CCS') companyInput.value = '';
            if (companyHeadInput) companyHeadInput.required = true;
            if (companyContainer) companyContainer.style.display = 'block';
        }
    }
}

function loadSupervisorCompanies() {
    const companyNameInput = document.getElementById('supervisorCompanyName');
    const nameList = document.getElementById('supervisorCompanyNameList');

    if (!companyNameInput || !nameList) {
        return;
    }

    nameList.innerHTML = '';

    fetch('{{ route('admin.users.available-companies') }}')
        .then(response => response.json())
        .then(companies => {
            if (!Array.isArray(companies) || companies.length === 0) {
                return;
            }

            companies.forEach(company => {
                if (!company.company_name) {
                    return;
                }

                const nameOption = document.createElement('option');
                nameOption.value = company.company_name;
                nameList.appendChild(nameOption);
            });
        })
        .catch(() => {
            // Keep manual input available if loading suggestions fails.
        });
}

</script>
@endpush
