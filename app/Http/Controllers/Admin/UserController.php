<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\OjtInfo;
use App\Services\CoordinatorMailService;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;

class UserController extends Controller
{
    public function index()
    {
        // Ensure any legacy 'supervisor' role accounts are migrated to 'coordinator' so they use the latest UI
        User::where('role', 'supervisor')->update(['role' => 'coordinator']);

        // Get all users grouped by role
        $students = User::where('role', 'student')->with('ojtInfo')->latest()->get();
        $admins = User::where('role', 'admin')->latest()->get();
        $supervisors = User::whereIn('role', ['coordinator', 'supervisor'])->latest()->get();
        $schoolCoordinators = User::where('role', 'school_coordinator')->latest()->get();
        $deactivatedUsers = User::where('status', 'inactive')->latest()->get();
        try {
            $whitelistedCount = app(\App\Services\StudentWhitelistService::class)->getWhitelistedCount();
        } catch (\Throwable $e) {
            Log::warning('Failed to get whitelisted count: ' . $e->getMessage());
            $whitelistedCount = 0;
        }
        
        return view('admin.users', compact('students', 'admins', 'supervisors', 'schoolCoordinators', 'deactivatedUsers', 'whitelistedCount'));
    }

    public function create()
    {
        return view('admin.users.create');
    }

    /**
     * Get available company emails for coordinator assignment
     */
    public function getAvailableCompanies()
    {
        $companies = OjtInfo::where('company_email', '!=', null)
            ->select('company_name', 'company_email')
            ->distinct()
            ->orderBy('company_name')
            ->get()
            ->map(fn($ojt) => [
                'company_name' => $ojt->company_name,
                'company_email' => $ojt->company_email,
            ]);

        return response()->json($companies);
    }

    public function store(Request $request)
    {
        User::ensureDtrSettingsColumns();
        $adminId = auth()->id();
        $role = $request->input('role');
        if ($role === 'supervisor') {
            $role = 'coordinator';
            $request->merge(['role' => 'coordinator']);
        }

        // Auto-generate password if not provided
        if (!$request->filled('password')) {
            $autoPass = 'Philcst' . random_int(1000, 9999) . '!';
            $request->merge([
                'password'              => $autoPass,
                'password_confirmation' => $autoPass,
            ]);
        } elseif (!$request->filled('password_confirmation')) {
            $request->merge([
                'password_confirmation' => $request->input('password'),
            ]);
        }
        
        Log::info('Account creation initiated', [
            'admin_id' => $adminId,
            'role' => $role,
            'email' => $request->input('email'),
            'ip_address' => $request->ip(),
        ]);
        
        // Check if trying to create an admin
        if ($role === 'admin') {
            Log::warning('Attempt to create admin account blocked', [
                'admin_id' => $adminId,
                'requested_email' => $request->input('email'),
            ]);
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Cannot create additional admin accounts. System allows only 1 admin.'], 422);
            }
            return back()->with('error', 'Cannot create additional admin accounts. System allows only 1 admin.');
        }

        // Check if trying to create a school coordinator when one is already active
        if ($role === 'school_coordinator') {
            $activeSchoolCoordinator = User::where('role', 'school_coordinator')
                ->where('status', 'active')
                ->first();
            if ($activeSchoolCoordinator) {
                $name = $activeSchoolCoordinator->full_name;
                $message = "A School Coordinator account already exists ({$name}). Deactivate the current account first before creating a new one.";
                Log::warning('Attempt to create duplicate school coordinator blocked', [
                    'admin_id' => $adminId,
                    'existing_id' => $activeSchoolCoordinator->id,
                ]);
                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => $message], 422);
                }
                return back()->with('error', $message);
            }
        }

        // === VALIDATION RULES ===
        $rules = [
            'fname' => 'required|string|max:100|regex:/^[a-zA-Z\s\-\']+$/',
            'mname' => 'nullable|string|max:100|regex:/^[a-zA-Z\s\-\']+$/',
            'lname' => 'required|string|max:100|regex:/^[a-zA-Z\s\-\']+$/',
            'email' => 'required|email|email:rfc|unique:users,email',
            'role' => 'required|in:student,coordinator,supervisor,school_coordinator',
            'password' => 'required|min:8|confirmed',
        ];

        // Role-specific rules
        if ($role === 'student') {
            // Students must use Gmail addresses per policy
            $rules['email'] = $rules['email'] . '|regex:/^[a-zA-Z0-9._%+-]+@gmail\.com$/';
            $rules['course'] = 'required|in:BSIT,BSCS';
            Log::debug('Student account validation rules applied', ['admin_id' => $adminId]);
        } elseif ($role === 'coordinator' || $role === 'supervisor') {
            // Company Coordinators / Supervisors require company_name
            $rules['company_name'] = 'required|string|max:255';
            $rules['company_head'] = 'nullable|string|max:255';
            Log::debug('Supervisor account validation rules applied', ['admin_id' => $adminId]);
        } elseif ($role === 'school_coordinator') {
            // School Coordinator does not require company_name (defaults to institution name)
            $rules['company_name'] = 'nullable|string|max:255';
            Log::debug('School Coordinator account validation rules applied', ['admin_id' => $adminId]);
        }

        // === VALIDATE INPUT ===
        try {
            $messages = [
                'email.regex' => 'Only Gmail addresses (@gmail.com) are accepted.',
            ];
            $validated = $request->validate($rules, $messages);
            Log::info('Input validation passed', [
                'admin_id' => $adminId,
                'role' => $role,
                'email' => $validated['email'],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::warning('Input validation failed', [
                'admin_id' => $adminId,
                'role' => $role,
                'email' => $request->input('email'),
                'errors' => $e->errors(),
            ]);
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'errors' => $e->errors()], 422);
            }
            throw $e;
        }

        // === SUPERVISOR / COMPANY COORDINATOR VALIDATION ===
        if ($role === 'coordinator' || $role === 'supervisor') {
            $supervisorValidation = $this->validateCoordinatorData($request, $adminId);
            if (!$supervisorValidation['valid']) {
                Log::warning('Supervisor validation failed', [
                    'admin_id' => $adminId,
                    'reason' => $supervisorValidation['message'],
                    'company_name' => $request->input('company_name'),
                ]);
                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => $supervisorValidation['message']], 422);
                }
                return back()->withErrors(['supervisor' => $supervisorValidation['message']]);
            }
            Log::info('Supervisor-specific validation passed', [
                'admin_id' => $adminId,
                'company_name' => $request->input('company_name'),
                'resolved_company_name' => $supervisorValidation['company_name'],
            ]);
        }

        // Store original password before hashing (for email sending)
        $originalPassword = $request->password;
        $username = $request->email;

        $userData = [
            'fname' => trim($request->fname),
            'mname' => $request->filled('mname') ? trim($request->mname) : null,
            'lname' => trim($request->lname),
            'email' => strtolower($request->email),
            'role' => $role,
            'status' => 'active',
            'password' => bcrypt($request->password),
        ];

        // Set company info according to role
        if ($role === 'coordinator' || $role === 'supervisor') {
            $userData['company_name'] = trim((string) $request->company_name);
            $userData['company_head'] = $request->filled('company_head') ? trim((string) $request->company_head) : null;
            $userData['company_email'] = $request->filled('company_email') ? strtolower((string) $request->company_email) : strtolower((string) $request->email);
            $userData['company_address'] = $request->filled('company_address') ? trim((string) $request->company_address) : null;
            $userData['must_change_password'] = true;
        } elseif ($role === 'school_coordinator') {
            $userData['company_name'] = trim((string) ($request->company_name ?? 'PHILCST CCS'));
            $userData['company_email'] = strtolower((string) $request->email);
            $userData['must_change_password'] = true;
        }

        // === CREATE USER ===
        try {
            $user = User::create($userData);
            
            Log::info('Account created successfully', [
                'admin_id' => $adminId,
                'user_id' => $user->id,
                'role' => $user->role,
                'email' => $user->email,
                'timestamp' => now(),
            ]);
        } catch (\Exception $e) {
            Log::error('Account creation failed', [
                'admin_id' => $adminId,
                'role' => $role,
                'email' => $request->input('email'),
                'error_message' => $e->getMessage(),
                'error_code' => $e->getCode(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }

        // === SEND WELCOME EMAIL FOR COORDINATORS ===
        $emailSent = false;
        if (in_array($role, ['coordinator', 'supervisor', 'school_coordinator'], true)) {
            $coordinatorName = trim($request->fname . ' ' . $request->lname);
            $secondaryEmail = ($request->filled('company_email') && strtolower(trim((string)$request->company_email)) !== strtolower(trim((string)$request->email)))
                ? strtolower(trim((string)$request->company_email))
                : null;
            
            try {
                Log::debug('Sending coordinator welcome email', [
                    'admin_id'        => $adminId,
                    'user_id'         => $user->id,
                    'email'           => $user->email,
                    'secondary_email' => $secondaryEmail,
                    'company_name'    => $user->company_name,
                ]);
                
                $emailSent = CoordinatorMailService::sendWelcomeEmail(
                    coordinatorEmail: $request->email,
                    username:         $username,
                    password:         $originalPassword,
                    coordinatorName:  $coordinatorName,
                    secondaryEmail:   $secondaryEmail,
                    companyName:      $user->company_name
                );
                
                if ($emailSent) {
                    Log::info('Coordinator welcome email sent successfully', [
                        'admin_id'        => $adminId,
                        'user_id'         => $user->id,
                        'recipient_email' => $request->email,
                    ]);
                } else {
                    Log::warning('Coordinator welcome email was not sent by mail service', [
                        'admin_id'        => $adminId,
                        'user_id'         => $user->id,
                        'recipient_email' => $request->email,
                    ]);
                }
            } catch (\Throwable $e) {
                Log::warning('Coordinator welcome email failed (account still created)', [
                    'admin_id'        => $adminId,
                    'user_id'         => $user->id,
                    'recipient_email' => $request->email,
                    'error_message'   => $e->getMessage(),
                    'error_code'      => $e->getCode(),
                ]);
            }
            
            // Log activity: Coordinator created
            ActivityLogService::logCoordinatorCreation(
                $user->id,
                $user->email,
                $user->company_name ?? 'PHILCST CCS',
                ['course' => $user->course ?? null]
            );
            
            $message = 'Coordinator account created successfully! Auto-generated Password: ' . $originalPassword . ' (Credentials sent to ' . $user->email . ').';
            if ($request->expectsJson()) {
                return response()->json(['success' => true, 'message' => $message]);
            }
            return back()->with('success', $message);
        }

        if ($role === 'coordinator') {
            ActivityLogService::logSupervisorCreation(
                $user->id,
                $user->email,
                $user->company_name ?? 'N/A'
            );
        } else {
            // Log activity: Student created
            ActivityLogService::logStudentCreation(
                $user->id,
                $user->email,
                (string) $request->course
            );
        }

        $message = ucfirst($role) . ' account created successfully.';
        if (in_array($role, ['coordinator', 'supervisor', 'school_coordinator'], true)) {
            if ($emailSent) {
                $message .= ' Login credentials and portal link were successfully emailed to ' . $request->email . ($secondaryEmail ? ' and ' . $secondaryEmail : '') . '.';
            } else {
                $message .= ' (Note: Automated email could not be delivered, please provide credentials manually).';
            }
        }
        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message]);
        }
        return back()->with('success', $message);
    }

    /**
     * Validate coordinator-specific data
     *
     * @param Request $request
     * @param int $adminId
     * @return array
     */
    private function validateCoordinatorData(Request $request, $adminId): array
    {
        $companyName = trim((string) $request->company_name);

        if ($companyName === '') {
            return [
                'valid' => false,
                'message' => 'Company name is required.',
            ];
        }

        // Check if a supervisor already exists for this company
        $existingCoordinator = User::whereIn('role', ['coordinator', 'supervisor'])
            ->whereRaw('LOWER(company_name) = ?', [strtolower($companyName)])
            ->first();
        if ($existingCoordinator) {
            Log::warning('Duplicate coordinator for company', [
                'admin_id' => $adminId,
                'company_name' => $companyName,
                'existing_coordinator_id' => $existingCoordinator->id,
                'existing_coordinator_email' => $existingCoordinator->email,
            ]);
            return [
                'valid' => false,
                'message' => 'A coordinator already exists for this company (' . $existingCoordinator->email . '). Please assign a different company or deactivate the existing coordinator first.',
            ];
        }

        Log::debug('Coordinator validation checks passed', [
            'admin_id' => $adminId,
            'company_name' => $companyName,
        ]);

        return [
            'valid' => true,
            'company_name' => $companyName,
        ];
    }

    /**
     * Resolve a supervisor company from one input field.
     * Accepts either an existing company suggestion or a manual "Name | email" entry.
     */
    private function resolveSupervisorCompany(string $companyInput): array
    {
        $companyInput = trim($companyInput);

        $existing = OjtInfo::where('company_email', $companyInput)
            ->orWhere('company_name', $companyInput)
            ->first();

        if ($existing) {
            return [
                'source' => 'existing',
                'company_name' => (string) $existing->company_name,
                'company_email' => (string) $existing->company_email,
            ];
        }

        if (str_contains($companyInput, '|')) {
            [$name, $email] = array_map('trim', explode('|', $companyInput, 2));

            return [
                'source' => 'manual',
                'company_name' => $name,
                'company_email' => strtolower($email),
            ];
        }

        return [
            'source' => 'manual',
            'company_name' => '',
            'company_email' => '',
        ];
    }

    public function update(Request $request, $id)
    {
        $adminId = auth()->id();
        $user = User::findOrFail($id);
        
        Log::info('Account update initiated', [
            'admin_id' => $adminId,
            'user_id' => $user->id,
            'role' => $user->role,
            'email' => $user->email,
        ]);
        
        $rules = [
            'fname' => 'required|string|max:100|regex:/^[a-zA-Z\s\-\']+$/',
            'mname' => 'nullable|string|max:100|regex:/^[a-zA-Z\s\-\']+$/',
            'lname' => 'required|string|max:100|regex:/^[a-zA-Z\s\-\']+$/',
            'email' => ['required', 'email', 'email:rfc', Rule::unique('users')->ignore($id)],
        ];

        if ($user->role === 'student') {
            // Require Gmail only for students
            $rules['email'][] = 'regex:/^[a-zA-Z0-9._%+-]+@gmail\.com$/';
            $rules['course'] = 'required|in:BSIT,BSCS';
        } elseif ($user->role === 'coordinator' || $user->role === 'supervisor') {
            $rules['company_name'] = 'required|string|max:255';
            $rules['company_email'] = 'nullable|email';
        }

        try {
            $messages = [
                'email.regex' => 'Only Gmail addresses (@gmail.com) are accepted.',
            ];
            $validated = $request->validate($rules, $messages);
            Log::info('Account update validation passed', [
                'admin_id' => $adminId,
                'user_id' => $user->id,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::warning('Account update validation failed', [
                'admin_id' => $adminId,
                'user_id' => $user->id,
                'errors' => $e->errors(),
            ]);
            throw $e;
        }

        $updateData = [
            'fname' => trim($request->fname),
            'mname' => $request->filled('mname') ? trim($request->mname) : null,
            'lname' => trim($request->lname),
            'email' => strtolower($request->email),
        ];

        // If coordinator, update company info and ensure role is 'coordinator'
        if ($user->role === 'supervisor') {
            $updateData['role'] = 'coordinator';
        }
        if (($user->role === 'coordinator' || $user->role === 'supervisor') && $request->has('company_name')) {
            User::ensureDtrSettingsColumns();
            $updateData['company_name'] = trim((string) $request->company_name);
            if ($request->has('company_head')) {
                $updateData['company_head'] = $request->filled('company_head') ? trim((string) $request->company_head) : null;
            }
            if ($request->filled('company_email')) {
                $updateData['company_email'] = strtolower((string) $request->company_email);
            }
            $updateData['company_address'] = $request->filled('company_address') ? trim((string) $request->company_address) : null;
        }

        try {
            $user->update($updateData);
            Log::info('Account updated successfully', [
                'admin_id' => $adminId,
                'user_id' => $user->id,
                'role' => $user->role,
                'new_email' => $updateData['email'],
                'timestamp' => now(),
            ]);
            
            // Log activity based on user role
            if ($user->role === 'coordinator') {
                ActivityLogService::logCoordinatorUpdate(
                    $user->id,
                    $updateData['email'],
                    $updateData
                );
            } elseif ($user->role === 'student') {
                ActivityLogService::logStudentUpdate(
                    $user->id,
                    $updateData['email'],
                    $updateData
                );
            }
        } catch (\Exception $e) {
            Log::error('Account update failed', [
                'admin_id' => $adminId,
                'user_id' => $user->id,
                'error_message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }

        return back()->with('success', 'User account updated successfully.');
    }

    /**
     * Validate coordinator-specific data during update
     *
     * @param int $coordinatorId
     * @param Request $request
     * @param int $adminId
     * @return array
     */
    private function validateCoordinatorUpdate($coordinatorId, Request $request, $adminId): array
    {
        // Check if company email exists in ojt_info
        $company = OjtInfo::where('company_email', $request->company_email)->first();
        if (!$company) {
            return [
                'valid' => false,
                'message' => 'The selected company email does not exist in the system.',
            ];
        }

        // Check if another coordinator already has this company assigned (excluding current coordinator)
        $existingCoordinator = User::where('role', 'coordinator')
            ->where('company_email', $request->company_email)
            ->where('id', '!=', $coordinatorId)
            ->first();
        if ($existingCoordinator) {
            Log::warning('Cannot reassign company to different coordinator', [
                'admin_id' => $adminId,
                'current_coordinator_id' => $coordinatorId,
                'existing_coordinator_id' => $existingCoordinator->id,
                'company_email' => $request->company_email,
            ]);
            return [
                'valid' => false,
                'message' => 'This company is already assigned to another coordinator (' . $existingCoordinator->email . ').',
            ];
        }

        return [
            'valid' => true,
            'company_name' => $company->company_name,
        ];
    }

    public function destroy($id)
    {
        $adminId = auth()->id();
        $user = User::findOrFail($id);
        
        Log::info('Account deactivation initiated', [
            'admin_id' => $adminId,
            'user_id' => $user->id,
            'role' => $user->role,
            'email' => $user->email,
        ]);
        
        // Prevent deleting if only admin
        if ($user->role === 'admin' && User::where('role', 'admin')->count() === 1) {
            Log::warning('Attempt to deactivate only admin account blocked', [
                'admin_id' => $adminId,
                'target_user_id' => $user->id,
            ]);
            return back()->with('error', 'Cannot deactivate the only admin account.');
        }

        try {
            // Store user data before deactivation for activity logging
            $userRole = $user->role;
            $userEmail = $user->email;
            $companyName = $user->company_name ?? null;
            $course = null;
            if ($user->role === 'student' && $user->ojtInfo) {
                $course = $user->ojtInfo->course ?? null;
            }
            
            $user->status = 'inactive';
            $user->save();
            Log::info('Account deactivated successfully', [
                'admin_id' => $adminId,
                'user_id' => $user->id,
                'role' => $user->role,
                'email' => $user->email,
                'timestamp' => now(),
            ]);
            
            // Log activity based on user role
            if ($userRole === 'coordinator') {
                ActivityLogService::logCoordinatorDeactivation(
                    $id,
                    $userEmail,
                    $companyName
                );
            } elseif ($userRole === 'coordinator') {
                ActivityLogService::logSupervisorDeactivation(
                    $id,
                    $userEmail,
                    $companyName ?? 'Unknown company'
                );
            } elseif ($userRole === 'student') {
                ActivityLogService::logStudentDeactivation(
                    $id,
                    $userEmail,
                    $course ?? 'Unknown'
                );
            }
        } catch (\Exception $e) {
            Log::error('Account deactivation failed', [
                'admin_id' => $adminId,
                'user_id' => $user->id,
                'error_message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }

        return back()->with('success', 'User account deactivated.');
    }

    public function reactivate($id)
    {
        $user = User::findOrFail($id);

        if ($user->status !== 'inactive') {
            return back()->with('error', 'Account is already active.');
        }

        $user->status = 'active';
        $user->save();

        ActivityLogService::log(
            activity: 'user_reactivated',
            module: 'user_management',
            action: 'reactivate',
            description: ucfirst($user->role) . ' account reactivated: ' . $user->email,
            data: ['user_id' => $user->id, 'role' => $user->role, 'email' => $user->email],
            targetUserId: $user->id,
            status: 'success'
        );

        return back()->with('success', 'Account for ' . $user->full_name . ' has been reactivated.');
    }
}
