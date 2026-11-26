<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\OjtInfo;
use App\Models\PastOjtRecord;
use App\Services\OjtDeactivationService;
use App\Services\AcademicTermService;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    public function index()
    {
        $students = User::where('role', 'student')
            ->where('status', '!=', 'inactive')
            ->whereDoesntHave('pastOjtRecords')
            ->with(['ojtInfo'])
            ->orderBy('created_at', 'desc')
            ->get();

        $currentTerm = AcademicTermService::getCurrentTerm();
        $availableSchoolYears = AcademicTermService::getAvailableSchoolYears();
        $availableSemesters = AcademicTermService::getAvailableSemesters();
        try {
            $whitelistedCount = app(\App\Services\StudentWhitelistService::class)->getWhitelistedCount();
        } catch (\Throwable $e) {
            $whitelistedCount = 0;
        }

        return view('admin.students', compact(
            'students',
            'currentTerm',
            'availableSchoolYears',
            'availableSemesters',
            'whitelistedCount'
        ));
    }

    public function show($id)
    {
        $student = User::where('role', 'student')->findOrFail($id);

        return app(\App\Http\Controllers\CoordinatorTraineeController::class)->show($student);
    }

    public function store(Request $request)
    {
        // Admin manually adds a student account (just name + email, OJT details filled by student)
        $validated = $request->validate([
            'fname'  => 'required|string|max:100',
            'mname'  => 'nullable|string|max:100',
            'lname'  => 'required|string|max:100',
            'suffix' => 'nullable|string|max:10',
            'email'  => 'required|email|unique:users,email|regex:/^[a-zA-Z0-9._%+-]+@gmail\.com$/',
        ], [
            'email.regex' => 'Only Gmail addresses (@gmail.com) are accepted.',
        ]);

        $user = User::create(array_merge($validated, [
            'password' => bcrypt('philcst2024'), // default password
            'role'     => 'student',
            'status'   => 'active',
        ]));

        $currentTerm = AcademicTermService::getCurrentTerm();
        OjtInfo::create([
            'user_id' => $user->id,
            'school_year' => $currentTerm->school_year,
            'semester' => $currentTerm->semester,
            'ojt_status' => 'pending',
        ]);

        return back()->with('success', 'Student account created. Default password: philcst2024');
    }

    public function update(Request $request, $id)
    {
        $student = User::findOrFail($id);

        $validated = $request->validate([
            'fname'  => 'required|string|max:100',
            'mname'  => 'nullable|string|max:100',
            'lname'  => 'required|string|max:100',
            'suffix' => 'nullable|string|max:10',
            'status' => 'required|in:active,inactive',
        ]);

        $student->update($validated);

        return back()->with('success', 'Student record updated successfully.');
    }

    /**
     * End Current Batch and Start a New Academic Term (School Year & Semester)
     */
    public function endBatchAndStartNewTerm(Request $request)
    {
        $validated = $request->validate([
            'new_school_year' => 'required|string|regex:/^\d{4}-\d{4}$/',
            'new_semester' => 'required|in:1st Semester,2nd Semester,Summer',
            'notes' => 'nullable|string|max:1000',
            'archive_students' => 'nullable|boolean',
        ]);

        $archiveStudents = $request->has('archive_students') ? $request->boolean('archive_students') : true;

        $result = AcademicTermService::endBatchAndStartNewTerm(
            newSchoolYear: $validated['new_school_year'],
            newSemester: $validated['new_semester'],
            adminId: auth()->id(),
            notes: $validated['notes'] ?? null,
            archiveStudents: $archiveStudents
        );

        if ($result['success']) {
            return back()->with('success', $result['message']);
        }

        return back()->with('error', $result['message']);
    }

    /**
     * End of semester OJT deactivation (legacy / fallback)
     * Deactivates all active OJT student accounts and archives their records
     */
    public function deactivateAllOjt(Request $request)
    {
        try {
            $currentTerm = AcademicTermService::getCurrentTerm();
            $result = OjtDeactivationService::deactivateAndArchiveOjtRecords(
                adminId: auth()->id(),
                notes: $request->input('notes', null),
                schoolYear: $currentTerm->school_year,
                semester: $currentTerm->semester
            );

            if ($result['success']) {
                return back()->with('success', $result['message']);
            } else {
                return back()->with('error', $result['message']);
            }

        } catch (\Exception $e) {
            return back()->with('error', 'Error during OJT deactivation: ' . $e->getMessage());
        }
    }

    /**
     * Reactivate a single student OJT account
     * Used when a student re-enrolls for the next semester
     */
    public function reactivateStudent($id)
    {
        try {
            $student = User::findOrFail($id);

            $result = OjtDeactivationService::reactivateStudent($id);

            if ($result['success']) {
                return back()->with('success', $result['message']);
            } else {
                return back()->with('error', $result['message']);
            }

        } catch (\Exception $e) {
            return back()->with('error', 'Error reactivating student: ' . $e->getMessage());
        }
    }

    /**
     * View past OJT records for a student
     */
    public function viewPastOjtRecords($studentId)
    {
        $student = User::findOrFail($studentId);
        $pastRecords = PastOjtRecord::where('user_id', $studentId)
            ->orderBy('archived_at', 'desc')
            ->get();

        return view('admin.past-ojt-records', compact('student', 'pastRecords'));
    }

    /**
     * Get summary of deactivation impact and batch completion readiness
     */
    public function getDeactivationSummary()
    {
        $summary = AcademicTermService::getBatchReadinessSummary();
        return response()->json($summary);
    }

    /**
     * Import Excel / CSV file containing authorized student numbers for registration validation
     */
    public function importWhitelist(Request $request)
    {
        $request->validate([
            'whitelist_file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
        ], [
            'whitelist_file.required' => 'Please select an Excel or CSV file to import.',
            'whitelist_file.mimes'    => 'The file must be an Excel (.xlsx, .xls) or CSV (.csv) file.',
            'whitelist_file.max'      => 'The file size must not exceed 10MB.',
        ]);

        try {
            $whitelistService = app(\App\Services\StudentWhitelistService::class);
            $result = $whitelistService->importExcel($request->file('whitelist_file'));

            return back()->with('success', $result['message']);
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to import student numbers: ' . $e->getMessage());
        }
    }
}
