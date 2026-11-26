<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OjtInfo extends Model
{
    protected $table = 'ojt_info';

    protected $fillable = [
        'user_id',
        'student_number',
        'course',
        'year_level',
        'school_year',
        'semester',
        'company_name',
        'company_email',
        'company_address',
        'supervisor_name',
        'supervisor_contact',
        'ojt_start',
        'ojt_end',
        'required_hours',
        'rendered_hours',
        'ojt_status',
    ];

    protected $casts = [
        'ojt_start' => 'date',
        'ojt_end'   => 'date',
    ];

    public function student()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get OJT progress percentage
     */
    public function getProgressPercentAttribute(): int
    {
        if (!$this->required_hours || $this->required_hours == 0) return 0;
        return min(100, (int) round(($this->rendered_hours / $this->required_hours) * 100));
    }

    /**
     * Get course full name
     */
    public function getCourseFullNameAttribute(): string
    {
        return match($this->course) {
            'BSIT' => 'BS Information Technology',
            'BSCS' => 'BS Computer Science',
            'BSIS' => 'BS Information Systems',
            'ACT'  => 'Associate in Computer Technology',
            default => $this->course ?? '—',
        };
    }

    /**
     * Accessor for position (OjtInfo doesn't have position, return N/A)
     */
    public function getPositionAttribute()
    {
        return null;
    }

    /**
     * Alias for start_date (OjtInfo uses ojt_start)
     */
    public function getStartDateAttribute()
    {
        return $this->ojt_start;
    }

    /**
     * Alias for end_date (OjtInfo uses ojt_end)
     */
    public function getEndDateAttribute()
    {
        return $this->ojt_end;
    }

    /**
     * Alias for total_required_hours (OjtInfo uses required_hours)
     */
    public function getTotalRequiredHoursAttribute()
    {
        return $this->required_hours;
    }

    /**
     * Get days elapsed since OJT start
     */
    public function getDaysElapsed()
    {
        if (!$this->ojt_start) {
            return 0;
        }

        $startDate = $this->ojt_start->copy()->startOfDay();
        $today = now()->startOfDay();

        if ($today->lt($startDate)) {
            return 0;
        }

        return (int) $startDate->diffInDays($today);
    }

    /**
     * Get days remaining until OJT end
     */
    public function getDaysRemaining()
    {
        if (!$this->ojt_end) {
            return 0;
        }

        $endDate = $this->ojt_end->copy()->startOfDay();
        $today = now()->startOfDay();

        if ($today->gt($endDate)) {
            return 0;
        }

        return (int) $today->diffInDays($endDate);
    }
}
