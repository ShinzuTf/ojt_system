<?php

namespace App\Http\Controllers;

use App\Models\Issue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentIssueController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $issues = $user->reportedIssues()->paginate(15);
        
        return view('student.issues.index', ['issues' => $issues]);
    }

    public function create()
    {
        abort(403, 'Students are not allowed to report issues.');
    }

    public function store(Request $request)
    {
        abort(403, 'Students are not allowed to report issues.');
    }

    public function show(Issue $issue)
    {
        if ($issue->student_id !== Auth::id()) {
            abort(403);
        }

        return view('student.issues.show', ['issue' => $issue]);
    }
}
