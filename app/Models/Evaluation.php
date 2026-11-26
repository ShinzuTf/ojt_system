<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Evaluation extends Model
{
    protected $table = 'evaluations';

    protected $fillable = [
        'trainee_id',
        'supervisor_id',
        'program',
        'period_from',
        'period_to',
        'total_hours_work',
        'department',
        'indicator_scores',
        'average_percentage',
        'adjectival_rating',
        'remarks',
        'supervisor_designation',
        'head_of_office_name',
        'head_of_office_position',
        'evaluation_date',
        'strengths',
        'areas_for_improvement',
        'skills_to_develop',
        'overall_comments',
        'technical_skills_rating',
        'communication_rating',
        'teamwork_rating',
        'professionalism_rating',
        'initiative_rating',
        'status',
        'approved_at',
    ];

    protected $casts = [
        'evaluation_date' => 'date',
        'period_from' => 'date',
        'period_to' => 'date',
        'approved_at' => 'datetime',
        'indicator_scores' => 'array',
        'average_percentage' => 'float',
    ];

    /**
     * Official 12 Indicators for School OJT Evaluation Form
     */
    public static function getIndicatorsList(): array
    {
        return [
            1 => [
                'title' => 'Appearance',
                'description' => 'Well-groomed and approximately dressed at all time.',
                'key' => 'appearance'
            ],
            2 => [
                'title' => 'Punctuality',
                'description' => 'Report to work on time.',
                'key' => 'punctuality'
            ],
            3 => [
                'title' => 'Courtesy',
                'description' => 'Respectful and considerate for others adhere to rules and regulations of the company office.',
                'key' => 'courtesy'
            ],
            4 => [
                'title' => 'Cooperation',
                'description' => 'Willingness to work with supervisor and co-workers.',
                'key' => 'cooperation'
            ],
            5 => [
                'title' => 'Human Relations',
                'description' => 'Can get along well with supervisor, co-workers, customers/clientele and the public.',
                'key' => 'human_relations'
            ],
            6 => [
                'title' => 'Attitude Towards Work',
                'description' => 'Performs assigned task willingly.',
                'key' => 'attitude'
            ],
            7 => [
                'title' => 'Aptitude for Learning',
                'description' => 'Demonstrate sincere interest and ability to acquire new learning.',
                'key' => 'aptitude'
            ],
            8 => [
                'title' => 'Alertness',
                'description' => 'Show eagerness in grasping, understanding and implementing instructions.',
                'key' => 'alertness'
            ],
            9 => [
                'title' => 'Self-expression',
                'description' => 'Ability to presents ideas with confidence either orally or in writing.',
                'key' => 'self_expression'
            ],
            10 => [
                'title' => 'Diligence',
                'description' => 'Show efficiency in performing work with outmost care and effective use of time.',
                'key' => 'diligence'
            ],
            11 => [
                'title' => 'Quality of Work',
                'description' => 'Accuracy and thoroughness of performing work and high level of acceptability of work output/results.',
                'key' => 'quality_of_work'
            ],
            12 => [
                'title' => 'Dependability',
                'description' => 'Demonstrate high degree of responsibility in performing assigned task. Performs beyond what is expected.',
                'key' => 'dependability'
            ],
        ];
    }

    /**
     * Computer for official Adjectival Rating based on average percentage grade
     */
    public static function computeAdjectivalRating(?float $avg): string
    {
        if ($avg === null) {
            return 'N/A';
        }
        if ($avg >= 95) {
            return 'Excellent';
        }
        if ($avg >= 88) {
            return 'Outstanding';
        }
        if ($avg >= 82) {
            return 'Very Satisfactory';
        }
        if ($avg >= 76) {
            return 'Satisfactory';
        }
        return 'Unsatisfactory';
    }

    /**
     * Get the trainee (student) being evaluated
     */
    public function trainee()
    {
        return $this->belongsTo(User::class, 'trainee_id');
    }

    /**
     * Get the supervisor/coordinator who performed the evaluation
     */
    public function supervisor()
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    /**
     * Get average rating (out of 5)
     */
    public function getAverageRatingAttribute(): ?float
    {
        if ($this->average_percentage !== null) {
            return round(($this->average_percentage / 100) * 5, 2);
        }

        $ratings = array_filter([
            $this->technical_skills_rating,
            $this->communication_rating,
            $this->teamwork_rating,
            $this->professionalism_rating,
            $this->initiative_rating,
        ]);

        if (empty($ratings)) {
            return null;
        }

        return round(array_sum($ratings) / count($ratings), 2);
    }

    /**
     * Get evaluation score on a 0-100 scale
     */
    public function getEvaluationScoreAttribute(): ?float
    {
        if ($this->average_percentage !== null) {
            return (float) $this->average_percentage;
        }

        if ($this->average_rating === null) {
            return null;
        }

        return round(($this->average_rating / 5) * 100, 2);
    }

    /**
     * Get computed adjectival rating attribute
     */
    public function getComputedAdjectivalRatingAttribute(): string
    {
        if (!empty($this->adjectival_rating)) {
            return $this->adjectival_rating;
        }

        return self::computeAdjectivalRating($this->evaluation_score);
    }

    /**
     * Whether this evaluation is an Admin/School evaluation (interview + soft bound)
     */
    public function isAdminEvaluation(): bool
    {
        if (is_array($this->indicator_scores)) {
            if (isset($this->indicator_scores['interview_score']) || isset($this->indicator_scores['soft_bound_grade'])) {
                return true;
            }
        }

        if ($this->supervisor && $this->supervisor->role === 'admin') {
            return true;
        }

        return false;
    }

    /**
     * Whether this evaluation is a Company/Supervisor evaluation (12 workplace criteria)
     */
    public function isCompanyEvaluation(): bool
    {
        return !$this->isAdminEvaluation();
    }

    /**
     * Scope: Get evaluations pending approval
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope: Get evaluations approved
     */
    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    /**
     * Scope: Get evaluations by trainee
     */
    public function scopeByTrainee($query, $traineeId)
    {
        return $query->where('trainee_id', $traineeId);
    }

    /**
     * Scope: Get evaluations by supervisor
     */
    public function scopeBySupervisor($query, $supervisorId)
    {
        return $query->where('supervisor_id', $supervisorId);
    }

    /**
     * Scope: Get evaluations within a date range
     */
    public function scopeInDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('evaluation_date', [$startDate, $endDate]);
    }
}
