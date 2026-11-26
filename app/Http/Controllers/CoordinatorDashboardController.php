<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\OjtPlacement;
use App\Models\Issue;
use App\Models\DailyTimeRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CoordinatorDashboardController extends Controller
{
    public function index()
    {
        // Get system-wide stats (excluding cancelled/transferred-out placements)
        $assignedPlacements = OjtPlacement::where('status', '!=', 'cancelled')->where(function ($query) {
            $query->where('coordinator_id', auth()->id())
                ->orWhere('supervisor_id', auth()->id())
                ->orWhere('company_id', auth()->id());
        });
        $assignedStudentIds = (clone $assignedPlacements)->pluck('student_id');
        $studentCount = $assignedStudentIds->count();
        $activePlacementCount = (clone $assignedPlacements)->where('status', 'active')->count();
        $openIssueCount = Issue::whereIn('student_id', $assignedStudentIds)->whereNotIn('status', ['resolved', 'closed'])->count();
        $pendingDtrCount = DailyTimeRecord::whereIn('student_id', $assignedStudentIds)
            ->where('status', 'pending')
            ->count();
        
        // Show every active student assigned to this coordinator.
        $placements = (clone $assignedPlacements)->where('status', 'active')->with('student')->get();
        $assignedStudents = $placements->map(function($p) {
            $p->student->totalHours = $p->student->dailyTimeRecords()
                ->get()
                ->sum(function($dtr) { return $dtr->hours_worked ?? 0; });
            $p->student->currentPlacement = $p;
            return $p->student;
        });
        
        $onTrackCount = $placements->filter(function($p) {
            return $p->getProgressPercentage() >= 80;
        })->count();
        
        $reportCount = \App\Models\Report::whereIn('submitted_by', $assignedStudentIds)->count();
        $resolvedIssueCount = Issue::whereIn('student_id', $assignedStudentIds)->where('status', 'resolved')->count();
        $avgCompletion = $placements->avg(function($p) { return $p->getProgressPercentage(); }) ?? 0;
        
        $pendingIssues = Issue::whereIn('student_id', $assignedStudentIds)->whereNotIn('status', ['resolved', 'closed'])->latest()->take(5)->get();
        
        return view('coordinator.dashboard-new', [
            'studentCount' => $studentCount,
            'activePlacementCount' => $activePlacementCount,
            'openIssueCount' => $openIssueCount,
            'pendingDtrCount' => $pendingDtrCount,
            'atRiskStudents' => $assignedStudents,
            'onTrackCount' => $onTrackCount,
            'reportCount' => $reportCount,
            'resolvedIssueCount' => $resolvedIssueCount,
            'avgCompletion' => $avgCompletion,
            'pendingIssues' => $pendingIssues,
        ]);
    }
}
