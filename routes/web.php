<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Student\DashboardController as StudentDashboard;
use App\Http\Controllers\Student\ProgressController;
use App\Http\Controllers\Student\TemplateController;
use App\Http\Controllers\Student\OjtProfileController;
use App\Http\Controllers\Student\DocumentController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\Admin\StudentController as AdminStudent;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DocumentGeneratorController;
use App\Http\Controllers\TestDocumentController;
use App\Http\Controllers\CoordinatorPlacementController;
use App\Http\Controllers\CoordinatorReportController;
use App\Http\Controllers\CoordinatorIssueController;
use App\Http\Controllers\CoordinatorTraineeController;
use App\Http\Controllers\CoordinatorSupervisorReportController;
use App\Http\Controllers\CoordinatorGradeController;

/*
|--------------------------------------------------------------------------
| Web Routes — PHILCST CCS OJT System
|--------------------------------------------------------------------------
*/

// Smart redirect for root route
Route::get('/', function () {
    if (auth()->check()) {
        switch(auth()->user()->role) {
            case 'admin':
                return redirect()->route('admin.dashboard');
            case 'school_coordinator':
                return redirect()->route('school-coordinator.dashboard');
            case 'coordinator':
            case 'supervisor':
                if (auth()->user()->role === 'supervisor') {
                    auth()->user()->update(['role' => 'coordinator']);
                }
                return redirect()->route('coordinator.dashboard');
            default: // student
                return redirect()->route('student.dashboard');
        }
    }
    return redirect()->route('login');
});

// ============================================================
// AUTH ROUTES
// ============================================================
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::get('/register/check-student', [RegisterController::class, 'checkStudent'])->name('register.check-student');
    Route::post('/register', [RegisterController::class, 'register']);
    Route::get('/register/verify', [RegisterController::class, 'showVerifyForm'])->name('register.verify-form');
    Route::post('/register/verify', [RegisterController::class, 'verifyCode'])->name('register.verify');
    Route::post('/register/resend', [RegisterController::class, 'resendCode'])->name('register.resend');
    Route::get('/register/cancel', [RegisterController::class, 'cancelRegistration'])->name('register.cancel');
});

Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// Forced Password Change for newly created coordinator accounts
Route::post('/password/force-change', [AdminProfileController::class, 'forceChangePassword'])->name('password.force-change')->middleware('auth');

// ============================================================
// SHARED PROFILE ROUTES (student, coordinator, school_coordinator)
// ============================================================
Route::middleware(['auth'])->prefix('profile')->name('profile.')->group(function () {
    Route::get('/', [ProfileController::class, 'show'])->name('show');
    Route::put('/', [ProfileController::class, 'update'])->name('update');
    Route::post('/change-password', [ProfileController::class, 'changePassword'])->name('change-password');
});

// Password Reset with Code
Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetCode'])->name('password.send-code');
Route::get('/verify-reset-code', [ForgotPasswordController::class, 'showVerifyCodeForm'])->name('password.verify-code-form');
Route::post('/verify-reset-code', [ForgotPasswordController::class, 'verifyCode'])->name('password.verify-code');
Route::get('/reset-password', [ForgotPasswordController::class, 'showResetForm'])->name('password.reset.form');
Route::post('/reset-password', [ForgotPasswordController::class, 'resetPassword'])->name('password.reset.update');

// ============================================================
// SUPERVISOR ROUTES (Redirected to latest Coordinator UI)
// ============================================================
Route::middleware(['auth'])->prefix('supervisor')->name('supervisor.')->group(function () {
    Route::get('/dashboard', fn() => redirect()->route('coordinator.dashboard'))->name('dashboard');
    Route::get('/trainees', fn() => redirect()->route('coordinator.students.index'))->name('trainees');
    Route::get('/trainees/{id}', fn($id) => redirect()->route('coordinator.students.show', $id))->name('trainees.show');
    Route::get('/evaluations', fn() => redirect()->route('coordinator.evaluations.index'))->name('evaluations');
    Route::get('/evaluations/list', fn() => redirect()->route('coordinator.evaluations.index'))->name('evaluations.index');
    Route::get('/evaluations/create/{trainee_id}', fn($trainee_id) => redirect()->route('coordinator.evaluations.create', $trainee_id))->name('evaluations.create');
    Route::post('/evaluations', [\App\Http\Controllers\CoordinatorEvaluationController::class, 'store'])->name('evaluations.store');
    Route::get('/evaluations/{id}', fn($id) => redirect()->route('coordinator.evaluations.show', $id))->name('evaluations.show');
    Route::get('/evaluations/{id}/edit', fn($id) => redirect()->route('coordinator.evaluations.show', $id))->name('evaluations.edit');
    Route::put('/evaluations/{id}', [\App\Http\Controllers\Supervisor\EvaluationController::class, 'update'])->name('evaluations.update');
    Route::post('/evaluations/{id}/approve', [\App\Http\Controllers\Supervisor\EvaluationController::class, 'approve'])->name('evaluations.approve');
    Route::delete('/evaluations/{id}', [\App\Http\Controllers\Supervisor\EvaluationController::class, 'destroy'])->name('evaluations.destroy');
    Route::get('/change-password', [ProfileController::class, 'showChangePasswordForm'])->name('profile.change-password');
    Route::post('/change-password', [ProfileController::class, 'changePassword']);
});

// ============================================================
// COORDINATOR ROUTES
// ============================================================
Route::middleware(['auth', 'role:coordinator,supervisor'])->prefix('coordinator')->name('coordinator.')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\CoordinatorDashboardController::class, 'index'])->name('dashboard');
});

// ============================================================
// DOCUMENT DOWNLOAD ROUTES
// ============================================================
Route::middleware(['auth'])->get('/documents/download', [DocumentGeneratorController::class, 'downloadDocument'])->name('document.download');

// ============================================================
// STUDENT ROUTES
// ============================================================
Route::middleware(['auth'])->prefix('student')->name('student.')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\StudentDashboardController::class, 'index'])->name('dashboard');

    // OJT Profile — student fills in their OJT details
    Route::get('/ojt-profile', [OjtProfileController::class, 'index'])->name('ojt-profile');
    Route::put('/ojt-profile', [OjtProfileController::class, 'update'])->name('ojt-profile.update');

    // Template Generation (kept - generate documents for OJT system use)
    Route::get('/documents/templates', [DocumentGeneratorController::class, 'listTemplates'])->name('documents.templates');
    Route::post('/documents/generate', [DocumentGeneratorController::class, 'generateDocument'])->name('documents.generate');
    Route::post('/documents/generate-batch', [DocumentGeneratorController::class, 'generateBatch'])->name('documents.generate-batch');
    Route::get('/documents/preview-template', [DocumentGeneratorController::class, 'previewTemplate'])->name('documents.preview-template');
    Route::get('/templates/generate/{document_name}', [TemplateController::class, 'generate'])->where('document_name', '.*')->name('templates.generate');
    Route::get('/documents/download', [DocumentGeneratorController::class, 'downloadDocument'])->name('documents.download');

    // Document Submission
    Route::get('/documents/submit', [DocumentController::class, 'submit'])->name('documents.submit');
    Route::post('/documents/upload', [DocumentController::class, 'upload'])->name('documents.upload');
    Route::get('/documents/history', [DocumentController::class, 'history'])->name('documents.history');

    // View Evaluations (trainee viewing own evaluations)
    Route::get('/evaluations', [\App\Http\Controllers\Student\EvaluationController::class, 'myEvaluations'])->name('evaluations.index');

    // Notifications removed globally
});

// ============================================================
// ADMIN ROUTES
// ============================================================
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\AdminDashboardController::class, 'index'])->name('dashboard');

    // Students
    Route::get('/students', [AdminStudent::class, 'index'])->name('students');
    Route::get('/students/{id}', [AdminStudent::class, 'show'])->name('students.show');
    Route::post('/students', [AdminStudent::class, 'store'])->name('students.store');
    Route::post('/students/import-whitelist', [AdminStudent::class, 'importWhitelist'])->name('students.import-whitelist');
    Route::put('/students/{id}', [AdminStudent::class, 'update'])->name('students.update');
    Route::post('/students/{id}/transfer', [\App\Http\Controllers\CoordinatorTraineeController::class, 'transfer'])->name('students.transfer');

    // OJT Batch Management & Deactivation (End of Semester / Start New Term)
    Route::post('/students/end-batch', [AdminStudent::class, 'endBatchAndStartNewTerm'])->name('students.end-batch');
    Route::post('/students/deactivate-all-ojt', [AdminStudent::class, 'deactivateAllOjt'])->name('students.deactivate-all-ojt');
    Route::post('/students/{id}/reactivate', [AdminStudent::class, 'reactivateStudent'])->name('students.reactivate');
    Route::get('/students/{id}/past-ojt-records', [AdminStudent::class, 'viewPastOjtRecords'])->name('students.past-ojt-records');
    Route::get('/students/deactivation/summary', [AdminStudent::class, 'getDeactivationSummary'])->name('students.deactivation-summary');

    // Templates (View only - no manual assignment)
    Route::get('/templates', [\App\Http\Controllers\Admin\TemplateController::class, 'index'])->name('templates');

    // Reports
    Route::get('/reports', [ReportController::class, 'index'])->name('reports');
    Route::post('/reports/generate', [ReportController::class, 'generate'])->name('reports.generate');
    Route::get('/ojt-file-records', [\App\Http\Controllers\Admin\OjtFileRecordController::class, 'index'])->name('ojt-file-records');

    // User Management (including supervisors/coordinators)
    Route::get('/users', [UserController::class, 'index'])->name('users');
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
    Route::get('/users/available-companies', [UserController::class, 'getAvailableCompanies'])->name('users.available-companies');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::put('/users/{id}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{id}', [UserController::class, 'destroy'])->name('users.destroy');
    Route::post('/users/{id}/reactivate', [UserController::class, 'reactivate'])->name('users.reactivate');

    // Activity Logs & Reporting
    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs');
    Route::get('/activity-logs/{id}', [ActivityLogController::class, 'show'])->name('activity-logs.show');
    Route::get('/reports/logins', [ActivityLogController::class, 'loginReport'])->name('reports.logins');
    Route::get('/reports/documents', [ActivityLogController::class, 'documentReport'])->name('reports.documents');
    Route::get('/reports/evaluations', [ActivityLogController::class, 'evaluationReport'])->name('reports.evaluations');
    Route::get('/reports/user-management', [ActivityLogController::class, 'userManagementReport'])->name('reports.user-management');
    Route::get('/activity-logs/export', [ActivityLogController::class, 'export'])->name('activity-logs.export');

    // Profile Settings
    Route::get('/change-password', [ProfileController::class, 'showChangePasswordForm'])->name('profile.change-password');
    Route::post('/change-password', [ProfileController::class, 'changePassword']);

    // ============================================================
    // OJT MONITORING & EVALUATION (Combined Admin/Coordinator Functions)
    // ============================================================
    // Placements / Supervisors
    Route::prefix('placements')->name('placements.')->group(function () {
        Route::get('/', [\App\Http\Controllers\CoordinatorPlacementController::class, 'index'])->name('index');
        Route::get('/get-company-students', [\App\Http\Controllers\CoordinatorPlacementController::class, 'getCompanyStudents'])->name('get-company-students');
        Route::post('/bulk-assign', [\App\Http\Controllers\CoordinatorPlacementController::class, 'bulkAssign'])->name('bulk-assign');
        Route::get('/{placement}', [\App\Http\Controllers\CoordinatorPlacementController::class, 'show'])->name('show');
    });
    

    
    // Trainees
    Route::prefix('trainees')->name('trainees.')->group(function () {
        Route::get('/', [\App\Http\Controllers\CoordinatorTraineeController::class, 'index'])->name('index');
        Route::get('/{trainee}', [\App\Http\Controllers\CoordinatorTraineeController::class, 'show'])->name('show');
        Route::post('/{trainee}/transfer', [\App\Http\Controllers\CoordinatorTraineeController::class, 'transfer'])->name('transfer');
    });
    
    // Grades
    Route::prefix('grades')->name('grades.')->group(function () {
        Route::get('/', [\App\Http\Controllers\CoordinatorGradeController::class, 'index'])->name('index');
        Route::get('/evaluation/{evaluation}', [\App\Http\Controllers\CoordinatorGradeController::class, 'showCompanyEvaluation'])->name('evaluation.show');
        Route::get('/create/{placement}', [\App\Http\Controllers\CoordinatorGradeController::class, 'create'])->name('create');
        Route::post('/{placement}', [\App\Http\Controllers\CoordinatorGradeController::class, 'store'])->name('store');
        Route::post('/evaluate/{placement}', [\App\Http\Controllers\CoordinatorGradeController::class, 'saveEvaluation'])->name('evaluate');
        Route::get('/{grade}', [\App\Http\Controllers\CoordinatorGradeController::class, 'show'])->name('show');
    });

    // OJT Issues
    Route::prefix('ojt-issues')->name('ojt-issues.')->group(function () {
        Route::get('/', [\App\Http\Controllers\SchoolCoordinatorIssueController::class, 'index'])->name('index');
        Route::get('/{issue}', [\App\Http\Controllers\SchoolCoordinatorIssueController::class, 'show'])->name('show');
    });
});

// ============================================================
// TEST DOCUMENT GENERATION ROUTES
// ============================================================
Route::middleware(['auth'])->prefix('test')->name('test.')->group(function () {
    Route::get('/document', [TestDocumentController::class, 'showTestForm'])->name('document.form');
    Route::post('/document/generate', [TestDocumentController::class, 'generateTest'])->name('document.generate');
    Route::get('/document/preview', [TestDocumentController::class, 'previewData'])->name('document.preview');
});

// ============================================================
// OJT MONITORING & EVALUATION SYSTEM ROUTES (Phase 2)
// ============================================================
require base_path('routes/web_ojt.php');
require base_path('routes/web_school_coordinator.php');

// Cache clearing route for production / Hostinger
Route::get('/clear-route-cache', function () {
    \Illuminate\Support\Facades\Artisan::call('route:clear');
    \Illuminate\Support\Facades\Artisan::call('view:clear');
    \Illuminate\Support\Facades\Artisan::call('cache:clear');
    \Illuminate\Support\Facades\Artisan::call('config:clear');
    return response('All caches (route, view, config, cache) cleared successfully! You can go back now.', 200, ['Content-Type' => 'text/plain']);
});

// Temporary debug route to read exact error
Route::get('/debug-error', function () {
    $path = storage_path('logs/laravel.log');
    if (!file_exists($path)) {
        return response('No log file found at ' . $path, 200, ['Content-Type' => 'text/plain']);
    }
    $lines = file($path);
    return response("=== LAST 80 LINES OF LARAVEL.LOG ===\n\n" . implode('', array_slice($lines, -80)), 200, ['Content-Type' => 'text/plain']);
});
