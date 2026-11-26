<?php

namespace App\Services;

use App\Models\AcademicTerm;
use App\Models\Grade;
use App\Models\User;
use App\Services\OjtDeactivationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AcademicTermService
{
    /**
     * Check if all active OJT trainees have completed their required hours,
     * placements, and evaluations/grades before a batch can be ended.
     */
    public static function getBatchReadinessSummary(): array
    {
        $activeStudents = User::where('role', 'student')
            ->where('status', '!=', 'inactive')
            ->whereDoesntHave('pastOjtRecords')
            ->with([
                'ojtInfo',
                'evaluationsReceived',
                'placements' => fn($q) => $q->where('status', 'active'),
            ])
            ->withSum(['dailyTimeRecords as verified_hours' => fn($q) => $q->where('status', 'verified')], 'hours_worked')
            ->orderBy('lname')
            ->orderBy('fname')
            ->get();

        $incompleteStudents = [];
        $completedStudents  = [];

        foreach ($activeStudents as $student) {
            $reasons = [];

            $course        = $student->course ?? $student->ojtInfo?->course;
            $defaultHours  = in_array($course, ['BSCS', 'CS']) ? 240 : 720;
            $requiredHours = (float) ($student->ojtInfo?->required_hours ?: $defaultHours);
            $renderedHours = (float) ($student->verified_hours ?? ($student->ojtInfo?->rendered_hours ?? 0));

            // 1. Check if student has an active placement or company assigned
            $hasPlacement = $student->placements->isNotEmpty() || !empty($student->ojtInfo?->company_name);
            if (!$hasPlacement) {
                $reasons[] = 'No Active Placement / Company';
            }

            // 2. Check if required OJT hours were completed
            if ($requiredHours <= 0 || $renderedHours < $requiredHours) {
                $remaining = max(0, round($requiredHours - $renderedHours, 2));
                $reasons[] = "Incomplete hours ({$renderedHours}/{$requiredHours} hrs — {$remaining} hrs remaining)";
            }

            // 3. Check if Evaluation or Grade is done
            $hasApprovedEval = $student->evaluationsReceived->where('status', 'approved')->isNotEmpty();
            $hasGrade = Grade::where('student_id', $student->id)->whereNotNull('final_grade')->exists();
            if (!$hasApprovedEval && !$hasGrade) {
                $reasons[] = 'No approved evaluation or final grade yet';
            }

            if (!empty($reasons)) {
                $incompleteStudents[] = [
                    'id'             => $student->id,
                    'name'           => $student->full_name,
                    'student_number' => $student->student_number ?? $student->ojtInfo?->student_number ?? 'N/A',
                    'company'        => $student->ojtInfo?->company_name ?? 'No Company',
                    'rendered_hours' => $renderedHours,
                    'required_hours' => $requiredHours,
                    'reasons'        => $reasons,
                ];
            } else {
                $completedStudents[] = [
                    'id'             => $student->id,
                    'name'           => $student->full_name,
                    'student_number' => $student->student_number ?? $student->ojtInfo?->student_number ?? 'N/A',
                    'company'        => $student->ojtInfo?->company_name ?? 'No Company',
                    'rendered_hours' => $renderedHours,
                    'required_hours' => $requiredHours,
                ];
            }
        }

        $isReady = count($incompleteStudents) === 0;

        return [
            'is_ready'            => $isReady,
            'total_students'      => $activeStudents->count(),
            'completed_count'     => count($completedStudents),
            'incomplete_count'    => count($incompleteStudents),
            'incomplete_students' => $incompleteStudents,
            'completed_students'  => $completedStudents,
        ];
    }

    /**
     * Get the active academic term
     */
    public static function getCurrentTerm(): AcademicTerm
    {
        return AcademicTerm::current();
    }

    /**
     * Get available school years starting from 2025-2026 onwards
     */
    public static function getAvailableSchoolYears(): array
    {
        $startYear = 2025;
        $endYear   = $startYear + 10; // 2025-2026 to 2035-2036

        $schoolYears = [];
        for ($y = $startYear; $y <= $endYear; $y++) {
            $schoolYears[] = "{$y}-" . ($y + 1);
        }

        return $schoolYears;
    }

    /**
     * Get available semester options
     */
    public static function getAvailableSemesters(): array
    {
        return [
            '1st Semester',
            '2nd Semester',
            'Summer',
        ];
    }

    /**
     * End the current batch and transition to a new School Year and Semester
     */
    public static function endBatchAndStartNewTerm(
        string $newSchoolYear,
        string $newSemester,
        ?int $adminId = null,
        ?string $notes = null,
        bool $archiveStudents = true
    ): array {
        // ENFORCE: All active students must be completely finished before batch can be ended
        $readiness = self::getBatchReadinessSummary();
        if (!$readiness['is_ready']) {
            $count = $readiness['incomplete_count'];
            $sampleNames = collect($readiness['incomplete_students'])->take(3)->pluck('name')->implode(', ');
            $moreText = $count > 3 ? " and " . ($count - 3) . " more" : "";

            return [
                'success' => false,
                'message' => "Cannot end batch yet! There are still {$count} student(s) with incomplete OJT requirements ({$sampleNames}{$moreText}). All required hours and evaluations/grades must be completed before ending the batch.",
            ];
        }

        try {
            DB::beginTransaction();

            $currentTerm = self::getCurrentTerm();
            $archiveResult = null;

            // 1. Archive current student accounts if requested
            if ($archiveStudents) {
                $archiveResult = OjtDeactivationService::deactivateAndArchiveOjtRecords(
                    adminId: $adminId,
                    notes: $notes,
                    schoolYear: $currentTerm->school_year,
                    semester: $currentTerm->semester
                );
            }

            // 2. End current academic term
            $currentTerm->update([
                'is_active' => false,
                'ended_at' => now(),
                'ended_by' => $adminId,
                'notes' => $notes,
            ]);

            // 3. Deactivate any other active terms
            AcademicTerm::where('is_active', true)->update([
                'is_active' => false,
                'ended_at' => now(),
                'ended_by' => $adminId,
            ]);

            // 4. Create and activate the new term
            $newTerm = AcademicTerm::create([
                'school_year' => $newSchoolYear,
                'semester' => $newSemester,
                'is_active' => true,
                'started_at' => now(),
                'started_by' => $adminId,
                'notes' => "Started new batch term after ending {$currentTerm->full_label}",
            ]);

            DB::commit();

            Log::info("OJT batch transitioned successfully from {$currentTerm->full_label} to {$newTerm->full_label}", [
                'admin_id' => $adminId,
                'archived_count' => $archiveResult['archived_count'] ?? 0,
            ]);

            return [
                'success' => true,
                'previous_term' => $currentTerm,
                'new_term' => $newTerm,
                'archived_count' => $archiveResult['archived_count'] ?? 0,
                'deactivated_count' => $archiveResult['deactivated_count'] ?? 0,
                'message' => "Successfully ended {$currentTerm->full_label} and activated {$newTerm->full_label}." .
                    ($archiveResult ? " Archived {$archiveResult['archived_count']} student records." : ''),
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error ending batch and starting new term: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Failed to transition academic batch: ' . $e->getMessage(),
            ];
        }
    }
}
