<?php

namespace App\Http\Controllers;

use App\Models\OjtPlacement;
use App\Models\OjtInfo;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class CoordinatorPlacementController extends Controller
{
    public function index()
    {
        abort_unless(in_array(auth()->user()?->role, ['admin', 'school_coordinator'], true), 403);
        User::ensureDtrSettingsColumns();

        if (request('export') === 'excel') {
            $allSupervisors = User::whereIn('role', ['coordinator', 'supervisor'])
                ->orderByRaw("COALESCE(company_name, '') ASC")
                ->orderBy('lname')
                ->orderBy('fname')
                ->get();

            return $this->exportCoordinatorsAndStudentsExcel($allSupervisors);
        }

        // Get all company coordinators and supervisors (excluding school coordinators)
        $supervisors = User::whereIn('role', ['coordinator', 'supervisor'])
            ->with([
                'supervisedPlacements' => fn($q) => $q->where('status', 'active'),
                'coordinatedPlacements' => fn($q) => $q->where('status', 'active'),
                'companyPlacements' => fn($q) => $q->where('status', 'active'),
            ])
            ->orderBy('lname')
            ->orderBy('fname')
            ->paginate(20);

        // Get school coordinators
        $schoolCoordinators = User::where('role', 'school_coordinator')
            ->where('status', 'active')
            ->orderBy('lname')
            ->orderBy('fname')
            ->get();

        return view('coordinator.placements.index', [
            'supervisors'        => $supervisors,
            'schoolCoordinators' => $schoolCoordinators,
        ]);
    }

    /**
     * Export Company Coordinators and their assigned students to Excel (.xlsx),
     * excluding School Coordinators.
     */
    private function exportCoordinatorsAndStudentsExcel($supervisors)
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Coordinators & Students');

        $sheet->setCellValue('A1', 'Company Coordinator');
        $sheet->setCellValue('B1', 'Company Name');
        $sheet->setCellValue('C1', 'Coordinator Email');
        $sheet->setCellValue('D1', 'Student Number');
        $sheet->setCellValue('E1', 'Student Name');
        $sheet->setCellValue('F1', 'Course');

        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 11,
            ],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '4C1D95'],
            ],
            'alignment' => [
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    'color' => ['rgb' => 'CBD5E1'],
                ],
            ],
        ];
        $sheet->getStyle('A1:F1')->applyFromArray($headerStyle);
        $sheet->getRowDimension(1)->setRowHeight(24);

        $row = 2;
        foreach ($supervisors as $supervisor) {
            $fname = trim((string) ($supervisor->fname ?? ''));
            $lname = trim((string) ($supervisor->lname ?? ''));
            $coordName = trim($fname . ' ' . $lname) ?: ('Coordinator #' . $supervisor->id);
            $companyName = $supervisor->company_name ?: '-';
            $coordEmail = $supervisor->email ?: '-';

            $assignedPlacements = $supervisor->active_assigned_placements;

            if ($assignedPlacements->isEmpty()) {
                $sheet->setCellValue('A' . $row, $coordName);
                $sheet->setCellValue('B' . $row, $companyName);
                $sheet->setCellValue('C' . $row, $coordEmail);
                $sheet->setCellValueExplicit('D' . $row, '-', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                $sheet->setCellValue('E' . $row, 'No Assigned Students');
                $sheet->setCellValue('F' . $row, '-');
                $sheet->getRowDimension($row)->setRowHeight(20);
                $row++;
                continue;
            }

            foreach ($assignedPlacements as $placement) {
                $student = $placement->student;
                if (!$student) {
                    continue;
                }
                $studentNumber = $student->student_number ?? $student->ojtInfo?->student_number ?? '-';
                $studentName = trim($student->fname . ' ' . $student->lname . ($student->suffix ? ' ' . $student->suffix : ''));
                $course = $student->course ?? $student->ojtInfo?->course ?? 'BSIT';

                $sheet->setCellValue('A' . $row, $coordName);
                $sheet->setCellValue('B' . $row, $companyName);
                $sheet->setCellValue('C' . $row, $coordEmail);
                $sheet->setCellValueExplicit('D' . $row, (string) $studentNumber, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                $sheet->setCellValue('E' . $row, $studentName);
                $sheet->setCellValue('F' . $row, $course);
                $sheet->getRowDimension($row)->setRowHeight(20);
                $row++;
            }
        }

        if ($row > 2) {
            $sheet->getStyle('A2:F' . ($row - 1))->applyFromArray([
                'alignment' => [
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        'color' => ['rgb' => 'E2E8F0'],
                    ],
                ],
            ]);
        }

        foreach (['A', 'B', 'C', 'D', 'E', 'F'] as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $fileName = 'Company_Coordinators_Students_' . now()->format('Y-m-d') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Get available students for a supervisor's company (bulk assignment)
     */
    public function getCompanyStudents()
    {
        $supervisorId = request('supervisor_id');
        $supervisor = User::findOrFail($supervisorId);

        // Allow admins/coordinators to assign any student who is not already placed,
        // even if the student has not created their OJT profile yet.
        $students = User::where('role', 'student')
            ->with('ojtInfo')
            ->whereDoesntHave('placements', function ($q) {
                $q->where('status', 'active');
            })
            ->orderBy('lname')
            ->orderBy('fname')
            ->get();

        return response()->json([
            'supervisor' => $supervisor,
            'students' => $students->map(fn($s) => [
                'id' => $s->id,
                'full_name' => $s->full_name,
                'email' => $s->email,
                'student_number' => $s->ojtInfo?->student_number,
                'company_name' => $s->ojtInfo?->company_name,
            ])
        ]);
    }

    /**
     * Bulk assign students to supervisor/company
     */
    public function bulkAssign(Request $request)
    {
        $validated = $request->validate([
            'supervisor_id' => ['required', 'exists:users,id', function($attribute, $value, $fail) {
                $user = User::find($value);
                if (!$user || !in_array($user->role, ['supervisor', 'coordinator'])) {
                    $fail('The selected coordinator/supervisor is invalid.');
                }
            }],
            'student_ids' => 'required|array|min:1',
            'student_ids.*' => 'required|exists:users,id,role,student',
            'start_date' => 'required|date|after:today',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'total_required_hours' => 'nullable|integer|min:100',
        ]);

        $coordinator = User::findOrFail($validated['supervisor_id']);
        if ($coordinator->role === 'supervisor') {
            $coordinator->update(['role' => 'coordinator']);
        }
        $createdCount = 0;

        foreach ($validated['student_ids'] as $studentId) {
            // Check if student already has active placement
            $hasActivePlacement = OjtPlacement::where('student_id', $studentId)
                ->where('status', 'active')
                ->exists();

            if (!$hasActivePlacement) {
                $student = User::find($studentId);
                $studentCourse = $student?->course ?? $student?->ojtInfo?->course;
                $defaultHours = in_array($studentCourse, ['BSCS', 'CS']) ? 240 : 720;
                $requiredHours = $validated['total_required_hours'] ?? ($student?->ojtInfo?->required_hours ?: $defaultHours);

                OjtPlacement::create([
                    'student_id'           => $studentId,
                    'company_id'           => $coordinator->id,
                    'supervisor_id'        => $coordinator->id,
                    'coordinator_id'       => $coordinator->id,
                    'start_date'           => $validated['start_date'],
                    'end_date'             => $validated['end_date'] ?? null,
                    'total_required_hours' => $requiredHours,
                    'status'               => 'active',
                ]);

                // Update student OJT info
                OjtInfo::updateOrCreate(
                    ['user_id' => $studentId],
                    [
                        'company_name'      => $coordinator->company_name,
                        'company_address'   => $coordinator->company_address ?? null,
                        'supervisor_name'   => $coordinator->full_name,
                        'supervisor_contact'=> $coordinator->email,
                        'required_hours'    => $requiredHours,
                    ]
                );

                $createdCount++;
            }
        }

        return redirect()->route('admin.placements.index')
            ->with('success', "Successfully assigned {$createdCount} student(s) to {$coordinator->full_name}.");
    }

    public function create()
    {
        $studentId = request('student_id');
        
        $companiesFromOjtInfo = OjtInfo::query()
            ->whereNotNull('company_name')
            ->where('company_name', '!=', '')
            ->pluck('company_name');

        $companiesFromSupervisors = User::query()
            ->where('role', 'supervisor')
            ->whereNotNull('company_name')
            ->where('company_name', '!=', '')
            ->pluck('company_name');

        $companies = $companiesFromOjtInfo
            ->merge($companiesFromSupervisors)
            ->unique()
            ->sort()
            ->values();

        return view('coordinator.placements.create', [
            'companies' => $companies,
            'studentId' => $studentId,
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()?->isCoordinator() || auth()->user()?->role === 'admin', 403);

        $validated = $request->validate([
            'student_id' => 'required|exists:users,id',
            'company_name' => 'required|string|max:255',
            'supervisor_fname' => 'required|string|max:100',
            'supervisor_lname' => 'required|string|max:100',
            'supervisor_email' => 'required|email|max:255|unique:users,email',
            'supervisor_password' => 'required|string|min:8',
            'start_date' => 'required|date|after:today',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'total_required_hours' => 'nullable|integer|min:100',
        ]);

        $supervisor = User::create([
            'fname' => trim($validated['supervisor_fname']),
            'lname' => trim($validated['supervisor_lname']),
            'email' => strtolower($validated['supervisor_email']),
            'password' => Hash::make($validated['supervisor_password']),
            'role' => 'coordinator',
            'status' => 'active',
            'company_name' => trim($validated['company_name']),
        ]);

        $student = User::find($validated['student_id']);
        $studentCourse = $student?->course ?? $student?->ojtInfo?->course;
        $defaultHours = in_array($studentCourse, ['BSCS', 'CS']) ? 240 : 720;
        $requiredHours = $validated['total_required_hours'] ?? ($student?->ojtInfo?->required_hours ?: $defaultHours);

        OjtPlacement::create([
            'student_id' => $validated['student_id'],
            'company_id' => $supervisor->id,
            'supervisor_id' => $supervisor->id,
            'coordinator_id' => $supervisor->id,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'] ?? null,
            'total_required_hours' => $requiredHours,
            'status' => 'active',
        ]);

        OjtInfo::updateOrCreate(
            ['user_id' => $validated['student_id']],
            [
                'company_name' => $validated['company_name'],
                'supervisor_name' => trim($validated['supervisor_fname'] . ' ' . $validated['supervisor_lname']),
                'supervisor_contact' => strtolower($validated['supervisor_email']),
                'required_hours' => $requiredHours,
            ]
        );

        return redirect()->route('coordinator.placements.index')->with('success', 'Student company has been set successfully.');
    }

    public function show(OjtPlacement $placement)
    {
        $placement->load(['student', 'company', 'supervisor', 'coordinator', 'completionRecords']);

        if (view()->exists('coordinator.placements.show')) {
            return view('coordinator.placements.show', ['placement' => $placement]);
        }

        return view('placements.show', ['placement' => $placement]);
    }
}

