<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    /**
     * Display activity logs with filters
     */
    public function index(Request $request)
    {
        $query = ActivityLog::with('user', 'targetUser')
            ->whereHas('user', function ($q) {
                $q->whereIn('role', ['student', 'coordinator', 'school_coordinator', 'supervisor', 'admin']);
            })
            ->orderBy('created_at', 'desc');

        // Filter by activity type
        if ($request->has('activity') && $request->activity) {
            $query->where('activity', $request->activity);
        }

        // Filter by module
        if ($request->has('module') && $request->module) {
            $query->where('module', $request->module);
        }

        // Filter by user
        if ($request->has('user_id') && $request->user_id) {
            $query->where('user_id', $request->user_id);
        }

        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        // Filter by date range
        if ($request->has('from_date') && $request->from_date) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->has('to_date') && $request->to_date) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        // Filter by recent days
        if ($request->has('days') && $request->days && !$request->has('from_date')) {
            $query->where('created_at', '>=', now()->subDays($request->days));
        }

        $activities = $query->paginate(50);
        $users = User::whereIn('role', ['student', 'coordinator', 'school_coordinator', 'supervisor', 'admin'])->orderBy('fname')->get();
        
        // Get available activity types
        $activityTypes = ActivityLog::select('activity')
            ->distinct()
            ->orderBy('activity')
            ->pluck('activity');

        // Get available modules
        $modules = ActivityLog::select('module')
            ->distinct()
            ->orderBy('module')
            ->pluck('module');

        return view('admin.activity-logs.index', compact(
            'activities',
            'users',
            'activityTypes',
            'modules'
        ));
    }

    /**
     * Show activity log details
     */
    public function show($id)
    {
        $activity = ActivityLog::with('user', 'targetUser')->findOrFail($id);
        return view('admin.activity-logs.show', compact('activity'));
    }

    /**
     * Get login activity report
     */
    public function loginReport(Request $request)
    {
        $query = ActivityLog::where('activity', 'user_login')
            ->with('user')
            ->orderBy('created_at', 'desc');

        // Filter by date range
        if ($request->has('from_date') && $request->from_date) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->has('to_date') && $request->to_date) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        $logins = $query->paginate(100);
        $loginStats = ActivityLog::where('activity', 'user_login')
            ->selectRaw('DATE(created_at) as date, COUNT(*) as total, SUM(CASE WHEN status = "success" THEN 1 ELSE 0 END) as successful')
            ->recent(30)
            ->groupBy('date')
            ->orderBy('date', 'desc')
            ->get();

        return view('admin.activity-logs.login-report', compact('logins', 'loginStats'));
    }

    /**
     * Get document generation report
     */
    public function documentReport(Request $request)
    {
        $query = ActivityLog::where('activity', 'document_generated')
            ->with('user', 'targetUser')
            ->orderBy('created_at', 'desc');

        // Filter by date range
        if ($request->has('from_date') && $request->from_date) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->has('to_date') && $request->to_date) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        $documents = $query->paginate(100);

        // Document generation stats
        $stats = ActivityLog::where('activity', 'like', 'document_%')
            ->selectRaw('activity, COUNT(*) as count')
            ->recent(30)
            ->groupBy('activity')
            ->get();

        return view('admin.activity-logs.document-report', compact('documents', 'stats'));
    }

    /**
     * Get evaluation report
     */
    public function evaluationReport(Request $request)
    {
        $query = ActivityLog::where('activity', 'like', 'evaluation_%')
            ->with('user', 'targetUser')
            ->orderBy('created_at', 'desc');

        // Filter by date range
        if ($request->has('from_date') && $request->from_date) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->has('to_date') && $request->to_date) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        $evaluations = $query->paginate(100);

        // Evaluation stats
        $stats = ActivityLog::where('activity', 'like', 'evaluation_%')
            ->selectRaw('activity, COUNT(*) as count')
            ->recent(30)
            ->groupBy('activity')
            ->get();

        return view('admin.activity-logs.evaluation-report', compact('evaluations', 'stats'));
    }

    /**
     * Get user management report
     */
    public function userManagementReport(Request $request)
    {
        $query = ActivityLog::where('module', 'admin')
            ->with('user', 'targetUser')
            ->orderBy('created_at', 'desc');

        // Filter by date range
        if ($request->has('from_date') && $request->from_date) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->has('to_date') && $request->to_date) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        $activities = $query->paginate(100);

        // Stats by activity
        $stats = ActivityLog::where('module', 'admin')
            ->selectRaw('activity, COUNT(*) as count')
            ->recent(30)
            ->groupBy('activity')
            ->get();

        return view('admin.activity-logs.user-management-report', compact('activities', 'stats'));
    }

    /**
     * Export activity logs to printable HTML / PDF
     */
    public function export(Request $request)
    {
        $query = ActivityLog::with('user', 'targetUser');

        if ($request->has('activity') && $request->activity) {
            $query->where('activity', $request->activity);
        }

        if ($request->has('module') && $request->module) {
            $query->where('module', $request->module);
        }

        if ($request->has('from_date') && $request->from_date) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->has('to_date') && $request->to_date) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        $activities = $query->orderBy('created_at', 'desc')->get();
        $timestamp = now()->format('F j, Y \a\t g:i A');

        $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Activity Audit Logs PDF Export</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; color: #333; }
        h1 { color: #5b21b6; text-align: center; margin-bottom: 5px; }
        p.sub { text-align: center; color: #6b7280; margin-top: 0; margin-bottom: 20px; font-size: 14px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; font-size: 13px; }
        th { background-color: #5b21b6; color: white; padding: 10px; text-align: left; }
        td { padding: 8px 10px; border-bottom: 1px solid #e5e7eb; }
        tr:nth-child(even) { background-color: #f9fafb; }
        .footer { text-align: center; color: #9ca3af; font-size: 12px; margin-top: 30px; }
        .no-print-bar { background: #f3f4f6; padding: 12px; text-align: center; margin-bottom: 20px; border-radius: 8px; }
        .btn-act { background: #5b21b6; color: white; border: none; padding: 8px 16px; border-radius: 6px; font-weight: 600; cursor: pointer; margin: 0 4px; text-decoration: none; }
        .btn-sec { background: #4b5563; color: white; border: none; padding: 8px 16px; border-radius: 6px; font-weight: 600; cursor: pointer; margin: 0 4px; }
    </style>
</head>
<body>
    <div class="no-print-bar" id="actionHeader">
        <span>📄 <strong>PDF Export Ready</strong></span>
        <button class="btn-act" onclick="triggerPdfSave()">Download PDF File</button>
        <button class="btn-sec" onclick="window.print()">Print Page</button>
    </div>
    <div id="pdfContent">
        <h1>PHILCST CCS OJT System</h1>
        <p class="sub">Activity Audit Logs — Generated on {$timestamp}</p>
        <table>
            <thead>
                <tr>
                    <th>Date & Time</th>
                    <th>User</th>
                    <th>Activity</th>
                    <th>Target User</th>
                    <th>IP Address</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
HTML;

        foreach ($activities as $activity) {
            $date = $activity->created_at->format('M d, Y H:i:s');
            $user = htmlspecialchars($activity->user?->email ?? 'System');
            $act = htmlspecialchars(str_replace('_', ' ', $activity->activity));
            $target = htmlspecialchars($activity->targetUser?->email ?? '—');
            $ip = htmlspecialchars($activity->ip_address ?? '—');
            $status = htmlspecialchars($activity->status);

            $html .= "<tr><td>{$date}</td><td>{$user}</td><td>{$act}</td><td>{$target}</td><td>{$ip}</td><td>{$status}</td></tr>";
        }

        $html .= <<<HTML2
            </tbody>
        </table>
        <div class="footer"><p>Confidential Audit Trail — PHILCST CCS OJT System</p></div>
    </div>
    <script>
        function triggerPdfSave() {
            const element = document.getElementById('pdfContent');
            const opt = {
                margin:       [0.4, 0.4, 0.4, 0.4],
                filename:     'Activity_Audit_Logs.pdf',
                image:        { type: 'jpeg', quality: 0.98 },
                html2canvas:  { scale: 2 },
                jsPDF:        { unit: 'in', format: 'letter', orientation: 'landscape' }
            };
            html2pdf().set(opt).from(element).save();
        }
        window.onload = function() {
            setTimeout(triggerPdfSave, 500);
        };
    </script>
</body>
</html>
HTML2;

        return response($html, 200, ['Content-Type' => 'text/html; charset=utf-8']);
    }
}
