@extends('layouts.app')

@section('title', 'Daily Time Records - OJT System')
@section('page-title', 'Daily Time Records')

@section('content')
<div class="container-fluid">
    {{-- Header (Screen Only) --}}
    <div class="row mb-4 d-print-none">
        <div class="col-md-8">
            <h4 class="mb-0"><i class="bi bi-clock-history"></i> Daily Time Records</h4>
            <small class="text-muted">Complete record of all time entries — 4 slots per day: AM In, AM Out, PM In, PM Out</small>
        </div>
        <div class="col-md-4 text-end d-flex gap-2 justify-content-end flex-wrap">
            @if(auth()->user()->status !== 'inactive' && empty($hoursCompleted))
                @if(!isset($hasCompany) || $hasCompany)
                    <a href="{{ route('student.dtr.create') }}" class="btn btn-primary btn-sm">
                        <i class="bi bi-plus-circle"></i> Create DTR
                    </a>
                    <button type="button" class="btn btn-warning text-dark btn-sm fw-semibold" onclick="openMissedDtrModal()">
                        <i class="bi bi-clock-fill me-1"></i> Request Missed DTR
                    </button>
                @endif
            @elseif(!empty($hoursCompleted))
                <span class="badge bg-success px-3 py-2 fs-6">
                    <i class="bi bi-check-circle-fill me-1"></i> OJT Hours Completed
                </span>
            @endif
            <button onclick="window.print()" class="btn btn-outline-secondary btn-sm" title="Print official DTR sheet">
                <i class="bi bi-printer"></i> Print
            </button>
        </div>
    </div>

    @if(isset($hasCompany) && !$hasCompany)
        <div class="alert alert-warning d-flex align-items-center mb-4 d-print-none" style="background-color:#fff8e6;border-left:4px solid #f59e0b;padding:14px 18px;border-radius:8px;">
            <i class="bi bi-exclamation-triangle-fill text-warning fs-4 me-3"></i>
            <div>
                <strong style="color:#92400e;">Company Assignment Required</strong>
                <p class="mb-0 text-muted small">You are not currently assigned to an OJT partner company. You will be able to log Daily Time Records once your coordinator assigns your company placement.</p>
            </div>
        </div>
    @endif

    @if($dtrs && $dtrs->count())
        {{-- Summary Statistics (Screen Only) --}}
        <div class="row g-2 g-md-3 mb-4 d-print-none">
            <div class="col-6 col-md-3">
                <div class="stat-card p-3 h-100">
                    <div class="stat-icon purple"><i class="bi bi-hourglass-split"></i></div>
                    <div class="stat-content">
                        <div class="stat-label small">Total Hours</div>
                        <div class="stat-value" style="font-size:1.15rem;">{{ formatHoursMinutes($totalHours ?? 0) }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card p-3 h-100">
                    <div class="stat-icon green"><i class="bi bi-check-circle"></i></div>
                    <div class="stat-content">
                        <div class="stat-label small">Verified</div>
                        <div class="stat-value fs-4">{{ $verifiedCount ?? 0 }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card p-3 h-100">
                    <div class="stat-icon amber"><i class="bi bi-clock"></i></div>
                    <div class="stat-content">
                        <div class="stat-label small">Pending</div>
                        <div class="stat-value fs-4">{{ $pendingCount ?? 0 }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card p-3 h-100">
                    <div class="stat-icon blue"><i class="bi bi-calendar-range"></i></div>
                    <div class="stat-content">
                        <div class="stat-label small">Entries</div>
                        <div class="stat-value fs-4">{{ $dtrs->total() ?? 0 }}</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Timesheet Summary Table (Screen Only) --}}
        <div class="card mb-4 shadow-sm d-print-none">
            <div class="card-header bg-light border-bottom d-flex justify-content-between align-items-center py-3">
                <h6 class="mb-0 fw-bold"><i class="bi bi-table me-1"></i> Timesheet Summary</h6>
                <small class="text-muted d-md-none"><i class="bi bi-arrow-left-right me-1"></i> Swipe to see more</small>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive" style="overflow-x:auto;-webkit-overflow-scrolling:touch;">
                    <table class="table table-hover align-middle mb-0" style="min-width:820px;">
                        <thead class="table-light">
                            <tr>
                                <th style="padding:12px 14px;white-space:nowrap;">Date</th>
                                <th style="padding:12px 14px;white-space:nowrap;">Day</th>
                                <th style="padding:12px 14px;white-space:nowrap;">
                                    <i class="bi bi-box-arrow-in-right text-primary me-1"></i>AM In
                                </th>
                                <th style="padding:12px 14px;white-space:nowrap;">
                                    <i class="bi bi-box-arrow-right text-success me-1"></i>AM Out
                                </th>
                                <th style="padding:12px 14px;white-space:nowrap;">
                                    <i class="bi bi-sun text-warning me-1"></i>PM In
                                </th>
                                <th style="padding:12px 14px;white-space:nowrap;">
                                    <i class="bi bi-moon text-purple me-1" style="color:#9333ea;"></i>PM Out
                                </th>
                                <th style="padding:12px 14px;white-space:nowrap;text-align:center;">Hours</th>
                                <th style="padding:12px 14px;white-space:nowrap;text-align:center;">Status</th>
                                <th style="padding:12px 14px;white-space:nowrap;text-align:right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($dtrs as $dtr)
                                @php
                                    $nextAction = $dtr->nextAction();
                                    $hours = $dtr->hours_worked ?? 0;
                                @endphp
                                <tr>
                                    <td style="padding:12px 14px;white-space:nowrap;">
                                        <strong>{{ $dtr->record_date->format('M d, Y') }}</strong>
                                    </td>
                                    <td style="padding:12px 14px;color:var(--gray-600);white-space:nowrap;">
                                        {{ $dtr->record_date->format('l') }}
                                    </td>

                                    {{-- AM In --}}
                                    <td style="padding:12px 14px;">
                                        @if($dtr->time_in)
                                            <code class="fw-bold">{{ $dtr->time_in->format('h:i A') }}</code>
                                            @if($dtr->am_time_in_status === 'verified')
                                                <div><span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:0.68rem;">✓ Verified</span></div>
                                            @elseif($dtr->am_time_in_status === 'pending')
                                                <div><span class="badge bg-warning-subtle text-warning border border-warning-subtle" style="font-size:0.68rem;">Pending</span></div>
                                            @elseif($dtr->am_time_in_status === 'rejected')
                                                <div><span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size:0.68rem;">Rejected</span></div>
                                            @endif
                                        @else
                                            <span class="text-muted small">—</span>
                                        @endif
                                    </td>

                                    {{-- AM Out --}}
                                    <td style="padding:12px 14px;">
                                        @if($dtr->time_out)
                                            <code class="fw-bold">{{ $dtr->time_out->format('h:i A') }}</code>
                                            @if($dtr->am_time_out_status === 'verified')
                                                <div><span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:0.68rem;">✓ Verified</span></div>
                                            @elseif($dtr->am_time_out_status === 'pending')
                                                <div><span class="badge bg-warning-subtle text-warning border border-warning-subtle" style="font-size:0.68rem;">Pending</span></div>
                                            @elseif($dtr->am_time_out_status === 'rejected')
                                                <div><span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size:0.68rem;">Rejected</span></div>
                                            @endif
                                        @else
                                            <span class="text-muted small">—</span>
                                        @endif
                                    </td>

                                    {{-- PM In --}}
                                    <td style="padding:12px 14px;">
                                        @if($dtr->pm_time_in)
                                            <code class="fw-bold">{{ $dtr->pm_time_in->format('h:i A') }}</code>
                                            @if($dtr->pm_time_in_status === 'verified')
                                                <div><span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:0.68rem;">✓ Verified</span></div>
                                            @elseif($dtr->pm_time_in_status === 'pending')
                                                <div><span class="badge bg-warning-subtle text-warning border border-warning-subtle" style="font-size:0.68rem;">Pending</span></div>
                                            @elseif($dtr->pm_time_in_status === 'rejected')
                                                <div><span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size:0.68rem;">Rejected</span></div>
                                            @endif
                                        @else
                                            <span class="text-muted small">—</span>
                                        @endif
                                    </td>

                                    {{-- PM Out --}}
                                    <td style="padding:12px 14px;">
                                        @if($dtr->pm_time_out)
                                            <code class="fw-bold">{{ $dtr->pm_time_out->format('h:i A') }}</code>
                                            @if($dtr->isOvertimeRecorded())
                                                <div><span class="badge" style="background:#7c3aed; color:#fff; font-size:0.65rem;"><i class="bi bi-moon-stars-fill me-1"></i>Overtime</span></div>
                                            @endif
                                            @if($dtr->pm_time_out_status === 'verified')
                                                <div><span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:0.68rem;">✓ Verified</span></div>
                                            @elseif($dtr->pm_time_out_status === 'pending')
                                                <div><span class="badge bg-warning-subtle text-warning border border-warning-subtle" style="font-size:0.68rem;">Pending</span></div>
                                            @elseif($dtr->pm_time_out_status === 'rejected')
                                                <div><span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size:0.68rem;">Rejected</span></div>
                                            @endif
                                        @else
                                            <span class="text-muted small">—</span>
                                        @endif
                                    </td>

                                    {{-- Hours --}}
                                    <td style="padding:12px 14px;text-align:center;white-space:nowrap;">
                                        <strong class="text-primary" style="font-size:0.88rem;">{{ $hours > 0 ? formatHoursMinutes($hours) : '—' }}</strong>
                                    </td>

                                    {{-- Overall Status --}}
                                    <td style="padding:12px 14px;text-align:center;">
                                        @if($dtr->status === 'verified')
                                            <span class="badge bg-success"><i class="bi bi-check-circle"></i> Verified</span>
                                        @elseif($dtr->status === 'rejected')
                                            <span class="badge bg-danger"><i class="bi bi-x-circle"></i> Rejected</span>
                                        @else
                                            <span class="badge bg-warning text-dark"><i class="bi bi-clock"></i> Pending</span>
                                        @endif
                                        @if($dtr->is_wfh)
                                            <div class="mt-1">
                                                <span class="badge" style="background:#f5f3ff; color:#5b21b6; border:1px solid #c4b5fd; font-size:0.65rem;">
                                                    <i class="bi bi-house-laptop me-1"></i>WFH
                                                </span>
                                            </div>
                                        @elseif(!empty($dtr->proof_path) || !empty($dtr->notes))
                                            <div class="mt-1">
                                                <span class="badge bg-info-subtle text-info border border-info-subtle" style="font-size:0.65rem;" title="{{ $dtr->notes }}">
                                                    <i class="bi bi-file-earmark-check me-1"></i>Missed DTR Req
                                                </span>
                                            </div>
                                        @endif
                                    </td>

                                    {{-- Action --}}
                                    <td style="padding:12px 14px;text-align:right;">
                                        @php
                                            $isTodayRow = $dtr->record_date && $dtr->record_date->isToday();
                                            $rowAction = $isTodayRow ? $nextAction : 'complete';
                                            $hasMissingOrUnverified = ($dtr->am_time_in_status !== 'verified' || !$dtr->time_in)
                                                || ($dtr->am_time_out_status !== 'verified' || !$dtr->time_out)
                                                || ($dtr->pm_time_in_status !== 'verified' || !$dtr->pm_time_in)
                                                || ($dtr->pm_time_out_status !== 'verified' || !$dtr->pm_time_out);
                                        @endphp
                                        <div class="d-inline-flex gap-1 align-items-center justify-content-end flex-wrap">
                                            @if($rowAction === 'am_in')
                                                <a href="{{ route('student.dtr.create') }}" class="btn btn-sm btn-primary text-nowrap">
                                                    <i class="bi bi-box-arrow-in-right me-1"></i> AM Clock In
                                                </a>
                                            @elseif($rowAction === 'am_out')
                                                <a href="{{ route('student.dtr.show', $dtr->id) }}" class="btn btn-sm btn-success text-nowrap">
                                                    <i class="bi bi-box-arrow-right me-1"></i> AM Clock Out
                                                </a>
                                            @elseif($rowAction === 'pm_in')
                                                <a href="{{ route('student.dtr.show', $dtr->id) }}" class="btn btn-sm btn-warning text-dark text-nowrap">
                                                    <i class="bi bi-sun me-1"></i> PM Clock In
                                                </a>
                                            @elseif($rowAction === 'pm_out')
                                                <a href="{{ route('student.dtr.show', $dtr->id) }}" class="btn btn-sm btn-primary text-nowrap">
                                                    <i class="bi bi-moon me-1"></i> PM Clock Out
                                                </a>
                                            @elseif($rowAction === 'blocked')
                                                <a href="{{ route('student.dtr.show', $dtr->id) }}" class="badge bg-secondary text-nowrap py-2 px-2 text-decoration-none">
                                                    <i class="bi bi-hourglass-split me-1"></i> Awaiting Approval
                                                </a>
                                            @else
                                                <a href="{{ route('student.dtr.show', $dtr->id) }}" class="btn btn-sm btn-outline-primary text-nowrap">
                                                    View
                                                </a>
                                            @endif

                                            @if($hasMissingOrUnverified && auth()->user()->status !== 'inactive' && empty($hoursCompleted))
                                                <button type="button"
                                                        class="btn btn-sm btn-outline-warning text-dark text-nowrap"
                                                        title="Request verification for missed time in/out on {{ $dtr->record_date->format('M d, Y') }}"
                                                        onclick="openMissedDtrModal(
                                                            '{{ $dtr->record_date->format('Y-m-d') }}',
                                                            '{{ $dtr->time_in ? $dtr->time_in->format('H:i') : '' }}',
                                                            '{{ $dtr->am_time_in_status ?? '' }}',
                                                            '{{ $dtr->time_out ? $dtr->time_out->format('H:i') : '' }}',
                                                            '{{ $dtr->am_time_out_status ?? '' }}',
                                                            '{{ $dtr->pm_time_in ? $dtr->pm_time_in->format('H:i') : '' }}',
                                                            '{{ $dtr->pm_time_in_status ?? '' }}',
                                                            '{{ $dtr->pm_time_out ? $dtr->pm_time_out->format('H:i') : '' }}',
                                                            '{{ $dtr->pm_time_out_status ?? '' }}',
                                                            '{{ addslashes($dtr->notes ?? '') }}'
                                                        )">
                                                    <i class="bi bi-clock-history"></i> Missed Time
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Pagination (Screen Only) --}}
        @if($dtrs->hasPages())
        <nav aria-label="Page navigation" class="mt-3 d-print-none">
            {{ $dtrs->links('pagination::bootstrap-5') }}
        </nav>
        @endif

        {{-- =========================================================================
             OFFICIAL PRINTABLE DTR SHEET (Visible ONLY when printing / window.print)
             Optimized for standard A4 portrait — zero cut-off, ultra-compact fit
             ========================================================================= --}}
        @php
            $printRecords = (isset($allDtrs) && $allDtrs->count() ? $allDtrs : $dtrs)
                ->filter(fn($r) => (float) ($r->hours_worked ?? 0) > 0)
                ->values();
            $assignedCoordinator = auth()->user()->getAssignedCompanyCoordinator();
            $userPlacement = auth()->user()->placements()
                ->where('status', '!=', 'cancelled')
                ->with(['coordinator', 'supervisor', 'company'])
                ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
                ->orderByDesc('id')
                ->first();

            $printCompanyName = $assignedCoordinator?->company_name
                ?? $userPlacement?->company_display_name
                ?? auth()->user()->ojtInfo?->company_name
                ?? 'Office Placement';

            $printCoordinatorName = $assignedCoordinator?->full_name
                ?? $userPlacement?->coordinator?->full_name
                ?? $userPlacement?->supervisor?->full_name
                ?? auth()->user()->ojtInfo?->supervisor_name
                ?? 'Company Coordinator';
        @endphp

        <div class="d-none d-print-block w-100 print-document-container">
            {{-- Institutional Document Title (Under Official PHILCST Letterhead Header) --}}
            <div class="text-center pb-2 mb-2" style="border-bottom: 1.5px solid #4c1d95;">
                <div class="fw-bold text-uppercase" style="font-size: 10.5pt; color: #1e293b; letter-spacing: 0.4px;">
                    College of Computer Studies — Official OJT Daily Time Record (DTR)
                </div>
            </div>

            {{-- Trainee & Placement Info Meta Bar --}}
            <div class="d-flex justify-content-between align-items-center mb-2 px-1 print-meta-bar" style="font-size: 8pt; line-height: 1.35;">
                <div>
                    <div><strong>Trainee Name:</strong> {{ auth()->user()->full_name ?? (auth()->user()->fname . ' ' . auth()->user()->lname) }}</div>
                    <div><strong>Student Number:</strong> {{ auth()->user()->ojtInfo?->student_number ?? 'N/A' }} &nbsp;|&nbsp; <strong>Program:</strong> {{ auth()->user()->ojtInfo?->course ?? 'BSIT' }}</div>
                    <div><strong>Company Assignment:</strong> {{ $printCompanyName }}</div>
                </div>
                <div class="text-end">
                    <div><strong>Total Rendered Hours:</strong> <span class="fw-bold">{{ formatHoursMinutes($totalHours ?? 0) }}</span></div>
                    <div><strong>Required Hours:</strong> {{ auth()->user()->ojtInfo?->required_hours ?? 720 }} hrs</div>
                    <div><strong>Date Printed:</strong> {{ date('F d, Y') }}</div>
                </div>
            </div>

            {{-- Compact Printable DTR Table --}}
            <table class="table-print-dtr">
                <thead>
                    <tr>
                        <th style="width: 6%;">#</th>
                        <th style="width: 16%;">Date</th>
                        <th style="width: 12%;">Day</th>
                        <th style="width: 14%;">AM In</th>
                        <th style="width: 14%;">AM Out</th>
                        <th style="width: 14%;">PM In</th>
                        <th style="width: 14%;">PM Out</th>
                        <th style="width: 10%;">Hrs</th>
                    </tr>
                </thead>
                <tbody>
                    @php $rowNum = 1; @endphp
                    @forelse($printRecords as $record)
                        <tr>
                            <td class="text-center">{{ $rowNum++ }}</td>
                            <td><strong>{{ $record->record_date->format('M d, Y') }}</strong></td>
                            <td>{{ $record->record_date->format('D') }}</td>
                            <td class="text-center">{{ $record->time_in ? $record->time_in->format('h:i A') : '—' }}</td>
                            <td class="text-center">{{ $record->time_out ? $record->time_out->format('h:i A') : '—' }}</td>
                            <td class="text-center">{{ $record->pm_time_in ? $record->pm_time_in->format('h:i A') : '—' }}</td>
                            <td class="text-center">{{ $record->pm_time_out ? $record->pm_time_out->format('h:i A') : '—' }}</td>
                            <td class="text-center fw-bold">{{ formatHoursMinutes($record->hours_worked) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-3">No DTR entries with rendered hours yet.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr style="background-color: #f8fafc; font-weight: bold;">
                        <td colspan="7" class="text-end" style="padding: 4px 6px;">TOTAL VERIFIED HOURS RENDERED:</td>
                        <td class="text-center" style="padding: 4px 6px;">{{ formatHoursMinutes($totalHours ?? 0) }}</td>
                    </tr>
                </tfoot>
            </table>

            {{-- Signature Verification Block --}}
            <div class="print-signatures-block mt-4 pt-3">
                <div class="row text-center" style="font-size: 8.5pt;">
                    <div class="col-6">
                        <div class="mb-4">Prepared & Certified by:</div>
                        <div class="fw-bold border-bottom border-dark d-inline-block px-4 pb-1" style="min-width: 200px;">
                            {{ auth()->user()->full_name ?? (auth()->user()->fname . ' ' . auth()->user()->lname) }}
                        </div>
                        <div class="text-muted mt-1" style="font-size: 7.5pt;">Student Trainee Signature over Printed Name</div>
                    </div>
                    <div class="col-6">
                        <div class="mb-4">Verified & Approved by:</div>
                        <div class="fw-bold border-bottom border-dark d-inline-block px-4 pb-1" style="min-width: 200px;">
                            {{ $printCoordinatorName }}
                        </div>
                        <div class="text-muted mt-1" style="font-size: 7.5pt;">Company Coordinator Signature over Printed Name</div>
                    </div>
                </div>
            </div>
        </div>

    @else
        <div class="card">
            <div class="card-body text-center py-5">
                <div class="empty-state">
                    <i class="bi bi-calendar-x" style="font-size:3rem;color:#ccc;"></i>
                    <p class="text-muted mt-3"><strong>No DTR entries yet</strong></p>
                    <small class="text-secondary">Start logging your time by clocking in for the first time today</small>
                    <div class="mt-4 d-flex gap-2 justify-content-center flex-wrap">
                        @if(!isset($hasCompany) || $hasCompany)
                            <a href="{{ route('student.dtr.create') }}" class="btn btn-primary">
                                <i class="bi bi-plus-circle"></i> {{ now()->format('H:i') >= '13:00' ? 'PM Clock In' : 'AM Clock In' }}
                            </a>
                            <button type="button" class="btn btn-warning text-dark fw-semibold" onclick="openMissedDtrModal()">
                                <i class="bi bi-clock-fill me-1"></i> Request Missed DTR
                            </button>
                        @else
                            <button class="btn btn-secondary" disabled title="Company assignment required">
                                <i class="bi bi-lock-fill"></i> Awaiting Company Assignment
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

{{-- Modal: Request Missed DTR / Time Adjustment (Option 1) --}}
<div class="modal fade d-print-none" id="missedDtrModal" tabindex="-1" aria-labelledby="missedDtrModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form action="{{ route('student.dtr.missed-request') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header bg-warning-subtle border-bottom">
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0" id="missedDtrModalLabel">
                            <i class="bi bi-clock-history text-warning me-1"></i> Request Missed DTR / Time Adjustment
                        </h5>
                        <small class="text-muted">For missed Time In / Time Out entries (Half-Day or Full-Day) subject to Company Coordinator verification</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="alert alert-info py-2 small mb-3 d-flex align-items-start gap-2">
                        <i class="bi bi-info-circle-fill mt-1 flex-shrink-0"></i>
                        <div>
                            <strong>Note:</strong> Only fill in the time slot(s) you <strong>forgot to log</strong>. Slots that are already <em>Verified</em> cannot be overwritten. This request will be marked as <strong>Pending</strong> until verified and approved by your <strong>Company Coordinator</strong>.
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="missed_record_date" class="form-label fw-bold">DTR Date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="missed_record_date" name="record_date"
                               max="{{ date('Y-m-d') }}" value="{{ old('record_date', date('Y-m-d')) }}"
                               onchange="handleMissedDtrDateChange(this.value)" required>
                        <div id="missedDateCompleteAlert" class="alert alert-danger py-2 px-3 small mt-2 mb-0 d-none">
                            <i class="bi bi-x-circle-fill me-1"></i>
                            This date already has a <strong>complete, verified DTR</strong> (all 4 time slots) and cannot be selected for a Missed DTR request. Please choose another date.
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <div class="p-3 border rounded bg-light">
                                <div class="fw-bold text-primary small text-uppercase mb-2">
                                    <i class="bi bi-sunrise me-1"></i> Morning Session (AM)
                                </div>
                                <div class="mb-2">
                                    <label for="missed_am_in" class="form-label small fw-semibold mb-1">
                                        AM Time In <span id="badge_am_in" class="badge bg-success ms-1 d-none">✓ Already Verified</span>
                                    </label>
                                    <input type="time" class="form-control" id="missed_am_in" name="am_time_in" value="{{ old('am_time_in') }}">
                                </div>
                                <div>
                                    <label for="missed_am_out" class="form-label small fw-semibold mb-1">
                                        AM Time Out <span id="badge_am_out" class="badge bg-success ms-1 d-none">✓ Already Verified</span>
                                    </label>
                                    <input type="time" class="form-control" id="missed_am_out" name="am_time_out" value="{{ old('am_time_out') }}">
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="p-3 border rounded bg-light">
                                <div class="fw-bold text-warning-emphasis small text-uppercase mb-2">
                                    <i class="bi bi-sun me-1"></i> Afternoon Session (PM)
                                </div>
                                <div class="mb-2">
                                    <label for="missed_pm_in" class="form-label small fw-semibold mb-1">
                                        PM Time In <span id="badge_pm_in" class="badge bg-success ms-1 d-none">✓ Already Verified</span>
                                    </label>
                                    <input type="time" class="form-control" id="missed_pm_in" name="pm_time_in" value="{{ old('pm_time_in') }}">
                                </div>
                                <div>
                                    <label for="missed_pm_out" class="form-label small fw-semibold mb-1">
                                        PM Time Out <span id="badge_pm_out" class="badge bg-success ms-1 d-none">✓ Already Verified</span>
                                    </label>
                                    <input type="time" class="form-control" id="missed_pm_out" name="pm_time_out" value="{{ old('pm_time_out') }}">
                                    <div class="form-check mt-2">
                                        <input class="form-check-input" type="checkbox" name="is_overtime" id="missed_is_overtime" value="1" {{ old('is_overtime') ? 'checked' : '' }}>
                                        <label class="form-check-label small fw-semibold" for="missed_is_overtime" style="color:#5b21b6;">
                                            <i class="bi bi-moon-stars-fill me-1"></i> Overtime (Evening Time Out past scheduled end time)
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="missed_reason" class="form-label fw-bold">Reason for Missed DTR <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="missed_reason" name="reason" rows="2"
                                  placeholder="Example: Forgot to clock out at noon / No internet connection at the office..."
                                  required>{{ old('reason') }}</textarea>
                    </div>

                    <div class="mb-2">
                        <label for="missed_proof_file" class="form-label fw-bold">Supporting Proof (Logbook Photo, Workplace Photo, or Accomplishment) <span class="text-danger">*</span></label>
                        <input type="file" class="form-control" id="missed_proof_file" name="proof_file"
                               accept=".jpg,.jpeg,.png,.webp,.pdf" required>
                        <small class="text-muted">Accepted formats: JPG, PNG, WEBP, or PDF (Max 5MB). This will be reviewed by your Company Coordinator to verify your attendance.</small>
                    </div>
                </div>

                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="btnSubmitMissedDtr" class="btn btn-warning text-dark fw-semibold px-4">
                        <i class="bi bi-send-check me-1"></i> Submit for Coordinator Verification
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@php
    $existingDtrMap = [];
    foreach ($allDtrs as $d) {
        $dKey = $d->record_date ? $d->record_date->format('Y-m-d') : null;
        if (!$dKey) continue;
        $isCompleteVerified = !empty($d->time_in) && $d->am_time_in_status === 'verified'
            && !empty($d->time_out) && $d->am_time_out_status === 'verified'
            && !empty($d->pm_time_in) && $d->pm_time_in_status === 'verified'
            && !empty($d->pm_time_out) && $d->pm_time_out_status === 'verified';

        $existingDtrMap[$dKey] = [
            'is_complete'   => $isCompleteVerified,
            'am_in'         => $d->time_in ? $d->time_in->format('H:i') : '',
            'am_in_status'  => $d->am_time_in_status ?? '',
            'am_out'        => $d->time_out ? $d->time_out->format('H:i') : '',
            'am_out_status' => $d->am_time_out_status ?? '',
            'pm_in'         => $d->pm_time_in ? $d->pm_time_in->format('H:i') : '',
            'pm_in_status'  => $d->pm_time_in_status ?? '',
            'pm_out'        => $d->pm_time_out ? $d->pm_time_out->format('H:i') : '',
            'pm_out_status' => $d->pm_time_out_status ?? '',
            'notes'         => $d->notes ?? '',
        ];
    }
@endphp

<script>
const existingDtrByDate = @json($existingDtrMap);

function applyMissedDtrSlotState(amIn = '', amInStatus = '', amOut = '', amOutStatus = '', pmIn = '', pmInStatus = '', pmOut = '', pmOutStatus = '', notes = '') {
    const amInInput = document.getElementById('missed_am_in');
    const amOutInput = document.getElementById('missed_am_out');
    const pmInInput = document.getElementById('missed_pm_in');
    const pmOutInput = document.getElementById('missed_pm_out');
    const reasonInput = document.getElementById('missed_reason');

    const configureSlot = (input, badgeId, val, status) => {
        const badge = document.getElementById(badgeId);
        if (!input) return;
        input.value = val || '';
        if (status === 'verified') {
            input.readOnly = true;
            input.classList.add('bg-secondary-subtle');
            if (badge) badge.classList.remove('d-none');
        } else {
            input.readOnly = false;
            input.classList.remove('bg-secondary-subtle');
            if (badge) badge.classList.add('d-none');
        }
    };

    configureSlot(amInInput, 'badge_am_in', amIn, amInStatus);
    configureSlot(amOutInput, 'badge_am_out', amOut, amOutStatus);
    configureSlot(pmInInput, 'badge_pm_in', pmIn, pmInStatus);
    configureSlot(pmOutInput, 'badge_pm_out', pmOut, pmOutStatus);

    if (reasonInput && notes) {
        reasonInput.value = notes;
    }
}

function handleMissedDtrDateChange(dateStr) {
    const dateInput = document.getElementById('missed_record_date');
    const alertEl = document.getElementById('missedDateCompleteAlert');
    const submitBtn = document.getElementById('btnSubmitMissedDtr');
    const rec = existingDtrByDate[dateStr] || null;

    if (rec && rec.is_complete) {
        if (alertEl) alertEl.classList.remove('d-none');
        if (dateInput) dateInput.classList.add('is-invalid');
        if (submitBtn) submitBtn.disabled = true;
        applyMissedDtrSlotState(rec.am_in, rec.am_in_status, rec.am_out, rec.am_out_status, rec.pm_in, rec.pm_in_status, rec.pm_out, rec.pm_out_status, rec.notes);
        return false;
    }

    if (alertEl) alertEl.classList.add('d-none');
    if (dateInput) dateInput.classList.remove('is-invalid');
    if (submitBtn) submitBtn.disabled = false;

    if (rec) {
        applyMissedDtrSlotState(rec.am_in, rec.am_in_status, rec.am_out, rec.am_out_status, rec.pm_in, rec.pm_in_status, rec.pm_out, rec.pm_out_status, rec.notes);
    } else {
        applyMissedDtrSlotState('', '', '', '', '', '', '', '', '');
    }
    return true;
}

function openMissedDtrModal(dateStr = '', amIn = '', amInStatus = '', amOut = '', amOutStatus = '', pmIn = '', pmInStatus = '', pmOut = '', pmOutStatus = '', notes = '') {
    const dateInput = document.getElementById('missed_record_date');
    const targetDate = dateStr || '{{ date("Y-m-d") }}';

    if (dateInput) dateInput.value = targetDate;

    if (dateStr) {
        const alertEl = document.getElementById('missedDateCompleteAlert');
        const submitBtn = document.getElementById('btnSubmitMissedDtr');
        const rec = existingDtrByDate[targetDate] || null;
        if (rec && rec.is_complete) {
            if (alertEl) alertEl.classList.remove('d-none');
            if (dateInput) dateInput.classList.add('is-invalid');
            if (submitBtn) submitBtn.disabled = true;
        } else {
            if (alertEl) alertEl.classList.add('d-none');
            if (dateInput) dateInput.classList.remove('is-invalid');
            if (submitBtn) submitBtn.disabled = false;
        }
        applyMissedDtrSlotState(amIn, amInStatus, amOut, amOutStatus, pmIn, pmInStatus, pmOut, pmOutStatus, notes);
    } else {
        handleMissedDtrDateChange(targetDate);
    }

    const modalEl = document.getElementById('missedDtrModal');
    if (modalEl && typeof bootstrap !== 'undefined') {
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    }
}
</script>

{{-- Enhanced Print Stylesheet --}}
<style>
@media print {
    /* Hide screen-only layouts */
    .sidebar,
    .topbar,
    .sidebar-overlay,
    .app-shell > *:not(.app-main),
    .btn,
    .stat-card,
    .alert,
    nav,
    .pagination,
    .d-print-none {
        display: none !important;
    }

    /* Page configuration: Standard A4 Portrait */
    @page {
        size: A4 portrait;
        margin: 10mm 8mm 10mm 8mm;
    }

    html, body {
        background: #fff !important;
        color: #000 !important;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif !important;
        font-size: 8pt !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
    }

    .app-shell, .app-main, .app-content, .container-fluid {
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
    }

    .d-none.d-print-block {
        display: block !important;
    }

    /* Table styling for ultra-compact, crisp printing */
    .table-print-dtr {
        width: 100% !important;
        max-width: 100% !important;
        min-width: 0 !important;
        table-layout: fixed !important;
        border-collapse: collapse !important;
        margin-top: 4px !important;
        margin-bottom: 8px !important;
        font-size: 7.8pt !important;
    }

    .table-print-dtr thead {
        display: table-header-group !important;
    }

    .table-print-dtr tr {
        page-break-inside: avoid !important;
    }

    .table-print-dtr th {
        background-color: #f1f5f9 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
        color: #0f172a !important;
        font-weight: 700 !important;
        text-transform: uppercase !important;
        font-size: 7.2pt !important;
        letter-spacing: 0.3px !important;
        border: 1px solid #334155 !important;
        padding: 4px 4px !important;
        text-align: center !important;
        vertical-align: middle !important;
    }

    .table-print-dtr td {
        border: 1px solid #475569 !important;
        padding: 3.5px 4px !important;
        font-size: 7.8pt !important;
        line-height: 1.15 !important;
        color: #000 !important;
        vertical-align: middle !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        white-space: nowrap !important;
    }

    .table-print-dtr tfoot td {
        border-top: 1.5px solid #0f172a !important;
        border-bottom: 1.5px solid #0f172a !important;
        background-color: #f8fafc !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
        font-weight: bold !important;
        font-size: 7.8pt !important;
    }

    .print-signatures-block {
        page-break-inside: avoid !important;
        margin-top: 18px !important;
    }
}
</style>
@endsection
