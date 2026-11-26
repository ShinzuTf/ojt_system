<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'fname',
        'mname',
        'lname',
        'suffix',
        'email',
        'role',
        'status',
        'password',
        'student_number',
        'course',
        'year_level',
        'company_name',
        'company_head',
        'company_email',
        'company_address',
        'office_latitude',
        'office_longitude',
        'office_radius_meters',
        'dtr_schedule_type',
        'dtr_start_time',
        'dtr_am_out_time',
        'dtr_pm_in_time',
        'dtr_end_time',
        'max_hours_per_day',
        'must_change_password',
        'email_verified_at',
    ];

    protected static bool $dtrColumnsChecked = false;

    /**
     * Automatically ensure company DTR schedule & geofence columns exist on the users table.
     */
    public static function ensureDtrSettingsColumns(): void
    {
        if (self::$dtrColumnsChecked) {
            return;
        }
        self::$dtrColumnsChecked = true;

        try {
            if (
                !\Illuminate\Support\Facades\Schema::hasColumn('users', 'office_latitude') ||
                !\Illuminate\Support\Facades\Schema::hasColumn('users', 'company_head') ||
                !\Illuminate\Support\Facades\Schema::hasColumn('users', 'dtr_am_out_time') ||
                !\Illuminate\Support\Facades\Schema::hasColumn('users', 'dtr_schedule_type') ||
                !\Illuminate\Support\Facades\Schema::hasColumn('users', 'max_hours_per_day')
            ) {
                \Illuminate\Support\Facades\Schema::table('users', function (\Illuminate\Database\Schema\Blueprint $table) {
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('users', 'company_head')) {
                        $table->string('company_head', 255)->nullable();
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('users', 'office_latitude')) {
                        $table->decimal('office_latitude', 10, 7)->nullable();
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('users', 'office_longitude')) {
                        $table->decimal('office_longitude', 10, 7)->nullable();
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('users', 'office_radius_meters')) {
                        $table->integer('office_radius_meters')->nullable()->default(200);
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('users', 'dtr_schedule_type')) {
                        $table->string('dtr_schedule_type', 20)->nullable()->default('full_day');
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('users', 'dtr_start_time')) {
                        $table->string('dtr_start_time', 10)->nullable();
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('users', 'dtr_am_out_time')) {
                        $table->string('dtr_am_out_time', 10)->nullable()->default('12:00');
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('users', 'dtr_pm_in_time')) {
                        $table->string('dtr_pm_in_time', 10)->nullable()->default('13:00');
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('users', 'dtr_end_time')) {
                        $table->string('dtr_end_time', 10)->nullable();
                    }
                    if (!\Illuminate\Support\Facades\Schema::hasColumn('users', 'max_hours_per_day')) {
                        $table->decimal('max_hours_per_day', 4, 2)->nullable()->default(8.00);
                    }
                });
            }

            if (!\Illuminate\Support\Facades\Schema::hasColumn('daily_time_records', 'proof_path')) {
                \Illuminate\Support\Facades\Schema::table('daily_time_records', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->string('proof_path', 500)->nullable()->after('notes');
                });
            }

            if (!\Illuminate\Support\Facades\Schema::hasColumn('daily_time_records', 'is_overtime')) {
                \Illuminate\Support\Facades\Schema::table('daily_time_records', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->boolean('is_overtime')->default(false)->after('pm_time_out_status');
                });
            }

            if (!\Illuminate\Support\Facades\Schema::hasColumn('daily_time_records', 'is_wfh')) {
                \Illuminate\Support\Facades\Schema::table('daily_time_records', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->boolean('is_wfh')->default(false)->after('is_overtime');
                });
            }
        } catch (\Throwable $e) {
            // Ignore schema check errors if permissions are restricted
        }
    }

    /**
     * Get full name formatted as "Last Name, First Name M."
     */
    public function getFullNameAttribute(): string
    {
        $name = $this->lname . ', ' . $this->fname;
        if ($this->mname) {
            $name .= ' ' . strtoupper(substr($this->mname, 0, 1)) . '.';
        }
        if ($this->suffix) {
            $name .= ' ' . $this->suffix;
        }
        return $name;
    }

    /**
     * Short full name: First + Last only
     */
    public function getShortNameAttribute(): string
    {
        return $this->fname . ' ' . $this->lname;
    }

    /**
     * Method to get full name (used in various controllers)
     */
    public function fullName(): string
    {
        return $this->full_name;
    }

    /**
     * Check if user is a student
     */
    public function isStudent(): bool
    {
        return $this->role === 'student';
    }

    /**
     * Check if user is a supervisor
     */
    public function isSupervisor(): bool
    {
        return $this->role === 'supervisor';
    }

    /**
     * Check if user is an admin
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Check if user is a coordinator
     */
    public function isCoordinator(): bool
    {
        return in_array($this->role, ['coordinator', 'supervisor']);
    }

    /**
     * Check if user is a school coordinator
     */
    public function isSchoolCoordinator(): bool
    {
        return $this->role === 'school_coordinator';
    }

    /**
     * Check if student has an assigned company
     */
    public function hasAssignedCompany(): bool
    {
        $placement = $this->placements()
            ->where('status', '!=', 'cancelled')
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->first();

        if ($placement) {
            if (!empty($placement->company_id) || !empty($placement->company_name) || $placement->company || $placement->coordinator || $placement->supervisor) {
                return true;
            }
        }

        if ($this->ojtInfo && !empty($this->ojtInfo->company_name) && strtoupper(trim($this->ojtInfo->company_name)) !== 'N/A') {
            return true;
        }

        return false;
    }

    /**
     * Get the assigned Company Coordinator for this student.
     */
    public function getAssignedCompanyCoordinator(): ?self
    {
        self::ensureDtrSettingsColumns();

        $placement = $this->placements()
            ->where('status', '!=', 'cancelled')
            ->with(['coordinator', 'supervisor', 'company'])
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->first();

        if ($placement) {
            foreach ([$placement->coordinator, $placement->supervisor, $placement->company] as $candidate) {
                if ($candidate && in_array($candidate->role, ['coordinator', 'supervisor'], true)) {
                    return $candidate;
                }
            }
        }

        if ($this->ojtInfo && !empty($this->ojtInfo->company_name)) {
            return self::whereIn('role', ['coordinator', 'supervisor'])
                ->whereRaw('LOWER(company_name) = ?', [strtolower(trim($this->ojtInfo->company_name))])
                ->first();
        }

        return null;
    }

    /**
     * Check if Company Coordinator has configured their office GPS coordinates.
     */
    public function hasOfficeLocationSet(): bool
    {
        return !is_null($this->office_latitude) && !is_null($this->office_longitude);
    }

    /**
     * Check if Company Coordinator has configured their daily OJT DTR schedule.
     */
    public function hasDtrScheduleSet(): bool
    {
        $type = $this->dtr_schedule_type ?: 'full_day';
        if ($type === 'half_day_am') {
            return !empty($this->dtr_start_time) && !empty($this->dtr_am_out_time);
        }
        if ($type === 'half_day_pm') {
            return !empty($this->dtr_pm_in_time) && !empty($this->dtr_end_time);
        }

        return !empty($this->dtr_start_time) && !empty($this->dtr_end_time);
    }

    /**
     * Return the effective [start, end] H:i window based on schedule type.
     */
    public function effectiveDtrWindow(): array
    {
        $type = $this->dtr_schedule_type ?: 'full_day';
        if ($type === 'half_day_am') {
            return [
                $this->dtr_start_time ? substr(trim($this->dtr_start_time), 0, 5) : '08:00',
                $this->dtr_am_out_time ? substr(trim($this->dtr_am_out_time), 0, 5) : '12:00',
            ];
        }
        if ($type === 'half_day_pm') {
            return [
                $this->dtr_pm_in_time ? substr(trim($this->dtr_pm_in_time), 0, 5) : '13:00',
                $this->dtr_end_time ? substr(trim($this->dtr_end_time), 0, 5) : '17:00',
            ];
        }

        return [
            $this->dtr_start_time ? substr(trim($this->dtr_start_time), 0, 5) : '08:00',
            $this->dtr_end_time ? substr(trim($this->dtr_end_time), 0, 5) : '17:00',
        ];
    }

    /**
     * Calculate Haversine distance in meters from this coordinator's office location.
     */
    public function calculateDistanceFromOffice(float $lat, float $lng): ?float
    {
        if (!$this->hasOfficeLocationSet()) {
            return null;
        }

        $earthRadius = 6371000; // meters
        $latFrom = deg2rad((float) $this->office_latitude);
        $lonFrom = deg2rad((float) $this->office_longitude);
        $latTo   = deg2rad($lat);
        $lonTo   = deg2rad($lng);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(
            pow(sin($latDelta / 2), 2) +
            cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)
        ));

        return round($angle * $earthRadius, 1);
    }

    /**
     * Check if a given H:i time falls within the coordinator's allowed daily OJT schedule.
     * When $allowOvertime is true (e.g. for PM Out), times past dtr_end_time are allowed as long as >= dtr_start_time.
     */
    public function isWithinDtrSchedule(string $timeHi, bool $allowOvertime = false): bool
    {
        if (!$this->hasDtrScheduleSet()) {
            return true;
        }

        try {
            [$winStart, $winEnd] = $this->effectiveDtrWindow();
            $check = \Carbon\Carbon::createFromFormat('H:i', substr(trim($timeHi), 0, 5));
            $start = \Carbon\Carbon::createFromFormat('H:i', $winStart);
            $end   = \Carbon\Carbon::createFromFormat('H:i', $winEnd);

            if ($allowOvertime) {
                return $check->gte($start);
            }

            return $check->betweenIncluded($start, $end);
        } catch (\Throwable $e) {
            return true;
        }
    }

    /**
     * Check if a given H:i time is past the coordinator's regular end time (Overtime).
     */
    public function isOvertime(string $timeHi): bool
    {
        if (!$this->hasDtrScheduleSet()) {
            return false;
        }

        try {
            [, $winEnd] = $this->effectiveDtrWindow();
            $check = \Carbon\Carbon::createFromFormat('H:i', substr(trim($timeHi), 0, 5));
            $end   = \Carbon\Carbon::createFromFormat('H:i', $winEnd);

            return $check->gt($end);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Relationship: OJT Info (one-to-one)
     */
    public function ojtInfo()
    {
        return $this->hasOne(OjtInfo::class, 'user_id');
    }

    /**
     * Relationship: Past OJT Records (archived records from previous semesters)
     */
    public function pastOjtRecords()
    {
        return $this->hasMany(PastOjtRecord::class, 'user_id');
    }

    /**
     * Relationship: Required Documents assigned by admin
     */
    public function requiredDocuments()
    {
        return $this->hasMany(RequiredDocument::class, 'student_id');
    }

    /**
     * Relationship: Submitted Documents
     */
    public function documents()
    {
        return $this->hasMany(Document::class, 'user_id');
    }

    /**
     * Relationship: Notifications
     */
    public function notifications()
    {
        return $this->hasMany(NotificationLog::class, 'user_id');
    }

    /**
     * Relationship: Evaluations given by this user (supervisor/coordinator)
     */
    public function evaluationsGiven()
    {
        return $this->hasMany(Evaluation::class, 'supervisor_id');
    }

    /**
     * Relationship: Evaluations received by this user (trainee/student)
     */
    public function evaluationsReceived()
    {
        return $this->hasMany(Evaluation::class, 'trainee_id');
    }

    /**
     * ==================== NEW RELATIONSHIPS FOR OJT SYSTEM ====================
     */

    // DTR Relationships
    /**
     * Relationship: Daily Time Records submitted by student
     */
    public function dailyTimeRecords()
    {
        return $this->hasMany(DailyTimeRecord::class, 'student_id');
    }

    /**
     * Relationship: DTR entries verified by supervisor
     */
    public function verifiedDtrs()
    {
        return $this->hasMany(DailyTimeRecord::class, 'verified_by');
    }

    /**
     * Relationship: DTR corrections requested by student
     */
    public function dtrCorrections()
    {
        return $this->hasMany(DtrCorrection::class, 'student_id');
    }

    // Report Relationships
    /**
     * Relationship: Reports submitted by user
     */
    public function submittedReports()
    {
        return $this->hasMany(Report::class, 'submitted_by');
    }

    /**
     * Relationship: Reports reviewed by user (supervisor/coordinator)
     */
    public function reviewedReports()
    {
        return $this->hasMany(Report::class, 'reviewed_by');
    }

    /**
     * Relationship: Reports escalated to coordinator
     */
    public function escalatedReports()
    {
        return $this->hasMany(Report::class, 'escalated_to');
    }

    // Issue Relationships
    /**
     * Relationship: Issues reported by supervisor/coordinator
     */
    public function reportedIssues()
    {
        return $this->hasMany(Issue::class, 'reported_by');
    }

    /**
     * Relationship: Issues assigned to coordinator
     */
    public function assignedIssues()
    {
        return $this->hasMany(Issue::class, 'assigned_to');
    }

    /**
     * Relationship: Issues related to student
     */
    public function issues()
    {
        return $this->hasMany(Issue::class, 'student_id');
    }

    // OJT Placement Relationships
    /**
     * Relationship: OJT placements for student
     */
    public function placements()
    {
        return $this->hasMany(OjtPlacement::class, 'student_id');
    }

    /**
     * Relationship: OJT placements supervised by supervisor
     */
    public function supervisedPlacements()
    {
        return $this->hasMany(OjtPlacement::class, 'supervisor_id');
    }

    /**
     * Relationship: OJT placements coordinated by coordinator
     */
    public function coordinatedPlacements()
    {
        return $this->hasMany(OjtPlacement::class, 'coordinator_id');
    }

    /**
     * Relationship: Company placements (for company users)
     */
    public function companyPlacements()
    {
        return $this->hasMany(OjtPlacement::class, 'company_id');
    }

    /**
     * Active students count assigned to this coordinator, supervisor, or company
     */
    public function getActiveStudentsCountAttribute(): int
    {
        return OjtPlacement::where('status', 'active')
            ->where(function ($q) {
                $q->where('coordinator_id', $this->id)
                  ->orWhere('supervisor_id', $this->id)
                  ->orWhere('company_id', $this->id);
            })
            ->distinct('student_id')
            ->count('student_id');
    }

    /**
     * Get all active OJT placements assigned to this coordinator, supervisor, or company,
     * deduplicated by student_id with student profile and verified DTR hours loaded.
     */
    public function getActiveAssignedPlacementsAttribute()
    {
        return OjtPlacement::with([
                'student' => fn($q) => $q->with('ojtInfo')
                    ->withSum(['dailyTimeRecords as verified_hours' => fn($dq) => $dq->where('status', 'verified')], 'hours_worked'),
            ])
            ->where('status', 'active')
            ->where(function ($q) {
                $q->where('coordinator_id', $this->id)
                  ->orWhere('supervisor_id', $this->id)
                  ->orWhere('company_id', $this->id);
            })
            ->get()
            ->filter(fn($p) => $p->student !== null)
            ->unique('student_id')
            ->values();
    }

    // Completion Record Relationships
    /**
     * Relationship: Completion records for student
     */
    public function completionRecords()
    {
        return $this->hasMany(CompletionRecord::class, 'student_id');
    }

    /**
     * Relationship: Completion records approved by coordinator
     */
    public function approvedCompletions()
    {
        return $this->hasMany(CompletionRecord::class, 'approved_by');
    }

    // Activity Log Relationship
    /**
     * Relationship: Activity logs created by user
     */
    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class, 'user_id');
    }

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
