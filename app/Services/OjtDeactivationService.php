<?php

namespace App\Services;

use App\Models\User;
use App\Models\PastOjtRecord;
use App\Models\OjtInfo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OjtDeactivationService
{
    /**
     * End of semester archival.
     *
     * Archives ONLY students who have COMPLETED their OJT:
     *   - rendered_hours >= required_hours, AND
     *   - at least one approved evaluation exists.
     *
     * Incomplete students remain active (they stay on the Trainees page).
     * No accounts are deactivated.
     *
     * @param int|null $adminId The admin user ID performing the action
     * @param string|null $notes Optional notes for archival
     * @return array Result with counts and status
     */
    public static function deactivateAndArchiveOjtRecords(
        ?int $adminId = null,
        ?string $notes = null,
        ?string $schoolYear = null,
        ?string $semester = null
    ): array {
        try {
            DB::beginTransaction();

            $archivedCount = 0;
            $skippedCount  = 0;
            $errors = [];

            // Get all active students with OJT info and their evaluations
            $activeStudents = User::where('role', 'student')
                ->where('status', 'active')
                ->with(['ojtInfo', 'evaluationsReceived'])
                ->get();

            foreach ($activeStudents as $student) {
                try {
                    $ojtInfo = $student->ojtInfo;

                    // Skip students without OJT info
                    if (!$ojtInfo) {
                        $skippedCount++;
                        continue;
                    }

                    $requiredHours  = (float) ($ojtInfo->required_hours ?? 0);
                    $renderedHours  = (float) ($ojtInfo->rendered_hours ?? 0);
                    $hoursComplete  = $requiredHours > 0 && $renderedHours >= $requiredHours;

                    $hasApprovedEval = $student->evaluationsReceived
                        ->where('status', 'approved')
                        ->isNotEmpty();

                    // Only archive fully completed students
                    if (!$hoursComplete || !$hasApprovedEval) {
                        $skippedCount++;
                        continue;
                    }

                    // Archive the OJT record to past_ojt_records
                    self::archiveOjtRecord($student, $adminId, $notes, $schoolYear, $semester);
                    $archivedCount++;

                    // Log the activity
                    ActivityLogService::logOjtDeactivation(
                        $student->id,
                        $student->email,
                        $ojtInfo->company_name
                    );

                } catch (\Exception $e) {
                    $errors[] = [
                        'student_id'    => $student->id,
                        'student_email' => $student->email,
                        'error'         => $e->getMessage(),
                    ];
                    Log::error('Error archiving student: ' . $e->getMessage(), [
                        'student_id' => $student->id,
                    ]);
                }
            }

            DB::commit();

            ActivityLogService::logBulkOjtDeactivation($archivedCount, $archivedCount, count($errors));

            return [
                'success'           => true,
                'deactivated_count' => $archivedCount,
                'archived_count'    => $archivedCount,
                'skipped_count'     => $skippedCount,
                'errors'            => $errors,
                'message'           => "Archived {$archivedCount} completed student records. {$skippedCount} incomplete student(s) remain active.",
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('OJT archival service error: ' . $e->getMessage());
            return [
                'success'           => false,
                'message'           => 'Error during OJT archival: ' . $e->getMessage(),
                'deactivated_count' => 0,
                'archived_count'    => 0,
                'errors'            => [],
            ];
        }
    }

    /**
     * Archive a single student's OJT record to past_ojt_records
     * 
     * @param User $student
     * @param int|null $adminId
     * @param string|null $notes
     * @param string|null $schoolYear
     * @param string|null $semester
     * @return PastOjtRecord
     */
    private static function archiveOjtRecord(
        User $student,
        ?int $adminId = null,
        ?string $notes = null,
        ?string $schoolYear = null,
        ?string $semester = null
    ): PastOjtRecord {
        $ojtInfo = $student->ojtInfo;

        return PastOjtRecord::create([
            'user_id' => $student->id,
            'student_number' => $ojtInfo->student_number,
            'course' => $ojtInfo->course,
            'year_level' => $ojtInfo->year_level,
            'school_year' => $schoolYear ?? $ojtInfo->school_year ?? '2025-2026',
            'semester' => $semester ?? $ojtInfo->semester ?? '1st Semester',
            'company_name' => $ojtInfo->company_name,
            'company_email' => $ojtInfo->company_email,
            'company_address' => $ojtInfo->company_address,
            'supervisor_name' => $ojtInfo->supervisor_name,
            'supervisor_contact' => $ojtInfo->supervisor_contact,
            'ojt_start' => $ojtInfo->ojt_start,
            'ojt_end' => $ojtInfo->ojt_end,
            'required_hours' => $ojtInfo->required_hours,
            'rendered_hours' => $ojtInfo->rendered_hours,
            'ojt_status' => $ojtInfo->ojt_status,
            'archived_by' => $adminId,
            'archive_notes' => $notes ?? 'End of batch deactivation',
        ]);
    }

    /**
     * Reactivate a single student account
     * Useful if a student needs to re-enroll for next semester
     * 
     * @param int $studentId
     * @return array
     */
    public static function reactivateStudent(int $studentId): array
    {
        try {
            $student = User::findOrFail($studentId);

            if ($student->role !== 'student') {
                return [
                    'success' => false,
                    'message' => 'Only student accounts can be reactivated.',
                ];
            }

            $student->update(['status' => 'active']);

            ActivityLogService::logOjtReactivation($student->id, $student->email);

            return [
                'success' => true,
                'message' => 'Student account reactivated successfully.',
            ];

        } catch (\Exception $e) {
            Log::error('Error reactivating student: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error reactivating student: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Get summary of past OJT records for a student
     * 
     * @param int $studentId
     * @return array
     */
    public static function getPastOjtRecordsSummary(int $studentId): array
    {
        $pastRecords = PastOjtRecord::where('user_id', $studentId)
            ->orderBy('archived_at', 'desc')
            ->get();

        return [
            'total_past_records' => $pastRecords->count(),
            'records' => $pastRecords,
        ];
    }
}
