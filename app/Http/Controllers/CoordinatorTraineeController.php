<?php

namespace App\Http\Controllers;

use App\Models\Grade;
use App\Models\Evaluation;
use App\Models\OjtPlacement;
use App\Models\OjtInfo;
use App\Models\DailyTimeRecord;
use App\Models\DtrCorrection;
use App\Models\User;
use App\Services\AcademicTermService;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;

class CoordinatorTraineeController extends Controller
{
    public function index()
    {
        $status = request('status');
        $user = auth()->user();
        $isCompanyCoordinator = $user && in_array($user->role, ['coordinator', 'supervisor'], true);

        $query = User::where('role', 'student')
            ->where('status', '!=', 'inactive')
            ->whereDoesntHave('pastOjtRecords')
            ->withSum(['dailyTimeRecords as verified_hours' => fn($q) => $q->where('status', 'verified')], 'hours_worked')
            ->with([
                'ojtInfo',
                'placements' => function ($q) {
                    $q->with('supervisor', 'coordinator', 'company', 'grade')->orderByDesc('start_date');
                },
            ])
            ->orderBy('lname')
            ->orderBy('fname');

        // When accessed by a Company Coordinator, ONLY show students assigned to this Company Coordinator
        if ($isCompanyCoordinator) {
            $query->whereHas('placements', function ($q) use ($user, $status) {
                $q->where(function ($sub) use ($user) {
                    $sub->where('coordinator_id', $user->id)
                        ->orWhere('supervisor_id', $user->id)
                        ->orWhere('company_id', $user->id);
                });
                if (in_array($status, ['active', 'completed'], true)) {
                    $q->where('status', $status);
                } else {
                    $q->whereIn('status', ['active', 'completed']);
                }
            });
        } elseif (in_array($status, ['active', 'completed'], true)) {
            $query->whereHas('placements', function ($q) use ($status) {
                $q->where('status', $status);
            });
        }

        $transformTrainee = function ($trainee) use ($status, $isCompanyCoordinator, $user) {
            $placements = $trainee->placements;
            if ($isCompanyCoordinator) {
                $placements = $placements->filter(function ($p) use ($user) {
                    return in_array($p->status, ['active', 'completed'], true)
                        && ($p->coordinator_id == $user->id || $p->supervisor_id == $user->id || $p->company_id == $user->id);
                });
            }
            if ($status) {
                // If filtered by status, show placement matching that status
                $trainee->currentPlacement = $placements->firstWhere('status', $status);
            } else {
                // Otherwise show active placement first, or first placement
                $trainee->currentPlacement = $placements->firstWhere('status', 'active')
                    ?? $placements->first();
            }
            return $trainee;
        };

        $allTrainees = (clone $query)->get()->map($transformTrainee);

        if (request('export') === 'excel') {
            return $this->exportTraineesExcel($allTrainees);
        }

        $trainees = $query->paginate(15)->withQueryString();
        $trainees->getCollection()->transform($transformTrainee);

        $currentTerm          = AcademicTermService::getCurrentTerm();
        $availableSchoolYears = AcademicTermService::getAvailableSchoolYears();
        $availableSemesters   = AcademicTermService::getAvailableSemesters();

        $availableCoordinators = User::whereIn('role', ['coordinator', 'supervisor'])
            ->where('status', 'active')
            ->orderByRaw("COALESCE(company_name, '') ASC")
            ->orderBy('fname')
            ->orderBy('lname')
            ->get();

        return view('coordinator.trainees.index', [
            'trainees'              => $trainees,
            'allTrainees'           => $allTrainees,
            'currentTerm'           => $currentTerm,
            'availableSchoolYears'  => $availableSchoolYears,
            'availableSemesters'    => $availableSemesters,
            'availableCoordinators' => $availableCoordinators,
        ]);
    }

    private function exportTraineesExcel($trainees)
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Student Trainees');

        // Header Row (Only Student Number, Name, Company Name)
        $sheet->setCellValue('A1', 'Student Number');
        $sheet->setCellValue('B1', 'Name');
        $sheet->setCellValue('C1', 'Company Name');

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
        $sheet->getStyle('A1:C1')->applyFromArray($headerStyle);
        $sheet->getRowDimension(1)->setRowHeight(24);

        $row = 2;
        foreach ($trainees as $trainee) {
            $studentNumber = $trainee->student_number ?? $trainee->ojtInfo?->student_number ?? '-';
            $fullName = trim($trainee->fname . ' ' . $trainee->lname . ($trainee->suffix ? ' ' . $trainee->suffix : ''));

            if ($trainee->currentPlacement && $trainee->currentPlacement->supervisor) {
                $companyName = $trainee->currentPlacement->supervisor->company_name ?? ($trainee->ojtInfo->company_name ?? '-');
            } elseif ($trainee->currentPlacement && $trainee->currentPlacement->company_name) {
                $companyName = $trainee->currentPlacement->company_name;
            } elseif ($trainee->ojtInfo && $trainee->ojtInfo->company_name) {
                $companyName = $trainee->ojtInfo->company_name;
            } else {
                $companyName = '-';
            }

            $sheet->setCellValueExplicit('A' . $row, (string) $studentNumber, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('B' . $row, $fullName);
            $sheet->setCellValue('C' . $row, $companyName);
            $sheet->getRowDimension($row)->setRowHeight(20);
            $row++;
        }

        if ($row > 2) {
            $dataRange = 'A2:C' . ($row - 1);
            $sheet->getStyle($dataRange)->applyFromArray([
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

        foreach (['A', 'B', 'C'] as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $fileName = 'Student_Trainees_' . now()->format('Y-m-d') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    public function show(User $trainee)
    {
        $user = auth()->user();
        $isCompanyCoordinator = $user && in_array($user->role, ['coordinator', 'supervisor'], true);

        if ($isCompanyCoordinator) {
            return redirect()->route('coordinator.students.index');
        }

        $trainee->load(['ojtInfo', 'evaluationsReceived.supervisor']);

        $placementQuery = OjtPlacement::where('student_id', $trainee->id)
            ->with(['grade', 'company', 'supervisor', 'coordinator']);

        if ($isCompanyCoordinator) {
            $placementQuery->whereIn('status', ['active', 'completed'])
                ->where(function ($q) use ($user) {
                    $q->where('coordinator_id', $user->id)
                      ->orWhere('supervisor_id', $user->id)
                      ->orWhere('company_id', $user->id);
                });
        }

        $placement = $placementQuery->orderByDesc('start_date')->first();

        // Get DTRs (all for modal, latest 30 for quick card preview)
        $allDtrs = $trainee->dailyTimeRecords()->latest('record_date')->get();
        $dtr = $allDtrs->take(30);

        // Get reports (all for modal, latest for quick card preview)
        $allReports = $trainee->submittedReports()->latest('created_at')->get();
        $reports = $allReports->take(10);

        // Get issues
        $issues = $trainee->issues()->latest('created_at')->take(10)->get();

        // Total verified OJT hours completed
        $hoursCompleted = (float) $trainee->dailyTimeRecords()->verified()->sum('hours_worked');

        // Grade & Evaluation details
        $grade = $placement?->grade ?? Grade::where('student_id', $trainee->id)->first();

        // Supervisor evaluation (from company supervisor or company coordinator)
        $supervisorEval = $trainee->evaluationsReceived
            ->filter(function ($e) use ($placement) {
                if (method_exists($e, 'isAdminEvaluation') && $e->isAdminEvaluation()) {
                    return false;
                }
                if (is_array($e->indicator_scores) && (isset($e->indicator_scores['interview_score']) || isset($e->indicator_scores['soft_bound_grade']))) {
                    return false;
                }
                if ($e->supervisor && $e->supervisor->role === 'admin') {
                    return false;
                }
                if ($placement && $placement->supervisor_id && $e->supervisor_id == $placement->supervisor_id) {
                    return true;
                }
                if ($placement && $placement->coordinator_id && $e->supervisor_id == $placement->coordinator_id) {
                    return true;
                }
                if ($e->supervisor && in_array($e->supervisor->role, ['supervisor', 'coordinator'])) {
                    return true;
                }
                return method_exists($e, 'isCompanyEvaluation') ? $e->isCompanyEvaluation() : true;
            })
            ->sortByDesc('evaluation_date')
            ->first();

        // Admin evaluation (interview + soft bound)
        $adminEval = $trainee->evaluationsReceived
            ->filter(function ($e) use ($supervisorEval) {
                if ($supervisorEval && $e->id === $supervisorEval->id) {
                    return false;
                }
                if (method_exists($e, 'isAdminEvaluation') && $e->isAdminEvaluation()) {
                    return true;
                }
                if (is_array($e->indicator_scores) && (isset($e->indicator_scores['interview_score']) || isset($e->indicator_scores['soft_bound_grade']))) {
                    return true;
                }
                if ($e->supervisor && $e->supervisor->role === 'admin') {
                    return true;
                }
                return false;
            })
            ->sortByDesc('evaluation_date')
            ->first();

        $supervisorScore = $supervisorEval ? $supervisorEval->evaluation_score : ($grade?->supervisor_evaluation_score);
        $adminScore = $adminEval ? $adminEval->evaluation_score : ($grade?->coordinator_evaluation_score);

        $finalGrade = null;
        if ($supervisorScore !== null && $adminScore !== null) {
            $finalGrade = round(($supervisorScore * 0.50) + ($adminScore * 0.50), 2);
        } elseif ($grade?->final_grade !== null) {
            $finalGrade = (float) $grade->final_grade;
        }

        $availableCoordinators = User::whereIn('role', ['coordinator', 'supervisor'])
            ->where('status', 'active')
            ->orderByRaw("COALESCE(company_name, '') ASC")
            ->orderBy('fname')
            ->orderBy('lname')
            ->get();

        return view('coordinator.trainees.show', [
            'trainee'               => $trainee,
            'placement'             => $placement,
            'dtr'                   => $dtr,
            'allDtrs'               => $allDtrs,
            'reports'               => $reports,
            'allReports'            => $allReports,
            'issues'                => $issues,
            'hoursCompleted'        => $hoursCompleted,
            'grade'                 => $grade,
            'supervisorEval'        => $supervisorEval,
            'supervisorScore'       => $supervisorScore,
            'adminEval'             => $adminEval,
            'adminScore'            => $adminScore,
            'finalGrade'            => $finalGrade,
            'availableCoordinators' => $availableCoordinators,
        ]);
    }

    /**
     * Transfer a student trainee to another company coordinator/supervisor.
     * Allows keeping existing rendered hours or resetting back to zero.
     */
    public function transfer(Request $request, $trainee)
    {
        if (!$trainee instanceof User) {
            $trainee = User::findOrFail($trainee);
        }

        if (auth()->user()->role !== 'admin') {
            abort(403, 'Unauthorized action. Only Admins can transfer students.');
        }

        $validated = $request->validate([
            'new_supervisor_id' => [
                'required',
                'exists:users,id',
                function ($attribute, $value, $fail) {
                    $user = User::find($value);
                    if (!$user || !in_array($user->role, ['coordinator', 'supervisor'])) {
                        $fail('The selected company coordinator/supervisor is invalid.');
                    }
                }
            ],
            'transfer_action' => 'required|in:keep,reset',
            'start_date'      => 'required|date',
            'notes'           => 'nullable|string|max:500',
        ]);

        try {
            \Illuminate\Support\Facades\DB::beginTransaction();

            $newSupervisor = User::findOrFail($validated['new_supervisor_id']);
            $isCoordinator = $newSupervisor->role === 'coordinator';

            // 1. Mark existing active placement(s) as cancelled / replaced
            $activePlacements = OjtPlacement::where('student_id', $trainee->id)
                ->where('status', 'active')
                ->get();

            $oldCompanyName = $trainee->ojtInfo?->company_name ?? 'Previous Company';
            if ($activePlacements->isNotEmpty()) {
                $firstActive = $activePlacements->first();
                if ($firstActive->company && $firstActive->company->company_name) {
                    $oldCompanyName = $firstActive->company->company_name;
                } elseif ($firstActive->supervisor && $firstActive->supervisor->company_name) {
                    $oldCompanyName = $firstActive->supervisor->company_name;
                }
            }

            foreach ($activePlacements as $placement) {
                $placement->update([
                    'status'   => 'cancelled',
                    'end_date' => $validated['start_date'],
                ]);
            }

            // 2. Handle hours: keep vs reset (back to zero)
            $previousVerifiedHours = (float) $trainee->dailyTimeRecords()->verified()->sum('hours_worked');

            if ($validated['transfer_action'] === 'reset') {
                // Back to zero: delete/clear previous DTRs, corrections, and submitted reports so student restarts at 0
                $dtrIds = $trainee->dailyTimeRecords()->pluck('id');
                if ($dtrIds->isNotEmpty()) {
                    DtrCorrection::whereIn('dtr_id', $dtrIds)->delete();
                    $trainee->dailyTimeRecords()->delete();
                }

                foreach ($trainee->submittedReports()->get() as $rep) {
                    if (!empty($rep->file_path)) {
                        \Illuminate\Support\Facades\Storage::disk('public')->delete($rep->file_path);
                    }
                }
                $trainee->submittedReports()->delete();

                $newRenderedHours = 0.0;
            } else {
                // Keep consumed hours
                $newRenderedHours = $previousVerifiedHours;
            }

            // 3. Determine course & required hours
            $studentCourse = $trainee->course ?? $trainee->ojtInfo?->course;
            $defaultHours  = in_array($studentCourse, ['BSCS', 'CS']) ? 240 : 720;
            $requiredHours = $trainee->ojtInfo?->required_hours ?: $defaultHours;

            // 4. Academic Term
            $currentTerm = AcademicTermService::getCurrentTerm();
            $schoolYear  = $currentTerm->school_year ?? (date('Y') . '-' . (date('Y') + 1));
            $semester    = $currentTerm->semester ?? '1st Semester';

            // 5. Create new active placement
            OjtPlacement::create([
                'student_id'           => $trainee->id,
                'company_id'           => $newSupervisor->id,
                'supervisor_id'        => $newSupervisor->id,
                'coordinator_id'       => $newSupervisor->id,
                'school_year'          => $schoolYear,
                'semester'             => $semester,
                'start_date'           => $validated['start_date'],
                'end_date'             => null,
                'total_required_hours' => $requiredHours,
                'status'               => 'active',
            ]);

            // 6. Update student OjtInfo
            OjtInfo::updateOrCreate(
                ['user_id' => $trainee->id],
                [
                    'company_name'       => $newSupervisor->company_name,
                    'company_address'    => $newSupervisor->company_address ?? null,
                    'company_email'      => $newSupervisor->email ?? null,
                    'supervisor_name'    => $newSupervisor->full_name,
                    'supervisor_contact' => $newSupervisor->email,
                    'required_hours'     => $requiredHours,
                    'rendered_hours'     => $newRenderedHours,
                    'ojt_start'          => $validated['start_date'],
                ]
            );

            // 7. Activity Log
            $hoursNotice = $validated['transfer_action'] === 'keep'
                ? "Retained {$previousVerifiedHours} rendered hours."
                : "Reset rendered hours to 0.00 hrs (Back to Zero).";

            $actionDesc = "Transferred trainee {$trainee->full_name} from {$oldCompanyName} to {$newSupervisor->company_name}. {$hoursNotice}";

            if (class_exists(ActivityLogService::class)) {
                ActivityLogService::log(
                    'student_transferred',
                    'placements',
                    'update',
                    $actionDesc,
                    [
                        'from_company'    => $oldCompanyName,
                        'to_company'      => $newSupervisor->company_name,
                        'transfer_action' => $validated['transfer_action'],
                        'previous_hours'  => $previousVerifiedHours,
                        'notes'           => $validated['notes'] ?? null,
                    ],
                    $trainee->id
                );
            }

            \Illuminate\Support\Facades\DB::commit();

            $successMsg = "Successfully transferred {$trainee->full_name} to {$newSupervisor->company_name}. " .
                ($validated['transfer_action'] === 'keep'
                    ? "Their {$previousVerifiedHours} rendered hours have been retained."
                    : "Their rendered hours have been reset to 0.00 hrs (Back to Zero).");

            return redirect()->back()->with('success', $successMsg);

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            \Illuminate\Support\Facades\Log::error('Student transfer failed: ' . $e->getMessage(), [
                'student_id' => $trainee->id,
                'trace'      => $e->getTraceAsString(),
            ]);

            return redirect()->back()->with('error', 'Failed to transfer trainee: ' . $e->getMessage());
        }
    }
}
