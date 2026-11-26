@extends('layouts.app')

@section('title', 'Student Records')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}">Dashboard</a>
    <span>›</span>
    <span class="current">Student Records</span>
@endsection

@section('content')
{{-- Print-only Document Title (Under Official PHILCST Letterhead Header) --}}
<div class="print-only-header" style="display:none;">
    <div style="text-align:center; margin-bottom:10px; border-bottom:1.5px solid #4c1d95; padding-bottom:6px;">
        <div style="font-size:10.5pt; font-weight:800; color:#1e293b; text-transform:uppercase; letter-spacing:0.4px;">College of Computer Studies — Student Trainees Record Summary</div>
        <div style="font-size:7.5pt; color:#64748b; margin-top:2px;">
            Active Batch: {{ $currentTerm->full_label ?? 'Current Term' }} &bull; Printed on {{ now()->format('F j, Y h:i A') }}
        </div>
    </div>
</div>
<style>
@media print {
    .print-only-header { display: block !important; }
    .page-header-row { display: none !important; }
}
</style>

<div class="page-header-row">
    <div class="page-header">
        <h1 class="page-title">Student Records</h1>
        <p class="page-subtitle">Manage OJT trainees and view their OJT profile information</p>
    </div>
    <div class="page-header-actions" style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
        {{-- Active Batch Badge --}}
        <div style="display:flex; align-items:center; gap:8px; background:linear-gradient(135deg,#f0fdf4,#dcfce7); border:1.5px solid #86efac; border-radius:10px; padding:8px 14px; font-size:0.82rem;">
            <span style="width:8px;height:8px;background:#22c55e;border-radius:50%;display:inline-block;animation:pulseDot 1.8s infinite;"></span>
            <span style="color:#166534;font-weight:600;">Active Batch:</span>
            <span style="color:#15803d;font-weight:700;">{{ $currentTerm->full_label }}</span>
        </div>
        <button class="btn btn-primary" onclick="openModal('importWhitelistModal')" title="Import Excel file containing authorized student numbers for registration validation" style="background:linear-gradient(135deg,#6d28d9,#4c1d95);">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
            Import Excel (Validation)
        </button>
        <button class="btn btn-secondary" onclick="window.print()" title="Print student list">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
            Print
        </button>
        <button class="btn btn-secondary" onclick="downloadPDF('.table-responsive, table', 'Student_Trainees_List.pdf', 'Student Trainees Record Summary', 'landscape')" title="Save / Download as PDF">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 10v6m0 0l-3-3m3 3l3-3M3 17v3a2 2 0 002 2h14a2 2 0 002-2v-3"/></svg>
            Download PDF
        </button>
        <button class="btn btn-danger" onclick="openModal('endBatchModal')" title="End current batch and start a new term">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
            End Batch &amp; Start New Term
        </button>
    </div>
</div>
<style>
@keyframes pulseDot {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.4; }
}
</style>

{{-- Toolbar --}}
<div class="card mb-3 no-print">
    <div class="card-body" style="padding: 14px 22px;">
        <div class="table-toolbar">
            <div class="table-search">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                <input type="text" placeholder="Search by name, student number, company..." id="searchInput" oninput="filterTable()">
            </div>
            <div class="table-filters">
                <select class="form-select" id="filterCourse" onchange="filterTable()" style="padding:8px 32px 8px 14px; font-size:0.84rem; width:auto;">
                    <option value="">All Courses</option>
                    <option value="BSIT">BSIT</option>
                    <option value="BSCS">BSCS</option>
                </select>
                <select class="form-select" id="filterYear" onchange="filterTable()" style="padding:8px 32px 8px 14px; font-size:0.84rem; width:auto;">
                    <option value="">All Year Levels</option>
                    <option value="3">3rd Year</option>
                    <option value="4">4th Year</option>
                </select>
                <select class="form-select" id="filterStatus" onchange="filterTable()" style="padding:8px 32px 8px 14px; font-size:0.84rem; width:auto;">
                    <option value="">All Status</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
        </div>
    </div>
</div>

{{-- Student Table --}}
<style>
    .company-group-header {
        background: rgba(59, 130, 246, 0.05);
    }
    .company-group-toggle {
        width: 100%;
        text-align: left;
        background: transparent;
        border: none;
        padding: 16px 14px;
        font-size: 0.95rem;
        font-weight: 700;
        color: var(--primary);
        cursor: pointer;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .company-group-toggle:hover {
        background: rgba(59, 130, 246, 0.08);
    }
    .company-member-row td {
        border-top: 1px solid rgba(0,0,0,0.04);
    }
</style>
<div class="card">
    <div class="card-body" style="padding:0;">
        <div class="table-wrapper">
            <table class="data-table" id="studentTable">
                <thead>
                    <tr>
                        <th>Full Name</th>
                        <th>Course / Year</th>
                        <th>Company</th>
                        <th>OJT Email</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $companyGroups = $students->groupBy(fn($student) => $student->ojtInfo?->company_name ?: 'No Company Assigned');
                    @endphp

                    @if($students->isEmpty())
                        <tr>
                            <td colspan="6" style="text-align:center; padding:40px; color:var(--gray-400);">
                                <svg width="40" height="40" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" style="opacity:.3; margin-bottom:8px;"><path d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                                <div>No students found.</div>
                            </td>
                        </tr>
                    @else
                        @foreach($companyGroups as $companyName => $group)
                            @php $companyId = 'company-'.md5($companyName); @endphp
                            @if($group->count() > 1)
                                <tr class="company-group-header" data-company-group="{{ $companyId }}">
                                    <td colspan="6">
                                        <button type="button" class="company-group-toggle" data-company-id="{{ $companyId }}" onclick="toggleCompanyGroup('{{ $companyId }}')">
                                            <span>{{ $companyName }}</span>
                                            <span class="badge badge-info">{{ $group->count() }} students</span>
                                        </button>
                                    </td>
                                </tr>
                                @foreach($group as $student)
                                    @php
                                        $ojt      = $student->ojtInfo;
                                    @endphp
                                    <tr class="company-member-row {{ $companyId }} collapsed"
                                        data-company-id="{{ $companyId }}"
                                        data-name="{{ strtolower($student->full_name) }}"
                                        data-student-no="{{ strtolower($ojt?->student_number ?? '') }}"
                                        data-company="{{ strtolower($ojt?->company_name ?? '') }}"
                                        data-course="{{ $ojt?->course ?? '' }}"
                                        data-year="{{ $ojt?->year_level ?? '' }}"
                                        data-status="{{ $student->status }}"
                                        data-filter-match="true"
                                        style="display:none;">
                                        <td><strong>{{ $student->full_name }}</strong></td>
                                        <td>
                                            @if($ojt && $ojt->course)
                                                <div>{{ $ojt->course }}</div>
                                                <div class="text-small" style="color:var(--gray-400);">{{ $ojt->year_level ? ordinal($ojt->year_level).' Year' : '' }}</div>
                                            @else
                                                <span style="color:var(--gray-300); font-style:italic;">Not set</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div style="font-size:0.86rem; font-weight:600;">{{ $ojt->company_name ?? 'Not set' }}</div>
                                            @if($ojt?->company_email)
                                                <div class="text-small" style="color:var(--gray-400);">{{ $ojt->company_email }}</div>
                                            @endif
                                        </td>
                                        <td style="font-size:0.84rem;">{{ $student->email }}</td>
                                        <td>
                                            @if($student->status === 'active')
                                                <span class="badge badge-approved"><span class="badge-dot"></span> Active</span>
                                            @else
                                                <span class="badge badge-rejected"><span class="badge-dot"></span> Inactive</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="table-actions">
                                                <button class="table-action-btn view" title="View Record"
                                                    onclick="openViewModal(
                                                        '{{ $student->id }}',
                                                        '{{ addslashes($student->full_name) }}',
                                                        '{{ addslashes($ojt?->student_number ?? '—') }}',
                                                        '{{ addslashes($ojt?->course_full_name ?? '—') }}',
                                                        '{{ addslashes(($ojt?->year_level ?? '').' Year') }}',
                                                        '{{ addslashes($ojt?->company_name ?? '—') }}',
                                                        '{{ addslashes($ojt?->company_email ?? '—') }}',
                                                        '{{ addslashes($ojt?->company_address ?? '—') }}',
                                                        '{{ addslashes($ojt?->supervisor_name ?? '—') }}',
                                                        '{{ addslashes($ojt?->ojt_start?->format('M d, Y') ?? '—') }}',
                                                        '{{ addslashes($ojt?->ojt_end?->format('M d, Y') ?? '—') }}',
                                                        '{{ $student->email }}'
                                                    )">
                                                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            @else
                                @foreach($group as $student)
                                    @php
                                        $ojt = $student->ojtInfo;
                                    @endphp
                                    <tr data-name="{{ strtolower($student->full_name) }}"
                                        data-student-no="{{ strtolower($ojt?->student_number ?? '') }}"
                                        data-company="{{ strtolower($ojt?->company_name ?? '') }}"
                                        data-course="{{ $ojt?->course ?? '' }}"
                                        data-year="{{ $ojt?->year_level ?? '' }}"
                                        data-status="{{ $student->status }}">
                                        <td><strong>{{ $student->full_name }}</strong></td>
                                        <td>
                                            @if($ojt && $ojt->course)
                                                <div>{{ $ojt->course }}</div>
                                                <div class="text-small" style="color:var(--gray-400);">{{ $ojt->year_level ? ordinal($ojt->year_level).' Year' : '' }}</div>
                                            @else
                                                <span style="color:var(--gray-300); font-style:italic;">Not set</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($ojt && $ojt->company_name)
                                                <div style="font-size:0.86rem; font-weight:600;">{{ $ojt->company_name }}</div>
                                                @if($ojt->company_email)
                                                <div class="text-small" style="color:var(--gray-400);">{{ $ojt->company_email }}</div>
                                                @endif
                                            @else
                                                <span style="color:var(--gray-300); font-style:italic;">Not set</span>
                                            @endif
                                        </td>
                                        <td style="font-size:0.84rem;">{{ $student->email }}</td>
                                        <td>
                                            @if($student->status === 'active')
                                                <span class="badge badge-approved"><span class="badge-dot"></span> Active</span>
                                            @else
                                                <span class="badge badge-rejected"><span class="badge-dot"></span> Inactive</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="table-actions">
                                                <button class="table-action-btn view" title="View Record"
                                                    onclick="openViewModal(
                                                        '{{ $student->id }}',
                                                        '{{ addslashes($student->full_name) }}',
                                                        '{{ addslashes($ojt?->student_number ?? '—') }}',
                                                        '{{ addslashes($ojt?->course_full_name ?? '—') }}',
                                                        '{{ addslashes(($ojt?->year_level ?? '').' Year') }}',
                                                        '{{ addslashes($ojt?->company_name ?? '—') }}',
                                                        '{{ addslashes($ojt?->company_email ?? '—') }}',
                                                        '{{ addslashes($ojt?->company_address ?? '—') }}',
                                                        '{{ addslashes($ojt?->supervisor_name ?? '—') }}',
                                                        '{{ addslashes($ojt?->ojt_start?->format('M d, Y') ?? '—') }}',
                                                        '{{ addslashes($ojt?->ojt_end?->format('M d, Y') ?? '—') }}',
                                                        '{{ $student->email }}'
                                                    )">
                                                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            @endif
                        @endforeach
                    @endif
                </tbody>
            </table>
        </div>
    </div>
    <div class="pagination">
        <span>Showing {{ $students->count() }} student(s)</span>
    </div>
</div>
@endsection

@section('modals')

{{-- ================================================== --}}
{{-- View Student Modal --}}
{{-- ================================================== --}}
<div class="modal-overlay" id="viewStudentModal">
    <div class="modal" style="max-width:680px;">
        <div class="modal-header">
            <h3 class="modal-title">Student OJT Record</h3>
            <button class="modal-close" onclick="closeModal('viewStudentModal')">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="modal-body">
            {{-- Info Grid --}}
            <div class="form-grid" style="margin-bottom:18px;">
                <div class="form-group">
                    <label class="form-label">Full Name</label>
                    <div style="padding:7px 0; font-weight:600;" id="vm-name">—</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Student Number</label>
                    <div style="padding:7px 0; font-weight:600;" id="vm-student-no">—</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Course</label>
                    <div style="padding:7px 0; font-weight:600;" id="vm-course">—</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Year Level</label>
                    <div style="padding:7px 0; font-weight:600;" id="vm-year">—</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <div style="padding:7px 0; font-weight:600;" id="vm-email">—</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Supervisor</label>
                    <div style="padding:7px 0; font-weight:600;" id="vm-supervisor">—</div>
                </div>
            </div>

            <hr style="border:none; border-top:1px solid var(--gray-200); margin:4px 0 18px;">

            <h4 style="font-size:0.88rem; font-weight:700; margin-bottom:12px; color:var(--gray-600); text-transform:uppercase; letter-spacing:.04em;">Company / OJT Details</h4>
            <div class="form-grid" style="margin-bottom:18px;">
                <div class="form-group">
                    <label class="form-label">Company Name</label>
                    <div style="padding:7px 0; font-weight:600;" id="vm-company">—</div>
                </div>
                <div class="form-group">
                    <label class="form-label">Company Email</label>
                    <div style="padding:7px 0; font-weight:600;" id="vm-company-email">—</div>
                </div>
                <div class="form-group full-width">
                    <label class="form-label">Company Address</label>
                    <div style="padding:7px 0; font-weight:600;" id="vm-company-address">—</div>
                </div>
                <div class="form-group">
                    <label class="form-label">OJT End</label>
                    <div style="padding:7px 0; font-weight:600;" id="vm-ojt-end">—</div>
                </div>
            </div>
        </div>
        <div class="modal-footer" style="justify-content: flex-end; gap: 10px;">
            <button class="btn btn-secondary" onclick="closeModal('viewStudentModal')">Close</button>
        </div>
    </div>
</div>

{{-- ================================================== --}}
{{-- Add Student Modal --}}
{{-- ================================================== --}}
<div class="modal-overlay" id="addStudentModal">
    <div class="modal" style="max-width:560px;">
        <div class="modal-header">
            <h3 class="modal-title">Add New Student Account</h3>
            <button class="modal-close" onclick="closeModal('addStudentModal')">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <form method="POST" action="{{ route('admin.students.store') }}">
            @csrf
            <div class="modal-body">
                <div class="alert" style="background:var(--info-light,#eff6ff); border-left:3px solid var(--info,#3b82f6); margin-bottom:18px; padding:12px 16px; border-radius:8px; font-size:0.83rem;">
                    A default password of <strong>philcst2024</strong> will be assigned. The student can change it after logging in. OJT details (course, year, company) are filled in by the student on their OJT Profile page.
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">First Name <span class="required">*</span></label>
                        <input type="text" name="fname" class="form-input" placeholder="First Name" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Middle Name</label>
                        <input type="text" name="mname" class="form-input" placeholder="Middle Name">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Last Name <span class="required">*</span></label>
                        <input type="text" name="lname" class="form-input" placeholder="Last Name" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Suffix</label>
                        <select name="suffix" class="form-select">
                            <option value="">None</option>
                            <option>Jr.</option><option>Sr.</option><option>II</option><option>III</option>
                        </select>
                    </div>
                    <div class="form-group full-width">
                        <label class="form-label">Email Address <span class="required">*</span></label>
                        <input type="email" name="email" class="form-input" placeholder="Enter email address" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addStudentModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Student Account</button>
            </div>
        </form>
    </div>
</div>

{{-- ================================================== --}}
{{-- Export Modal --}}
{{-- ================================================== --}}
<div class="modal-overlay" id="exportModal">
    <div class="modal" style="max-width:420px;">
        <div class="modal-header">
            <h3 class="modal-title">Export Records</h3>
            <button class="modal-close" onclick="closeModal('exportModal')">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="modal-body">
            <div class="form-group" style="margin-bottom:16px;">
                <label class="form-label">Export Format</label>
                <select class="form-select" id="studentsExportFormat">
                    <option value="pdf">PDF Report</option>
                    <option value="print">Printable Layout</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Filter</label>
                <select class="form-select">
                    <option value="all">All Students</option>
                    <option value="completed">Completed Only</option>
                    <option value="in-progress">In Progress Only</option>
                    <option value="pending">Pending Only</option>
                </select>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary" onclick="closeModal('exportModal')">Cancel</button>
            <button class="btn btn-primary" onclick="const fmt = document.getElementById('studentsExportFormat')?.value; closeModal('exportModal'); if(fmt === 'print') { window.print(); } else { downloadPDF('.table-responsive, table', 'Student_Trainees_List.pdf', 'Student Trainees Record Summary', 'landscape'); }">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 10v6m0 0l-3-3m3 3l3-3M3 17v3a2 2 0 002 2h14a2 2 0 002-2v-3"/></svg>
                Export
            </button>
        </div>
    </div>
</div>

{{-- ================================================== --}}
{{-- Import Excel (Student Numbers Whitelist) Modal --}}
{{-- ================================================== --}}
<div class="modal-overlay" id="importWhitelistModal">
    <div class="modal" style="max-width:540px;">
        <div class="modal-header">
            <h3 class="modal-title">Import Authorized Student Numbers</h3>
            <button class="modal-close" onclick="closeModal('importWhitelistModal')">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <form action="{{ route('admin.students.import-whitelist') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-body" style="padding:20px;">
                <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; padding:12px 16px; margin-bottom:16px; color:#166534; font-size:0.84rem;">
                    <strong>Whitelist Status:</strong> Currently <strong>{{ $whitelistedCount ?? 0 }}</strong> student numbers are authorized for student account registration.
                </div>

                <p style="font-size:0.85rem; color:#475569; margin-bottom:16px;">
                    Upload an Excel (<code>.xlsx</code>, <code>.xls</code>) or <code>.csv</code> file containing the student numbers of future OJT trainees. Students registering for an account must have their student number in this approved list.
                </p>

                <div class="form-group" style="margin-bottom:16px;">
                    <label class="form-label" style="font-weight:600;">Select Excel / CSV File <span class="required">*</span></label>
                    <input type="file" name="whitelist_file" accept=".xlsx,.xls,.csv" class="form-input" required style="padding:8px; border:1px solid #cbd5e1; border-radius:6px; width:100%;">
                    <small style="color:#64748b; margin-top:6px; display:block;">
                        Supported formats: <code>.xlsx</code>, <code>.xls</code>, <code>.csv</code> (Max size: 10MB)
                    </small>
                </div>

                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:12px; font-size:0.78rem; color:#64748b;">
                    <strong>Excel Format Guide:</strong> Column 1 should contain student numbers (e.g. <code>2024-00123</code>) and optional Column 2 contains student names.
                </div>
            </div>
            <div class="modal-footer" style="padding:16px 20px; background:#f8fafc; border-top:1px solid #e2e8f0; display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" class="btn btn-secondary" onclick="closeModal('importWhitelistModal')">Cancel</button>
                <button type="submit" class="btn btn-primary" style="background:linear-gradient(135deg,#6d28d9,#4c1d95);">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    Upload &amp; Authorize Students
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ================================================== --}}
{{-- End Batch & Start New Term Modal --}}
{{-- ================================================== --}}
<div class="modal-overlay" id="endBatchModal">
    <div class="modal" style="max-width:600px; display:flex; flex-direction:column; max-height:92vh;">
        <div class="modal-header" style="background:linear-gradient(135deg,#1e1b4b,#312e81); color:#fff; border-radius:12px 12px 0 0;">
            <div style="display:flex; align-items:center; gap:12px;">
                <div style="width:38px;height:38px;background:rgba(255,255,255,0.15);border-radius:8px;display:flex;align-items:center;justify-content:center;">
                    <svg width="20" height="20" fill="none" stroke="white" stroke-width="2" viewBox="0 0 24 24"><path d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </div>
                <div>
                    <h3 class="modal-title" style="color:#fff; margin:0;">End Batch &amp; Start New Term</h3>
                    <p style="margin:2px 0 0 0; font-size:0.78rem; color:rgba(255,255,255,0.7);">Archive current students and open a new OJT batch</p>
                </div>
            </div>
            <button class="modal-close" onclick="closeModal('endBatchModal')" style="color:rgba(255,255,255,0.8);">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <form method="POST" action="{{ route('admin.students.end-batch') }}" style="display:flex; flex-direction:column; flex:1; overflow:hidden;">
            @csrf
            <div class="modal-body" style="flex:1; overflow-y:auto; padding:22px;">

                {{-- Current Batch Info --}}
                <div style="background:linear-gradient(135deg,#fdf4ff,#fae8ff); border:1.5px solid #d8b4fe; border-radius:10px; padding:16px 18px; margin-bottom:20px;">
                    <div style="font-size:0.78rem; font-weight:600; color:#7c3aed; text-transform:uppercase; letter-spacing:0.5px; margin-bottom:4px;">Currently Active Batch</div>
                    <div style="font-size:1.15rem; font-weight:700; color:#4c1d95;">{{ $currentTerm->full_label }}</div>
                    <div style="font-size:0.8rem; color:#6d28d9; margin-top:4px;">Started: {{ $currentTerm->started_at?->format('F j, Y') }}</div>
                </div>

                {{-- Impact Summary --}}
                <div id="batchSummaryBox" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:16px; margin-bottom:20px;">
                    <div style="font-size:0.85rem; font-weight:600; color:#374151; margin-bottom:12px;">Impact Summary</div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                        <div style="text-align:center; background:#fff; border-radius:8px; padding:12px; border:1px solid #e5e7eb;">
                            <div style="font-size:2rem; font-weight:800; color:#7c3aed;" id="batchStudentCount">...</div>
                            <div style="font-size:0.78rem; color:#6b7280;">Active Students</div>
                        </div>
                        <div style="text-align:center; background:#fff; border-radius:8px; padding:12px; border:1px solid #e5e7eb;">
                            <div style="font-size:2rem; font-weight:800; color:#0ea5e9;" id="batchArchiveCount">...</div>
                            <div style="font-size:0.78rem; color:#6b7280;">OJT Records to Archive</div>
                        </div>
                    </div>
                </div>

                {{-- New Term Selection --}}
                <div style="background:#fff; border:1.5px solid #e5e7eb; border-radius:10px; padding:18px; margin-bottom:18px;">
                    <div style="font-size:0.85rem; font-weight:600; color:#374151; margin-bottom:14px;">Select New Academic Term</div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label" style="font-size:0.82rem;">School Year <span class="required">*</span></label>
                            <select name="new_school_year" id="newSchoolYear" class="form-select" required>
                                <option value="">Select School Year</option>
                                @foreach($availableSchoolYears as $sy)
                                    <option value="{{ $sy }}">SY {{ $sy }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label class="form-label" style="font-size:0.82rem;">Semester <span class="required">*</span></label>
                            <select name="new_semester" id="newSemester" class="form-select" required>
                                <option value="">Select Semester</option>
                                @foreach($availableSemesters as $sem)
                                    <option value="{{ $sem }}">{{ $sem }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                {{-- Archive students toggle --}}
                <div style="display:flex; align-items:flex-start; gap:12px; background:#fffbeb; border:1px solid #fde68a; border-radius:8px; padding:14px; margin-bottom:18px;">
                    <input type="checkbox" name="archive_students" id="archiveStudentsCheck" value="1" checked style="margin-top:2px; width:16px; height:16px; cursor:pointer; accent-color:#7c3aed;">
                    <label for="archiveStudentsCheck" style="font-size:0.83rem; color:#78350f; cursor:pointer; line-height:1.5;">
                        <strong>Archive completed students</strong> — only students who have completed their required hours <strong>and</strong> have an approved evaluation will be moved to OJT History. Incomplete students will remain in the current batch.
                    </label>
                </div>

                {{-- Notes --}}
                <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label" style="font-size:0.82rem;">Archival Notes (Optional)</label>
                    <textarea name="notes" class="form-input" placeholder="e.g., End of 1st Semester 2025-2026, students may re-enroll next batch..." rows="2" style="resize:vertical;"></textarea>
                </div>

                {{-- Confirm checkbox --}}
                <div style="display:flex; align-items:flex-start; gap:10px; margin-top:16px;">
                    <input type="checkbox" id="endBatchConfirmCheck" style="margin-top:2px; width:16px; height:16px; cursor:pointer; accent-color:#dc2626;">
                    <label for="endBatchConfirmCheck" style="font-size:0.82rem; color:#374151; cursor:pointer; line-height:1.5;">
                        I understand this will end the current batch and start a new one. I have selected the correct School Year and Semester.
                    </label>
                </div>
            </div>
            <div class="modal-footer" style="border-top:1px solid #e5e7eb; padding:16px 22px; background:#f9fafb; display:flex; gap:12px; justify-content:flex-end; align-items:center;">
                <button type="button" class="btn btn-secondary" onclick="closeModal('endBatchModal')">Cancel</button>
                <button type="submit" class="btn btn-danger" id="endBatchSubmitBtn" disabled style="display:flex; align-items:center; gap:8px;">
                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    End Batch &amp; Activate New Term
                </button>
                <div id="endBatchLoading" style="display:none; align-items:center; gap:8px; color:#7c3aed; font-size:0.85rem; font-weight:500;">
                    <div style="width:16px;height:16px;border:2px solid #e5e7eb;border-top:2px solid #7c3aed;border-radius:50%;animation:spin 0.7s linear infinite;"></div>
                    Processing...
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
// ── End Batch Modal Logic ─────────────────────────────
document.addEventListener('DOMContentLoaded', function() {
    const endBatchConfirmCheck = document.getElementById('endBatchConfirmCheck');
    const endBatchSubmitBtn   = document.getElementById('endBatchSubmitBtn');
    const endBatchLoading     = document.getElementById('endBatchLoading');
    const newSchoolYear       = document.getElementById('newSchoolYear');
    const newSemester         = document.getElementById('newSemester');

    function updateSubmitState() {
        endBatchSubmitBtn.disabled = !(endBatchConfirmCheck.checked && newSchoolYear.value && newSemester.value);
    }

    endBatchConfirmCheck.addEventListener('change', updateSubmitState);
    newSchoolYear.addEventListener('change', updateSubmitState);
    newSemester.addEventListener('change', updateSubmitState);

    // Hook into openModal to load summary when endBatchModal opens
    const _origOpen = window.openModal;
    window.openModal = function(modalId) {
        _origOpen && _origOpen(modalId);
        if (modalId === 'endBatchModal') {
            document.getElementById('batchStudentCount').textContent = '...';
            document.getElementById('batchArchiveCount').textContent = '...';
            fetch('{{ route("admin.students.deactivation-summary") }}')
                .then(r => r.json())
                .then(data => {
                    document.getElementById('batchStudentCount').textContent = data.total_active_students;
                    document.getElementById('batchArchiveCount').textContent = data.students_with_ojt_info;
                })
                .catch(() => {
                    document.getElementById('batchStudentCount').textContent = '?';
                    document.getElementById('batchArchiveCount').textContent = '?';
                });
        }
    };

    // Show loading on form submit
    document.querySelector('form[action*="end-batch"]').addEventListener('submit', function() {
        endBatchSubmitBtn.style.display = 'none';
        endBatchLoading.style.display = 'flex';
    });
});

// ── View Modal ──────────────────────────────────────────
function openViewModal(id, name, studentNo, course, year, company, companyEmail, address, supervisor, ojtStart, ojtEnd, email) {
    document.getElementById('vm-name').textContent         = name;
    document.getElementById('vm-student-no').textContent   = studentNo;
    document.getElementById('vm-course').textContent       = course;
    document.getElementById('vm-year').textContent         = year;
    document.getElementById('vm-email').textContent        = email;
    document.getElementById('vm-supervisor').textContent   = supervisor;
    document.getElementById('vm-company').textContent      = company;
    document.getElementById('vm-company-email').textContent = companyEmail;
    document.getElementById('vm-company-address').textContent = address;
    document.getElementById('vm-ojt-start').textContent   = ojtStart;
    document.getElementById('vm-ojt-end').textContent     = ojtEnd;

    openModal('viewStudentModal');
}

// ── Table Search & Filter ────────────────────────────────
function filterTable() {
    const search  = document.getElementById('searchInput').value.toLowerCase();
    const course  = document.getElementById('filterCourse').value;
    const year    = document.getElementById('filterYear').value;
    const status  = document.getElementById('filterStatus').value;

    document.querySelectorAll('#studentTable tbody tr[data-name]').forEach(function(row) {
        const name      = row.dataset.name || '';
        const company   = row.dataset.company || '';
        const rowCourse = row.dataset.course || '';
        const rowYear   = row.dataset.year || '';
        const rowStatus = row.dataset.status || '';

        const matchSearch  = !search || name.includes(search) || company.includes(search);
        const matchCourse  = !course || rowCourse === course;
        const matchYear    = !year || rowYear.toString() === year.toString();
        const matchStatus  = !status || rowStatus === status;
        const visible      = matchSearch && matchCourse && matchYear && matchStatus;

        row.style.display = visible ? '' : 'none';
        row.dataset.filterMatch = visible ? 'true' : 'false';
    });

    // Toggle group headers if any children are visible
    document.querySelectorAll('#studentTable tbody tr.company-group-header').forEach(function(headerRow) {
        const groupId = headerRow.querySelector('.company-group-toggle')?.dataset.companyId;
        if (!groupId) return;

        const memberRows = document.querySelectorAll(`#studentTable tbody tr.company-member-row[data-company-id='${groupId}']`);
        const anyVisible = Array.from(memberRows).some(row => row.dataset.filterMatch === 'true');
        headerRow.style.display = anyVisible ? '' : 'none';
    });
}

function toggleCompanyGroup(companyId) {
    const memberRows = document.querySelectorAll(`#studentTable tbody tr.company-member-row[data-company-id='${companyId}']`);
    if (!memberRows.length) return;

    const isCollapsed = Array.from(memberRows).every(row => row.style.display === 'none');
    memberRows.forEach(function(row) {
        if (row.dataset.filterMatch !== 'true') {
            row.style.display = 'none';
            return;
        }
        row.style.display = isCollapsed ? '' : 'none';
    });
}
</script>
@endpush
