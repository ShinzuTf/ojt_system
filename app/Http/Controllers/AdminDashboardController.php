<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\ActivityLog;
use App\Models\OjtPlacement;
use App\Models\Issue;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    public function index()
    {
        // System-wide user statistics
        $totalUsers = User::count();
        $totalCompanies = User::where('role', 'supervisor')->distinct('company_name')->count();
        
        $usersByRole = [
            'student' => User::where('role', 'student')->count(),
            'supervisor' => User::where('role', 'supervisor')->count(),
            'coordinator' => User::where('role', 'coordinator')->count(),
            'school_coordinator' => User::where('role', 'school_coordinator')->count(),
            'admin' => User::where('role', 'admin')->count(),
        ];
        
        $recentCompanies = User::where('role', 'supervisor')
            ->distinct('company_name')
            ->select('company_name', 'company_id')
            ->latest()
            ->take(5)
            ->get();
        
        // OJT Monitoring Statistics (Coordinator-level data)
        $studentCount = User::where('role', 'student')->count();
        $activePlacementCount = OjtPlacement::where('status', 'active')->count();
        $openIssueCount = Issue::whereNotIn('status', ['resolved', 'closed'])->count();
        
        // Get at-risk students (less than 80% progress and time running out)
        $placements = OjtPlacement::where('status', 'active')->with(['student.ojtInfo', 'company', 'supervisor'])->get();
        $atRiskStudents = $placements->filter(function($p) {
            $progress = $p->getProgressPercentage();
            $daysRemaining = $p->getDaysRemaining();
            return $progress < 80 && $daysRemaining < 14;
        })->map(function($p) {
            $p->student->totalHours = $p->student->dailyTimeRecords()
                ->get()
                ->sum(function($dtr) { return $dtr->hours_worked ?? 0; });
            $p->student->currentPlacement = $p;
            return $p->student;
        });
        
        $onTrackCount = $placements->filter(function($p) {
            return $p->getProgressPercentage() >= 80;
        })->count();
        
        $reportCount = \App\Models\Report::count();
        $resolvedIssueCount = Issue::where('status', 'resolved')->count();
        $avgCompletion = $placements->avg(function($p) { return $p->getProgressPercentage(); }) ?? 0;
        
        $pendingIssues = Issue::whereNotIn('status', ['resolved', 'closed'])->latest()->take(5)->get();
        
        // Activity stats for today
        $today = now()->toDateString();
        $dtrToday = \App\Models\DailyTimeRecord::whereDate('record_date', $today)->count();
        $reportsToday = \App\Models\Report::whereDate('created_at', $today)->count();
        $issuesReportedToday = \App\Models\Issue::whereDate('created_at', $today)->count();
        $approvalsToday = \App\Models\Report::whereDate('reviewed_at', $today)->count();
        
        $recentLogs = ActivityLog::with('user')->latest()->take(5)->get();
        
        return view('admin.dashboard-new', [
            // System stats
            'totalUsers' => $totalUsers,
            'totalCompanies' => $totalCompanies,
            'systemHealth' => 100,
            'usersByRole' => $usersByRole,
            'recentCompanies' => $recentCompanies,
            'dtrToday' => $dtrToday,
            'reportsToday' => $reportsToday,
            'issuesReportedToday' => $issuesReportedToday,
            'approvalsToday' => $approvalsToday,
            'recentLogs' => $recentLogs,
            
            // OJT Monitoring stats
            'studentCount' => $studentCount,
            'activePlacementCount' => $activePlacementCount,
            'openIssueCount' => $openIssueCount,
            'atRiskStudents' => $atRiskStudents,
            'onTrackCount' => $onTrackCount,
            'reportCount' => $reportCount,
            'resolvedIssueCount' => $resolvedIssueCount,
            'avgCompletion' => $avgCompletion,
            'pendingIssues' => $pendingIssues,
        ]);
    }
}
