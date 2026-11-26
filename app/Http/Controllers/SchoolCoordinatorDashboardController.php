<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\OjtPlacement;
use App\Models\Report;
use App\Models\Issue;
use App\Models\DailyTimeRecord;
use Illuminate\Http\Request;

class SchoolCoordinatorDashboardController extends Controller
{
    public function index()
    {
        // System-wide statistics for School Coordinator
        $studentCount = User::where('role', 'student')->count();
        $activePlacementCount = OjtPlacement::where('status', 'active')->count();
        $pendingReportCount = Report::whereIn('status', ['pending', 'submitted'])->count();
        $openIssueCount = Issue::whereNotIn('status', ['resolved', 'closed'])->count();

        // Placements and completion
        $placements = OjtPlacement::where('status', 'active')->with('student.ojtInfo')->get();

        $avgCompletion = $placements->count() > 0
            ? round($placements->avg(fn($p) => $p->getProgressPercentage()) ?? 0, 1)
            : 0;

        $onTrackCount = $placements->filter(fn($p) => $p->getProgressPercentage() >= 80)->count();

        // At-risk students (less than 80% progress and time running out or < 50% with low days)
        $atRiskStudents = $placements->filter(function ($p) {
            $progress = $p->getProgressPercentage();
            $daysRemaining = $p->getDaysRemaining();
            return ($progress < 80 && $daysRemaining < 14) || ($progress < 50 && $daysRemaining < 30);
        })->map(function ($p) {
            $p->student->totalHours = $p->student->dailyTimeRecords()
                ->verified()
                ->sum('hours_worked');
            $p->student->currentPlacement = $p;
            return $p->student;
        });

        // Recent pending reports
        $pendingReports = Report::whereIn('status', ['pending', 'submitted'])
            ->with('submittedBy.ojtInfo')
            ->latest('created_at')
            ->take(5)
            ->get();

        // Recent open issues
        $pendingIssues = Issue::whereNotIn('status', ['resolved', 'closed'])
            ->with(['student.ojtInfo', 'reportedBy'])
            ->latest('created_at')
            ->take(5)
            ->get();

        // Total hours completed system-wide
        $totalHoursCompleted = DailyTimeRecord::verified()->sum('hours_worked');

        return view('school-coordinator.dashboard', [
            'studentCount' => $studentCount,
            'activePlacementCount' => $activePlacementCount,
            'pendingReportCount' => $pendingReportCount,
            'openIssueCount' => $openIssueCount,
            'avgCompletion' => $avgCompletion,
            'onTrackCount' => $onTrackCount,
            'atRiskStudents' => $atRiskStudents,
            'pendingReports' => $pendingReports,
            'pendingIssues' => $pendingIssues,
            'totalHoursCompleted' => $totalHoursCompleted,
        ]);
    }
}
