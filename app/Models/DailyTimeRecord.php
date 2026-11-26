<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DailyTimeRecord extends Model
{
    protected $fillable = [
        'student_id',
        'record_date',
        // Slot 1: AM Time In
        'time_in',
        'time_in_latitude',
        'time_in_longitude',
        'time_in_address',
        'am_time_in_status',
        // Slot 2: AM Time Out
        'time_out',
        'time_out_latitude',
        'time_out_longitude',
        'time_out_address',
        'am_time_out_status',
        // Slot 3: PM Time In
        'pm_time_in',
        'pm_time_in_latitude',
        'pm_time_in_longitude',
        'pm_time_in_address',
        'pm_time_in_status',
        // Slot 4: PM Time Out
        'pm_time_out',
        'pm_time_out_latitude',
        'pm_time_out_longitude',
        'pm_time_out_address',
        'pm_time_out_status',
        'is_overtime',
        // Overall record fields
        'hours_worked',
        'notes',
        'proof_path',
        'status',
        'verified_by',
        'supervisor_remarks',
        'verified_at',
    ];

    protected $casts = [
        'record_date'           => 'date',
        'time_in'               => 'datetime:H:i',
        'time_out'              => 'datetime:H:i',
        'pm_time_in'            => 'datetime:H:i',
        'pm_time_out'           => 'datetime:H:i',
        'time_in_latitude'      => 'float',
        'time_in_longitude'     => 'float',
        'time_out_latitude'     => 'float',
        'time_out_longitude'    => 'float',
        'pm_time_in_latitude'   => 'float',
        'pm_time_in_longitude'  => 'float',
        'pm_time_out_latitude'  => 'float',
        'pm_time_out_longitude' => 'float',
        'is_overtime'           => 'boolean',
        'is_wfh'                => 'boolean',
        'verified_at'           => 'datetime',
    ];

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(DtrCorrection::class, 'dtr_id');
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeVerified($query)
    {
        return $query->where('status', 'verified');
    }

    public function scopeForStudent($query, $studentId)
    {
        return $query->where('student_id', $studentId);
    }

    public function scopeForDate($query, $date)
    {
        return $query->whereDate('record_date', $date);
    }

    public function scopeForDateRange($query, $startDate, $endDate)
    {
        return $query->whereDate('record_date', '>=', $startDate)
                     ->whereDate('record_date', '<=', $endDate);
    }

    // -------------------------------------------------------------------------
    // 4-Slot DTR Logic
    // -------------------------------------------------------------------------

    /**
     * Returns which clock action the student should perform next.
     *
     * Flow:
     *   'am_in'    → no time_in yet; student must clock AM in
     *   'blocked'  → current slot submitted (pending) but not yet verified by supervisor
     *   'am_out'   → AM in verified; student must clock AM out
     *   'pm_in'    → AM out verified; student must clock PM in
     *   'pm_out'   → PM in verified; student must clock PM out
     *   'complete' → all 4 slots submitted (may still be pending overall)
     *   'rejected' → one or more slots were rejected; student must re-submit from that slot
     *
     * Backward-compatibility: if am_time_in_status is null and overall
     * status is 'verified', we treat the record as legacy-complete.
     */
    public function nextAction(): string
    {
        // If this DTR record is from a past date (not today), real-time Clock In / Clock Out is closed; only View is allowed
        if ($this->record_date && !$this->record_date->isToday()) {
            return 'complete';
        }

        // Legacy record: overall verified with no per-slot statuses set
        if (
            is_null($this->am_time_in_status) &&
            is_null($this->am_time_out_status) &&
            is_null($this->pm_time_in_status) &&
            is_null($this->pm_time_out_status) &&
            $this->status === 'verified'
        ) {
            return 'complete';
        }

        // If Work From Home (WFH) is active:
        // - Once end-of-day (or half-day) proof is uploaded, no further clock actions are needed today.
        // - Before proof is uploaded, do NOT block the student between slots; let them proceed AM In -> AM Out -> PM In -> PM Out.
        if ($this->is_wfh) {
            if (!empty($this->proof_path) || $this->status === 'verified') {
                return 'complete';
            }

            $isToday = !$this->record_date || $this->record_date->isToday();
            $isPmWindow = !is_null($this->pm_time_in) || ($isToday && now()->format('H:i') >= '13:00');

            if (!$isPmWindow) {
                if (!$this->time_in || $this->am_time_in_status === 'rejected') {
                    return 'am_in';
                }
                if (!$this->time_out || $this->am_time_out_status === 'rejected') {
                    return 'am_out';
                }
            }

            if (!$this->pm_time_in || $this->pm_time_in_status === 'rejected') {
                return 'pm_in';
            }

            if (!$this->pm_time_out || $this->pm_time_out_status === 'rejected') {
                return 'pm_out';
            }

            return 'complete';
        }

        // Once it is 1:00 PM (13:00) or later on today's record (or if PM Time In is already logged),
        // the student is in the afternoon session (PM In -> PM Out) even if AM In/Out were missed.
        $isToday = !$this->record_date || $this->record_date->isToday();
        $isPmWindow = !is_null($this->pm_time_in) || ($isToday && now()->format('H:i') >= '13:00');

        if (!$isPmWindow) {
            // Slot 1: AM Time In
            if (!$this->time_in) {
                return 'am_in';
            }

            if ($this->am_time_in_status === 'rejected') {
                return 'am_in'; // Rejected — student must re-clock AM in
            }

            if ($this->am_time_in_status === 'pending') {
                return 'blocked'; // Waiting supervisor approval
            }

            // am_time_in_status === 'verified' → continue

            // Slot 2: AM Time Out
            if (!$this->time_out) {
                return 'am_out';
            }

            if ($this->am_time_out_status === 'rejected') {
                return 'am_out'; // Rejected — re-clock AM out
            }

            if ($this->am_time_out_status === 'pending') {
                return 'blocked'; // Waiting supervisor approval
            }
        }

        // Slot 3: PM Time In
        if (!$this->pm_time_in) {
            return 'pm_in';
        }

        if ($this->pm_time_in_status === 'rejected') {
            return 'pm_in'; // Rejected — re-clock PM in
        }

        if ($this->pm_time_in_status === 'pending') {
            return 'blocked'; // Waiting supervisor approval
        }

        // Slot 4: PM Time Out
        if (!$this->pm_time_out) {
            return 'pm_out';
        }

        if ($this->pm_time_out_status === 'rejected') {
            return 'pm_out'; // Rejected — re-clock PM out
        }

        // All required slots submitted (pending or verified overall)
        return 'complete';
    }

    /**
     * Whether the student is blocked (a slot is pending supervisor approval).
     */
    public function isBlocked(): bool
    {
        return $this->nextAction() === 'blocked';
    }

    /**
     * Whether this DTR is ready for Coordinator Accept/Reject action.
     * For WFH records, Accept/Reject buttons only appear after the student submits their WFH proof.
     */
    public function isReadyForCoordinatorAction(): bool
    {
        if (!$this->hasPendingSlots()) {
            return false;
        }
        if ($this->is_wfh && empty($this->proof_path)) {
            return false;
        }
        return true;
    }

    /**
     * Whether this DTR has any slot currently waiting for supervisor/coordinator approval.
     */
    public function hasPendingSlots(): bool
    {
        return $this->am_time_in_status === 'pending'
            || $this->am_time_out_status === 'pending'
            || $this->pm_time_in_status === 'pending'
            || $this->pm_time_out_status === 'pending'
            || ($this->status === 'pending' && is_null($this->am_time_in_status) && is_null($this->pm_time_in_status));
    }

    /**
     * Calculate total hours = (AM Out - AM In) + (PM Out - PM In).
     */
    public function calculateHours(): void
    {
        $total = 0.0;

        // AM session (only count when verified or legacy)
        $amValid = ($this->am_time_in_status === 'verified' || is_null($this->am_time_in_status))
            && ($this->am_time_out_status === 'verified' || is_null($this->am_time_out_status));
        if ($this->time_in && $this->time_out && $amValid) {
            $total += $this->sessionMinutes($this->time_in, $this->time_out);
        }

        // PM session (only count when verified or legacy)
        $pmValid = ($this->pm_time_in_status === 'verified' || is_null($this->pm_time_in_status))
            && ($this->pm_time_out_status === 'verified' || is_null($this->pm_time_out_status));
        if ($this->pm_time_in && $this->pm_time_out && $pmValid) {
            $total += $this->sessionMinutes($this->pm_time_in, $this->pm_time_out);
        }

        $computed = max(0, round($total / 60, 2));

        // Overtime on PM Out is credited when explicitly chosen by the student and verified at the company location;
        // otherwise regular hours are capped at the coordinator's max_hours_per_day.
        try {
            $coordinator = $this->student?->getAssignedCompanyCoordinator();
            if ($coordinator && $coordinator->max_hours_per_day && (float) $coordinator->max_hours_per_day > 0) {
                $hasVerifiedOvertime = $this->pm_time_out_status === 'verified'
                    && $this->isOvertimeRecorded();

                if (!$hasVerifiedOvertime) {
                    $computed = min($computed, (float) $coordinator->max_hours_per_day);
                }
            }
        } catch (\Throwable $e) {}

        $this->hours_worked = $computed;
    }

    /**
     * Check whether this DTR record has Overtime enabled on PM Time Out.
     */
    public function isOvertimeRecorded(): bool
    {
        if (!empty($this->is_overtime)) {
            return true;
        }
        if (str_contains((string) $this->supervisor_remarks, 'Overtime') || str_contains((string) $this->notes, '[Overtime]')) {
            return true;
        }
        return false;
    }

    /**
     * Accessor: dynamically fallback to computed hours worked if not yet saved in database.
     */
    public function getHoursWorkedAttribute($value)
    {
        try {
            if ((is_null($value) || (float)$value == 0) && (($this->time_in && $this->time_out) || ($this->pm_time_in && $this->pm_time_out))) {
                $total = 0.0;
                if ($this->time_in && $this->time_out) {
                    $total += $this->sessionMinutes($this->time_in, $this->time_out);
                }
                if ($this->pm_time_in && $this->pm_time_out) {
                    $total += $this->sessionMinutes($this->pm_time_in, $this->pm_time_out);
                }
                return max(0, round($total / 60, 2));
            }
        } catch (\Throwable $e) {
            return $value ?? 0;
        }

        return $value;
    }

    /**
     * Helper: return minutes between two datetime values, handling midnight crossover.
     */
    private function sessionMinutes($start, $end): float
    {
        try {
            $s = $start instanceof Carbon ? $start : Carbon::parse($start);
            $e = $end   instanceof Carbon ? $end   : Carbon::parse($end);

            if ($e->lt($s)) {
                $e = $e->copy()->addDay();
            }

            return (float) $s->diffInMinutes($e, false);
        } catch (\Exception $ex) {
            $s = strtotime((string) $start);
            $e = strtotime((string) $end);
            $diff = $e - $s;
            if ($diff < 0) {
                $diff += 86400;
            }
            return (float) ($diff / 60);
        }
    }

    // -------------------------------------------------------------------------
    // Legacy verify / reject (whole-record)
    // -------------------------------------------------------------------------

    public function verify(User $supervisor, ?string $remarks = null): void
    {
        $this->status             = 'verified';
        $this->verified_by        = $supervisor->id;
        $this->supervisor_remarks = $remarks;
        $this->verified_at        = now();
        $this->save();
    }

    public function reject(User $supervisor, string $remarks): void
    {
        $this->status             = 'rejected';
        $this->verified_by        = $supervisor->id;
        $this->supervisor_remarks = $remarks;
        $this->verified_at        = now();
        $this->save();
    }

    // -------------------------------------------------------------------------
    // Location helpers
    // -------------------------------------------------------------------------

    public function hasTimeInLocation(): bool
    {
        return !is_null($this->time_in_latitude) && !is_null($this->time_in_longitude);
    }

    public function hasTimeOutLocation(): bool
    {
        return !is_null($this->time_out_latitude) && !is_null($this->time_out_longitude);
    }

    public function hasPmTimeInLocation(): bool
    {
        return !is_null($this->pm_time_in_latitude) && !is_null($this->pm_time_in_longitude);
    }

    public function hasPmTimeOutLocation(): bool
    {
        return !is_null($this->pm_time_out_latitude) && !is_null($this->pm_time_out_longitude);
    }

    public function getTimeInMapUrlAttribute(): ?string
    {
        if (!$this->hasTimeInLocation()) {
            return null;
        }
        return "https://www.google.com/maps?q={$this->time_in_latitude},{$this->time_in_longitude}";
    }

    public function getTimeOutMapUrlAttribute(): ?string
    {
        if (!$this->hasTimeOutLocation()) {
            return null;
        }
        return "https://www.google.com/maps?q={$this->time_out_latitude},{$this->time_out_longitude}";
    }

    public function getPmTimeInMapUrlAttribute(): ?string
    {
        if (!$this->hasPmTimeInLocation()) {
            return null;
        }
        return "https://www.google.com/maps?q={$this->pm_time_in_latitude},{$this->pm_time_in_longitude}";
    }

    public function getPmTimeOutMapUrlAttribute(): ?string
    {
        if (!$this->hasPmTimeOutLocation()) {
            return null;
        }
        return "https://www.google.com/maps?q={$this->pm_time_out_latitude},{$this->pm_time_out_longitude}";
    }
}
