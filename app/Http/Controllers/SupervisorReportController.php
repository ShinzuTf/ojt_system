<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SupervisorReportController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        
        $trainees = $user->supervisedPlacements()->get()->pluck('student_id')->toArray();
        $reports = Report::whereIn('submitted_by', $trainees)
            ->where('status', 'submitted')
            ->with('submittedBy')
            ->paginate(20);
        
        return view('supervisor.reports.index', ['reports' => $reports]);
    }

    public function show(Report $report)
    {
        $user = Auth::user();
        
        if (!$user->supervisedPlacements()->where('student_id', $report->submitted_by)->exists()) {
            abort(403);
        }

        return view('supervisor.reports.show', ['report' => $report]);
    }

    public function download(Report $report)
    {
        $user = Auth::user();

        if (!$user->supervisedPlacements()->where('student_id', $report->submitted_by)->exists()) {
            abort(403);
        }

        if (!$report->hasFile()) {
            return back()->with('error', 'Report file attachment was not found on the server.');
        }

        return \Illuminate\Support\Facades\Storage::disk('public')->download(
            $report->file_path, 
            $report->file_name ?? basename($report->file_path)
        );
    }

    public function approve(Report $report)
    {
        $user = Auth::user();
        if (!$user->supervisedPlacements()->where('student_id', $report->submitted_by)->exists()) {
            abort(403);
        }

        $report->update([
            'status' => 'approved',
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
        ]);

        ActivityLogService::logReportApproved($report->id, $report->submitted_by, $report->report_type);

        return back()->with('success', 'Report approved successfully.');
    }

    public function reject(Request $request, Report $report)
    {
        $user = Auth::user();
        if (!$user->supervisedPlacements()->where('student_id', $report->submitted_by)->exists()) {
            abort(403);
        }

        $validated = $request->validate([
            'reviewer_comments' => 'required|string|min:5',
        ]);

        $report->update([
            'status' => 'rejected',
            'reviewed_by' => $user->id,
            'reviewed_at' => now(),
            'reviewer_comments' => $validated['reviewer_comments'],
        ]);

        ActivityLogService::logReportRejected($report->id, $report->submitted_by, $report->report_type, $validated['reviewer_comments']);

        return back()->with('success', 'Report rejected with feedback sent to trainee.');
    }
}
