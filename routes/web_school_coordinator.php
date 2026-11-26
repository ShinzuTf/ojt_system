<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SchoolCoordinatorDashboardController;
use App\Http\Controllers\SchoolCoordinatorStudentController;
use App\Http\Controllers\SchoolCoordinatorReportController;
use App\Http\Controllers\SchoolCoordinatorEvaluationController;
use App\Http\Controllers\SchoolCoordinatorHoursController;
use App\Http\Controllers\SchoolCoordinatorIssueController;

Route::middleware(['auth', 'role:school_coordinator'])->prefix('school-coordinator')->name('school-coordinator.')->group(function () {
    // Dashboard
    Route::get('/dashboard', [SchoolCoordinatorDashboardController::class, 'index'])->name('dashboard');

    // Students
    Route::get('/students', [SchoolCoordinatorStudentController::class, 'index'])->name('students.index');
    Route::get('/students/{student}', [SchoolCoordinatorStudentController::class, 'show'])->name('students.show');
    Route::post('/students/{student}/transfer', [\App\Http\Controllers\CoordinatorTraineeController::class, 'transfer'])->name('students.transfer');

    // Reports (Review, Approve, Reject, Preview, Download)
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [SchoolCoordinatorReportController::class, 'index'])->name('index');
        Route::get('/{report}', [SchoolCoordinatorReportController::class, 'show'])->name('show');
        Route::get('/{report}/preview', [SchoolCoordinatorReportController::class, 'preview'])->name('preview');
        Route::get('/{report}/download', [SchoolCoordinatorReportController::class, 'download'])->name('download');
    });

    // Evaluations (View All, Create, Store, Show)
    Route::prefix('evaluations')->name('evaluations.')->group(function () {
        Route::get('/', [SchoolCoordinatorEvaluationController::class, 'index'])->name('index');
        Route::get('/create/{student}', [SchoolCoordinatorEvaluationController::class, 'create'])->name('create');
        Route::post('/', [SchoolCoordinatorEvaluationController::class, 'store'])->name('store');
        Route::get('/{evaluation}', [SchoolCoordinatorEvaluationController::class, 'show'])->name('show');
    });

    // Hours Monitoring
    Route::get('/hours', [SchoolCoordinatorHoursController::class, 'index'])->name('hours.index');

    // Company Coordinators & Student Placement Assignment
    Route::prefix('company-coordinators')->name('company-coordinators.')->group(function () {
        Route::get('/', [\App\Http\Controllers\SchoolCoordinatorCompanyCoordinatorController::class, 'index'])->name('index');
        Route::get('/get-company-students', [\App\Http\Controllers\SchoolCoordinatorCompanyCoordinatorController::class, 'getCompanyStudents'])->name('get-company-students');
        Route::post('/bulk-assign', [\App\Http\Controllers\SchoolCoordinatorCompanyCoordinatorController::class, 'bulkAssign'])->name('bulk-assign');
    });

    // Issues (Monitoring + Notify + Resolve/Unresolve)
    Route::prefix('issues')->name('issues.')->group(function () {
        Route::get('/', [SchoolCoordinatorIssueController::class, 'index'])->name('index');
        Route::get('/{issue}', [SchoolCoordinatorIssueController::class, 'show'])->name('show');
        Route::post('/{issue}/notify', [SchoolCoordinatorIssueController::class, 'notify'])->name('notify');
        Route::post('/{issue}/status', [SchoolCoordinatorIssueController::class, 'updateStatus'])->name('update-status');
    });
});
