@extends('layouts.app')

@section('title', 'Activity Logs')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}">Dashboard</a>
    <span>›</span>
    <span class="current">Activity Logs</span>
@endsection

@section('content')
{{-- Print-only Document Title (Under Official PHILCST Letterhead Header) --}}
<div class="print-only-header" style="display:none;">
    <div style="text-align:center; margin-bottom:10px; border-bottom:1.5px solid #4c1d95; padding-bottom:6px;">
        <div style="font-size:10.5pt; font-weight:800; color:#1e293b; text-transform:uppercase; letter-spacing:0.4px;">College of Computer Studies — Activity Audit Trail Logs</div>
        <div style="font-size:7.5pt; color:#64748b; margin-top:2px;">
            Printed on {{ now()->format('F j, Y h:i A') }} &bull; Total Filtered Logs: {{ $activities->total() ?? $activities->count() }}
        </div>
    </div>
</div>

<div class="page-header-row no-print">
    <div class="page-header">
        <h1 class="page-title">Activity Logs</h1>
        <p class="page-subtitle">Audit trail of system activities and user actions</p>
    </div>
    <div class="page-header-actions" style="display:flex; gap:8px;">
        <button type="button" class="btn btn-secondary" onclick="window.print()" title="Print activity logs">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
            Print
        </button>
        <button type="button" class="btn btn-secondary" onclick="downloadPDF('.table-responsive, table', 'Activity_Audit_Logs.pdf', 'Activity Audit Trail Logs', 'landscape')" title="Save / Download as PDF">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 10v6m0 0l-3-3m3 3l3-3M3 17v3a2 2 0 002 2h14a2 2 0 002-2v-3"/></svg>
            Download PDF
        </button>
    </div>
</div>

{{-- Filters Section --}}
<div class="card mb-3 no-print">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.activity-logs') }}" class="filters-form">
            <div class="filters-grid" style="display: flex; flex-wrap: nowrap; gap: 10px; align-items: flex-end; overflow-x: auto; padding-bottom: 5px;">
                <div class="filter-group" style="flex: 0 0 auto; width: 130px;">
                    <label for="activity" style="font-size: 12px;">Activity Type</label>
                    <select name="activity" id="activity" class="form-select" style="font-size: 13px;">
                        <option value="">All Activities</option>
                        <optgroup label="Authentication">
                            <option value="user_login"    {{ request('activity') === 'user_login'    ? 'selected' : '' }}>User Login</option>
                            <option value="user_logout"   {{ request('activity') === 'user_logout'   ? 'selected' : '' }}>User Logout</option>
                        </optgroup>
                        <optgroup label="Daily Time Record (DTR)">
                            <option value="dtr_submitted" {{ request('activity') === 'dtr_submitted' ? 'selected' : '' }}>DTR Submitted</option>
                            <option value="dtr_approved"  {{ request('activity') === 'dtr_approved'  ? 'selected' : '' }}>DTR Approved</option>
                            <option value="dtr_rejected"  {{ request('activity') === 'dtr_rejected'  ? 'selected' : '' }}>DTR Rejected</option>
                        </optgroup>
                        <optgroup label="Progress Reports">
                            <option value="report_submitted" {{ request('activity') === 'report_submitted' ? 'selected' : '' }}>Report Submitted</option>
                            <option value="report_approved"  {{ request('activity') === 'report_approved'  ? 'selected' : '' }}>Report Approved</option>
                            <option value="report_rejected"  {{ request('activity') === 'report_rejected'  ? 'selected' : '' }}>Report Rejected</option>
                        </optgroup>
                        <optgroup label="Issues">
                            <option value="issue_reported" {{ request('activity') === 'issue_reported' ? 'selected' : '' }}>Issue Reported</option>
                            <option value="issue_resolved" {{ request('activity') === 'issue_resolved' ? 'selected' : '' }}>Issue Resolved</option>
                        </optgroup>
                        <optgroup label="User Management">
                            <option value="student_created"     {{ request('activity') === 'student_created'     ? 'selected' : '' }}>Student Created</option>
                            <option value="student_updated"     {{ request('activity') === 'student_updated'     ? 'selected' : '' }}>Student Updated</option>
                            <option value="student_deactivated" {{ request('activity') === 'student_deactivated' ? 'selected' : '' }}>Student Deactivated</option>
                            <option value="coordinator_created"     {{ request('activity') === 'coordinator_created'     ? 'selected' : '' }}>Coordinator Created</option>
                            <option value="coordinator_updated"     {{ request('activity') === 'coordinator_updated'     ? 'selected' : '' }}>Coordinator Updated</option>
                            <option value="coordinator_deactivated" {{ request('activity') === 'coordinator_deactivated' ? 'selected' : '' }}>Coordinator Deactivated</option>
                            <option value="supervisor_created"     {{ request('activity') === 'supervisor_created'     ? 'selected' : '' }}>Supervisor Created</option>
                            <option value="supervisor_deactivated" {{ request('activity') === 'supervisor_deactivated' ? 'selected' : '' }}>Supervisor Deactivated</option>
                        </optgroup>
                        <optgroup label="OJT / Placement">
                            <option value="ojt_info_updated"       {{ request('activity') === 'ojt_info_updated'       ? 'selected' : '' }}>OJT Info Updated</option>
                            <option value="ojt_account_deactivated"{{ request('activity') === 'ojt_account_deactivated'? 'selected' : '' }}>OJT Account Deactivated</option>
                            <option value="ojt_account_reactivated"{{ request('activity') === 'ojt_account_reactivated'? 'selected' : '' }}>OJT Account Reactivated</option>
                            <option value="bulk_ojt_deactivation"  {{ request('activity') === 'bulk_ojt_deactivation'  ? 'selected' : '' }}>Bulk OJT Deactivation</option>
                        </optgroup>
                        <optgroup label="📊 Evaluations & Documents">
                            <option value="evaluation_created"   {{ request('activity') === 'evaluation_created'   ? 'selected' : '' }}>Evaluation Created</option>
                            <option value="evaluation_submitted" {{ request('activity') === 'evaluation_submitted' ? 'selected' : '' }}>Evaluation Submitted</option>
                            <option value="evaluation_updated"   {{ request('activity') === 'evaluation_updated'   ? 'selected' : '' }}>Evaluation Updated</option>
                            <option value="document_generated"   {{ request('activity') === 'document_generated'   ? 'selected' : '' }}>Document Generated</option>
                            <option value="document_submitted"   {{ request('activity') === 'document_submitted'   ? 'selected' : '' }}>Document Submitted</option>
                            <option value="document_approved"    {{ request('activity') === 'document_approved'    ? 'selected' : '' }}>Document Approved</option>
                            <option value="document_rejected"    {{ request('activity') === 'document_rejected'    ? 'selected' : '' }}>Document Rejected</option>
                        </optgroup>
                    </select>
                </div>

                <div class="filter-group" style="flex: 0 0 auto; width: 120px;">
                    <label for="user_id" style="font-size: 12px;">User</label>
                    <select name="user_id" id="user_id" class="form-select" style="font-size: 13px;">
                        <option value="">All Users</option>
                        @foreach($users as $user)
                            <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>
                                {{ $user->short_name }} ({{ $user->role }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-group" style="flex: 0 0 auto; width: 120px;">
                    <label for="days" style="font-size: 12px;">Date Range</label>
                    <select name="days" id="days" class="form-select" style="font-size: 13px;">
                        <option value="">Custom Range</option>
                        <option value="1" {{ request('days') === '1' ? 'selected' : '' }}>Last 24 Hours</option>
                        <option value="7" {{ request('days') === '7' ? 'selected' : '' }}>Last 7 Days</option>
                        <option value="30" {{ request('days') === '30' ? 'selected' : '' }}>Last 30 Days</option>
                        <option value="90" {{ request('days') === '90' ? 'selected' : '' }}>Last 90 Days</option>
                    </select>
                </div>

                <div class="filter-group" style="flex: 0 0 auto; width: 105px;">
                    <label for="from_date" style="font-size: 12px;">From</label>
                    <input type="date" name="from_date" id="from_date" class="form-control" style="font-size: 13px;" value="{{ request('from_date') }}">
                </div>

                <div class="filter-group" style="flex: 0 0 auto; width: 105px;">
                    <label for="to_date" style="font-size: 12px;">To</label>
                    <input type="date" name="to_date" id="to_date" class="form-control" style="font-size: 13px;" value="{{ request('to_date') }}">
                </div>

                <div class="filter-actions" style="display:flex; align-items:flex-end; gap:6px; flex: 0 0 auto;">
                    <button type="submit" class="btn btn-primary btn-sm" style="padding: 6px 12px; font-size: 13px;">
                        <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                        Filter
                    </button>
                    <a href="{{ route('admin.activity-logs') }}" class="btn btn-ghost btn-sm" style="padding: 6px 12px; font-size: 13px;">Reset</a>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Activity Logs Table --}}
<div class="card activity-logs-card" style="border: 1px solid #ddd; box-shadow: 0 1px 3px rgba(0,0,0,0.08);">
    <div class="card-header-print-hide" style="background: #f5f5f5; padding: 16px; border-bottom: 1px solid #ddd;">
        <h3 style="margin: 0; font-size: 14px; font-weight: 600; color: #333;">Activity Audit Log</h3>
    </div>
    <div class="card-body" style="padding:0;">
        <div class="table-wrapper">
            <table class="activity-logs-table" style="width: 100%; border-collapse: collapse; font-size: 13px; line-height: 1.6;">
                <thead>
                    <tr style="background: #f9f9f9; border-bottom: 2px solid #999;">
                        <th class="col-timestamp" style="padding: 12px 14px; text-align: left; font-weight: 600; color: #333; border-right: 1px solid #ddd; width: 16%;">Timestamp</th>
                        <th class="col-user" style="padding: 12px 14px; text-align: left; font-weight: 600; color: #333; border-right: 1px solid #ddd; width: 21%;">User</th>
                        <th class="col-activity" style="padding: 12px 14px; text-align: left; font-weight: 600; color: #333; border-right: 1px solid #ddd; width: 17%;">Activity</th>
                        <th class="col-affected" style="padding: 12px 14px; text-align: left; font-weight: 600; color: #333; border-right: 1px solid #ddd; width: 21%;">Affected User</th>
                        <th class="col-ip" style="padding: 12px 14px; text-align: left; font-weight: 600; color: #333; border-right: 1px solid #ddd; width: 13%;">IP Address</th>
                        <th class="col-status" style="padding: 12px 14px; text-align: center; font-weight: 600; color: #333; width: 12%;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($activities as $activity)
                    <tr style="border-bottom: 1px solid #e0e0e0;">
                        <td class="col-timestamp" style="padding: 10px 14px; border-right: 1px solid #e8e8e8; color: #555; font-family: 'Courier New', monospace; font-size: 12px;">{{ $activity->created_at->format('M d, Y H:i:s') }}</td>
                        <td class="col-user" style="padding: 10px 14px; border-right: 1px solid #e8e8e8; color: #333;">
                            <div class="user-name" style="font-weight: 500;">{{ $activity->user?->short_name ?? 'System' }}</div>
                            <div class="user-email" style="font-size: 11px; color: #999;">{{ $activity->user?->email ?? '—' }}</div>
                        </td>
                        <td class="col-activity" style="padding: 10px 14px; border-right: 1px solid #e8e8e8; color: #333; text-transform: capitalize;">
                            @php
                                $badgeColor = match(true) {
                                    str_starts_with($activity->activity, 'dtr_')    => '#1d4ed8',
                                    str_starts_with($activity->activity, 'report_') => '#6d28d9',
                                    str_starts_with($activity->activity, 'issue_')  => '#b45309',
                                    str_starts_with($activity->activity, 'user_login') || str_starts_with($activity->activity, 'user_logout') => '#065f46',
                                    str_starts_with($activity->activity, 'evaluation_') => '#be185d',
                                    str_starts_with($activity->activity, 'document_') => '#0369a1',
                                    default => '#374151',
                                };
                            @endphp
                            <span class="activity-badge" style="background: {{ $badgeColor }}18; color: {{ $badgeColor }}; border: 1px solid {{ $badgeColor }}40; border-radius: 4px; padding: 2px 7px; font-size: 11px; font-weight: 600; white-space: nowrap;">
                                {{ str_replace('_', ' ', $activity->activity) }}
                            </span>
                        </td>
                        <td class="col-affected" style="padding: 10px 14px; border-right: 1px solid #e8e8e8; color: #333;">
                            @if($activity->targetUser)
                                <div class="user-name" style="font-weight: 500;">{{ $activity->targetUser->short_name }}</div>
                                <div class="user-email" style="font-size: 11px; color: #999;">{{ $activity->targetUser->email }}</div>
                            @else
                                <span style="color: #999;">—</span>
                            @endif
                        </td>
                        <td class="col-ip" style="padding: 10px 14px; border-right: 1px solid #e8e8e8; color: #555; font-family: 'Courier New', monospace; font-size: 11px;">
                            {{ $activity->ip_address ?? '—' }}
                        </td>
                        <td class="col-status" style="padding: 10px 14px; color: #333; font-weight: 500; text-align: center;">
                            @if($activity->status === 'success')
                                <span style="color: #228B22;">✓ Success</span>
                            @elseif($activity->status === 'failed')
                                <span style="color: #D32F2F;">✕ Failed</span>
                            @else
                                <span style="color: #F57C00;">◐ Pending</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" style="padding: 24px; text-align: center; color: #999;">No activities found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Pagination --}}
@if($activities->hasPages())
<div class="no-print" style="display:flex; justify-content:center; margin-top:24px; gap:8px;">
    @if($activities->onFirstPage())
        <button class="btn btn-sm" disabled style="opacity:0.5;">← Previous</button>
    @else
        <a href="{{ $activities->previousPageUrl() }}" class="btn btn-sm">← Previous</a>
    @endif

    @foreach($activities->getUrlRange(max(1, $activities->currentPage() - 2), min($activities->lastPage(), $activities->currentPage() + 2)) as $page => $url)
        @if($page == $activities->currentPage())
            <button class="btn btn-sm active" style="background:var(--blue-600); color:white;">{{ $page }}</button>
        @else
            <a href="{{ $url }}" class="btn btn-sm">{{ $page }}</a>
        @endif
    @endforeach

    @if($activities->hasMorePages())
        <a href="{{ $activities->nextPageUrl() }}" class="btn btn-sm">Next →</a>
    @else
        <button class="btn btn-sm" disabled style="opacity:0.5;">Next →</button>
    @endif
</div>
@endif

<style>
@media print {
    /* 1. Page Setup: Standard Portrait with balanced margins */
    @page {
        size: portrait;
        margin: 8mm 6mm 10mm 6mm;
    }

    /* 2. Hide unwanted web elements */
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
    .filters-form,
    .card-header-print-hide,
    .pagination,
    button,
    .btn {
        display: none !important;
    }

    /* 3. Show institutional header cleanly */
    .print-only-header {
        display: block !important;
        margin-bottom: 10px !important;
    }

    /* 4. Table container resets */
    .card,
    .activity-logs-card,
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

    /* 5. Fixed Table Layout fitting 100% exact width */
    table.activity-logs-table {
        width: 100% !important;
        max-width: 100% !important;
        table-layout: fixed !important;
        border-collapse: collapse !important;
        margin: 0 !important;
        page-break-inside: auto;
    }

    table.activity-logs-table thead {
        display: table-header-group !important;
    }

    table.activity-logs-table tr {
        page-break-inside: avoid !important;
        page-break-after: auto !important;
    }

    table.activity-logs-table th,
    table.activity-logs-table tbody td {
        border: 1px solid #94a3b8 !important;
        padding: 4px 5px !important;
        line-height: 1.25 !important;
        vertical-align: middle !important;
        box-sizing: border-box !important;
    }

    table.activity-logs-table tfoot td {
        height: 135px !important;
        border: 0 none transparent !important;
        background: transparent !important;
        padding: 0 !important;
    }

    table.activity-logs-table th {
        background-color: #f1f5f9 !important;
        color: #0f172a !important;
        font-size: 7.5pt !important;
        font-weight: 700 !important;
        text-transform: uppercase !important;
        letter-spacing: 0.3px !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    table.activity-logs-table td {
        font-size: 7.5pt !important;
        color: #1e293b !important;
    }

    /* Column-specific widths for 100% fit on Portrait */
    table.activity-logs-table th.col-timestamp,
    table.activity-logs-table td.col-timestamp {
        width: 16% !important;
        font-size: 7pt !important;
        white-space: normal !important;
        word-break: break-word !important;
    }

    table.activity-logs-table th.col-user,
    table.activity-logs-table td.col-user {
        width: 21% !important;
        word-break: break-word !important;
    }

    table.activity-logs-table th.col-activity,
    table.activity-logs-table td.col-activity {
        width: 17% !important;
    }

    table.activity-logs-table th.col-affected,
    table.activity-logs-table td.col-affected {
        width: 21% !important;
        word-break: break-word !important;
    }

    table.activity-logs-table th.col-ip,
    table.activity-logs-table td.col-ip {
        width: 13% !important;
        font-size: 7pt !important;
        word-break: break-all !important;
    }

    table.activity-logs-table th.col-status,
    table.activity-logs-table td.col-status {
        width: 12% !important;
        text-align: center !important;
        white-space: nowrap !important;
    }

    .activity-badge {
        font-size: 6.5pt !important;
        padding: 1.5px 4px !important;
        border-radius: 3px !important;
        display: inline-block !important;
        line-height: 1.2 !important;
        white-space: normal !important;
        word-break: break-word !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    .user-name {
        font-weight: 600 !important;
        font-size: 7.5pt !important;
        color: #0f172a !important;
        line-height: 1.2 !important;
    }

    .user-email {
        font-size: 6.5pt !important;
        color: #475569 !important;
        word-break: break-all !important;
        line-height: 1.1 !important;
    }
}
</style>

@endsection
