<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PastOjtRecord;
use App\Services\AcademicTermService;
use Illuminate\Http\Request;

class OjtFileRecordController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'company'    => 'nullable|string|max:255',
            'student'    => 'nullable|string|max:255',
            'schoolyear' => 'nullable|string|max:30',
            'semester'   => 'nullable|string|max:50',
        ]);

        $companyFilter    = trim((string) ($filters['company'] ?? ''));
        $studentFilter    = trim((string) ($filters['student'] ?? ''));
        $schoolYearFilter = trim((string) ($filters['schoolyear'] ?? ''));
        $semesterFilter   = trim((string) ($filters['semester'] ?? ''));

        if ($schoolYearFilter !== '') {
            $schoolYearFilter = $this->normalizeSchoolYear($schoolYearFilter);
        }
        if ($semesterFilter !== '') {
            $semesterFilter = $this->normalizeSemester($semesterFilter);
        }

        $allRecords = $this->collectAllOjtRecords();

        $records = $this->filterOjtRecords(
            $allRecords,
            $companyFilter !== '' ? $companyFilter : null,
            $studentFilter !== '' ? $studentFilter : null,
            $schoolYearFilter !== '' ? $schoolYearFilter : null,
            $semesterFilter !== '' ? $semesterFilter : null
        );

        // Merge configured school years & semesters with any distinct values present in records
        $recordSchoolYears = collect($allRecords)->pluck('school_year')->filter()->unique()->values()->all();
        $availableSchoolYears = array_values(array_unique(array_merge(
            $recordSchoolYears,
            $this->getAvailableSchoolYears()
        )));
        sort($availableSchoolYears);

        $recordSemesters = collect($allRecords)->pluck('semester')->filter()->unique()->values()->all();
        $availableSemesters = array_values(array_unique(array_merge(
            AcademicTermService::getAvailableSemesters(),
            $recordSemesters
        )));

        return view('admin.ojt-file-records', [
            'records'              => $records,
            'companyFilter'        => $companyFilter,
            'studentFilter'        => $studentFilter,
            'schoolYearFilter'     => $schoolYearFilter,
            'semesterFilter'       => $semesterFilter,
            'availableSchoolYears' => $availableSchoolYears,
            'availableSemesters'   => $availableSemesters,
            'totalCompanies'       => collect($records)->pluck('company_name')->unique()->count(),
            'totalStudents'        => collect($records)->pluck('student_name')->unique()->count(),
            'totalPairs'           => count($records),
        ]);
    }

    /**
     * Get available school years starting from SY-2025-2026 onwards.
     */
    private function getAvailableSchoolYears(): array
    {
        $years = AcademicTermService::getAvailableSchoolYears();
        $formatted = array_map(fn($sy) => $this->normalizeSchoolYear($sy), $years);
        if (!in_array('SY-2025-2026', $formatted, true)) {
            array_unshift($formatted, 'SY-2025-2026');
        }
        return array_values(array_unique($formatted));
    }

    private function normalizeSchoolYear(?string $sy): string
    {
        $sy = trim((string) $sy);
        if ($sy === '') {
            return 'SY-2025-2026';
        }
        if (preg_match('/(20\d{2})\s*-\s*(20\d{2})/', $sy, $m)) {
            return "SY-{$m[1]}-{$m[2]}";
        }
        if ( stripos($sy, 'SY-') === 0 ) {
            return strtoupper($sy);
        }
        return 'SY-' . $sy;
    }

    private function normalizeSemester(?string $sem): string
    {
        $sem = trim((string) $sem);
        if ($sem === '') {
            return '2nd Semester';
        }
        $lower = strtolower($sem);
        if (str_contains($lower, '1st') || str_contains($lower, 'first')) {
            return '1st Semester';
        }
        if (str_contains($lower, '2nd') || str_contains($lower, 'second')) {
            return '2nd Semester';
        }
        if (str_contains($lower, 'summer') || str_contains($lower, 'midyear')) {
            return 'Summer';
        }
        return $sem;
    }

    /**
     * Collect all archived OJT records from both Database and physical OJT FILE folder.
     */
    private function collectAllOjtRecords(): array
    {
        $records = [];

        // 1. Fetch archived records from Database
        try {
            $dbPastRecords = PastOjtRecord::with('student')->get();

            foreach ($dbPastRecords as $dbRec) {
                $studentName = $dbRec->student?->full_name ?? ($dbRec->student_number ?? 'Student #' . $dbRec->user_id);
                $companyName = trim((string) ($dbRec->company_name ?: 'Unassigned Company'));
                $schoolYear  = $this->normalizeSchoolYear($dbRec->school_year ?: 'SY-2025-2026');
                $semester    = $this->normalizeSemester($dbRec->semester ?: '2nd Semester');
                $key         = strtolower($companyName . '|' . $studentName . '|' . $schoolYear . '|' . $semester);

                if (!isset($records[$key])) {
                    $records[$key] = [
                        'company_name'   => $companyName,
                        'student_name'   => $studentName,
                        'student_number' => (string) ($dbRec->student_number ?? $dbRec->student?->student_number ?? ''),
                        'student_id'     => $dbRec->user_id,
                        'document_count' => 1,
                        'sample_file'    => 'Archived DB Record',
                        'hours'          => ($dbRec->rendered_hours ?: ($dbRec->required_hours ?: 720)) . ' hrs',
                        'school_year'    => $schoolYear,
                        'semester'       => $semester,
                    ];
                }
            }
        } catch (\Exception $e) {
            // Non-blocking fallback if database table not yet populated
        }

        // 2. Scan physical files in OJT FILE
        $baseDir = base_path('OJT FILE');

        if (is_dir($baseDir)) {
            $genericNames = [
                'comletter',
                'comlettergroup',
                'memorandum of agreement',
                'moa',
                'training agreement',
                'endorsement letter for on the job training',
                'endorsement letter',
            ];

            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($baseDir, \FilesystemIterator::SKIP_DOTS)
            );

            foreach ($iterator as $fileInfo) {
                if (!$fileInfo->isFile()) {
                    continue;
                }

                $extension = strtolower($fileInfo->getExtension());
                if (!in_array($extension, ['docx', 'doc', 'pdf'], true)) {
                    continue;
                }

                $relativePath = str_replace([$baseDir . '/', $baseDir . '\\'], '', $fileInfo->getPathname());
                $normalizedRelPath = str_replace('\\', '/', $relativePath);
                $pathParts = explode('/', $normalizedRelPath);
                $companyName = trim($pathParts[0] ?? '');
                if ($companyName === '') {
                    continue;
                }

                // Skip RENO company records
                if (strtolower($companyName) === 'reno') {
                    continue;
                }

                // Determine School Year & Semester from folder/file path if explicitly present;
                // otherwise default legacy OJT FILE archive to SY-2025-2026 & 2nd Semester
                // (never rely on file mtime because server upload dates overwrite mtime).
                if (preg_match('/(20\d{2})\s*-\s*(20\d{2})/', $normalizedRelPath, $syMatch)) {
                    $fileSy = "SY-{$syMatch[1]}-{$syMatch[2]}";
                } else {
                    $fileSy = 'SY-2025-2026';
                }

                $lowerPath = strtolower($normalizedRelPath);
                if (str_contains($lowerPath, '1st sem') || str_contains($lowerPath, 'first sem')) {
                    $fileSem = '1st Semester';
                } elseif (str_contains($lowerPath, 'summer') || str_contains($lowerPath, 'midyear')) {
                    $fileSem = 'Summer';
                } else {
                    $fileSem = '2nd Semester';
                }

                $baseName = pathinfo($fileInfo->getFilename(), PATHINFO_FILENAME);
                $studentName = null;

                if (strpos($baseName, '.') !== false) {
                    $candidate = trim(strtok($baseName, '.'));
                    $candidateLower = strtolower($candidate);

                    if ($candidate !== '' && !in_array($candidateLower, $genericNames, true)) {
                        $studentName = $candidate;
                    }
                }

                if ($studentName === null) {
                    continue;
                }

                $key = strtolower($companyName . '|' . $studentName . '|' . $fileSy . '|' . $fileSem);

                if (!isset($records[$key])) {
                    $records[$key] = [
                        'company_name'   => $companyName,
                        'student_name'   => $studentName,
                        'student_number' => '',
                        'student_id'     => null,
                        'document_count' => 0,
                        'sample_file'    => $relativePath,
                        'hours'          => '720 hrs',
                        'school_year'    => $fileSy,
                        'semester'       => $fileSem,
                    ];
                }

                $records[$key]['document_count']++;
            }
        }

        $recordList = array_values($records);

        usort($recordList, function (array $left, array $right) {
            return [strtolower($left['company_name']), strtolower($left['student_name'])]
                <=> [strtolower($right['company_name']), strtolower($right['student_name'])];
        });

        return $recordList;
    }

    /**
     * Filter OJT records by Company, Student, School Year, and Semester.
     */
    private function filterOjtRecords(
        array $records,
        ?string $companyFilter = null,
        ?string $studentFilter = null,
        ?string $schoolYearFilter = null,
        ?string $semesterFilter = null
    ): array {
        $normalizedSyFilter  = $schoolYearFilter ? $this->normalizeSchoolYear($schoolYearFilter) : null;
        $normalizedSemFilter = $semesterFilter ? $this->normalizeSemester($semesterFilter) : null;

        return array_values(array_filter($records, function (array $record) use (
            $companyFilter,
            $studentFilter,
            $normalizedSyFilter,
            $normalizedSemFilter
        ) {
            // 1. Filter by School Year
            if ($normalizedSyFilter !== null) {
                $recSy = $this->normalizeSchoolYear($record['school_year'] ?? '');
                if (strcasecmp($recSy, $normalizedSyFilter) !== 0) {
                    return false;
                }
            }

            // 2. Filter by Semester
            if ($normalizedSemFilter !== null) {
                $recSem = $this->normalizeSemester($record['semester'] ?? '');
                if (strcasecmp($recSem, $normalizedSemFilter) !== 0) {
                    return false;
                }
            }

            // 3. Filter by Company Name
            if ($companyFilter !== null && $companyFilter !== '') {
                $companyName = (string) ($record['company_name'] ?? '');
                if (stripos($companyName, $companyFilter) === false) {
                    return false;
                }
            }

            // 4. Filter by Student Name or Student Number
            if ($studentFilter !== null && $studentFilter !== '') {
                $studentName   = (string) ($record['student_name'] ?? '');
                $studentNumber = (string) ($record['student_number'] ?? '');
                $haystack      = strtolower($studentName . ' ' . str_replace(',', ' ', $studentName) . ' ' . $studentNumber);
                $needle        = strtolower(trim($studentFilter));

                if (str_contains($haystack, $needle)) {
                    return true;
                }

                // Also support multi-word search in any order (e.g. "Eunice Garcia" matching "garcia, Eunice")
                $tokens = preg_split('/[\s,]+/', $needle, -1, PREG_SPLIT_NO_EMPTY);
                if (empty($tokens)) {
                    return true;
                }
                foreach ($tokens as $token) {
                    if (!str_contains($haystack, $token)) {
                        return false;
                    }
                }
            }

            return true;
        }));
    }
}
