@extends('layouts.app')

@section('title', 'User Management')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}">Dashboard</a>
    <span>›</span>
    <span class="current">User Management</span>
@endsection

@section('content')
{{-- Print-only Document Title (Under Official PHILCST Letterhead Header) --}}
<div class="print-only-header" style="display:none;">
    <div style="text-align:center; margin-bottom:10px; border-bottom:1.5px solid #4c1d95; padding-bottom:6px;">
        <div style="font-size:10.5pt; font-weight:800; color:#1e293b; text-transform:uppercase; letter-spacing:0.4px;">College of Computer Studies — User Accounts Directory</div>
        <div style="font-size:7.5pt; color:#64748b; margin-top:2px;">
            Printed on {{ now()->format('F j, Y h:i A') }}
        </div>
    </div>
</div>

<div class="page-header-row no-print">
    <div class="page-header">
        <h1 class="page-title">User Management</h1>
        <p class="page-subtitle">Manage student and coordinator accounts</p>
    </div>
    <div class="page-header-actions" style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
        <button type="button" class="btn btn-secondary" onclick="openModal('importWhitelistModal')" title="Import Excel file containing authorized student numbers for registration validation">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
            Import Excel (Validation)
        </button>
        <button class="btn btn-secondary" onclick="window.print()" title="Print user list">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
            Print
        </button>
        <button class="btn btn-secondary" onclick="downloadPDF('.table-responsive, table', 'System_Users_List.pdf', 'System Users Account Directory', 'landscape')" title="Save / Download as PDF">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 10v6m0 0l-3-3m3 3l3-3M3 17v3a2 2 0 002 2h14a2 2 0 002-2v-3"/></svg>
            Download PDF
        </button>
        <button type="button" class="btn btn-primary" onclick="openModal('addUserModal')">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
            Add User
        </button>
    </div>
</div>

{{-- Tabs --}}
<div class="tabs">
    <button type="button" class="tab-btn active" data-tab="tab-students" onclick="switchUsersTab('tab-students', this)">Students</button>
    <button type="button" class="tab-btn" data-tab="tab-supervisors" onclick="switchUsersTab('tab-supervisors', this)">Company Coordinators</button>
    <button type="button" class="tab-btn" data-tab="tab-school-coordinators" onclick="switchUsersTab('tab-school-coordinators', this)">School Coordinators</button>
    <button type="button" class="tab-btn" data-tab="tab-deactivated" onclick="switchUsersTab('tab-deactivated', this)">Deactivated</button>
</div>

{{-- Toolbar --}}
<div class="card mb-3 no-print" style="border:none; box-shadow:none; background:transparent;">
    <div class="table-toolbar">
        <div class="table-search">
            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
            <input type="text" placeholder="Search by name or email..." id="searchInput" oninput="filterTable()">
        </div>
        <div class="table-filters">
            <select class="form-select" id="courseFilter" onchange="filterTable()" style="padding:8px 32px 8px 14px; font-size:0.84rem; width:auto;">
                <option value="">All Courses</option>
                <option value="BSIT">BSIT</option>
                <option value="BSCS">BSCS</option>
            </select>
        </div>
    </div>
</div>

{{-- Students Tab --}}
<div class="card tab-panel" id="tab-students">
    <div class="card-body" style="padding:0;">
        <div class="table-wrapper">
            <table class="data-table" id="studentsTable">
                <thead>
                    <tr>
                        <th class="col-name" style="width: 27%;">Name</th>
                        <th class="col-email" style="width: 34%;">Email</th>
                        <th class="col-studno" style="width: 17%;">Student No.</th>
                        <th class="col-course" style="width: 10%;">Course</th>
                        <th class="col-status" style="width: 12%;">Status</th>
                        <th class="no-print" style="width: 10%;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($students as $student)
                    @php
                        $initials = substr($student->fname, 0, 1) . substr($student->lname, 0, 1);
                    @endphp
                    <tr class="student-row" data-name="{{ strtolower($student->full_name) }}" data-email="{{ strtolower($student->email) }}" data-course="{{ $student->ojtInfo?->course ?? '' }}">
                        <td class="col-name">
                            <div class="d-flex items-center gap-2">
                                <div class="user-avatar-circle" style="width:32px; height:32px; border-radius:50%; background:var(--purple-100); color:var(--purple-700); display:flex; align-items:center; justify-content:center; font-weight:700; font-size:0.72rem; flex-shrink:0;">{{ strtoupper($initials) }}</div>
                                <div>
                                    <div style="font-weight:600;">{{ $student->full_name }}</div>
                                    <div class="text-small text-muted">{{ $student->ojtInfo?->year_level ? ordinal($student->ojtInfo->year_level) . ' Year' : 'No Year' }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="col-email cell-email">{{ $student->email }}</td>
                        <td class="col-studno">{{ $student->ojtInfo?->student_number ?? $student->student_number ?? '—' }}</td>
                        <td class="col-course">{{ $student->ojtInfo?->course ?? '—' }}</td>
                        <td class="col-status"><span class="badge badge-approved"><span class="badge-dot"></span> Active</span></td>
                        <td class="no-print">
                            <div class="table-actions">
                                <button class="table-action-btn" title="Edit" onclick="openEditUserModal({{ $student->id }}, '{{ addslashes($student->fname) }}', '{{ addslashes($student->lname) }}', '{{ $student->email }}', 'student', '{{ $student->ojtInfo?->course ?? 'BSIT' }}', '', '', '{{ addslashes($student->mname ?? '') }}')"><svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg></button>
                                <form style="display:inline;" method="POST" action="{{ route('admin.users.destroy', $student->id) }}" onsubmit="return confirm('Are you sure?');">@csrf<input type="hidden" name="_method" value="DELETE"><button type="submit" class="table-action-btn reject" title="Deactivate"><svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg></button></form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" style="text-align:center; padding: 24px; color:var(--gray-400);">No students found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Coordinators Tab --}}
<div class="card tab-panel" id="tab-supervisors" style="display:none;">
    <div class="card-body" style="padding:0;">
        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="col-sc-name">Name</th>
                        <th class="col-sc-email">Email</th>
                        <th class="col-sc-company">Head Company</th>
                        <th class="col-sc-comp-email">Company Email</th>
                        <th class="col-sc-status">Status</th>
                        <th class="no-print">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($supervisors as $supervisor)
                    @php
                        $initials = substr($supervisor->fname, 0, 1) . substr($supervisor->lname, 0, 1);
                    @endphp
                    <tr class="supervisor-row" data-name="{{ strtolower($supervisor->full_name) }}" data-email="{{ strtolower($supervisor->email) }}">
                        <td class="col-sc-name">
                            <div class="d-flex items-center gap-2">
                                <div class="user-avatar-circle" style="width:32px; height:32px; border-radius:50%; background:var(--blue-100); color:var(--blue-700); display:flex; align-items:center; justify-content:center; font-weight:700; font-size:0.72rem; flex-shrink:0;">{{ strtoupper($initials) }}</div>
                                <div>
                                    <div style="font-weight:600;">{{ $supervisor->full_name }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="col-sc-email cell-email">{{ $supervisor->email }}</td>
                        <td class="col-sc-company">
                            <span class="badge" style="background:#f1f5f9; color:#334155; border:1px solid #cbd5e1; font-weight:600;">
                                🏢 {{ $supervisor->company_name ?? 'N/A' }}
                            </span>
                        </td>
                        <td class="col-sc-comp-email cell-email">{{ $supervisor->company_email ?? '—' }}</td>
                        <td class="col-sc-status">
                            @if($supervisor->status === 'inactive')
                                <span class="badge" style="background:#fee2e2; color:#b91c1c;"><span class="badge-dot" style="background:#ef4444;"></span> Inactive</span>
                            @else
                                <span class="badge badge-approved"><span class="badge-dot"></span> Active</span>
                            @endif
                        </td>
                        <td class="no-print">
                            <div class="table-actions">
                                <button class="table-action-btn" title="Edit" onclick="openEditUserModal({{ $supervisor->id }}, '{{ addslashes($supervisor->fname) }}', '{{ addslashes($supervisor->lname) }}', '{{ $supervisor->email }}', 'coordinator', '', '{{ addslashes($supervisor->company_name ?? '') }}', '{{ addslashes($supervisor->company_email ?? '') }}', '{{ addslashes($supervisor->mname ?? '') }}')"><svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg></button>
                                @if($supervisor->status !== 'inactive')
                                    <form style="display:inline;" method="POST" action="{{ route('admin.users.destroy', $supervisor->id) }}" onsubmit="return confirm('Deactivate this supervisor account?');">@csrf<input type="hidden" name="_method" value="DELETE"><button type="submit" class="table-action-btn reject" title="Deactivate"><svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg></button></form>
                                @else
                                    <span class="table-action-btn" title="Account inactive" style="opacity:.45; cursor:not-allowed; display:inline-flex; align-items:center; justify-content:center;"><svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg></span>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" style="text-align:center; padding: 24px; color:var(--gray-400);">No supervisors found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- School Coordinators Tab --}}
<div class="card tab-panel" id="tab-school-coordinators" style="display:none;">
    <div class="card-body" style="padding:0;">
        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 40%;">Name</th>
                        <th style="width: 45%;">Email</th>
                        <th style="width: 15%;">Status</th>
                        <th class="no-print">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($schoolCoordinators as $sc)
                    @php
                        $initials = substr($sc->fname, 0, 1) . substr($sc->lname, 0, 1);
                    @endphp
                    <tr class="school-coordinator-row" data-name="{{ strtolower($sc->full_name) }}" data-email="{{ strtolower($sc->email) }}">
                        <td>
                            <div class="d-flex items-center gap-2">
                                <div class="user-avatar-circle" style="width:32px; height:32px; border-radius:50%; background:var(--green-100, #dcfce7); color:var(--green-700, #15803d); display:flex; align-items:center; justify-content:center; font-weight:700; font-size:0.72rem; flex-shrink:0;">{{ strtoupper($initials) }}</div>
                                <div>
                                    <div style="font-weight:600;">{{ $sc->full_name }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="cell-email">{{ $sc->email }}</td>
                        <td>
                            @if($sc->status === 'inactive')
                                <span class="badge" style="background:#fee2e2; color:#b91c1c;"><span class="badge-dot" style="background:#ef4444;"></span> Inactive</span>
                            @else
                                <span class="badge badge-approved"><span class="badge-dot"></span> Active</span>
                            @endif
                        </td>
                        <td class="no-print">
                            <div class="table-actions">
                                <button class="table-action-btn" title="Edit" onclick="openEditUserModal({{ $sc->id }}, '{{ addslashes($sc->fname) }}', '{{ addslashes($sc->lname) }}', '{{ $sc->email }}', 'school_coordinator', '', '', '', '{{ addslashes($sc->mname ?? '') }}')"><svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg></button>
                                @if($sc->status !== 'inactive')
                                    <form style="display:inline;" method="POST" action="{{ route('admin.users.destroy', $sc->id) }}" onsubmit="return confirm('Deactivate this school coordinator account?');">@csrf<input type="hidden" name="_method" value="DELETE"><button type="submit" class="table-action-btn reject" title="Deactivate"><svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg></button></form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="3" style="text-align:center; padding: 24px; color:var(--gray-400);">No school coordinators found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Deactivated Accounts Tab --}}
<div class="card tab-panel" id="tab-deactivated" style="display:none;">
    <div class="card-body" style="padding:0;">
        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 30%;">Name</th>
                        <th style="width: 35%;">Email</th>
                        <th style="width: 20%;">Role</th>
                        <th style="width: 15%;">Status</th>
                        <th class="no-print">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($deactivatedUsers as $user)
                    @php
                        $initials = substr($user->fname, 0, 1) . substr($user->lname, 0, 1);
                    @endphp
                    <tr class="deactivated-row" data-name="{{ strtolower($user->full_name) }}" data-email="{{ strtolower($user->email) }}">
                        <td>
                            <div class="d-flex items-center gap-2">
                                <div class="user-avatar-circle" style="width:32px; height:32px; border-radius:50%; background:#fee2e2; color:#b91c1c; display:flex; align-items:center; justify-content:center; font-weight:700; font-size:0.72rem; flex-shrink:0;">{{ strtoupper($initials) }}</div>
                                <div>
                                    <div style="font-weight:600;">{{ $user->full_name }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="cell-email">{{ $user->email }}</td>
                        <td>
                            <span class="badge" style="background:var(--gray-100); color:var(--gray-700); text-transform:capitalize;">{{ $user->role }}</span>
                        </td>
                        <td>
                            <span class="badge" style="background:#fee2e2; color:#b91c1c;"><span class="badge-dot" style="background:#ef4444;"></span> Inactive</span>
                        </td>
                        <td class="no-print">
                            <form method="POST" action="{{ route('admin.users.reactivate', $user->id) }}" style="display:inline;" onsubmit="return confirm('Reactivate account for {{ addslashes($user->full_name) }}?');">
                                @csrf
                                <button type="submit" class="table-action-btn" title="Reactivate Account" style="background:#d1fae5; color:#065f46; border:1px solid #6ee7b7;">
                                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg>
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" style="text-align:center; padding: 24px; color:var(--gray-400);">No deactivated accounts found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
@media print {
    /* 1. Page Margin: standard portrait with balanced margins */
    @page {
        size: portrait;
        margin: 8mm 6mm 10mm 6mm;
    }

    /* 2. Web structure resets */
    html, body {
        background: #ffffff !important;
        color: #000000 !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        font-size: 8pt !important;
    }

    .app-shell, .app-main, .app-content {
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
        display: block !important;
    }

    .sidebar,
    .sidebar-overlay,
    .topbar,
    .page-header-row,
    .breadcrumb,
    .no-print,
    .tabs,
    .table-toolbar,
    .table-actions,
    .modal,
    button,
    .btn {
        display: none !important;
    }

    /* 3. Hide non-active tab panels in print */
    .tab-panel[style*="display: none"],
    .tab-panel[style*="display:none"] {
        display: none !important;
    }

    /* 4. Display institutional header */
    .print-only-header {
        display: block !important;
        margin-bottom: 10px !important;
    }

    /* 5. Card & table container resets */
    .card,
    .tab-panel,
    .card-body,
    .table-wrapper {
        border: none !important;
        box-shadow: none !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
        background: transparent !important;
        overflow: visible !important;
    }

    /* Hide avatar circle in print to save column space */
    .user-avatar-circle {
        display: none !important;
    }

    /* 6. Fixed Table Layout fitting 100% exact width */
    table.data-table {
        width: 100% !important;
        max-width: 100% !important;
        table-layout: fixed !important;
        border-collapse: collapse !important;
        margin: 0 !important;
        page-break-inside: auto;
    }

    table.data-table thead {
        display: table-header-group !important;
    }

    table.data-table tr {
        page-break-inside: avoid !important;
        page-break-after: auto !important;
    }

    table.data-table th,
    table.data-table tbody td {
        border: 1px solid #94a3b8 !important;
        padding: 4px 6px !important;
        line-height: 1.25 !important;
        vertical-align: middle !important;
        box-sizing: border-box !important;
        font-size: 7.5pt !important;
    }

    table.data-table tfoot td {
        height: 135px !important;
        border: 0 none transparent !important;
        background: transparent !important;
        padding: 0 !important;
    }

    table.data-table th {
        background-color: #f1f5f9 !important;
        color: #0f172a !important;
        font-weight: 700 !important;
        text-transform: uppercase !important;
        letter-spacing: 0.3px !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    table.data-table td {
        color: #1e293b !important;
    }

    /* Column-specific widths for Students table */
    table.data-table th.col-name,
    table.data-table td.col-name {
        width: 27% !important;
        word-break: break-word !important;
    }

    table.data-table th.col-email,
    table.data-table td.col-email {
        width: 34% !important;
        word-break: break-all !important;
    }

    table.data-table th.col-studno,
    table.data-table td.col-studno {
        width: 17% !important;
        font-size: 7pt !important;
        white-space: nowrap !important;
    }

    table.data-table th.col-course,
    table.data-table td.col-course {
        width: 10% !important;
        text-align: center !important;
    }

    table.data-table th.col-status,
    table.data-table td.col-status {
        width: 12% !important;
        text-align: center !important;
    }

    /* Column-specific widths for Company Coordinators table */
    table.data-table th.col-sc-name,
    table.data-table td.col-sc-name {
        width: 25% !important;
        word-break: break-word !important;
    }

    table.data-table th.col-sc-email,
    table.data-table td.col-sc-email {
        width: 27% !important;
        word-break: break-all !important;
    }

    table.data-table th.col-sc-company,
    table.data-table td.col-sc-company {
        width: 23% !important;
        word-break: break-word !important;
    }

    table.data-table th.col-sc-comp-email,
    table.data-table td.col-sc-comp-email {
        width: 15% !important;
        word-break: break-all !important;
    }

    table.data-table th.col-sc-status,
    table.data-table td.col-sc-status {
        width: 10% !important;
        text-align: center !important;
    }

    .badge {
        font-size: 6.5pt !important;
        padding: 1.5px 5px !important;
        border: 1px solid #cbd5e1 !important;
        display: inline-block !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    .badge-dot {
        display: none !important;
    }
}
</style>

@endsection

@section('modals')
{{-- Add User Modal --}}
<div class="modal-overlay" id="addUserModal">
    <div class="modal" style="max-width:640px; display:flex; flex-direction:column; max-height:90vh;">
        <div class="modal-header">
            <h3 class="modal-title"><i class="bi bi-person-plus me-2"></i>Add New User</h3>
            <button class="modal-close" onclick="closeModal('addUserModal')">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <form id="addUserForm" method="POST" action="{{ route('admin.users.store') }}" onsubmit="return handleAddUserFormSubmit(event)" style="display:flex; flex-direction:column; flex:1; overflow:hidden;">
            @csrf
            <div class="modal-body" style="flex:1; overflow-y:auto; padding:20px; border-bottom:1px solid #e5e7eb;">
                <div id="formErrorAlert" style="display:none; background:#fee; border:1px solid #fcc; border-radius:6px; padding:12px; margin-bottom:16px; color:#c33; flex-shrink:0;">
                    <strong style="display:block; margin-bottom:6px;">Error:</strong>
                    <ul id="formErrorList" style="margin:0; padding-left:20px;"></ul>
                </div>
                <div class="row g-3">
                    {{-- Role --}}
                    <div class="col-12">
                        <label class="form-label">Role <span class="required">*</span></label>
                        <select name="role" id="userRoleSelect" class="form-select" onchange="toggleAddUserRoleFields()" required>
                            <option value="school_coordinator">School Coordinator (College / Academic)</option>
                            <option value="coordinator" selected>Company Coordinator (Industry / Supervisor)</option>
                        </select>
                    </div>
                    {{-- Name --}}
                    <div class="col-md-4">
                        <label class="form-label">First Name <span class="required">*</span></label>
                        <input type="text" name="fname" class="form-control" placeholder="First Name" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Middle Name <span class="text-muted">(Optional)</span></label>
                        <input type="text" name="mname" class="form-control" placeholder="Middle Name">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Last Name <span class="required">*</span></label>
                        <input type="text" name="lname" class="form-control" placeholder="Last Name" required>
                    </div>
                    {{-- Email --}}
                    <div class="col-12">
                        <label class="form-label">Email <span class="required">*</span></label>
                        <input type="email" name="email" class="form-control" placeholder="example@gmail.com" required>
                        <small class="text-muted">Use a company or corporate email (Gmail allowed).</small>
                    </div>
                    {{-- Company fields (hidden for school coordinator) --}}
                    <div class="col-12" id="companyFieldsGroup">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Company Name <span class="required" id="companyReqStar">*</span></label>
                                <input type="text" name="company_name" id="companyNameInput" class="form-control" list="companyNameDatalist" placeholder="Type company name" required>
                                <datalist id="companyNameDatalist"></datalist>
                                <small class="text-muted">Choose an existing company or type a new one.</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Head of the Company <span class="required" id="companyHeadReqStar">*</span></label>
                                <input type="text" name="company_head" id="companyHeadInput" class="form-control" placeholder="e.g. Juan Dela Cruz (Company Head / Manager)" required>
                                <small class="text-muted">Full name of the head of the company (person).</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Company Email <span class="text-muted">(Optional)</span></label>
                                <input type="email" name="company_email" id="companyEmailInput" class="form-control" placeholder="contact@company.com">
                                <small class="text-muted">Official contact email of the company.</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Company Address <span class="text-muted">(Optional)</span></label>
                                <input type="text" name="company_address" id="companyAddressInput" class="form-control" placeholder="e.g. 123 Main St, Brgy. Poblacion, City">
                                <small class="text-muted">This will appear as the Address in the student's Evaluation Form.</small>
                            </div>
                        </div>
                    </div>
                    {{-- Auto-Generated Password --}}
                    <div class="col-12">
                        <label class="form-label">Auto-Generated Temporary Password</label>
                        <div style="display:flex; gap:8px;">
                            <input type="text" name="password" id="passwordInput" class="form-control" style="background:#f8fafc; font-family:monospace; font-weight:700; letter-spacing:1px; color:#4c1d95;" readonly required>
                            <input type="hidden" name="password_confirmation" id="passwordConfirmInput">
                            <button type="button" class="btn btn-secondary" onclick="generateAddUserPassword()" style="white-space:nowrap;">
                                <i class="bi bi-arrow-clockwise"></i> Regenerate
                            </button>
                        </div>
                        <small class="text-muted">Automatically generated password. Sent to the coordinator's email upon account creation.</small>
                    </div>
                </div>
            </div>
            <div class="modal-footer" style="flex-shrink:0; padding:16px 20px; border-top:1px solid #e5e7eb; background:#f9fafb; display:flex; gap:12px; justify-content:flex-end;">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addUserModal')" id="cancelBtn">Cancel</button>
                <button type="submit" class="btn btn-primary" id="submitBtn">
                    <i class="bi bi-check-circle me-1"></i> Create Account
                </button>
                <div id="loadingIndicator" style="display:none; align-items:center; gap:12px; margin-left:auto; color:#3b82f6; font-weight:500;">
                    <div style="width:18px; height:18px; border:2px solid #e5e7eb; border-top:2px solid #3b82f6; border-radius:50%; animation:spin 0.6s linear infinite;"></div>
                    <span>Creating account...</span>
                </div>
            </div>
        </form>
        <style>@keyframes spin { to { transform: rotate(360deg); } }</style>
    </div>
</div>

{{-- Edit User Modal --}}
<div class="modal-overlay" id="editUserModal">
    <div class="modal" style="max-width:600px; display:flex; flex-direction:column; max-height:90vh;">
        <div class="modal-header">
            <h3 class="modal-title">Edit User</h3>
            <button class="modal-close" onclick="closeModal('editUserModal')">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <form method="POST" id="editUserForm" action="" onsubmit="return validateEditUserForm()" style="display:flex; flex-direction:column; flex:1; overflow:hidden;">
            @csrf
            <input type="hidden" name="_method" value="PUT">
            <div class="modal-body" style="flex:1; overflow-y:auto; padding:20px; border-bottom:1px solid #e5e7eb;">
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">First Name <span class="required">*</span></label>
                        <input type="text" name="fname" class="form-input" placeholder="First Name" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Middle Name <span class="text-muted">(Optional)</span></label>
                        <input type="text" name="mname" class="form-input" placeholder="Middle Name">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Last Name <span class="required">*</span></label>
                        <input type="text" name="lname" class="form-input" placeholder="Last Name" required>
                    </div>
                    <div class="form-group full-width">
                        <label class="form-label">Email Address <span class="required">*</span></label>
                        <input type="email" name="email" class="form-input" placeholder="user@philcst.edu.ph" required>
                    </div>
                    <div class="form-group" id="editCourseField" style="display:none;">
                        <label class="form-label">Course <span class="required">*</span></label>
                        <select name="course" class="form-select">
                            <option value="">Select Course</option>
                            <option value="BSIT">BSIT</option>
                            <option value="BSCS">BSCS</option>
                        </select>
                    </div>
                    <div class="form-group full-width" id="editCompanyField" style="display:none;">
                        <div style="background:#f8fafc; border:1px solid #cbd5e1; border-radius:8px; padding:14px;">
                            <label class="form-label" style="font-weight:700; color:#1e293b; margin-bottom:8px;">🏢 Company Information</label>
                            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                                <div>
                                    <label class="form-label" style="font-size:0.82rem;">Company Name <span class="required">*</span></label>
                                    <input type="text" name="company_name" id="editCompanyNameInput" class="form-input" placeholder="Company Name">
                                </div>
                                <div>
                                    <label class="form-label" style="font-size:0.82rem;">Company Email</label>
                                    <input type="email" name="company_email" id="editCompanyEmailInput" class="form-input" placeholder="Company Email">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer" style="flex-shrink:0; padding:16px 20px; border-top:1px solid #e5e7eb; background:#f9fafb; display:flex; gap:12px; justify-content:flex-end;">
                <button type="button" class="btn btn-secondary" onclick="closeModal('editUserModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

{{-- Import Excel (Student Numbers Whitelist) Modal --}}
<div class="modal-overlay" id="importWhitelistModal">
    <div class="modal" style="max-width:540px;">
        <div class="modal-header">
            <h3 class="modal-title">📊 Import Authorized Student Numbers</h3>
            <button class="modal-close" onclick="closeModal('importWhitelistModal')">
                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <form action="{{ route('admin.students.import-whitelist') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-body" style="padding:20px;">
                <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; padding:12px 16px; margin-bottom:16px; color:#166534; font-size:0.84rem;">
                    <strong>ℹ️ Whitelist Status:</strong> Currently <strong>{{ $whitelistedCount ?? 0 }}</strong> student numbers are authorized for student account registration.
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
@endsection

@push('scripts')
<script>
// Tab switching (inline + JS fallback for reliability)
function switchUsersTab(targetId, clickedBtn = null) {
    const buttons = document.querySelectorAll('.tab-btn');
    const panels = document.querySelectorAll('.tab-panel');

    buttons.forEach(btn => btn.classList.remove('active'));
    panels.forEach(panel => {
        panel.style.display = 'none';
    });

    const activeBtn = clickedBtn || document.querySelector(`.tab-btn[data-tab="${targetId}"]`);
    if (activeBtn) {
        activeBtn.classList.add('active');
    }

    const targetPanel = document.getElementById(targetId);
    if (targetPanel) {
        targetPanel.style.display = 'block';
    }

    // Toggle course filter visibility: only relevant for students tab
    const courseFilter = document.getElementById('courseFilter');
    if (courseFilter) {
        courseFilter.style.display = (targetId === 'tab-students') ? 'inline-block' : 'none';
    }

    // Apply filtering to current active tab
    filterTable();
}

document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        switchUsersTab(this.dataset.tab, this);
    });
});

function generateAddUserPassword() {
    const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
    let randomPart = '';
    for (let i = 0; i < 4; i++) {
        randomPart += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    const digits = Math.floor(1000 + Math.random() * 9000);
    const pwd = 'Ojt' + randomPart + digits + '!';
    const pwdInput = document.getElementById('passwordInput');
    const pwdConfirm = document.getElementById('passwordConfirmInput');
    if (pwdInput) pwdInput.value = pwd;
    if (pwdConfirm) pwdConfirm.value = pwd;
}

function toggleAddUserRoleFields() {
    const role = document.getElementById('userRoleSelect').value;
    const companyFieldsGroup = document.getElementById('companyFieldsGroup');
    const companyNameInput = document.getElementById('companyNameInput');
    const companyHeadInput = document.getElementById('companyHeadInput');

    if (role === 'school_coordinator') {
        if (companyFieldsGroup) companyFieldsGroup.style.display = 'none';
        if (companyNameInput) companyNameInput.required = false;
        if (companyHeadInput) companyHeadInput.required = false;
    } else {
        if (companyFieldsGroup) companyFieldsGroup.style.display = 'block';
        if (companyNameInput) companyNameInput.required = true;
        if (companyHeadInput) companyHeadInput.required = true;
    }
}

document.addEventListener('DOMContentLoaded', function() {
    generateAddUserPassword();
});

function fillCompanyFromPreset(select) {
    if (!select.value) return;
    const selectedOption = select.options[select.selectedIndex];
    if (selectedOption && selectedOption.dataset.cname) {
        document.getElementById('companyNameInput').value = selectedOption.dataset.cname;
        document.getElementById('companyEmailInput').value = selectedOption.dataset.cemail || '';
    }
}

// Initialize form on modal open
function initializeAddUserForm() {
    generateAddUserPassword();
    toggleAddUserRoleFields();
    
    // Load companies with error handling
    loadAvailableCompanies().catch(error => {
        console.error('Failed to load companies:', error);
    });
}

// Load available companies from the server
async function loadAvailableCompanies() {
    const companySelect = document.getElementById('companySelect');
    
    if (!companySelect) {
        console.error('Company select element not found');
        return;
    }
    
    try {
        const response = await fetch('{{ route("admin.users.available-companies") }}', {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const companies = await response.json();
        
        if (!Array.isArray(companies)) {
            throw new Error('Invalid response format');
        }
        
        // Clear existing options except the default one
        while (companySelect.options.length > 1) {
            companySelect.remove(1);
        }
        
        // Add new options
        if (companies.length === 0) {
            const option = document.createElement('option');
            option.value = '';
            option.textContent = 'No existing companies available';
            option.disabled = true;
            companySelect.appendChild(option);
        } else {
            companies.forEach(company => {
                if (company.company_name) {
                    const option = document.createElement('option');
                    option.value = company.company_name;
                    option.dataset.cname = company.company_name;
                    option.dataset.cemail = company.company_email || '';
                    option.textContent = company.company_email 
                        ? `${company.company_name} (${company.company_email})` 
                        : company.company_name;
                    companySelect.appendChild(option);
                }
            });
        }
    } catch (error) {
        console.error('Error loading companies:', error);
    }
}

// Filter table
function filterTable() {
    const search = (document.getElementById('searchInput')?.value || '').toLowerCase().trim();
    const course = document.getElementById('courseFilter')?.value || '';
    
    // Students table
    document.querySelectorAll('.student-row').forEach(row => {
        const name = (row.dataset.name || '').toLowerCase();
        const email = (row.dataset.email || '').toLowerCase();
        const rowCourse = row.dataset.course || '';
        
        const matchSearch = !search || name.includes(search) || email.includes(search);
        const matchCourse = !course || rowCourse === course;
        
        row.style.display = (matchSearch && matchCourse) ? '' : 'none';
    });

    // Company Coordinators / Supervisors
    document.querySelectorAll('.supervisor-row').forEach(row => {
        const name = (row.dataset.name || '').toLowerCase();
        const email = (row.dataset.email || '').toLowerCase();
        const matchSearch = !search || name.includes(search) || email.includes(search);
        row.style.display = matchSearch ? '' : 'none';
    });

    // School Coordinators
    document.querySelectorAll('.school-coordinator-row').forEach(row => {
        const name = (row.dataset.name || '').toLowerCase();
        const email = (row.dataset.email || '').toLowerCase();
        const matchSearch = !search || name.includes(search) || email.includes(search);
        row.style.display = matchSearch ? '' : 'none';
    });

    // Deactivated users
    document.querySelectorAll('.deactivated-row').forEach(row => {
        const name = (row.dataset.name || '').toLowerCase();
        const email = (row.dataset.email || '').toLowerCase();
        const matchSearch = !search || name.includes(search) || email.includes(search);
        row.style.display = matchSearch ? '' : 'none';
    });
}

// Edit user modal
function openEditUserModal(id, fname, lname, email, role, course = '', companyName = '', companyEmail = '', mname = '') {
    const form = document.getElementById('editUserForm');
    form.action = `/admin/users/${id}`;
    form.fname.value = fname;
    form.lname.value = lname;
    form.email.value = email;
    if (form.mname) form.mname.value = mname || '';
    
    const editCourseField = document.getElementById('editCourseField');
    const editCompanyField = document.getElementById('editCompanyField');
    const editCompanyNameInput = document.getElementById('editCompanyNameInput');
    const editCompanyEmailInput = document.getElementById('editCompanyEmailInput');
    
    if (role === 'student') {
        editCourseField.style.display = 'block';
        editCompanyField.style.display = 'none';
        form.course.value = course;
        form.course.required = true;
        if (editCompanyNameInput) editCompanyNameInput.required = false;
    } else if (role === 'coordinator' || role === 'supervisor') {
        editCourseField.style.display = 'none';
        editCompanyField.style.display = 'block';
        form.course.required = false;
        if (editCompanyNameInput) {
            editCompanyNameInput.required = true;
            editCompanyNameInput.value = companyName;
        }
        if (editCompanyEmailInput) {
            editCompanyEmailInput.value = companyEmail;
        }
    } else if (role === 'admin') {
        editCourseField.style.display = 'none';
        editCompanyField.style.display = 'none';
        form.course.required = false;
        if (editCompanyNameInput) editCompanyNameInput.required = false;
    }
    
    openModal('editUserModal');
}

function handleAddUserFormSubmit(event) {
    event.preventDefault();
    
    const form = document.getElementById('addUserForm');
    const formData = new FormData(form);
    const password = document.querySelector('input[name="password"]').value;
    const passwordConfirm = document.querySelector('input[name="password_confirmation"]').value;
    const role = document.getElementById('userRoleSelect').value;
    const companyName = document.getElementById('companyNameInput')?.value?.trim();
    const errorAlert = document.getElementById('formErrorAlert');
    const errorList = document.getElementById('formErrorList');
    
    // Clear previous errors
    errorAlert.style.display = 'none';
    errorList.innerHTML = '';
    
    // Validate required fields
    const errors = [];
    
    if (password.length < 8) {
        errors.push('Password must be at least 8 characters');
    }
    
    if (!/[a-z]/.test(password)) {
        errors.push('Password must contain at least one lowercase letter (a-z)');
    }
    
    if (!/[A-Z]/.test(password)) {
        errors.push('Password must contain at least one uppercase letter (A-Z)');
    }
    
    if (!/[0-9]/.test(password)) {
        errors.push('Password must contain at least one number (0-9)');
    }
    
    if (password !== passwordConfirm) {
        errors.push('Passwords do not match');
    }
    
    if ((role === 'coordinator' || role === 'supervisor') && !companyName) {
        errors.push('Please enter a Head Company Name');
    }
    
    // Show client-side errors if any
    if (errors.length > 0) {
        errors.forEach(error => {
            const li = document.createElement('li');
            li.textContent = error;
            errorList.appendChild(li);
        });
        errorAlert.style.display = 'block';
        return false;
    }
    
    // Show loading state
    const submitBtn = document.getElementById('submitBtn');
    const cancelBtn = document.getElementById('cancelBtn');
    const loadingIndicator = document.getElementById('loadingIndicator');
    
    submitBtn.style.display = 'none';
    cancelBtn.disabled = true;
    loadingIndicator.style.display = 'flex';
    
    // Submit via AJAX with timeout
    const controller = new AbortController();
    const timeoutId = setTimeout(() => controller.abort(), 10000); // 10 second timeout
    
    fetch(form.action, {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        },
        signal: controller.signal
    })
    .then(response => {
        clearTimeout(timeoutId);
        
        // Check if response is ok
        if (!response.ok) {
            // Try to parse error response
            return response.text().then(text => {
                try {
                    return Promise.reject(JSON.parse(text));
                } catch (e) {
                    return Promise.reject({
                        success: false,
                        message: `Server error: ${response.status} ${response.statusText}`
                    });
                }
            });
        }
        
        return response.json();
    })
    .then(data => {
        if (data.success) {
            // Success - show success message and close modal
            const pageAlert = document.createElement('div');
            pageAlert.style.cssText = 'position:fixed; top:20px; right:20px; background:#dff0d8; border:1px solid #d4edda; color:#155724; padding:16px 24px; border-radius:8px; z-index:10000; box-shadow: 0 2px 4px rgba(0,0,0,0.1);';
            pageAlert.textContent = 'Coordinator account created successfully!';
            document.body.appendChild(pageAlert);
            
            // Close modal and reset
            setTimeout(() => {
                closeModal('addUserModal');
                // Reset form
                document.getElementById('addUserForm').reset();
                // Reload page to show new coordinator
                setTimeout(() => location.reload(), 500);
            }, 1500);
        } else {
            throw data; // Treat as error
        }
    })
    .catch(error => {
        clearTimeout(timeoutId);
        console.error('Form submission error:', error);
        
        const serverErrors = [];
        
        // Handle different error types
        if (error.name === 'AbortError') {
            serverErrors.push('Request timeout. Please check your connection and try again.');
        } else if (error.errors) {
            // Laravel validation errors
            Object.keys(error.errors).forEach(field => {
                const fieldErrors = error.errors[field];
                if (Array.isArray(fieldErrors)) {
                    serverErrors.push(...fieldErrors);
                } else {
                    serverErrors.push(fieldErrors);
                }
            });
        } else if (error.message) {
            serverErrors.push(error.message);
        } else if (typeof error === 'string') {
            serverErrors.push(error);
        } else {
            serverErrors.push('An error occurred. Please try again.');
        }
        
        // Display errors
        serverErrors.forEach(errMsg => {
            const li = document.createElement('li');
            li.textContent = errMsg;
            errorList.appendChild(li);
        });
        
        errorAlert.style.display = 'block';
        submitBtn.style.display = '';
        cancelBtn.disabled = false;
        loadingIndicator.style.display = 'none';
    });
    
    return false;
}

function validateEditUserForm() {
    return true;
}
</script>
@endpush
