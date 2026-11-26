<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Grade extends Model
{
    protected $table = 'grades';

    protected $fillable = [
        'student_id',
        'placement_id',
        'computed_by',
        'supervisor_evaluation_score',
        'coordinator_evaluation_score',
        'final_grade',
        'status',
        'remarks',
    ];

    protected $casts = [
        'supervisor_evaluation_score' => 'decimal:2',
        'coordinator_evaluation_score' => 'decimal:2',
        'final_grade' => 'decimal:2',
    ];

    /**
     * Get the student
     */
    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    /**
     * Get the placement
     */
    public function placement()
    {
        return $this->belongsTo(OjtPlacement::class, 'placement_id');
    }

    /**
     * Get the coordinator who computed the grade
     */
    public function coordinator()
    {
        return $this->belongsTo(User::class, 'computed_by');
    }

    /**
     * Compute evaluation score from ratings (1-5 scale to 0-100)
     * Averages all 5 rating fields and converts to percentage
     */
    public static function computeEvaluationScore($evaluation): ?float
    {
        if (!$evaluation) {
            return null;
        }

        if ($evaluation->evaluation_score !== null) {
            return (float) $evaluation->evaluation_score;
        }

        if ($evaluation->average_percentage !== null) {
            return (float) $evaluation->average_percentage;
        }

        $ratings = array_filter([
            $evaluation->technical_skills_rating,
            $evaluation->communication_rating,
            $evaluation->teamwork_rating,
            $evaluation->professionalism_rating,
            $evaluation->initiative_rating,
        ]);

        if (empty($ratings)) {
            return null;
        }

        $average = array_sum($ratings) / count($ratings);
        // Convert from 1-5 scale to 0-100
        // 1/5 = 20, 2/5 = 40, 3/5 = 60, 4/5 = 80, 5/5 = 100
        return round(($average / 5) * 100, 2);
    }

    /**
     * Compute final grade from supervisor and coordinator evaluations.
     * Both evaluations carry a 50% weight.
     */
    public static function computeFinalGrade($supervisorScore, $coordinatorScore): ?float
    {
        if ($supervisorScore === null || $coordinatorScore === null) {
            return null;
        }

        $final = ($supervisorScore * 0.50) + ($coordinatorScore * 0.50);
        return round($final, 2);
    }

    /**
     * Get pass/fail status (75 is passing)
     */
    public function getPassStatusAttribute(): string
    {
        return $this->final_grade >= 75 ? 'PASSED' : 'FAILED';
    }

    /**
     * Get letter grade
     */
    public function getLetterGradeAttribute(): string
    {
        $grade = $this->final_grade;
        if ($grade >= 90) return 'A';
        if ($grade >= 80) return 'B';
        if ($grade >= 75) return 'C';
        if ($grade >= 70) return 'D';
        return 'F';
    }
}
