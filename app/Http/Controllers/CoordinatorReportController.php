<?php

namespace App\Http\Controllers;

use App\Models\OjtPlacement;
use App\Models\Report;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;

class CoordinatorReportController extends Controller
{
    private function assignedStudentIds()
    {
        return OjtPlacement::where('status', '!=', 'cancelled')->where(function ($query) {
            $query->where('coordinator_id', auth()->id())
                ->orWhere('supervisor_id', auth()->id())
                ->orWhere('company_id', auth()->id());
        })->pluck('student_id');
    }

    private function authorizeReport(Report $report): void
    {
        if (!$this->assignedStudentIds()->contains($report->submitted_by)) {
            abort(403, 'Unauthorized access to this student report.');
        }
    }

    public function index()
    {
        $reportType = request('report_type');
        $status = request('status');
        $search = request('search');

        $reports = Report::whereIn('submitted_by', $this->assignedStudentIds());

        if ($reportType) {
            $reports->where('report_type', $reportType);
        }

        if ($status) {
            if ($status === 'pending') {
                $reports->whereIn('status', ['pending', 'submitted']);
            } else {
                $reports->where('status', $status);
            }
        }

        if ($search) {
            $reports->whereHas('submittedBy', function ($q) use ($search) {
                $q->where('fname', 'like', "%{$search}%")
                  ->orWhere('lname', 'like', "%{$search}%");
            });
        }

        $reports = $reports->with('submittedBy', 'reviewedBy')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('coordinator.reports.index', ['reports' => $reports]);
    }

    public function show(Report $report)
    {
        $this->authorizeReport($report);

        return view('coordinator.reports.show', ['report' => $report]);
    }

    public function approve(Report $report)
    {
        $this->authorizeReport($report);

        $report->update([
            'status' => 'approved',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        ActivityLogService::logReportApproved($report->id, $report->submitted_by, $report->report_type);

        return back()->with('success', 'Report accepted successfully.');
    }

    public function reject(Request $request, Report $report)
    {
        $this->authorizeReport($report);

        $validated = $request->validate([
            'reviewer_comments' => 'required|string|min:10',
        ]);

        $report->update([
            'status' => 'rejected',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'reviewer_comments' => $validated['reviewer_comments'],
        ]);

        ActivityLogService::logReportRejected($report->id, $report->submitted_by, $report->report_type, $validated['reviewer_comments']);

        return back()->with('success', 'Report rejected. Feedback sent to student.');
    }

    public function preview(Report $report)
    {
        $this->authorizeReport($report);

        if (!$report->hasFile()) {
            abort(404, 'Report file not found.');
        }

        $path     = \Illuminate\Support\Facades\Storage::disk('public')->path($report->file_path);
        $mimeMap  = [
            'pdf'  => 'application/pdf',
            'doc'  => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'png'  => 'image/png',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
        ];
        $ext      = strtolower($report->file_type ?? pathinfo($report->file_path, PATHINFO_EXTENSION));
        $mimeType = $mimeMap[$ext] ?? 'application/octet-stream';

        return response()->file($path, [
            'Content-Type'                => $mimeType,
            'Content-Disposition'         => 'inline; filename="' . ($report->file_name ?? basename($report->file_path)) . '"',
            'Access-Control-Allow-Origin' => '*',
        ]);
    }

    public function download(Report $report)
    {
        $this->authorizeReport($report);

        if (!$report->hasFile()) {
            return back()->with('error', 'Report file attachment was not found on the server.');
        }

        return \Illuminate\Support\Facades\Storage::disk('public')->download(
            $report->file_path, 
            $report->file_name ?? basename($report->file_path)
        );
    }
}
