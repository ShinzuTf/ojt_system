<?php

namespace App\Http\Controllers;

use App\Models\Issue;
use App\Models\OjtPlacement;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CoordinatorIssueController extends Controller
{
    public function create()
    {
        $students = User::where('role', 'student')
            ->whereHas('placements', function ($query) {
                $query->where('status', '!=', 'cancelled')
                    ->where(function ($placementQuery) {
                        $placementQuery->where('coordinator_id', auth()->id())
                            ->orWhere('supervisor_id', auth()->id())
                            ->orWhere('company_id', auth()->id());
                    });
            })
            ->orderBy('lname')->orderBy('fname')->get();

        return view('coordinator.issues.create', compact('students'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:users,id,role,student',
            'issue_type' => 'required|string|max:100',
            'description' => 'required|string|min:10',
        ]);

        abort_unless(OjtPlacement::where('student_id', $validated['student_id'])
            ->where('status', '!=', 'cancelled')
            ->where(function ($query) {
                $query->where('coordinator_id', auth()->id())
                    ->orWhere('supervisor_id', auth()->id())
                    ->orWhere('company_id', auth()->id());
            })->exists(), 403);

        Issue::create([
            ...$validated,
            'reported_by' => auth()->id(),
            'issue_date' => today(),
            'status' => 'reported',
        ]);

        $issue = Issue::where('reported_by', auth()->id())->latest()->first();
        if ($issue) {
            ActivityLogService::logIssueReported($issue->id, $validated['student_id'], $validated['issue_type']);
        }

        return redirect()->route('coordinator.issues.create')->with('success', 'Student issue reported successfully.');
    }

    public function index()
    {
        $status = request('status');
        $studentIds = OjtPlacement::where('status', '!=', 'cancelled')->where(function ($query) {
            $query->where('coordinator_id', auth()->id())
                ->orWhere('supervisor_id', auth()->id())
                ->orWhere('company_id', auth()->id());
        })->pluck('student_id');
        $issues = Issue::whereIn('student_id', $studentIds);
        
        if ($status) {
            $issues->where('status', $status);
        }
        
        $issues = $issues->with('student', 'assignedTo')->paginate(20);
        
        return view('coordinator.issues.index', ['issues' => $issues]);
    }

    public function show(Issue $issue)
    {
        abort_unless(OjtPlacement::where('student_id', $issue->student_id)
            ->where(function ($query) {
                $query->where('coordinator_id', auth()->id())
                    ->orWhere('supervisor_id', auth()->id())
                    ->orWhere('company_id', auth()->id());
            })->exists(), 403);

        return view('coordinator.issues.show', ['issue' => $issue]);
    }

    public function update(Request $request, Issue $issue)
    {
        abort_unless(OjtPlacement::where('student_id', $issue->student_id)
            ->where('coordinator_id', auth()->id())->exists(), 403);

        $validated = $request->validate([
            'resolution_notes' => 'required|string|min:10',
            'student_status' => 'required|in:active,dropped,transferred',
            'transfer_certificate' => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:10240',
        ]);

        if ($validated['student_status'] === 'transferred' && ! $request->hasFile('transfer_certificate')) {
            return back()
                ->withErrors(['transfer_certificate' => 'A transfer certificate is required when the student is marked as transferred.'])
                ->withInput();
        }

        $certificatePath = $issue->transfer_certificate_path;
        $certificateName = $issue->transfer_certificate_name;

        if ($request->hasFile('transfer_certificate')) {
            if ($certificatePath) {
                Storage::disk('public')->delete($certificatePath);
            }

            $uploadedFile = $request->file('transfer_certificate');
            $certificatePath = $uploadedFile->store('issue-certificates', 'public');
            $certificateName = $uploadedFile->getClientOriginalName();
        }

        $issue->update([
            'status' => 'resolved',
            'resolution_notes' => $validated['resolution_notes'],
            'resolution_date' => now(),
            'student_status' => $validated['student_status'],
            'transfer_certificate_path' => $certificatePath,
            'transfer_certificate_name' => $certificateName,
        ]);

        ActivityLogService::logIssueResolved($issue->id, $issue->student_id, $issue->issue_type, $validated['student_status']);

        return back()->with('success', 'Issue resolved successfully.');
    }
}
