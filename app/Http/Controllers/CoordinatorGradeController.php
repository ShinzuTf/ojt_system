<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\OjtPlacement;
use App\Models\Grade;
use App\Models\Evaluation;
use App\Services\GradeComputationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CoordinatorGradeController extends Controller
{
    protected $gradeService;

    public function __construct(GradeComputationService $gradeService)
    {
        $this->gradeService = $gradeService;
    }

    /**
     * List all grades for students
     */
    public function index()
    {
        $user = Auth::user();
        $isAdmin = ($user->role === 'admin');

        // Fetch placements with related models
        $query = OjtPlacement::with([
            'student.ojtInfo',
            'student.evaluationsReceived.supervisor',
            'company',
            'supervisor',
            'coordinator',
            'grade',
        ]);

        if (!$isAdmin) {
            $query->where(function ($q) use ($user) {
                $q->where('coordinator_id', $user->id)
                  ->orWhereNull('coordinator_id');
            });
        }

        $placements = $query
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->latest('id')
            ->get()
            ->unique('student_id')
            ->values();

        $gradeItems = collect();

        foreach ($placements as $placement) {
            $student = $placement->student;
            if (!$student) continue;

            $gradeRecord = $placement->grade ?? Grade::where('student_id', $student->id)->where('placement_id', $placement->id)->first();

            // Supervisor evaluation: find workplace performance evaluation submitted by company supervisor or coordinator
            $supervisorEval = $student->evaluationsReceived
                ->filter(function ($e) use ($placement) {
                    if (method_exists($e, 'isAdminEvaluation') && $e->isAdminEvaluation()) {
                        return false;
                    }
                    if (is_array($e->indicator_scores) && (isset($e->indicator_scores['interview_score']) || isset($e->indicator_scores['soft_bound_grade']))) {
                        return false;
                    }
                    if ($e->supervisor && $e->supervisor->role === 'admin') {
                        return false;
                    }
                    if ($placement->supervisor_id && $e->supervisor_id == $placement->supervisor_id) {
                        return true;
                    }
                    if ($placement->coordinator_id && $e->supervisor_id == $placement->coordinator_id) {
                        return true;
                    }
                    if ($e->supervisor && in_array($e->supervisor->role, ['supervisor', 'coordinator'])) {
                        return true;
                    }
                    return method_exists($e, 'isCompanyEvaluation') ? $e->isCompanyEvaluation() : true;
                })
                ->sortByDesc('evaluation_date')
                ->first();

            // Coordinator / Admin evaluation: find school evaluation submitted by coordinator or admin (interview + soft bound)
            $coordinatorEval = $student->evaluationsReceived
                ->filter(function ($e) use ($placement, $supervisorEval) {
                    if ($supervisorEval && $e->id === $supervisorEval->id) {
                        return false;
                    }
                    if (method_exists($e, 'isAdminEvaluation') && $e->isAdminEvaluation()) {
                        return true;
                    }
                    if (is_array($e->indicator_scores) && (isset($e->indicator_scores['interview_score']) || isset($e->indicator_scores['soft_bound_grade']))) {
                        return true;
                    }
                    if ($e->supervisor && $e->supervisor->role === 'admin') {
                        return true;
                    }
                    return false;
                })
                ->sortByDesc('evaluation_date')
                ->first();

            $supervisorScore = $supervisorEval ? $supervisorEval->evaluation_score : ($gradeRecord?->supervisor_evaluation_score);
            $coordinatorScore = $coordinatorEval ? $coordinatorEval->evaluation_score : ($gradeRecord?->coordinator_evaluation_score);

            // IMPORTANT REQUIREMENT:
            // "dont put final grade when supervisor evalutaion isnt done yet"
            // If supervisor evaluation score is null, final grade MUST remain null!
            $finalGrade = null;
            if ($supervisorScore !== null && $coordinatorScore !== null) {
                $finalGrade = round(($supervisorScore * 0.50) + ($coordinatorScore * 0.50), 2);
            }

            $companyName = $placement->company_name 
                ?: ($placement->company?->company_name 
                    ?: ($placement->supervisor?->company_name 
                        ?: ($student->ojtInfo?->company_name ?? 'N/A')));

            $interviewScore = null;
            $softBoundGrade = null;
            if ($coordinatorEval) {
                if (is_array($coordinatorEval->indicator_scores)) {
                    $interviewScore = $coordinatorEval->indicator_scores['interview_score'] ?? null;
                    $softBoundGrade = $coordinatorEval->indicator_scores['soft_bound_grade'] ?? null;
                }
                if ($interviewScore === null && $coordinatorEval->evaluation_score !== null) {
                    $interviewScore = $coordinatorEval->evaluation_score;
                }
            }

            $gradeItems->push((object)[
                'id' => $gradeRecord?->id,
                'placement_id' => $placement->id,
                'student_id' => $student->id,
                'student' => $student,
                'placement' => $placement,
                'company_name' => $companyName,
                'supervisor_evaluation' => $supervisorEval,
                'supervisor_evaluation_score' => $supervisorScore,
                'coordinator_evaluation' => $coordinatorEval,
                'coordinator_evaluation_score' => $coordinatorScore,
                'interview_score' => $interviewScore,
                'soft_bound_grade' => $softBoundGrade,
                'final_grade' => $finalGrade,
                'grade_record' => $gradeRecord,
            ]);
        }

        // Include any students without placements for admin overview
        if ($isAdmin) {
            $placedStudentIds = $placements->pluck('student_id')->filter()->all();
            $unplacedStudents = User::where('role', 'student')
                ->whereNotIn('id', $placedStudentIds)
                ->with(['ojtInfo', 'evaluationsReceived.supervisor'])
                ->get();

            foreach ($unplacedStudents as $student) {
                $supervisorEval = $student->evaluationsReceived
                    ->filter(function ($e) {
                        if (method_exists($e, 'isAdminEvaluation') && $e->isAdminEvaluation()) {
                            return false;
                        }
                        if (is_array($e->indicator_scores) && (isset($e->indicator_scores['interview_score']) || isset($e->indicator_scores['soft_bound_grade']))) {
                            return false;
                        }
                        if ($e->supervisor && $e->supervisor->role === 'admin') {
                            return false;
                        }
                        return method_exists($e, 'isCompanyEvaluation') ? $e->isCompanyEvaluation() : true;
                    })
                    ->sortByDesc('evaluation_date')
                    ->first();

                $coordinatorEval = $student->evaluationsReceived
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
                        if ($e->supervisor && $e->supervisor->role === 'admin') {
                            return true;
                        }
                        return false;
                    })
                    ->sortByDesc('evaluation_date')
                    ->first();

                $supervisorScore = $supervisorEval ? $supervisorEval->evaluation_score : null;
                $coordinatorScore = $coordinatorEval ? $coordinatorEval->evaluation_score : null;

                $interviewScore = null;
                $softBoundGrade = null;
                if ($coordinatorEval) {
                    if (is_array($coordinatorEval->indicator_scores)) {
                        $interviewScore = $coordinatorEval->indicator_scores['interview_score'] ?? null;
                        $softBoundGrade = $coordinatorEval->indicator_scores['soft_bound_grade'] ?? null;
                    }
                    if ($interviewScore === null && $coordinatorEval->evaluation_score !== null) {
                        $interviewScore = $coordinatorEval->evaluation_score;
                    }
                }

                // "dont put final grade when supervisor evalutaion isnt done yet"
                $finalGrade = null;
                if ($supervisorScore !== null && $coordinatorScore !== null) {
                    $finalGrade = round(($supervisorScore * 0.50) + ($coordinatorScore * 0.50), 2);
                }

                $gradeItems->push((object)[
                    'id' => null,
                    'placement_id' => null,
                    'student_id' => $student->id,
                    'student' => $student,
                    'placement' => null,
                    'company_name' => $student->ojtInfo?->company_name ?? 'Not Assigned',
                    'supervisor_evaluation' => $supervisorEval,
                    'supervisor_evaluation_score' => $supervisorScore,
                    'coordinator_evaluation' => $coordinatorEval,
                    'coordinator_evaluation_score' => $coordinatorScore,
                    'interview_score' => $interviewScore,
                    'soft_bound_grade' => $softBoundGrade,
                    'final_grade' => $finalGrade,
                    'grade_record' => null,
                ]);
            }
        }

        return view('coordinator.grades.index', [
            'gradeItems' => $gradeItems,
            'isAdmin' => $isAdmin,
            'coordinator' => $user,
        ]);
    }

    /**
     * Save evaluation submitted by Coordinator or Admin
     */
    public function saveEvaluation(Request $request, $placementId)
    {
        $user = Auth::user();
        abort_unless($user->role === 'admin' || $user->isCoordinator(), 403);

        $validated = $request->validate([
            'student_id'        => 'required|exists:users,id',
            'interview_score'   => 'nullable|numeric|min:0|max:100',
            'soft_bound_grade'  => 'nullable|numeric|min:0|max:100',
            'remarks'           => 'nullable|string|max:1000',
        ]);

        $interviewScore = isset($validated['interview_score']) && $validated['interview_score'] !== '' ? floatval($validated['interview_score']) : null;
        $softBoundGrade = isset($validated['soft_bound_grade']) && $validated['soft_bound_grade'] !== '' ? floatval($validated['soft_bound_grade']) : null;

        if ($interviewScore === null && $softBoundGrade === null) {
            return response()->json([
                'success' => false,
                'message' => 'Please enter at least an Interview Score or a Soft Bound Grade.',
            ], 422);
        }

        // Calculate combined score
        if ($interviewScore !== null && $softBoundGrade !== null) {
            $score = round(($interviewScore + $softBoundGrade) / 2, 2);
        } else {
            $score = $interviewScore ?? $softBoundGrade;
        }

        $rating = round($score / 20, 2);

        $student = User::findOrFail($validated['student_id']);
        $placement = ($placementId && $placementId !== 'null') ? OjtPlacement::find($placementId) : null;

        // Update or create Evaluation in evaluations table
        $evaluation = Evaluation::updateOrCreate(
            [
                'trainee_id'      => $student->id,
                'supervisor_id'   => $user->id,
                'evaluation_date' => today(),
            ],
            [
                'indicator_scores'        => [
                    'interview_score'  => $interviewScore,
                    'soft_bound_grade' => $softBoundGrade,
                ],
                'average_percentage'      => $score,
                'technical_skills_rating' => $rating,
                'communication_rating'    => $rating,
                'teamwork_rating'         => $rating,
                'professionalism_rating'  => $rating,
                'initiative_rating'       => $rating,
                'overall_comments'        => $validated['remarks'],
                'strengths'               => $validated['remarks'] ?: "Interview: {$interviewScore} | Soft Bound: {$softBoundGrade}",
                'areas_for_improvement'   => 'N/A',
                'skills_to_develop'       => 'N/A',
                'status'                  => 'approved',
                'approved_at'             => now(),
            ]
        );

        $coordinatorScore = $evaluation->evaluation_score;

        // Check if supervisor / company evaluation exists
        $supervisorEval = Evaluation::where('trainee_id', $student->id)
            ->where('id', '!=', $evaluation->id)
            ->where(function ($q) use ($placement) {
                if ($placement && $placement->supervisor_id) {
                    $q->where('supervisor_id', $placement->supervisor_id);
                } elseif ($placement && $placement->coordinator_id) {
                    $q->where('supervisor_id', $placement->coordinator_id);
                } else {
                    $q->whereHas('supervisor', fn($sq) => $sq->whereIn('role', ['supervisor', 'coordinator']));
                }
            })
            ->latest('evaluation_date')
            ->get()
            ->filter(function ($e) {
                if (method_exists($e, 'isAdminEvaluation') && $e->isAdminEvaluation()) {
                    return false;
                }
                if (is_array($e->indicator_scores) && (isset($e->indicator_scores['interview_score']) || isset($e->indicator_scores['soft_bound_grade']))) {
                    return false;
                }
                return true;
            })
            ->first();

        if (!$supervisorEval) {
            $supervisorEval = Evaluation::where('trainee_id', $student->id)
                ->where('id', '!=', $evaluation->id)
                ->latest('evaluation_date')
                ->get()
                ->filter(function ($e) {
                    if (method_exists($e, 'isAdminEvaluation') && $e->isAdminEvaluation()) {
                        return false;
                    }
                    if (is_array($e->indicator_scores) && (isset($e->indicator_scores['interview_score']) || isset($e->indicator_scores['soft_bound_grade']))) {
                        return false;
                    }
                    return true;
                })
                ->first();
        }

        $supervisorScore = $supervisorEval ? $supervisorEval->evaluation_score : null;

        // IMPORTANT REQUIREMENT:
        // "dont put final grade when supervisor evalutaion isnt done yet"
        $finalGrade = null;
        if ($supervisorScore !== null) {
            $finalGrade = round(($supervisorScore * 0.50) + ($coordinatorScore * 0.50), 2);
        }

        // Save to Grade record if placement exists
        if ($placement) {
            Grade::updateOrCreate(
                [
                    'student_id'   => $student->id,
                    'placement_id' => $placement->id,
                ],
                [
                    'computed_by'                  => $user->id,
                    'supervisor_evaluation_score'  => $supervisorScore,
                    'coordinator_evaluation_score' => $coordinatorScore,
                    'final_grade'                  => $finalGrade,
                    'status'                       => $finalGrade !== null ? 'completed' : 'pending',
                    'remarks'                      => $validated['remarks'],
                ]
            );
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Evaluation saved successfully.',
                'coordinator_score' => $coordinatorScore,
                'interview_score' => $interviewScore,
                'soft_bound_grade' => $softBoundGrade,
                'final_grade' => $finalGrade,
            ]);
        }

        return redirect()->back()->with('success', 'Evaluation saved successfully.');
    }

    /**
     * Show grade computation form for a specific student
     */
    public function create(OjtPlacement $placement)
    {
        $coordinator = Auth::user();

        // Verify coordinator owns this placement (admins can access all)
        if ($coordinator->role !== 'admin' && $placement->coordinator_id !== $coordinator->id) {
            return redirect()->route('admin.grades.index')
                ->with('error', 'Unauthorized access');
        }

        $student = $placement->student;

        // Check if grade already exists
        $existingGrade = Grade::where('student_id', $student->id)
            ->where('placement_id', $placement->id)
            ->first();

        if ($existingGrade && $existingGrade->final_grade !== null) {
            return redirect()->route('admin.grades.show', $existingGrade->id)
                ->with('info', 'Grade already computed for this student');
        }

        // Check for missing evaluations
        $missingEvaluations = $this->gradeService->getMissingEvaluations(
            $student,
            $placement,
            $coordinator
        );

        return view('coordinator.grades.create', [
            'placement' => $placement,
            'student' => $student,
            'missingEvaluations' => $missingEvaluations,
            'hasAllEvaluations' => empty($missingEvaluations),
        ]);
    }

    /**
     * Store computed grade
     */
    public function store(Request $request, OjtPlacement $placement)
    {
        $coordinator = Auth::user();

        // Verify coordinator owns this placement (admins can access all)
        if ($coordinator->role !== 'admin' && $placement->coordinator_id !== $coordinator->id) {
            return redirect()->route('admin.grades.index')
                ->with('error', 'Unauthorized access');
        }

        $student = $placement->student;

        // Check for missing evaluations
        if (!$this->gradeService->hasAllEvaluations($student, $placement, $coordinator)) {
            return redirect()->back()
                ->with('error', 'Cannot compute grade: supervisor evaluation must be completed first.');
        }

        try {
            $grade = $this->gradeService->computeGrade(
                $student,
                $placement,
                $coordinator
            );

            return redirect()->route('admin.grades.show', $grade->id)
                ->with('success', 'Grade computed successfully!');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error computing grade: ' . $e->getMessage());
        }
    }

    /**
     * Show computed grade
     */
    public function show(Grade $grade)
    {
        $coordinator = Auth::user();

        // Verify coordinator owns this grade (admins can access all)
        if ($coordinator->role !== 'admin' && $grade->computed_by !== $coordinator->id) {
            return redirect()->route('admin.grades.index')
                ->with('error', 'Unauthorized access');
        }

        $grade->load(['student', 'placement', 'coordinator']);

        return view('coordinator.grades.show', [
            'grade' => $grade,
        ]);
    }

    /**
     * Show the full Company / Supervisor Evaluation form for a student
     */
    public function showCompanyEvaluation(Evaluation $evaluation)
    {
        $user = Auth::user();
        abort_unless($user->role === 'admin' || $user->isCoordinator() || $user->isSchoolCoordinator(), 403);

        $evaluation->load(['trainee.ojtInfo', 'supervisor']);

        return view('school-coordinator.evaluations.show', compact('evaluation'));
    }
}
