<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentReportController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $reports = $user->submittedReports()->paginate(15);
        
        return view('student.reports.index', [
            'reports' => $reports,
            'hasCompany' => $user->hasAssignedCompany(),
        ]);
    }

    public function create()
    {
        $user = Auth::user();

        if (!$user->hasAssignedCompany()) {
            return redirect()->route('student.reports.index')
                ->with('error', 'You cannot submit progress reports yet because you do not have an assigned company. Please contact your coordinator to assign you to a company.');
        }

        $placement = $user->placements()->latest()->first();
        $hoursCompleted = (float) $user->dailyTimeRecords()->verified()->sum('hours_worked');
        $requiredHours = (float) ($placement?->total_required_hours 
            ?? $user->ojtInfo?->required_hours 
            ?? (str_contains(strtoupper($user->ojtInfo?->course ?? ''), 'CS') ? 240 : 720));
        
        $isOjtCompleted = ($hoursCompleted >= $requiredHours && $requiredHours > 0);
        $firstDtr = $user->dailyTimeRecords()->oldest('record_date')->first();

        return view('student.reports.create', [
            'placement'       => $placement,
            'hoursCompleted'  => $hoursCompleted,
            'requiredHours'   => $requiredHours,
            'isOjtCompleted'  => $isOjtCompleted,
            'firstDtrDate'    => $firstDtr?->record_date?->format('Y-m-d'),
        ]);
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        if (!$user->hasAssignedCompany()) {
            return redirect()->route('student.reports.index')
                ->with('error', 'You cannot submit progress reports yet because you do not have an assigned company. Please contact your coordinator to assign you to a company.');
        }

        // Strict OJT Hours Validation for OJT Compilation Report
        if ($request->input('report_type') === 'compilation') {
            $placement = $user->placements()->latest()->first();
            $hoursCompleted = (float) $user->dailyTimeRecords()->verified()->sum('hours_worked');
            $requiredHours = (float) ($placement?->total_required_hours 
                ?? $user->ojtInfo?->required_hours 
                ?? (str_contains(strtoupper($user->ojtInfo?->course ?? ''), 'CS') ? 240 : 720));

            if ($hoursCompleted < $requiredHours) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', "Hindi mo pa maaaring ipasa ang OJT Compilation Report. Kinakailangang makumpleto muna ang iyong {$requiredHours} OJT hours bago makapagpasa (Kasalukuyang Rendered: " . number_format($hoursCompleted, 1) . " / {$requiredHours} hrs).");
            }
        }

        $validated = $request->validate([
            'report_type' => 'required|in:weekly,monthly,compilation',
            'report_period_start' => 'required|date',
            'report_period_end' => 'required|date|after_or_equal:report_period_start',
            'report_file' => 'required|file|mimes:pdf,doc,docx|max:51200',
            'report_summary' => 'nullable|string|max:2000',
        ], [
            'report_file.required' => 'Please upload your report document (PDF, DOC, or DOCX).',
            'report_file.mimes' => 'Report file must be a PDF, DOC, or DOCX document.',
            'report_file.max' => 'Report file size must not exceed 50MB.',
            'report_period_end.after_or_equal' => 'Period End date must be on or after Period Start.',
            'report_type.in' => 'Please select a valid report type.',
        ]);

        $user = Auth::user();
        $file = $request->file('report_file');
        $originalName = $file->getClientOriginalName();
        $extension = $file->getClientOriginalExtension();
        $safeName = time() . '_' . preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $originalName);
        $filePath = $file->storeAs('reports/' . $user->id, $safeName, 'public');

        $report = Report::create([
            'submitted_by' => $user->id,
            'report_type' => $validated['report_type'],
            'report_period_start' => $validated['report_period_start'],
            'report_period_end' => $validated['report_period_end'],
            'accomplishments' => $validated['report_summary'] ?? ('Submitted file: ' . $originalName),
            'activities' => null,
            'challenges' => null,
            'learnings' => null,
            'recommendations' => null,
            'file_path' => $filePath,
            'file_type' => $extension,
            'file_name' => $originalName,
            'status' => 'submitted',
        ]);

        ActivityLogService::logReportSubmitted(
            $report->id,
            $user->id,
            $validated['report_type'],
            $validated['report_period_start'],
            $validated['report_period_end']
        );

        return redirect()->route('student.reports.index')->with('success', 'Report file submitted successfully! Awaiting supervisor review.');
    }

    public function show(Report $report)
    {
        if ($report->submitted_by !== Auth::id()) {
            abort(403);
        }

        return view('student.reports.show', ['report' => $report]);
    }

    public function download(Report $report)
    {
        if ($report->submitted_by !== Auth::id()) {
            abort(403);
        }

        if (!$report->hasFile()) {
            return redirect()->route('student.reports.show', $report->id)->with('error', 'Report file attachment was not found on the server.');
        }

        return \Illuminate\Support\Facades\Storage::disk('public')->download(
            $report->file_path, 
            $report->file_name ?? basename($report->file_path)
        );
    }
}
