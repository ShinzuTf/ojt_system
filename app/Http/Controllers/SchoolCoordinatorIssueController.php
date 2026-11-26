<?php

namespace App\Http\Controllers;

use App\Models\Issue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class SchoolCoordinatorIssueController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $search = $request->query('search');

        $query = Issue::with(['student.ojtInfo', 'reporter']);

        if ($status) {
            $query->where('status', $status);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('issue_type', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhereHas('student', function ($sub) use ($search) {
                      $sub->where('fname', 'like', "%{$search}%")
                          ->orWhere('lname', 'like', "%{$search}%");
                  });
            });
        }

        $issues = $query->latest('issue_date')
            ->paginate(15)
            ->withQueryString();

        $openCount = Issue::whereNotIn('status', ['resolved', 'closed'])->count();
        $resolvedCount = Issue::where('status', 'resolved')->count();
        $totalCount = Issue::count();

        return view('school-coordinator.issues.index', [
            'issues' => $issues,
            'status' => $status,
            'search' => $search,
            'openCount' => $openCount,
            'resolvedCount' => $resolvedCount,
            'totalCount' => $totalCount,
        ]);
    }

    public function show(Issue $issue)
    {
        $issue->load(['student.ojtInfo', 'reporter', 'assignedTo']);
        return view('school-coordinator.issues.show', ['issue' => $issue]);
    }

    public function notify(Issue $issue)
    {
        Issue::ensureStatusColumnSupportsAll();

        $student = $issue->student;

        if (! $student || ! $student->email) {
            return back()->with('error', 'Student has no email address on record.');
        }

        $issueType  = ucwords(str_replace('_', ' ', $issue->issue_type));
        $appName    = config('app.name', 'OJT System');

        $body = "Dear {$student->fname},\n\n" .
                "This is a notification from your School OJT Coordinator regarding an issue logged under your account.\n\n" .
                "You have 1 week to resolve this issue. Please coordinate with your school OJT coordinator if you have questions or need to take further action.\n\n" .
                "Regards,\n{$appName} - School OJT Coordinator";

        try {
            Mail::raw($body, function ($message) use ($student, $issueType, $appName) {
                $message->to($student->email, $student->full_name)
                        ->subject("[{$appName}] OJT Issue Notification: {$issueType}");
            });

            $issue->update([
                'status' => 'notified',
            ]);

            Log::info('Issue notification email sent', [
                'issue_id'   => $issue->id,
                'student_id' => $student->id,
                'email'      => $student->email,
            ]);

            return back()->with('success', "Notification email sent to {$student->full_name} ({$student->email}). Status updated to Notified.");
        } catch (\Exception $e) {
            Log::error('Issue notification email failed', [
                'issue_id' => $issue->id,
                'error'    => $e->getMessage(),
            ]);

            return back()->with('error', 'Failed to send email. Please check the mail configuration.');
        }
    }

    public function updateStatus(Request $request, Issue $issue)
    {
        Issue::ensureStatusColumnSupportsAll();

        $validated = $request->validate([
            'status' => 'required|in:resolved,unresolved',
        ]);

        $issue->update([
            'status'          => $validated['status'],
            'resolution_date' => $validated['status'] === 'resolved' ? now() : null,
        ]);

        $label = ucfirst($validated['status']);

        return back()->with('success', "Issue #{$issue->id} marked as {$label}.");
    }
}
