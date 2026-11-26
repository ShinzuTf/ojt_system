<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentDashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        
        // Get placement - check both placements and ojtInfo
        $placement = $user->placements()->with(['company', 'supervisor', 'coordinator'])->latest()->first();
        if (!$placement && $user->ojtInfo) {
            // If no formal placement record, use ojtInfo for display
            $placement = $user->ojtInfo;
        }
        
        $hoursLogged = $user->dailyTimeRecords()
            ->verified()
            ->get()
            ->sum(function($dtr) { return $dtr->hours_worked ?? 0; });
        
        // Get today's DTR
        $todayDtr = $user->dailyTimeRecords()->whereDate('record_date', now())->first();
        
        // Get company evaluations received by student (exclude admin-only evaluations)
        $evaluations = $user->evaluationsReceived()
            ->with('supervisor')
            ->latest('evaluation_date')
            ->get()
            ->filter(fn($eval) => $eval->isCompanyEvaluation())
            ->values();

        // Get stats
        $stats = [
            'dtrCount' => $user->dailyTimeRecords()->count(),
            'reportCount' => $user->submittedReports()->count(),
            'evaluationCount' => $evaluations->count(),
            'issueCount' => $user->reportedIssues()->count(),
            'hoursLogged' => $hoursLogged,
        ];
        
        $recentReports = $user->submittedReports()->latest()->take(5)->get();

        return view('student.dashboard-new', [
            'placement' => $placement,
            'todayDtr' => $todayDtr,
            'stats' => $stats,
            'dtrCount' => $stats['dtrCount'],
            'reportCount' => $stats['reportCount'],
            'evaluationCount' => $stats['evaluationCount'],
            'evaluations' => $evaluations,
            'issueCount' => $stats['issueCount'],
            'hoursLogged' => $hoursLogged,
            'recentReports' => $recentReports,
        ]);
    }
}
