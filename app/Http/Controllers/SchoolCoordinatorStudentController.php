<?php

namespace App\Http\Controllers;

use App\Models\Evaluation;
use App\Models\Grade;
use App\Models\OjtPlacement;
use App\Models\User;
use Illuminate\Http\Request;

class SchoolCoordinatorStudentController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $course = $request->query('course');
        $search = $request->query('search');

        $query = User::where('role', 'student')
            ->where('status', '!=', 'inactive')
            ->whereDoesntHave('pastOjtRecords')
            ->with([
                'ojtInfo',
                'placements' => function ($q) {
                    $q->with('supervisor', 'grade')->orderByDesc('start_date');
                },
            ])
            ->orderBy('lname')
            ->orderBy('fname');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('fname', 'like', "%{$search}%")
                  ->orWhere('lname', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhereHas('ojtInfo', function ($sub) use ($search) {
                      $sub->where('student_number', 'like', "%{$search}%")
                          ->orWhere('company_name', 'like', "%{$search}%");
                  });
            });
        }

        if ($course) {
            $query->whereHas('ojtInfo', function ($q) use ($course) {
                $q->where('course', $course);
            });
        }

        if (in_array($status, ['active', 'completed', 'cancelled'], true)) {
            $query->whereHas('placements', function ($q) use ($status) {
                $q->where('status', $status);
            });
        }

        $students = $query->paginate(15)->withQueryString();

        $students->getCollection()->transform(function ($student) use ($status) {
            if ($status) {
                $student->currentPlacement = $student->placements->firstWhere('status', $status);
            } else {
                $student->currentPlacement = $student->placements->firstWhere('status', 'active')
                    ?? $student->placements->first();
            }

            $student->hoursCompleted = $student->dailyTimeRecords()->verified()->sum('hours_worked');
            return $student;
        });

        $availableCoordinators = User::whereIn('role', ['coordinator', 'supervisor'])
            ->where('status', 'active')
            ->orderByRaw("COALESCE(company_name, '') ASC")
            ->orderBy('fname')
            ->orderBy('lname')
            ->get();

        return view('school-coordinator.students.index', [
            'students'              => $students,
            'status'                => $status,
            'course'                => $course,
            'search'                => $search,
            'availableCoordinators' => $availableCoordinators,
        ]);
    }

    public function show(Request $request, User $student)
    {
        abort_unless($student->role === 'student', 404);

        if ($request->filled('update_start_date')) {
            $validated = $request->validate([
                'start_date' => 'required|date',
            ]);

            $activePlacement = OjtPlacement::where('student_id', $student->id)
                ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
                ->orderByDesc('start_date')
                ->orderByDesc('id')
                ->first();

            if ($activePlacement) {
                $activePlacement->update([
                    'start_date' => $validated['start_date'],
                ]);
            }

            if ($student->ojtInfo) {
                $student->ojtInfo->update([
                    'ojt_start_date' => $validated['start_date'],
                ]);
            }

            return redirect()->route('school-coordinator.students.show', $student->id)
                ->with('success', 'Student OJT Start Date has been updated successfully.');
        }

        $student->load(['ojtInfo', 'evaluationsReceived.supervisor']);

        $placement = OjtPlacement::where('student_id', $student->id)
            ->with(['supervisor', 'grade', 'company', 'coordinator'])
            ->orderByDesc('start_date')
            ->first();

        // Get DTRs (all for modal, latest 25 for quick card view)
        $allDtrs = $student->dailyTimeRecords()->latest('record_date')->get();
        $dtrs = $allDtrs->take(25);

        // Get reports (all for modal, latest 10 for quick card view)
        $allReports = $student->submittedReports()->latest('created_at')->get();
        $reports = $allReports->take(10);

        // Get issues
        $issues = $student->issues()->latest('created_at')->take(10)->get();

        // Total verified OJT hours completed
        $hoursCompleted = (float) $student->dailyTimeRecords()->verified()->sum('hours_worked');

        // Required hours
        $requiredHours = $placement ? (float) $placement->total_required_hours
            : (in_array($student->ojtInfo?->course, ['BSCS', 'CS']) ? 240 : 720);

        // Grade & Evaluation details
        $grade = $placement?->grade ?? Grade::where('student_id', $student->id)->first();

        // Supervisor evaluation (from company supervisor or company coordinator)
        $supervisorEval = $student->evaluationsReceived
            ->filter(function ($e) use ($placement) {
                if (method_exists($e, 'isAdminEvaluation') && $e->isAdminEvaluation()) {
                    return false;
                }
                if (is_array($e->indicator_scores) && (isset($e->indicator_scores['interview_score']) || isset($e->indicator_scores['soft_bound_grade']))) {
                    return false;
                }
                if ($e->supervisor && in_array($e->supervisor->role, ['admin', 'school_coordinator'])) {
                    return false;
                }
                if ($placement && $placement->supervisor_id && $e->supervisor_id == $placement->supervisor_id) {
                    return true;
                }
                if ($placement && $placement->coordinator_id && $e->supervisor_id == $placement->coordinator_id) {
                    return true;
                }
                if ($e->supervisor && in_array($e->supervisor->role, ['supervisor', 'coordinator'])) {
                    return true;
                }
                return method_exists($e, 'isCompanyEvaluation') ? $e->isCompanyEvaluation() : true;
            })
            ->sortByDesc('evaluation_date')
            ->first();

        // Admin / School evaluation (interview + soft bound)
        $adminEval = $student->evaluationsReceived
            ->filter(function ($e) use ($supervisorEval) {
                if ($supervisorEval && $e->id === $supervisorEval->id) {
                    return false;
                }
                if (method_exists($e, 'isAdminEvaluation') && $e->isAdminEvaluation()) {
                    return true;
                }
                if (is_array($e->indicator_scores) && (isset($e->indicator_scores['interview_score']) || isset($e->indicator_scores['soft_bound_grade']))) {
                    return true;
                }
                if ($e->supervisor && in_array($e->supervisor->role, ['admin', 'school_coordinator'])) {
                    return true;
                }
                return false;
            })
            ->sortByDesc('evaluation_date')
            ->first();

        $supervisorScore = $supervisorEval ? $supervisorEval->evaluation_score : ($grade?->supervisor_evaluation_score);
        $adminScore = $adminEval ? $adminEval->evaluation_score : ($grade?->coordinator_evaluation_score);

        $finalGrade = null;
        if ($supervisorScore !== null && $adminScore !== null) {
            $finalGrade = round(($supervisorScore * 0.50) + ($adminScore * 0.50), 2);
        } elseif ($grade?->final_grade !== null) {
            $finalGrade = (float) $grade->final_grade;
        }

        $availableCoordinators = User::whereIn('role', ['coordinator', 'supervisor'])
            ->where('status', 'active')
            ->orderByRaw("COALESCE(company_name, '') ASC")
            ->orderBy('fname')
            ->orderBy('lname')
            ->get();

        return view('school-coordinator.students.show', [
            'student'               => $student,
            'placement'             => $placement,
            'dtrs'                  => $dtrs,
            'allDtrs'               => $allDtrs,
            'reports'               => $reports,
            'allReports'            => $allReports,
            'issues'                => $issues,
            'evaluations'           => $student->evaluationsReceived,
            'hoursCompleted'        => $hoursCompleted,
            'requiredHours'         => $requiredHours,
            'grade'                 => $grade,
            'supervisorEval'        => $supervisorEval,
            'supervisorScore'       => $supervisorScore,
            'adminEval'             => $adminEval,
            'adminScore'            => $adminScore,
            'finalGrade'            => $finalGrade,
            'availableCoordinators' => $availableCoordinators,
        ]);
    }
}
