<?php

namespace App\Http\Controllers;

use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SchoolCoordinatorReportController extends Controller
{
    public function index(Request $request)
    {
        $reportType = $request->query('report_type');
        $status = $request->query('status');
        $search = $request->query('search');

        $reports = Report::query();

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
                  ->orWhere('lname', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $reports = $reports->with('submittedBy.ojtInfo', 'reviewedBy')
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('school-coordinator.reports.index', [
            'reports' => $reports,
            'reportType' => $reportType,
            'status' => $status,
            'search' => $search,
        ]);
    }

    public function show(Report $report)
    {
        $report->load('submittedBy.ojtInfo', 'reviewedBy');
        return view('school-coordinator.reports.show', ['report' => $report]);
    }

    public function preview(Report $report)
    {
        if (!$report->hasFile()) {
            abort(404, 'Report file not found.');
        }

        $path = Storage::disk('public')->path($report->file_path);
        if (!file_exists($path)) {
            abort(404, 'File does not exist on disk.');
        }

        $mimeMap = [
            'pdf'  => 'application/pdf',
            'doc'  => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'png'  => 'image/png',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
        ];
        $ext = strtolower($report->file_type ?? pathinfo($report->file_path, PATHINFO_EXTENSION));
        $mimeType = $mimeMap[$ext] ?? 'application/octet-stream';

        return response()->file($path, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="' . ($report->file_name ?? basename($report->file_path)) . '"',
            'Access-Control-Allow-Origin' => '*',
        ]);
    }

    public function download(Report $report)
    {
        if (!$report->hasFile()) {
            return back()->with('error', 'Report file attachment was not found on the server.');
        }

        return Storage::disk('public')->download(
            $report->file_path,
            $report->file_name ?? basename($report->file_path)
        );
    }
}
