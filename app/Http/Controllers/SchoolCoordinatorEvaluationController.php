<?php

namespace App\Http\Controllers;

use App\Models\Evaluation;
use App\Models\OjtPlacement;
use App\Models\User;
use Illuminate\Http\Request;

class SchoolCoordinatorEvaluationController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');
        $evaluatorRole = $request->query('role');

        $query = Evaluation::with(['trainee.ojtInfo', 'supervisor']);

        if ($search) {
            $query->whereHas('trainee', function ($q) use ($search) {
                $q->where('fname', 'like', "%{$search}%")
                  ->orWhere('lname', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($evaluatorRole) {
            $query->whereHas('supervisor', function ($q) use ($evaluatorRole) {
                $q->where('role', $evaluatorRole);
            });
        }

        $evaluations = $query->latest('evaluation_date')
            ->paginate(15)
            ->withQueryString();

        // Students eligible for new evaluation (students who have placements or verified hours)
        $eligibleStudents = User::where('role', 'student')
            ->with(['ojtInfo', 'placements' => fn($q) => $q->where('status', 'active')->orWhere('status', 'completed')])
            ->orderBy('lname')
            ->orderBy('fname')
            ->get()
            ->map(function ($student) {
                $student->hoursCompleted = $student->dailyTimeRecords()->verified()->sum('hours_worked');
                return $student;
            });

        return view('school-coordinator.evaluations.index', [
            'evaluations' => $evaluations,
            'eligibleStudents' => $eligibleStudents,
            'search' => $search,
            'evaluatorRole' => $evaluatorRole,
        ]);
    }

    public function create(User $student)
    {
        return redirect()->route('school-coordinator.students.show', $student->id)
            ->with('error', 'Student evaluations are managed exclusively by the Administrator.');
    }

    public function store(Request $request)
    {
        return redirect()->route('school-coordinator.students.index')
            ->with('error', 'Student evaluations are managed exclusively by the Administrator.');
    }

    public function show(Evaluation $evaluation)
    {
        $evaluation->load(['trainee.ojtInfo', 'supervisor']);
        return view('school-coordinator.evaluations.show', ['evaluation' => $evaluation]);
    }
}
