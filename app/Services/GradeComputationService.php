<?php

namespace App\Services;

use App\Models\Grade;
use App\Models\OjtPlacement;
use App\Models\Evaluation;
use App\Models\User;

class GradeComputationService
{
    /**
     * Compute and save grade for a student
     */
    public function computeGrade(User $student, OjtPlacement $placement, User $coordinator): Grade
    {
        // Get supervisor evaluation (from company supervisor or company coordinator)
        $supervisorEvaluation = Evaluation::where('trainee_id', $student->id)
            ->where('status', 'approved')
            ->latest('evaluation_date')
            ->get()
            ->filter(fn($e) => method_exists($e, 'isCompanyEvaluation') ? $e->isCompanyEvaluation() : true)
            ->first();

        // Get coordinator evaluation (from coordinator or admin modal)
        $coordinatorEvaluation = Evaluation::where('trainee_id', $student->id)
            ->where('status', 'approved')
            ->latest('evaluation_date')
            ->get()
            ->filter(fn($e) => method_exists($e, 'isAdminEvaluation') ? $e->isAdminEvaluation() : false)
            ->first();

        // Compute scores from evaluations
        $supervisorScore = Grade::computeEvaluationScore($supervisorEvaluation);
        $coordinatorScore = Grade::computeEvaluationScore($coordinatorEvaluation);

        // Compute final grade
        $finalGrade = Grade::computeFinalGrade($supervisorScore, $coordinatorScore);

        // Save or update grade
        $grade = Grade::updateOrCreate(
            [
                'student_id' => $student->id,
                'placement_id' => $placement->id,
            ],
            [
                'computed_by' => $coordinator->id,
                'supervisor_evaluation_score' => $supervisorScore,
                'coordinator_evaluation_score' => $coordinatorScore,
                'final_grade' => $finalGrade,
                'status' => 'completed',
            ]
        );

        return $grade;
    }

    /**
     * Check if all required evaluations exist for a student
     */
    public function hasAllEvaluations(User $student, OjtPlacement $placement, User $coordinator): bool
    {
        $evals = Evaluation::where('trainee_id', $student->id)
            ->where('status', 'approved')
            ->get();

        $supervisorEval = $evals->contains(fn($e) => method_exists($e, 'isCompanyEvaluation') ? $e->isCompanyEvaluation() : true);
        $coordinatorEval = $evals->contains(fn($e) => method_exists($e, 'isAdminEvaluation') ? $e->isAdminEvaluation() : false);

        return $supervisorEval && $coordinatorEval;
    }

    /**
     * Get missing evaluations for a student
     */
    public function getMissingEvaluations(User $student, OjtPlacement $placement, User $coordinator): array
    {
        $missing = [];
        $evals = Evaluation::where('trainee_id', $student->id)
            ->where('status', 'approved')
            ->get();

        if (!$evals->contains(fn($e) => method_exists($e, 'isCompanyEvaluation') ? $e->isCompanyEvaluation() : true)) {
            $missing[] = 'Supervisor / Company Evaluation';
        }

        if (!$evals->contains(fn($e) => method_exists($e, 'isAdminEvaluation') ? $e->isAdminEvaluation() : false)) {
            $missing[] = 'Coordinator / Admin Evaluation (Interview & Soft Bound)';
        }

        return $missing;
    }
}
