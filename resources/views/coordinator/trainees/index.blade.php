@extends('layouts.app')

@section('title', 'Manage Trainees - OJT System')
@section('page-title', 'All Trainees')

@section('content')
@php
    $printTrainees = $allTrainees ?? $trainees;
@endphp

{{-- ============================================================== --}}
{{-- PRINT-ONLY TRAINEES SHEET (Student Number, Name, Company Name) --}}
{{-- ============================================================== --}}
<div class="print-only-trainees-sheet" aria-hidden="true">
    <div style="text-align:center; margin-bottom:10px; border-bottom:1.5px solid #4c1d95; padding-bottom:6px;">
        <div style="font-size:10.5pt; font-weight:800; color:#1e293b; text-transform:uppercase; letter-spacing:0.4px;">
            College of Computer Studies — Student Trainees List
        </div>
        <div style="font-size:7.5pt; color:#64748b; margin-top:2px;">
            Batch: {{ $currentTerm->full_label }} &bull; Printed on {{ now()->format('F j, Y') }} &bull; Total Students: {{ count($printTrainees) }}
        </div>
    </div>

    <table class="table-print-trainees">
        <thead>
            <tr>
                <th style="width: 24%;">Student Number</th>
                <th style="width: 42%;">Name</th>
                <th style="width: 34%;">Company Name</th>
            </tr>
        </thead>
        <tbody>
            @forelse($printTrainees as $trainee)
                @php
                    $sn = $trainee->student_number ?? $trainee->ojtInfo?->student_number ?? '-';
                    $fullName = trim($trainee->fname . ' ' . $trainee->lname . ($trainee->suffix ? ' ' . $trainee->suffix : ''));
                    if ($trainee->currentPlacement && $trainee->currentPlacement->supervisor) {
                        $companyName = $trainee->currentPlacement->supervisor->company_name ?? ($trainee->ojtInfo->company_name ?? '-');
                    } elseif ($trainee->currentPlacement && $trainee->currentPlacement->company_name) {
                        $companyName = $trainee->currentPlacement->company_name;
                    } elseif ($trainee->ojtInfo && $trainee->ojtInfo->company_name) {
                        $companyName = $trainee->ojtInfo->company_name;
                    } else {
                        $companyName = '-';
                    }
                @endphp
                <tr>
                    <td style="font-family: monospace; font-weight: 600;">{{ $sn }}</td>
                    <td style="font-weight: 600;">{{ $fullName }}</td>
                    <td>{{ $companyName }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" style="text-align:center; padding:14px;">No student trainees found for this semester.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot class="philcst-print-tfoot-spacer">
            <tr class="philcst-print-tfoot-spacer-row">
                <td colspan="3"></td>
            </tr>
        </tfoot>
    </table>
</div>

<div class="container-fluid screen-only-trainees">
    <div class="row mb-4 align-items-center">
        <div class="col-md-5">
            @if(auth()->user()->role === 'admin')
                <h2 class="h4"><i class="bi bi-people-fill"></i> Students This Semester</h2>
                <p class="text-muted mb-0">Manage and monitor all student trainees in the school this semester.</p>
            @else
                <h2 class="h4"><i class="bi bi-people-fill"></i> Assigned Students</h2>
                <p class="text-muted mb-0">Monitor student trainees assigned to your company this semester.</p>
            @endif
        </div>
        <div class="col-md-7 text-end d-flex align-items-center justify-content-end gap-2 flex-wrap">
            {{-- Active Batch Badge --}}
            <div style="display:inline-flex; align-items:center; gap:7px; background:linear-gradient(135deg,#f0fdf4,#dcfce7); border:1.5px solid #86efac; border-radius:10px; padding:7px 13px; font-size:0.8rem;">
                <span style="width:8px;height:8px;background:#22c55e;border-radius:50%;display:inline-block;animation:pulseDot 1.8s infinite;"></span>
                <span style="color:#166534;font-weight:600;">Active Batch:</span>
                <span style="color:#15803d;font-weight:700;">{{ $currentTerm->full_label }}</span>
            </div>

            {{-- Print Button --}}
            <button type="button" onclick="window.print()" style="display:inline-flex;align-items:center;gap:6px;background:#fff;color:#4c1d95;border:1.5px solid #c4b5fd;border-radius:8px;padding:7px 14px;font-size:0.82rem;font-weight:600;cursor:pointer;transition:all 0.2s;" onmouseover="this.style.background='#f5f3ff'" onmouseout="this.style.background='#fff'" title="Print Trainees List">
                <i class="bi bi-printer"></i> Print
            </button>

            {{-- Export Excel Button --}}
            <a href="{{ request()->fullUrlWithQuery(['export' => 'excel']) }}" style="display:inline-flex;align-items:center;gap:6px;background:linear-gradient(135deg,#15803d,#16a34a);color:#fff;border:none;border-radius:8px;padding:8px 14px;font-size:0.82rem;font-weight:600;text-decoration:none;box-shadow:0 2px 6px rgba(22,163,74,0.25);transition:all 0.2s;" onmouseover="this.style.transform='translateY(-1px)'" onmouseout="this.style.transform=''" title="Export Trainees to Excel (.xlsx)">
                <i class="bi bi-file-earmark-excel"></i> Export Excel
            </a>

            {{-- End Batch Button (admin only) --}}
            @if(auth()->user()->role === 'admin')
            <button onclick="document.getElementById('endBatchModal').style.display='flex'" style="display:inline-flex;align-items:center;gap:7px;background:linear-gradient(135deg,#dc2626,#b91c1c);color:#fff;border:none;border-radius:8px;padding:8px 15px;font-size:0.82rem;font-weight:600;cursor:pointer;box-shadow:0 2px 8px rgba(220,38,38,0.3);transition:all 0.2s;" onmouseover="this.style.transform='translateY(-1px)'" onmouseout="this.style.transform=''">
                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                End Batch &amp; Start New Term
            </button>
            @endif
        </div>
    </div>

    @if($trainees->isEmpty())
    <div class="alert alert-info">
        <i class="bi bi-info-circle"></i> No students found for this filter.
    </div>
    @else
    <div class="table-responsive">
        <table class="table table-hover">
            <thead class="table-light">
                <tr>
                    <th>Student Number</th>
                    <th>Name</th>
                    <th>Company</th>
                    <th>Status</th>
                    <th>Start Date</th>
                    @if(in_array(auth()->user()->role, ['admin', 'school_coordinator']))
                        <th>Actions</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach($trainees as $trainee)
                <tr>
                    <td>
                        @php
                        $sn = $trainee->student_number ?? $trainee->ojtInfo?->student_number;
                    @endphp
                    @if($sn)
                        <code style="background:#ede9fe; color:#5b21b6; padding:3px 8px; border-radius:6px; font-size:0.82rem; font-weight:600;">{{ $sn }}</code>
                    @else
                        <span style="color:#9ca3af; font-size:0.8rem; font-style:italic;">Not set</span>
                    @endif
                    </td>
                    <td>
                        <strong>{{ $trainee->fname }} {{ $trainee->lname }}</strong>
                        @if($trainee->suffix)
                            <small class="text-muted">{{ $trainee->suffix }}</small>
                        @endif
                    </td>
                    <td>
                        @if($trainee->currentPlacement && $trainee->currentPlacement->supervisor)
                            {{ $trainee->currentPlacement->supervisor->company_name ?? ($trainee->ojtInfo->company_name ?? '-') }}
                        @elseif($trainee->ojtInfo && $trainee->ojtInfo->company_name)
                            {{ $trainee->ojtInfo->company_name }}
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </td>
                    <td>
                        @if($trainee->currentPlacement)
                            <span class="badge badge-{{ $trainee->currentPlacement->status === 'active' ? 'success' : ($trainee->currentPlacement->status === 'completed' ? 'info' : 'warning') }}">
                                {{ ucfirst($trainee->currentPlacement->status) }}
                            </span>
                        @else
                            <span class="text-muted">No Active Placement</span>
                        @endif
                    </td>
                    <td>
                        @if($trainee->currentPlacement)
                            {{ $trainee->currentPlacement->start_date ? $trainee->currentPlacement->start_date->format('M d, Y') : '-' }}
                        @else
                            -
                        @endif
                    </td>
                    @if(in_array(auth()->user()->role, ['admin', 'school_coordinator']))
                    <td>
                        <div class="d-flex align-items-center gap-1">
                            <a href="{{ auth()->user()->role === 'admin' ? route('admin.trainees.show', $trainee) : route('school-coordinator.students.show', $trainee) }}" class="btn btn-sm btn-outline-primary" title="View Trainee Profile">
                                <i class="bi bi-eye"></i> View
                            </a>
                            @if(auth()->user()->role === 'admin')
                            <button type="button" 
                                class="btn btn-sm btn-outline-primary"
                                style="font-weight: 600;"
                                onclick="openTransferModal(this)"
                                data-student-id="{{ $trainee->id }}"
                                data-student-name="{{ $trainee->fname }} {{ $trainee->lname }}"
                                data-student-number="{{ $trainee->student_number ?? $trainee->ojtInfo?->student_number ?? 'N/A' }}"
                                data-current-company="{{ $trainee->currentPlacement?->supervisor?->company_name ?? ($trainee->ojtInfo?->company_name ?? 'No Active Placement') }}"
                                data-rendered-hours="{{ number_format($trainee->verified_hours ?? ($trainee->ojtInfo?->rendered_hours ?? 0), 2) }}"
                                data-required-hours="{{ $trainee->ojtInfo?->required_hours ?? 720 }}"
                                data-current-supervisor-id="{{ $trainee->currentPlacement?->company_id ?? $trainee->currentPlacement?->supervisor_id ?? '' }}"
                                title="Transfer Student to Another Company">
                                <i class="bi bi-arrow-left-right"></i> Transfer
                            </button>
                            @endif
                        </div>
                    </td>
                    @endif
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="d-flex justify-content-center">
        {{ $trainees->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>

<style>
    .print-only-trainees-sheet {
        display: none;
    }
    .badge-success { background-color: #198754; }
    .badge-warning { background-color: #ffc107; color: #333; }
    .badge-info { background-color: #0dcaf0; }
    .badge-danger { background-color: #dc3545; }
    @keyframes pulseDot {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.4; }
    }
    @keyframes spin {
        to { transform: rotate(360deg); }
    }

    @media print {
        @page {
            size: portrait;
            margin: 8mm 8mm 10mm 8mm;
        }

        html, body {
            background: #ffffff !important;
            color: #000000 !important;
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            font-size: 9pt !important;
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
        .screen-only-trainees,
        #endBatchModal,
        #transferStudentModal,
        .alert {
            display: none !important;
        }

        .philcst-official-print-header {
            display: block !important;
            margin-bottom: 8px !important;
        }

        .philcst-official-print-footer {
            display: block !important;
            position: fixed !important;
            bottom: 0 !important;
            left: 0 !important;
            right: 0 !important;
            width: 100% !important;
            background: #fff !important;
        }

        .philcst-official-print-header img,
        .philcst-official-print-footer img {
            width: 100% !important;
            height: auto !important;
            object-fit: contain !important;
        }

        .print-only-trainees-sheet {
            display: block !important;
            width: 100% !important;
        }

        table.table-print-trainees {
            width: 100% !important;
            border-collapse: collapse !important;
            table-layout: fixed !important;
            margin: 0 !important;
        }

        table.table-print-trainees thead {
            display: table-header-group !important;
        }

        table.table-print-trainees tr {
            page-break-inside: avoid !important;
        }

        table.table-print-trainees th,
        table.table-print-trainees tbody td {
            border: 1px solid #94a3b8 !important;
            padding: 6px 8px !important;
            font-size: 8.5pt !important;
            vertical-align: middle !important;
            text-align: left !important;
            word-wrap: break-word !important;
        }

        table.table-print-trainees th {
            background-color: #f1f5f9 !important;
            color: #0f172a !important;
            font-weight: 700 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.3px !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        table.table-print-trainees tfoot,
        table.table-print-trainees tfoot.philcst-print-tfoot-spacer {
            display: table-footer-group !important;
            border: none !important;
        }

        table.table-print-trainees tfoot td {
            height: 110px !important;
            border: 0 none transparent !important;
            background: transparent !important;
            padding: 0 !important;
        }
    }
</style>

@if(auth()->user()->role === 'admin')
{{-- ================================================== --}}
{{-- End Batch & Start New Term Modal --}}
{{-- ================================================== --}}
<div id="endBatchModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.55); z-index:9999; align-items:center; justify-content:center; padding:16px;">
    <div style="background:#fff; border-radius:14px; width:100%; max-width:590px; max-height:92vh; display:flex; flex-direction:column; box-shadow:0 20px 60px rgba(0,0,0,0.3); overflow:hidden;">

        {{-- Header --}}
        <div style="background:linear-gradient(135deg,#1e1b4b,#312e81); padding:20px 24px; display:flex; align-items:center; justify-content:space-between;">
            <div style="display:flex; align-items:center; gap:12px;">
                <div style="width:38px;height:38px;background:rgba(255,255,255,0.15);border-radius:8px;display:flex;align-items:center;justify-content:center;">
                    <svg width="20" height="20" fill="none" stroke="white" stroke-width="2" viewBox="0 0 24 24"><path d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </div>
                <div>
                    <div style="color:#fff; font-size:1rem; font-weight:700;">End Batch &amp; Start New Term</div>
                    <div style="color:rgba(255,255,255,0.65); font-size:0.78rem;">Archive current students and open a new OJT batch</div>
                </div>
            </div>
            <button onclick="document.getElementById('endBatchModal').style.display='none'" style="background:rgba(255,255,255,0.1);border:none;color:#fff;border-radius:6px;width:32px;height:32px;display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:1.1rem;">&times;</button>
        </div>

        {{-- Body --}}
        <form method="POST" action="{{ route('admin.students.end-batch') }}" id="endBatchForm" style="display:flex; flex-direction:column; flex:1; overflow:hidden;">
            @csrf
            <div style="flex:1; overflow-y:auto; padding:22px;">

                {{-- Current Batch --}}
                <div style="background:linear-gradient(135deg,#fdf4ff,#fae8ff); border:1.5px solid #d8b4fe; border-radius:10px; padding:16px 18px; margin-bottom:18px;">
                    <div style="font-size:0.75rem; font-weight:700; color:#7c3aed; text-transform:uppercase; letter-spacing:0.5px; margin-bottom:4px;">Currently Active Batch</div>
                    <div style="font-size:1.1rem; font-weight:700; color:#4c1d95;">{{ $currentTerm->full_label }}</div>
                    <div style="font-size:0.78rem; color:#6d28d9; margin-top:3px;">Started: {{ $currentTerm->started_at?->format('F j, Y') }}</div>
                </div>

                {{-- Impact & Completion Summary --}}
                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:16px; margin-bottom:18px;">
                    <div style="font-size:0.83rem; font-weight:600; color:#374151; margin-bottom:12px;">📊 Batch Completion &amp; Impact Status</div>
                    <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:10px;">
                        <div style="text-align:center; background:#fff; border-radius:8px; padding:10px; border:1px solid #e5e7eb;">
                            <div style="font-size:1.6rem; font-weight:800; color:#4f46e5;" id="eb-studentCount">...</div>
                            <div style="font-size:0.72rem; color:#6b7280;">Total Students</div>
                        </div>
                        <div style="text-align:center; background:#fff; border-radius:8px; padding:10px; border:1px solid #e5e7eb;">
                            <div style="font-size:1.6rem; font-weight:800; color:#16a34a;" id="eb-completedCount">...</div>
                            <div style="font-size:0.72rem; color:#6b7280;">Completed (Ready)</div>
                        </div>
                        <div style="text-align:center; background:#fff; border-radius:8px; padding:10px; border:1px solid #e5e7eb;">
                            <div style="font-size:1.6rem; font-weight:800; color:#dc2626;" id="eb-incompleteCount">...</div>
                            <div style="font-size:0.72rem; color:#6b7280;">Incomplete (Pending)</div>
                        </div>
                    </div>
                </div>

                {{-- Restriction Alert Box (shown when incomplete_count > 0) --}}
                <div id="eb-restrictionBox" style="display:none; background:#fef2f2; border:1.5px solid #f87171; border-radius:10px; padding:16px; margin-bottom:18px;">
                    <div style="display:flex; align-items:center; gap:8px; color:#991b1b; font-weight:700; font-size:0.9rem; margin-bottom:6px;">
                        <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M15 9l-6 6M9 9l6 6"/></svg>
                        CANNOT END BATCH YET (Incomplete Requirements)
                    </div>
                    <div style="font-size:0.8rem; color:#7f1d1d; line-height:1.45; margin-bottom:10px;">
                        There are still <strong id="eb-incompleteCountText">0</strong> student(s) who have not completed their OJT requirements. <strong>You cannot end the batch</strong> until all students have completed their required hours and evaluations/grades.
                    </div>
                    <div style="font-size:0.75rem; font-weight:700; color:#991b1b; text-transform:uppercase; margin-bottom:6px;">Students who need to complete requirements first:</div>
                    <div id="eb-incompleteList" style="max-height:150px; overflow-y:auto; background:#fff; border:1px solid #fecaca; border-radius:8px; padding:8px 12px; font-size:0.78rem;">
                    </div>
                </div>

                {{-- All Ready Success Box (shown when incomplete_count === 0) --}}
                <div id="eb-readyBox" style="display:none; background:#f0fdf4; border:1.5px solid #86efac; border-radius:10px; padding:16px; margin-bottom:18px;">
                    <div style="display:flex; align-items:center; gap:8px; color:#166534; font-weight:700; font-size:0.9rem;">
                        <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        READY TO END BATCH!
                    </div>
                    <div style="font-size:0.8rem; color:#14532d; margin-top:4px;">
                        All <strong id="eb-readyCountText">0</strong> students have completed their OJT required hours and have complete evaluations/grades. You may now end the batch and open the new academic term.
                    </div>
                </div>

                {{-- New Term Selection --}}
                <div style="background:#fff; border:1.5px solid #e5e7eb; border-radius:10px; padding:18px; margin-bottom:16px;">
                    <div style="font-size:0.83rem; font-weight:600; color:#374151; margin-bottom:14px;">🆕 Select New Academic Term</div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
                        <div>
                            <label style="display:block; font-size:0.8rem; font-weight:600; color:#374151; margin-bottom:6px;">School Year <span style="color:#dc2626;">*</span></label>
                            <select name="new_school_year" id="eb-schoolYear" required style="width:100%; padding:8px 12px; border:1.5px solid #d1d5db; border-radius:8px; font-size:0.85rem; outline:none;">
                                <option value="">Select School Year</option>
                                @foreach($availableSchoolYears as $sy)
                                    <option value="{{ $sy }}">SY {{ $sy }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label style="display:block; font-size:0.8rem; font-weight:600; color:#374151; margin-bottom:6px;">Semester <span style="color:#dc2626;">*</span></label>
                            <select name="new_semester" id="eb-semester" required style="width:100%; padding:8px 12px; border:1.5px solid #d1d5db; border-radius:8px; font-size:0.85rem; outline:none;">
                                <option value="">Select Semester</option>
                                @foreach($availableSemesters as $sem)
                                    <option value="{{ $sem }}">{{ $sem }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                {{-- Archive toggle --}}
                <div style="display:flex; align-items:flex-start; gap:10px; background:#fffbeb; border:1px solid #fde68a; border-radius:8px; padding:12px; margin-bottom:14px;">
                    <input type="checkbox" name="archive_students" id="eb-archive" value="1" checked style="margin-top:2px; width:15px; height:15px; accent-color:#7c3aed; cursor:pointer;">
                    <label for="eb-archive" style="font-size:0.8rem; color:#78350f; cursor:pointer; line-height:1.5;">
                        <strong>Archive completed students</strong> — only students who have completed their required hours <strong>and</strong> have an approved evaluation will be moved to OJT History. Incomplete students will remain in the current batch.
                    </label>
                </div>

                {{-- Notes --}}
                <div style="margin-bottom:14px;">
                    <label style="display:block; font-size:0.8rem; font-weight:600; color:#374151; margin-bottom:6px;">Archival Notes (Optional)</label>
                    <textarea name="notes" placeholder="e.g., End of 1st Semester 2025-2026..." rows="2" style="width:100%; padding:8px 12px; border:1.5px solid #d1d5db; border-radius:8px; font-size:0.82rem; resize:vertical; outline:none;"></textarea>
                </div>

                {{-- Confirm --}}
                <div style="display:flex; align-items:flex-start; gap:10px;">
                    <input type="checkbox" id="eb-confirm" style="margin-top:2px; width:15px; height:15px; accent-color:#dc2626; cursor:pointer;">
                    <label for="eb-confirm" style="font-size:0.8rem; color:#374151; cursor:pointer; line-height:1.5;">
                        I understand this will end the current batch and start a new one. I have selected the correct School Year and Semester.
                    </label>
                </div>
            </div>

            {{-- Footer --}}
            <div style="border-top:1px solid #e5e7eb; padding:14px 22px; background:#f9fafb; display:flex; gap:10px; justify-content:flex-end; align-items:center;">
                <button type="button" onclick="document.getElementById('endBatchModal').style.display='none'" style="padding:8px 18px; background:#fff; border:1.5px solid #d1d5db; border-radius:8px; font-size:0.84rem; font-weight:600; color:#374151; cursor:pointer;">Cancel</button>
                <button type="submit" id="eb-submitBtn" disabled style="display:inline-flex; align-items:center; gap:8px; padding:8px 18px; background:#dc2626; border:none; border-radius:8px; font-size:0.84rem; font-weight:600; color:#fff; cursor:not-allowed; opacity:0.5; transition:all 0.2s;">
                    <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    End Batch &amp; Activate New Term
                </button>
                <div id="eb-loading" style="display:none; align-items:center; gap:7px; color:#7c3aed; font-size:0.83rem; font-weight:500;">
                    <div style="width:15px;height:15px;border:2px solid #e5e7eb;border-top:2px solid #7c3aed;border-radius:50%;animation:spin 0.7s linear infinite;"></div> Processing...
                </div>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var confirmCheck = document.getElementById('eb-confirm');
    var submitBtn    = document.getElementById('eb-submitBtn');
    var sySelect     = document.getElementById('eb-schoolYear');
    var semSelect    = document.getElementById('eb-semester');
    var loading      = document.getElementById('eb-loading');
    var batchIsReady = false;

    function updateBtn() {
        var ok = batchIsReady && confirmCheck.checked && sySelect.value && semSelect.value;
        submitBtn.disabled           = !ok;
        submitBtn.style.opacity      = ok ? '1'       : '0.5';
        submitBtn.style.cursor       = ok ? 'pointer' : 'not-allowed';

        if (!batchIsReady) {
            submitBtn.title = 'Cannot end batch yet because some students have not completed their OJT requirements.';
        } else {
            submitBtn.title = '';
        }
    }

    confirmCheck.addEventListener('change', updateBtn);
    sySelect.addEventListener('change', updateBtn);
    semSelect.addEventListener('change', updateBtn);

    // Load impact summary & readiness when modal opens
    document.querySelector('[onclick*="endBatchModal"]').addEventListener('click', function () {
        document.getElementById('eb-studentCount').textContent = '...';
        document.getElementById('eb-completedCount').textContent = '...';
        document.getElementById('eb-incompleteCount').textContent = '...';
        document.getElementById('eb-restrictionBox').style.display = 'none';
        document.getElementById('eb-readyBox').style.display = 'none';
        batchIsReady = false;
        confirmCheck.checked = false;
        confirmCheck.disabled = true;
        updateBtn();

        fetch('{{ route("admin.students.deactivation-summary") }}')
            .then(function(r){ return r.json(); })
            .then(function(d){
                document.getElementById('eb-studentCount').textContent = d.total_students;
                document.getElementById('eb-completedCount').textContent = d.completed_count;
                document.getElementById('eb-incompleteCount').textContent = d.incomplete_count;

                batchIsReady = d.is_ready;

                if (!d.is_ready && d.incomplete_count > 0) {
                    document.getElementById('eb-restrictionBox').style.display = 'block';
                    document.getElementById('eb-incompleteCountText').textContent = d.incomplete_count;

                    var listHtml = '';
                    d.incomplete_students.forEach(function(s) {
                        listHtml += '<div style="padding:6px 0; border-bottom:1px solid #fee2e2;">' +
                            '<div style="font-weight:700; color:#1f2937;">' + s.name + ' <code style="color:#7c3aed; font-size:0.75rem;">(' + s.student_number + ')</code> &mdash; <span style="color:#4b5563;">' + s.company + '</span></div>' +
                            '<ul style="margin:3px 0 0 16px; padding:0; color:#b91c1c; font-size:0.74rem;">';
                        s.reasons.forEach(function(r) {
                            listHtml += '<li>' + r + '</li>';
                        });
                        listHtml += '</ul></div>';
                    });
                    document.getElementById('eb-incompleteList').innerHTML = listHtml;

                    confirmCheck.disabled = true;
                    confirmCheck.checked  = false;
                } else {
                    document.getElementById('eb-readyBox').style.display = 'block';
                    document.getElementById('eb-readyCountText').textContent = d.completed_count;
                    confirmCheck.disabled = false;
                }

                updateBtn();
            })
            .catch(function(){
                document.getElementById('eb-studentCount').textContent = '?';
                document.getElementById('eb-completedCount').textContent = '?';
                document.getElementById('eb-incompleteCount').textContent = '?';
                batchIsReady = false;
                confirmCheck.disabled = true;
                updateBtn();
            });
    });

    // Show loading spinner on submit
    document.getElementById('endBatchForm').addEventListener('submit', function (e) {
        if (!batchIsReady) {
            e.preventDefault();
            alert('Cannot end batch yet! All students must complete their required hours and evaluations.');
            return false;
        }
        submitBtn.style.display = 'none';
        loading.style.display   = 'flex';
    });

    // Close modal on backdrop click
    document.getElementById('endBatchModal').addEventListener('click', function(e) {
        if (e.target === this) this.style.display = 'none';
    });
});
</script>
@endif

@if(auth()->user()->role === 'admin')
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

    var isAdmin = '{{ auth()->user()->role === "admin" ? "1" : "0" }}' === '1';
    var formAction = isAdmin ? ('/admin/trainees/' + studentId + '/transfer') : ('/coordinator/students/' + studentId + '/transfer');
    document.getElementById('transferStudentForm').action = formAction;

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
@endif
@endsection
