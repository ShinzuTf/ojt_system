<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReader;

class StudentWhitelistService
{
    // Use versioned cache key so any stale/empty cache is immediately bypassed
    protected const CACHE_KEY = 'student_whitelist_map_v4';

    /**
     * Find a student record by student number.
     * Tries cache first, then falls back to direct disk reload to guarantee no false negatives.
     */
    public function findRecord(string $studentNumber): ?array
    {
        $normalized = $this->normalizeStudentNumber($studentNumber);
        if ($normalized === '') {
            return null;
        }

        // 1. Search in cached/loaded map
        $map = $this->getWhitelistMap();
        $record = $this->searchMap($map, $normalized);
        if ($record !== null) {
            return $record;
        }

        // 2. Fallback: If not found, immediately reload fresh from disk files!
        // This prevents ANY student rejection caused by stale cache or newly added files.
        $freshMap = $this->loadWhitelistMap();
        if (!empty($freshMap)) {
            $record = $this->searchMap($freshMap, $normalized);
            if ($record !== null) {
                try {
                    Cache::put(self::CACHE_KEY, $freshMap, config('student-whitelist.cache_ttl', 3600));
                } catch (\Throwable $e) {}
                return $record;
            }
        }

        return null;
    }

    /**
     * Search for a student number inside a whitelist map with all variants.
     */
    protected function searchMap(array $map, string $normalized): ?array
    {
        if (empty($map)) {
            return null;
        }

        // Exact match
        if (isset($map[$normalized])) {
            return $this->formatRecord($map[$normalized], $normalized);
        }

        // Unpadded numeric match ('00044817' -> '44817')
        $digitsOnly = preg_replace('/\D/', '', $normalized);
        $unpadded = ltrim($digitsOnly, '0');

        if ($unpadded !== '' && isset($map[$unpadded])) {
            return $this->formatRecord($map[$unpadded], $normalized);
        }

        // Zero-padded 8 digits ('44817' -> '00044817')
        if ($unpadded !== '') {
            $padded8 = str_pad($unpadded, 8, '0', STR_PAD_LEFT);
            if (isset($map[$padded8])) {
                return $this->formatRecord($map[$padded8], $normalized);
            }
        }

        // Deep loop check across all map keys
        if ($unpadded !== '') {
            foreach ($map as $key => $val) {
                $keyDigits = preg_replace('/\D/', '', (string)$key);
                $keyUnpadded = ltrim($keyDigits, '0');
                if ($keyUnpadded !== '' && $keyUnpadded === $unpadded) {
                    return $this->formatRecord($val, $normalized);
                }
            }
        }

        return null;
    }

    protected function formatRecord(mixed $entry, string $studentNumber): array
    {
        if (is_array($entry)) {
            return $entry;
        }

        return [
            'student_number' => $studentNumber,
            'name'           => is_string($entry) ? $entry : null,
            'fname'          => null,
            'lname'          => null,
            'course'         => 'BSIT',
        ];
    }

    /**
     * Return whether the provided student number exists in the whitelist.
     */
    public function isWhitelisted(string $studentNumber): bool
    {
        return $this->findRecord($studentNumber) !== null;
    }

    /**
     * Returns the approved name for the student number, if available.
     */
    public function getStudentName(string $studentNumber): ?string
    {
        $record = $this->findRecord($studentNumber);
        return $record['name'] ?? null;
    }

    /**
     * Returns the detected course for the student number (e.g. 'BSIT' or 'BSCS').
     */
    public function getStudentCourse(string $studentNumber): ?string
    {
        $record = $this->findRecord($studentNumber);
        return $record['course'] ?? null;
    }

    /**
     * Returns detailed student information from the whitelist.
     */
    public function getStudentDetails(string $studentNumber): ?array
    {
        $record = $this->findRecord($studentNumber);
        if (!$record) {
            return null;
        }

        $rawCourse = strtoupper((string)($record['course'] ?? ''));
        $course = in_array($rawCourse, ['BSCS', 'CS', 'BS COMPUTER SCIENCE']) ? 'BSCS' : 'BSIT';
        $hours = ($course === 'BSCS') ? 240 : 720;
        $courseLabel = ($course === 'BSCS') ? 'BS Computer Science (BSCS)' : 'BS Information Technology (BSIT)';

        return [
            'whitelisted'    => true,
            'student_number' => $record['student_number'] ?? $studentNumber,
            'name'           => $record['name'] ?? null,
            'fname'          => $record['fname'] ?? null,
            'lname'          => $record['lname'] ?? null,
            'course'         => $course,
            'course_label'   => $courseLabel,
            'required_hours' => $hours,
        ];
    }

    /**
     * Strictly verify Student Number, First Name, Last Name, and Course upon registration submit
     * without exposing student data beforehand for privacy.
     */
    public function verifyStudentIdentity(
        string $studentNumber,
        string $fname,
        string $lname,
        string $course,
        ?string $mname = null
    ): array {
        $details = $this->getStudentDetails($studentNumber);

        // 1. Check if Student Number exists in whitelist
        if (!$details) {
            return [
                'valid'   => false,
                'field'   => 'student_number',
                'message' => 'The student number you entered is not in the authorized OJT student list.',
            ];
        }

        // 2. Check if First Name and Last Name match the Student Number record
        $inputFname = $this->normalizeNameForComparison($fname);
        $inputLname = $this->normalizeNameForComparison($lname);

        $recordName  = $this->normalizeNameForComparison((string) ($details['name'] ?? ''));
        $recordFname = $this->normalizeNameForComparison((string) ($details['fname'] ?? ''));
        $recordLname = $this->normalizeNameForComparison((string) ($details['lname'] ?? ''));

        if ($recordName !== '') {
            $lnameMatches = false;
            $fnameMatches = false;

            if ($recordLname !== '') {
                $lnameMatches = ($inputLname !== '' && $inputLname === $recordLname);
            } else {
                // Fallback if whitelist name did not use "Last, First" comma format
                $lnameMatches = ($inputLname !== '' && str_contains(' ' . $recordName . ' ', ' ' . $inputLname . ' '));
            }

            if ($recordFname !== '') {
                // Remove trailing 1-letter middle initial from whitelist fname if present (e.g. "juan d" -> "juan")
                $recordFnameWithoutMi = trim((string) preg_replace('/\s+[a-z]$/i', '', $recordFname));

                if ($inputFname !== '') {
                    if (
                        $inputFname === $recordFname ||
                        $inputFname === $recordFnameWithoutMi ||
                        str_starts_with($recordFname, $inputFname . ' ') ||
                        str_starts_with($inputFname, $recordFnameWithoutMi . ' ')
                    ) {
                        $fnameMatches = true;
                    }
                }
            } else {
                $fnameMatches = ($inputFname !== '' && str_contains(' ' . $recordName . ' ', ' ' . $inputFname . ' '));
            }

            if (!$lnameMatches || !$fnameMatches) {
                return [
                    'valid'   => false,
                    'field'   => 'name',
                    'message' => 'The First Name and/or Last Name you entered does not match the official record for Student Number ' . trim($studentNumber) . '.',
                ];
            }
        }

        // 3. Check if Course matches the Student Number record
        $cleanCourse = strtoupper(trim($course));
        $normalizedInputCourse = in_array($cleanCourse, ['BSCS', 'CS', 'BS COMPUTER SCIENCE'])
            ? 'BSCS'
            : (in_array($cleanCourse, ['BSIT', 'IT', 'BS INFORMATION TECHNOLOGY']) ? 'BSIT' : '');

        if ($normalizedInputCourse === '' || $normalizedInputCourse !== $details['course']) {
            return [
                'valid'   => false,
                'field'   => 'course',
                'message' => 'The Course you selected does not match the official record for Student Number ' . trim($studentNumber) . '.',
            ];
        }

        return [
            'valid'          => true,
            'course'         => $details['course'],
            'required_hours' => $details['required_hours'],
        ];
    }

    protected function normalizeNameForComparison(string $value): string
    {
        $value = str_ireplace(['ñ', 'Ñ'], 'n', $value);
        $value = strtolower($value);
        $value = preg_replace('/[^a-z\s]/', ' ', $value);
        return trim((string) preg_replace('/\s+/', ' ', (string) $value));
    }

    /**
     * Get count of currently authorized whitelisted student numbers.
     */
    public function getWhitelistedCount(): int
    {
        return count($this->getWhitelistMap());
    }

    /**
     * Import an uploaded Excel / CSV file containing student numbers.
     */
    public function importExcel(\Illuminate\Http\UploadedFile $file): array
    {
        $directory = base_path('validation');
        if (!file_exists($directory)) {
            mkdir($directory, 0777, true);
        }

        $extension = strtolower($file->getClientOriginalExtension());
        $filename = 'uploaded_whitelist.' . ($extension === 'csv' ? 'csv' : 'xlsx');
        $destinationPath = $directory . '/' . $filename;

        // Move the uploaded file to validation directory
        $file->move($directory, $filename);

        // Also copy as bist3.xlsx for fallback compatibility
        @copy($destinationPath, $directory . '/bist3.xlsx');

        // Clear cache so changes take effect immediately
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (\Throwable $e) {}

        // Force reload map
        $map = $this->loadWhitelistMap();
        $count = count($map);

        return [
            'success' => true,
            'count'   => $count,
            'message' => "Successfully imported Excel! {$count} student numbers are now authorized for student registration.",
        ];
    }

    protected function getWhitelistMap(): array
    {
        try {
            $cached = Cache::get(self::CACHE_KEY);
            if (is_array($cached) && !empty($cached)) {
                return $cached;
            }
        } catch (\Throwable $e) {
            // Cache driver issue, bypass to direct load
        }

        $map = $this->loadWhitelistMap();

        if (!empty($map)) {
            try {
                Cache::put(self::CACHE_KEY, $map, config('student-whitelist.cache_ttl', 3600));
            } catch (\Throwable $e) {}
        }

        return $map;
    }

    /**
     * Loads student records from all discovered whitelist files across validation directories.
     */
    protected function loadWhitelistMap(): array
    {
        $filePaths = $this->getSourceFilePaths();
        if (empty($filePaths)) {
            Log::warning('StudentWhitelistService: No whitelist source files found.');
            return [];
        }

        $combinedMap = [];

        foreach ($filePaths as $filePath) {
            $rows = $this->readRowsFromFile($filePath);
            if (empty($rows)) {
                continue;
            }

            foreach ($rows as $row) {
                $values = array_values(array_filter(array_map('trim', $row), function ($v) {
                    return $v !== '';
                }));

                if (empty($values) || $this->isHeaderRow($values)) {
                    continue;
                }

                $numberCandidate = null;
                $nameCandidate = null;

                foreach ($values as $index => $value) {
                    if ($this->looksLikeStudentNumber($value)) {
                        $numberCandidate = $value;
                        $nameCandidate = $values[$index + 1] ?? null;
                        break;
                    }
                }

                if (!$numberCandidate) {
                    continue;
                }

                // Detect course from row
                $courseCandidate = null;
                foreach ($values as $val) {
                    $clean = strtoupper(trim($val));
                    if (in_array($clean, ['BSCS', 'CS', 'BS COMPUTER SCIENCE', 'BSIT', 'IT', 'BS INFORMATION TECHNOLOGY'])) {
                        $courseCandidate = in_array($clean, ['BSCS', 'CS', 'BS COMPUTER SCIENCE']) ? 'BSCS' : 'BSIT';
                        break;
                    }
                }

                if (!$courseCandidate) {
                    if (stripos($filePath, 'bscs') !== false) {
                        $courseCandidate = 'BSCS';
                    } else {
                        $courseCandidate = 'BSIT';
                    }
                }

                $studentNumber = $this->normalizeStudentNumber($numberCandidate);
                $studentName = $nameCandidate ? trim($nameCandidate) : null;

                $fname = null;
                $lname = null;
                if ($studentName && str_contains($studentName, ',')) {
                    $nameParts = explode(',', $studentName, 2);
                    $lname = ucwords(strtolower(trim($nameParts[0])));
                    $fname = ucwords(strtolower(trim($nameParts[1])));
                }

                $record = [
                    'student_number' => $studentNumber,
                    'name'           => $studentName,
                    'fname'          => $fname,
                    'lname'          => $lname,
                    'course'         => $courseCandidate,
                ];

                $combinedMap[$studentNumber] = $record;

                // Also index unpadded number and zero-padded 8 digits
                $unpadded = ltrim($studentNumber, '0');
                if ($unpadded !== '') {
                    $combinedMap[$unpadded] = $record;
                    $combinedMap[str_pad($unpadded, 8, '0', STR_PAD_LEFT)] = $record;
                }
            }
        }

        return $combinedMap;
    }

    /**
     * Reads rows from a file supporting .xlsx (via ZipArchive or PhpSpreadsheet) and .csv.
     */
    protected function readRowsFromFile(string $filePath): array
    {
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        if ($ext === 'csv') {
            return $this->readCsvRows($filePath);
        }

        if ($ext === 'xlsx') {
            // High-speed native ZipArchive extraction first
            $rows = $this->loadRowsDirectlyFromZip($filePath);
            if (!empty($rows)) {
                return $rows;
            }

            // Fallback to PhpSpreadsheet if available
            try {
                $reader = IOFactory::createReaderForFile($filePath);
                if ($reader instanceof IReader) {
                    $spreadsheet = $reader->load($filePath);
                    $worksheet = $spreadsheet->getActiveSheet();
                    return $worksheet->toArray(null, true, true, true);
                }
            } catch (\Throwable $e) {
                Log::warning('StudentWhitelistService: PhpSpreadsheet failed for ' . $filePath . ': ' . $e->getMessage());
            }
        }

        return [];
    }

    /**
     * Native CSV reader.
     */
    protected function readCsvRows(string $filePath): array
    {
        $rows = [];
        if (!file_exists($filePath)) {
            return [];
        }

        $handle = @fopen($filePath, 'r');
        if (!$handle) {
            return [];
        }

        while (($data = fgetcsv($handle)) !== false) {
            $rows[] = $data;
        }

        fclose($handle);
        return $rows;
    }

    /**
     * High performance native PHP ZipArchive reader for .xlsx.
     * Bypasses file permissions/wrappers and memory issues.
     */
    protected function loadRowsDirectlyFromZip(string $filePath): array
    {
        if (!class_exists('\ZipArchive')) {
            return [];
        }

        $zip = new \ZipArchive();
        if ($zip->open($filePath) !== true) {
            return [];
        }

        $sharedStrings = [];
        $stringsXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($stringsXml) {
            $xml = @simplexml_load_string($stringsXml);
            if ($xml && isset($xml->si)) {
                foreach ($xml->si as $si) {
                    $sharedStrings[] = (string)($si->t ?? $si->r->t ?? '');
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        if (!$sheetXml) {
            $zip->close();
            return [];
        }

        $xml = @simplexml_load_string($sheetXml);
        if (!$xml || !isset($xml->sheetData->row)) {
            $zip->close();
            return [];
        }

        $rows = [];
        foreach ($xml->sheetData->row as $row) {
            $rowData = [];
            foreach ($row->c as $cell) {
                $type = (string)$cell['t'];
                $val = (string)$cell->v;
                if ($type === 's' && isset($sharedStrings[(int)$val])) {
                    $val = $sharedStrings[(int)$val];
                }
                $rowData[] = $val;
            }
            $rows[] = $rowData;
        }

        $zip->close();
        return $rows;
    }

    /**
     * Scans for all potential whitelist files in all possible directories.
     */
    protected function getSourceFilePaths(): array
    {
        $found = [];

        // Direct explicit paths
        $explicit = [
            base_path('validation/uploaded_whitelist.xlsx'),
            base_path('validation/uploaded_whitelist.csv'),
            base_path('validation/bist3.xlsx'),
            base_path('validation/BIST3.xlsx'),
            base_path('public/validation/bist3.xlsx'),
            storage_path('app/validation/bist3.xlsx'),
            base_path('OJT FILE/OJT/Book1.xlsx'),
        ];

        foreach ($explicit as $path) {
            if (file_exists($path)) {
                $found[] = $path;
            }
        }

        // Directory scanning to find any other uploaded .xlsx or .csv files
        $dirs = [
            base_path('validation'),
            base_path('public/validation'),
            storage_path('app/validation'),
        ];

        foreach ($dirs as $dir) {
            if (!is_dir($dir)) {
                continue;
            }

            $files = @scandir($dir);
            if (!is_array($files)) {
                continue;
            }

            foreach ($files as $file) {
                if ($file === '.' || $file === '..' || str_starts_with($file, '~$')) {
                    continue;
                }

                $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                if (in_array($ext, ['xlsx', 'csv', 'xls'])) {
                    $fullPath = $dir . DIRECTORY_SEPARATOR . $file;
                    if (file_exists($fullPath)) {
                        $found[] = $fullPath;
                    }
                }
            }
        }

        return array_values(array_unique($found));
    }

    protected function normalizeStudentNumber(string $studentNumber): string
    {
        return strtolower(trim(preg_replace('/\s+/', ' ', $studentNumber)));
    }

    protected function looksLikeStudentNumber(string $value): bool
    {
        $value = trim($value);
        if ($value === '' || strlen($value) < 3) {
            return false;
        }

        if (preg_match('/student|name|number|status|gender|course|year|male|female|subject|class/i', $value)) {
            return false;
        }

        return (bool) preg_match('/^[A-Za-z0-9\-]{3,30}$/', $value);
    }

    protected function isHeaderRow(array $rowValues): bool
    {
        $joined = strtolower(implode(' ', $rowValues));
        return str_contains($joined, 'student') && (str_contains($joined, 'number') || str_contains($joined, 'name') || str_contains($joined, 'no'));
    }
}
