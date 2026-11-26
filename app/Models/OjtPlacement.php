<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class OjtPlacement extends Model
{
    protected $table = 'ojt_placements';
    
    protected $fillable = [
        'student_id',
        'company_name',
        'position',
        'company_id',
        'supervisor_id',
        'coordinator_id',
        'school_year',
        'semester',
        'start_date',
        'end_date',
        'total_required_hours',
        'status',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    // Relationships
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(User::class, 'company_id');
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coordinator_id');
    }

    public function completionRecord(): BelongsTo
    {
        return $this->belongsTo(CompletionRecord::class);
    }

    public function completionRecords(): HasMany
    {
        return $this->hasMany(CompletionRecord::class, 'student_id', 'student_id');
    }

    public function grade(): HasOne
    {
        return $this->hasOne(Grade::class, 'placement_id');
    }

    /**
     * Get company display name from placement, company relation, supervisor, or student ojtInfo.
     */
    public function getCompanyDisplayNameAttribute(): string
    {
        if (!empty($this->company_name)) {
            return $this->company_name;
        }

        if ($this->company && !empty($this->company->company_name)) {
            return $this->company->company_name;
        }

        if ($this->supervisor && !empty($this->supervisor->company_name)) {
            return $this->supervisor->company_name;
        }

        if ($this->student && $this->student->ojtInfo && !empty($this->student->ojtInfo->company_name)) {
            return $this->student->ojtInfo->company_name;
        }

        if ($this->student && !empty($this->student->company_name)) {
            return $this->student->company_name;
        }

        return 'Unassigned';
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeForStudent($query, $studentId)
    {
        return $query->where('student_id', $studentId);
    }

    // Methods
    public function getDaysElapsed(): int
    {
        if (!$this->start_date) {
            return 0;
        }

        $startDate = $this->start_date->copy()->startOfDay();
        $today = now()->startOfDay();

        if ($today->lt($startDate)) {
            return 0;
        }

        return (int) $startDate->diffInDays($today);
    }

    public function getDaysRemaining(): int
    {
        if (!$this->end_date) {
            return 0;
        }

        $endDate = $this->end_date->copy()->startOfDay();
        $today = now()->startOfDay();

        if ($today->gt($endDate)) {
            return 0;
        }

        return (int) $today->diffInDays($endDate);
    }

    public function getProgressPercentage(): float
    {
        $dtr = DailyTimeRecord::forStudent($this->student_id)->verified()->sum('hours_worked');
        return min(100, ($dtr / $this->total_required_hours) * 100);
    }

    public function isOverdue(): bool
    {
        if (!$this->end_date) {
            return false;
        }

        return now()->isAfter($this->end_date);
    }

    public function markCompleted(): void
    {
        $this->status = 'completed';
        $this->save();
    }
}
