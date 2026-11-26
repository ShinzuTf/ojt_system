<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AcademicTerm extends Model
{
    protected $table = 'academic_terms';

    protected $fillable = [
        'school_year',
        'semester',
        'is_active',
        'started_at',
        'ended_at',
        'started_by',
        'ended_by',
        'notes',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
    ];

    /**
     * Get the active academic term
     */
    public static function current(): self
    {
        $active = self::where('is_active', true)->latest('id')->first();

        if (!$active) {
            $active = self::create([
                'school_year' => '2025-2026',
                'semester' => '1st Semester',
                'is_active' => true,
                'started_at' => now(),
            ]);
        }

        return $active;
    }

    /**
     * Scope for active terms
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Term formatted label (e.g., SY 2025-2026 — 1st Semester)
     */
    public function getFullLabelAttribute(): string
    {
        return "SY {$this->school_year} — {$this->semester}";
    }

    public function startedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'started_by');
    }

    public function endedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ended_by');
    }
}
