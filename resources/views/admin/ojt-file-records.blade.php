@extends('layouts.app')

@section('title', 'OJT History')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}">Dashboard</a>
    <span>›</span>
    <span class="current">OJT History</span>
@endsection

@section('content')
{{-- Print-only Document Title (Under Official PHILCST Letterhead Header) --}}
<div class="print-only-header" style="display:none;">
    <div style="text-align:center; margin-bottom:10px; border-bottom:1.5px solid #4c1d95; padding-bottom:6px;">
        <div style="font-size:10.5pt; font-weight:800; color:#1e293b; text-transform:uppercase; letter-spacing:0.4px;">College of Computer Studies — Archived OJT History Records</div>
        <div style="font-size:7.5pt; color:#64748b; margin-top:2px;">
            Printed on {{ now()->format('F j, Y h:i A') }} &bull; Total Students: {{ $totalStudents }}
        </div>
    </div>
</div>

<div class="page-header-row no-print">
    <div class="page-header">
        <h1 class="page-title">OJT History</h1>
        <p class="page-subtitle">View archived company and student pairings from previous OJT records.</p>
    </div>
    <div class="page-header-actions" style="display:flex; align-items:center; gap:8px;">
        <button type="button" class="btn btn-secondary no-print" id="btnToggleAll" onclick="toggleAllGroups()" title="Expand or collapse all company groups">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/></svg>
            <span id="toggleAllText">Expand All</span>
        </button>
        <button class="btn btn-secondary" onclick="window.print()" title="Print OJT history">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
            Print
        </button>
        <button class="btn btn-secondary" onclick="downloadAllPDF()" title="Save / Download as PDF">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 10v6m0 0l-3-3m3 3l3-3M3 17v3a2 2 0 002 2h14a2 2 0 002-2v-3"/></svg>
            Download PDF
        </button>
    </div>
</div>

<div class="stat-grid no-print" style="display:grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap:16px; margin-bottom:22px;">
    <div class="card">
        <div class="card-body">
            <div style="font-size:0.8rem; color:var(--gray-500); margin-bottom:4px;">Unique Company/Student Pairs</div>
            <div id="statTotalPairs" style="font-size:1.8rem; font-weight:800; color:var(--gray-800);">{{ $totalPairs }}</div>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <div style="font-size:0.8rem; color:var(--gray-500); margin-bottom:4px;">Companies Found</div>
            <div id="statTotalCompanies" style="font-size:1.8rem; font-weight:800; color:var(--gray-800);">{{ $totalCompanies }}</div>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <div style="font-size:0.8rem; color:var(--gray-500); margin-bottom:4px;">Students Found</div>
            <div id="statTotalStudents" style="font-size:1.8rem; font-weight:800; color:var(--gray-800);">{{ $totalStudents }}</div>
        </div>
    </div>
</div>

<div class="card filter-card no-print" style="margin-bottom:18px;">
    <div class="card-body">
        <form id="ojtHistoryFilterForm" method="GET" action="{{ route('admin.ojt-file-records') }}" style="display:grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap:14px; align-items:end;">
            <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">School Year</label>
                <select id="filterSchoolYear" name="schoolyear" class="form-select" onchange="applyOjtHistoryClientFilter()">
                    <option value="">All School Years</option>
                    @foreach($availableSchoolYears as $sy)
                        <option value="{{ $sy }}" {{ $schoolYearFilter === $sy ? 'selected' : '' }}>{{ $sy }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">Semester</label>
                <select id="filterSemester" name="semester" class="form-select" onchange="applyOjtHistoryClientFilter()">
                    <option value="">All Semesters</option>
                    @foreach($availableSemesters as $sem)
                        <option value="{{ $sem }}" {{ $semesterFilter === $sem ? 'selected' : '' }}>{{ $sem }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">Company</label>
                <input id="filterCompany" type="text" name="company" value="{{ $companyFilter }}" class="form-input" placeholder="Search company" oninput="applyOjtHistoryClientFilter()">
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">Student</label>
                <input id="filterStudent" type="text" name="student" value="{{ $studentFilter }}" class="form-input" placeholder="Search student" oninput="applyOjtHistoryClientFilter()">
            </div>
            <div style="display:flex; gap:10px; align-items:center;">
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="{{ route('admin.ojt-file-records') }}" class="btn btn-secondary" onclick="resetOjtHistoryClientFilter(event)">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body" style="padding:0;">
        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="col-company" style="width: 34%;">Company Name</th>
                        <th class="col-student" style="width: 32%;">Student Name</th>
                        <th class="col-term" style="width: 22%;">School Year &amp; Term</th>
                        <th class="col-hours" style="width: 12%; text-align: center;">Hours</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $groupedRecords = collect($records)->groupBy('company_name');
                        $hasActiveFilter = ($companyFilter !== '' || $studentFilter !== '' || $schoolYearFilter !== '' || $semesterFilter !== '');
                    @endphp
                    @forelse($groupedRecords as $companyName => $companyRecords)
                        @php
                            $groupId = 'company-' . \Illuminate\Support\Str::slug($companyName) . '-' . $loop->index;
                            $studentCount = $companyRecords->count();
                            $firstRec = $companyRecords->first();
                            $groupSy = $firstRec['school_year'] ?? 'SY-2025-2026';
                            $groupSem = $firstRec['semester'] ?? '2nd Semester';
                        @endphp
                        @if($studentCount > 1)
                            <tr class="company-row no-print-row" data-group-id="{{ $groupId }}" data-company="{{ $companyName }}" onclick="toggleCompanyGroup('{{ $groupId }}')" style="cursor: pointer; background: #f8fafc;">
                                <td>
                                    <div style="display:flex; align-items:center; gap:8px;">
                                        <span class="company-caret {{ $hasActiveFilter ? 'expanded' : '' }}" id="caret-{{ $groupId }}">▶</span>
                                        <strong>{{ $companyName }}</strong>
                                    </div>
                                </td>
                                <td>
                                    <span class="company-student-count" id="count-{{ $groupId }}" style="color: var(--gray-600); font-weight:600;">{{ $studentCount }} student(s)</span>
                                </td>
                                <td>
                                    <span class="term-badge" style="background:#e0e7ff; color:#3730a3; border:1px solid #c7d2fe; font-size:0.75rem; padding:4px 10px; border-radius:12px; font-weight:600;">{{ $groupSy }} &bull; {{ $groupSem }}</span>
                                </td>
                                <td style="text-align: center;">720 hrs</td>
                            </tr>
                            @foreach($companyRecords as $record)
                                <tr class="student-row-group" data-student-row="1" data-group="{{ $groupId }}" data-company="{{ $record['company_name'] }}" data-student="{{ $record['student_name'] }}" data-schoolyear="{{ $record['school_year'] ?? 'SY-2025-2026' }}" data-semester="{{ $record['semester'] ?? '2nd Semester' }}" style="{{ $hasActiveFilter ? '' : 'display:none;' }}">
                                    <td class="col-company student-company-cell" style="padding-left:36px; color: var(--gray-700); font-weight:600;">{{ $record['company_name'] }}</td>
                                    <td class="col-student">
                                        @if(!empty($record['student_id']))
                                            <a href="{{ route('admin.students.show', $record['student_id']) }}" style="color: var(--purple-700); font-weight:600; text-decoration:none;" onmouseover="this.style.textDecoration='underline'" onmouseout="this.style.textDecoration='none'">{{ $record['student_name'] }}</a>
                                        @else
                                            <strong>{{ $record['student_name'] }}</strong>
                                        @endif
                                    </td>
                                    <td class="col-term">
                                        <span class="term-badge" style="background:#f1f5f9; color:#334155; border:1px solid #cbd5e1; font-size:0.75rem; padding:3px 8px; border-radius:6px; font-weight:500;">
                                            {{ $record['school_year'] ?? 'SY-2025-2026' }} • {{ $record['semester'] ?? '2nd Semester' }}
                                        </span>
                                    </td>
                                    <td class="col-hours" style="text-align: center;">{{ $record['hours'] ?? '720 hrs' }}</td>
                                </tr>
                            @endforeach
                        @else
                            @php $record = $companyRecords->first(); @endphp
                            <tr class="single-student-row" data-student-row="1" data-company="{{ $record['company_name'] }}" data-student="{{ $record['student_name'] }}" data-schoolyear="{{ $record['school_year'] ?? 'SY-2025-2026' }}" data-semester="{{ $record['semester'] ?? '2nd Semester' }}">
                                <td class="col-company student-company-cell"><strong>{{ $record['company_name'] }}</strong></td>
                                <td class="col-student">
                                    @if(!empty($record['student_id']))
                                        <a href="{{ route('admin.students.show', $record['student_id']) }}" style="color: var(--purple-700); font-weight:600; text-decoration:none;" onmouseover="this.style.textDecoration='underline'" onmouseout="this.style.textDecoration='none'">{{ $record['student_name'] }}</a>
                                    @else
                                        <strong>{{ $record['student_name'] }}</strong>
                                    @endif
                                </td>
                                <td class="col-term">
                                    <span class="term-badge" style="background:#f1f5f9; color:#334155; border:1px solid #cbd5e1; font-size:0.75rem; padding:3px 8px; border-radius:6px; font-weight:500;">
                                        {{ $record['school_year'] ?? 'SY-2025-2026' }} • {{ $record['semester'] ?? '2nd Semester' }}
                                    </span>
                                </td>
                                <td class="col-hours" style="text-align: center;">{{ $record['hours'] ?? '720 hrs' }}</td>
                            </tr>
                        @endif
                    @empty
                        <tr id="emptyRecordsRow">
                            <td colspan="4" style="text-align:center; padding: 24px; color:var(--gray-400);">No matching records found in OJT History.</td>
                        </tr>
                    @endforelse
                    <tr id="clientFilterEmptyRow" class="no-print-row" style="display:none;">
                        <td colspan="4" style="text-align:center; padding: 24px; color:var(--gray-400);">No matching records found for the selected filter.</td>
                    </tr>
                </tbody>
                <tfoot class="philcst-print-tfoot-spacer">
                    <tr class="philcst-print-tfoot-spacer-row">
                        <td colspan="4"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<style>
    .table-wrapper { overflow-x:auto; }
    .company-caret { transition: transform 0.2s ease; display: inline-block; }
    .company-caret.expanded { transform: rotate(90deg); }

@media print {
    /* 1. Page margin: standard portrait */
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
    .stat-grid,
    .filter-card,
    button,
    .btn {
        display: none !important;
    }

    /* 3. Display institutional header */
    .print-only-header {
        display: block !important;
        margin-bottom: 10px !important;
    }

    /* 4. Card & table container resets */
    .card,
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

    /* 5. Fixed Table Layout fitting 100% */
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

    table.data-table tfoot,
    table.data-table tfoot.philcst-print-tfoot-spacer {
        display: table-footer-group !important;
        border: none !important;
    }

    table.data-table tfoot td {
        height: 135px !important;
        border: 0 none transparent !important;
        background: transparent !important;
        padding: 0 !important;
    }

    .philcst-official-print-header img,
    .philcst-official-print-footer img {
        width: 100% !important;
        height: auto !important;
        max-height: none !important;
        object-fit: contain !important;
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

    /* 6. CRITICAL: HIDE ACCORDION / DROPDOWN ROWS & PRINT ALL MATCHING STUDENTS */
    tr.company-row,
    .no-print-row,
    tr[data-filtered-out="1"] {
        display: none !important;
    }

    tr.student-row-group:not([data-filtered-out="1"]),
    tr[data-student-row="1"]:not([data-filtered-out="1"]) {
        display: table-row !important;
    }

    /* Remove indentation from company name cell in student rows */
    tr.student-row-group td.student-company-cell {
        padding-left: 6px !important;
        color: #0f172a !important;
        font-weight: 600 !important;
    }

    /* Column widths for Portrait Print */
    table.data-table th.col-company,
    table.data-table td.col-company {
        width: 34% !important;
        word-break: break-word !important;
    }

    table.data-table th.col-student,
    table.data-table td.col-student {
        width: 32% !important;
        word-break: break-word !important;
    }

    table.data-table th.col-term,
    table.data-table td.col-term {
        width: 22% !important;
        font-size: 7pt !important;
    }

    table.data-table th.col-hours,
    table.data-table td.col-hours {
        width: 12% !important;
        text-align: center !important;
        white-space: nowrap !important;
    }

    .term-badge {
        font-size: 6.5pt !important;
        padding: 1.5px 4px !important;
        border: 1px solid #cbd5e1 !important;
        border-radius: 4px !important;
        display: inline-block !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
}
</style>

@push('scripts')
<script>
let allExpanded = {{ ($companyFilter !== '' || $studentFilter !== '' || $schoolYearFilter !== '' || $semesterFilter !== '') ? 'true' : 'false' }};

function toggleCompanyGroup(groupId) {
    const rows = Array.from(document.querySelectorAll(`tr[data-group="${groupId}"]`)).filter(r => r.dataset.filteredOut !== '1');
    const caret = document.getElementById(`caret-${groupId}`);
    if (!rows.length) {
        return;
    }

    const isHidden = rows[0].style.display === 'none';
    rows.forEach(row => {
        row.style.display = isHidden ? '' : 'none';
    });

    if (caret) {
        caret.classList.toggle('expanded', isHidden);
    }
}

function toggleAllGroups() {
    allExpanded = !allExpanded;
    const allRows = document.querySelectorAll('.student-row-group');
    const allCarets = document.querySelectorAll('.company-caret');
    const toggleText = document.getElementById('toggleAllText');

    allRows.forEach(row => {
        if (row.dataset.filteredOut === '1') {
            row.style.display = 'none';
            return;
        }
        row.style.display = allExpanded ? '' : 'none';
    });

    allCarets.forEach(caret => {
        caret.classList.toggle('expanded', allExpanded);
    });

    if (toggleText) {
        toggleText.textContent = allExpanded ? 'Collapse All' : 'Expand All';
    }
}

function applyOjtHistoryClientFilter() {
    const syVal = (document.getElementById('filterSchoolYear')?.value || '').trim().toLowerCase();
    const semVal = (document.getElementById('filterSemester')?.value || '').trim().toLowerCase();
    const compVal = (document.getElementById('filterCompany')?.value || '').trim().toLowerCase();
    const studVal = (document.getElementById('filterStudent')?.value || '').trim().toLowerCase();
    const hasFilter = Boolean(syVal || semVal || compVal || studVal);

    const studTokens = studVal ? studVal.split(/[\s,]+/).filter(Boolean) : [];
    const studentRows = document.querySelectorAll('tr[data-student-row="1"]');

    const matchedCompanies = new Set();
    const matchedStudents = new Set();
    let matchedPairs = 0;

    const groupMatchCounts = {};

    studentRows.forEach(row => {
        const rowComp = (row.dataset.company || '').toLowerCase();
        const rowStud = (row.dataset.student || '').toLowerCase();
        const rowSy = (row.dataset.schoolyear || '').toLowerCase();
        const rowSem = (row.dataset.semester || '').toLowerCase();
        const groupId = row.dataset.group || '';

        let match = true;

        if (syVal && rowSy !== syVal) {
            match = false;
        }
        if (match && semVal && rowSem !== semVal) {
            match = false;
        }
        if (match && compVal && !rowComp.includes(compVal)) {
            match = false;
        }
        if (match && studTokens.length > 0) {
            const studHaystack = rowStud + ' ' + rowStud.replace(/,/g, ' ');
            for (const token of studTokens) {
                if (!studHaystack.includes(token)) {
                    match = false;
                    break;
                }
            }
        }

        if (match) {
            row.dataset.filteredOut = '0';
            matchedPairs++;
            matchedCompanies.add(rowComp);
            matchedStudents.add(rowStud);
            if (groupId) {
                groupMatchCounts[groupId] = (groupMatchCounts[groupId] || 0) + 1;
            }
            if (!groupId) {
                row.style.display = '';
            }
        } else {
            row.dataset.filteredOut = '1';
            row.style.display = 'none';
        }
    });

    // Update company header rows and expand/collapse group rows
    const expandGroups = hasFilter || allExpanded;
    document.querySelectorAll('tr.company-row').forEach(compRow => {
        const groupId = compRow.dataset.groupId;
        const count = groupMatchCounts[groupId] || 0;
        const countSpan = document.getElementById(`count-${groupId}`);
        const caret = document.getElementById(`caret-${groupId}`);

        if (count > 0) {
            compRow.style.display = '';
            compRow.dataset.filteredOut = '0';
            if (countSpan) {
                countSpan.textContent = `${count} student(s)`;
            }
            if (caret) {
                caret.classList.toggle('expanded', expandGroups);
            }
            document.querySelectorAll(`tr[data-group="${groupId}"]`).forEach(sRow => {
                if (sRow.dataset.filteredOut !== '1') {
                    sRow.style.display = expandGroups ? '' : 'none';
                }
            });
        } else {
            compRow.style.display = 'none';
            compRow.dataset.filteredOut = '1';
        }
    });

    const toggleText = document.getElementById('toggleAllText');
    if (toggleText) {
        toggleText.textContent = expandGroups ? 'Collapse All' : 'Expand All';
    }

    // Update top counters
    const elPairs = document.getElementById('statTotalPairs');
    const elComps = document.getElementById('statTotalCompanies');
    const elStuds = document.getElementById('statTotalStudents');
    if (elPairs) elPairs.textContent = matchedPairs;
    if (elComps) elComps.textContent = matchedCompanies.size;
    if (elStuds) elStuds.textContent = matchedStudents.size;

    // Show/hide empty state row
    const emptyRow = document.getElementById('clientFilterEmptyRow');
    if (emptyRow) {
        emptyRow.style.display = matchedPairs === 0 ? '' : 'none';
    }
}

function resetOjtHistoryClientFilter(e) {
    const syEl = document.getElementById('filterSchoolYear');
    const semEl = document.getElementById('filterSemester');
    const compEl = document.getElementById('filterCompany');
    const studEl = document.getElementById('filterStudent');
    if (syEl) syEl.value = '';
    if (semEl) semEl.value = '';
    if (compEl) compEl.value = '';
    if (studEl) studEl.value = '';

    // If URL has no query params, just reset client-side without full reload
    if (!window.location.search) {
        if (e) e.preventDefault();
        allExpanded = false;
        applyOjtHistoryClientFilter();
    }
}

// Ensure all matching student rows are expanded during print and collapsed back after print
window.addEventListener('beforeprint', function() {
    document.querySelectorAll('.student-row-group').forEach(row => {
        if (row.dataset.filteredOut !== '1') {
            row.style.setProperty('display', 'table-row', 'important');
        }
    });
    document.querySelectorAll('.company-row').forEach(row => {
        row.style.setProperty('display', 'none', 'important');
    });
});

window.addEventListener('afterprint', function() {
    applyOjtHistoryClientFilter();
});

function downloadAllPDF() {
    const table = document.querySelector('.data-table');
    if (!table) return;

    // Clone table for pristine PDF generation
    const clone = table.cloneNode(true);

    // Remove the accordion toggle summary rows & filtered-out rows
    clone.querySelectorAll('.company-row, .no-print-row, tr[data-filtered-out="1"]').forEach(el => el.remove());

    // Ensure all matching student rows are visible and styled properly in the clone
    clone.querySelectorAll('.student-row-group, tr[data-student-row="1"]').forEach(row => {
        row.style.display = 'table-row';
        const companyCell = row.querySelector('.student-company-cell');
        if (companyCell) {
            companyCell.style.paddingLeft = '8px';
            companyCell.style.color = '#0f172a';
            companyCell.style.fontWeight = '600';
        }
    });

    downloadPDF(clone, 'OJT_Archived_Records.pdf', 'Archived OJT History Records', 'portrait');
}

function exportToCsv() {
    const rows = [];
    const studentRows = document.querySelectorAll('tr[data-student-row="1"]');
    
    // Header
    rows.push('Company Name,Student Name,Hours');
    
    // Body
    studentRows.forEach(row => {
        const company = row.dataset.company || '';
        const student = row.dataset.student || '';
        rows.push(`"${company}","${student}","720 hrs"`);
    });
    
    const csv = rows.join('\n');
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `past-ojts-${new Date().toISOString().split('T')[0]}.csv`;
    document.body.appendChild(a);
    a.click();
    window.URL.revokeObjectURL(url);
    document.body.removeChild(a);
}

function exportToExcel() {
    const rows = [];
    const studentRows = document.querySelectorAll('tr[data-student-row="1"]');
    
    // Header
    rows.push(['Company Name', 'Student Name', 'Hours']);
    
    // Body
    studentRows.forEach(row => {
        const company = row.dataset.company || '';
        const student = row.dataset.student || '';
        rows.push([company, student, '720 hrs']);
    });
    
    // Create workbook data
    let worksheet = 'Company Name\tStudent Name\tHours\n';
    rows.forEach((row, index) => {
        if (index > 0) {
            worksheet += row.join('\t') + '\n';
        }
    });
    
    const blob = new Blob([worksheet], { type: 'application/vnd.ms-excel' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `past-ojts-${new Date().toISOString().split('T')[0]}.xlsx`;
    document.body.appendChild(a);
    a.click();
    window.URL.revokeObjectURL(url);
    document.body.removeChild(a);
}
</script>
@endpush
@endsection