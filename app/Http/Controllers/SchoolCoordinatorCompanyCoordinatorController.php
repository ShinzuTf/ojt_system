<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\OjtInfo;
use App\Models\OjtPlacement;
use App\Models\AcademicTerm;
use Illuminate\Http\Request;

class SchoolCoordinatorCompanyCoordinatorController extends Controller
{
    public function index()
    {
        $coordinators = User::whereIn('role', ['coordinator', 'supervisor'])
            ->where('status', 'active')
            ->with([
                'supervisedPlacements' => fn($q) => $q->where('status', 'active'),
                'coordinatedPlacements' => fn($q) => $q->where('status', 'active'),
                'companyPlacements' => fn($q) => $q->where('status', 'active'),
            ])
            ->orderBy('lname')
            ->orderBy('fname')
            ->get();

        return view('school-coordinator.coordinators.index', compact('coordinators'));
    }

    /**
     * Get available unassigned students for assignment to a company coordinator
     */
    public function getCompanyStudents(Request $request)
    {
        $supervisorId = $request->query('supervisor_id');
        $supervisor = User::findOrFail($supervisorId);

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
            'students'   => $students->map(fn($s) => [
                'id'             => $s->id,
                'full_name'      => $s->full_name,
                'email'          => $s->email,
                'student_number' => $s->student_number ?? $s->ojtInfo?->student_number,
                'company_name'   => $s->ojtInfo?->company_name,
            ]),
        ]);
    }

    /**
     * Bulk assign students to company coordinator / supervisor
     */
    public function bulkAssign(Request $request)
    {
        $validated = $request->validate([
            'supervisor_id'        => ['required', 'exists:users,id', function($attribute, $value, $fail) {
                $user = User::find($value);
                if (!$user || !in_array($user->role, ['supervisor', 'coordinator'])) {
                    $fail('The selected coordinator/supervisor is invalid.');
                }
            }],
            'student_ids'          => 'required|array|min:1',
            'student_ids.*'        => 'required|exists:users,id,role,student',
            'start_date'           => 'required|date',
            'end_date'             => 'nullable|date|after_or_equal:start_date',
            'total_required_hours' => 'nullable|integer|min:100',
        ]);

        $coordinator = User::findOrFail($validated['supervisor_id']);
        if ($coordinator->role === 'supervisor') {
            $coordinator->update(['role' => 'coordinator']);
        }
        $activeTerm = AcademicTerm::current();
        $createdCount = 0;

        foreach ($validated['student_ids'] as $studentId) {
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
                    'school_year'          => $activeTerm?->school_year,
                    'semester'             => $activeTerm?->semester,
                    'start_date'           => $validated['start_date'],
                    'end_date'             => $validated['end_date'] ?? null,
                    'total_required_hours' => $requiredHours,
                    'status'               => 'active',
                ]);

                OjtInfo::updateOrCreate(
                    ['user_id' => $studentId],
                    [
                        'company_name'       => $coordinator->company_name,
                        'supervisor_name'    => $coordinator->full_name,
                        'supervisor_contact' => $coordinator->email,
                        'required_hours'    => $requiredHours,
                    ]
                );

                $createdCount++;
            }
        }

        return redirect()->route('school-coordinator.company-coordinators.index')
            ->with('success', "Successfully assigned {$createdCount} student(s) to {$coordinator->full_name}.");
    }
}
