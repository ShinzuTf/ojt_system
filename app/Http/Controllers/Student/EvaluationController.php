<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Evaluation;

class EvaluationController extends Controller
{
    /**
     * Display list of evaluations received by student
     */
    public function myEvaluations()
    {
        $student = auth()->user();

        // Only show Company/Supervisor evaluations (exclude Admin interview/softbound evaluations)
        $allEvaluations = Evaluation::where('trainee_id', $student->id)
            ->with('supervisor')
            ->latest('evaluation_date')
            ->get()
            ->filter(fn($eval) => $eval->isCompanyEvaluation())
            ->values();

        if ($allEvaluations->isEmpty()) {
            return redirect()->route('student.dashboard');
        }

        // Calculate statistics - dynamically from company evaluations
        $stats = [
            'total_evaluations' => $allEvaluations->count(),
            'avg_technical_skills' => $allEvaluations->whereNotNull('technical_skills_rating')->avg('technical_skills_rating'),
            'avg_communication' => $allEvaluations->whereNotNull('communication_rating')->avg('communication_rating'),
            'avg_teamwork' => $allEvaluations->whereNotNull('teamwork_rating')->avg('teamwork_rating'),
            'avg_professionalism' => $allEvaluations->whereNotNull('professionalism_rating')->avg('professionalism_rating'),
            'avg_initiative' => $allEvaluations->whereNotNull('initiative_rating')->avg('initiative_rating'),
        ];

        return view('student.evaluations.index', [
            'evaluations' => $allEvaluations,
            'stats' => $stats,
            'student' => $student,
        ]);
    }

    /**
     * Show the official printable Evaluation Form for the student's own company evaluation.
     */
    public function show(Evaluation $evaluation)
    {
        // Students may only view/print their OWN company evaluation
        if ((int) $evaluation->trainee_id !== (int) auth()->id()) {
            abort(403);
        }

        $evaluation->load(['trainee.ojtInfo', 'supervisor']);

        if (!$evaluation->isCompanyEvaluation()) {
            abort(404);
        }

        return view('school-coordinator.evaluations.show', compact('evaluation'));
    }
}
