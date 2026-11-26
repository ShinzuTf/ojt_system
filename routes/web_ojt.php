<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\StudentDashboardController;
use App\Http\Controllers\SupervisorDashboardController;
use App\Http\Controllers\CoordinatorDashboardController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\StudentDtrController;
use App\Http\Controllers\StudentReportController;
use App\Http\Controllers\StudentIssueController;
use App\Http\Controllers\SupervisorDtrController;
use App\Http\Controllers\SupervisorReportController;
use App\Http\Controllers\SupervisorIssueController;
use App\Http\Controllers\CoordinatorPlacementController;
use App\Http\Controllers\CoordinatorReportController;
use App\Http\Controllers\CoordinatorIssueController;
use App\Http\Controllers\CoordinatorTraineeController;
use App\Http\Controllers\CoordinatorSupervisorReportController;
use App\Http\Controllers\CoordinatorGradeController;
use App\Http\Controllers\CoordinatorDtrController;
use App\Http\Controllers\CoordinatorEvaluationController;

// Student Routes - with proper /student prefix
Route::middleware(['auth', 'readonly'])->prefix('student')->name('student.')->group(function () {
    Route::post('dtr/missed-request', [StudentDtrController::class, 'submitMissedDtr'])->name('dtr.missed-request');
    Route::resource('dtr', StudentDtrController::class)->only(['index', 'create', 'store', 'show', 'update']);
    Route::resource('reports', StudentReportController::class)->only(['index', 'create', 'store', 'show']);
    Route::get('reports/{report}/download', [StudentReportController::class, 'download'])->name('reports.download');
    Route::resource('issues', StudentIssueController::class)->only(['index', 'show']);
    
    // Document generation
    Route::get('/documents/generate', [\App\Http\Controllers\StudentDocumentGeneratorController::class, 'index'])->name('documents.generate');
    Route::post('/documents/generate', [\App\Http\Controllers\StudentDocumentGeneratorController::class, 'generate'])->name('documents.generate.submit');
    
    // Evaluations route (view only) - shows Company evaluation once the student has been evaluated
    Route::get('/evaluations', [\App\Http\Controllers\Student\EvaluationController::class, 'myEvaluations'])->name('evaluations.index');
    Route::get('/evaluations/{evaluation}/print', [\App\Http\Controllers\Student\EvaluationController::class, 'show'])->name('evaluations.print');
});

// Supervisor Routes - Redirected to latest Coordinator UI
Route::middleware(['auth'])->prefix('supervisor')->name('supervisor.')->group(function () {
    Route::prefix('dtr')->name('dtr.')->group(function () {
        Route::get('/', fn() => redirect()->route('coordinator.dtr.index'))->name('index');
        Route::post('/{dtr}/verify', [CoordinatorDtrController::class, 'verify'])->name('verify');
        Route::post('/{dtr}/reject', [CoordinatorDtrController::class, 'reject'])->name('reject');
        Route::get('/{dtr}', fn() => redirect()->route('coordinator.dtr.index'))->name('show');
    });
    
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', fn() => redirect()->route('coordinator.reports.index'))->name('index');
        Route::get('/{report}', fn($report) => redirect()->route('coordinator.reports.show', $report))->name('show');
        Route::get('/{report}/download', [CoordinatorReportController::class, 'download'])->name('download');
        Route::post('/{report}/approve', [CoordinatorReportController::class, 'approve'])->name('approve');
        Route::post('/{report}/reject', [CoordinatorReportController::class, 'reject'])->name('reject');
    });
    
    Route::prefix('issues')->name('issues.')->group(function () {
        Route::get('/', fn() => redirect()->route('coordinator.issues.create'))->name('index');
        Route::get('/create', fn() => redirect()->route('coordinator.issues.create'))->name('create');
        Route::post('/', [CoordinatorIssueController::class, 'store'])->name('store');
        Route::get('/{issue}', fn($issue) => redirect()->route('coordinator.issues.show', $issue))->name('show');
        Route::post('/{issue}/acknowledge', [SupervisorIssueController::class, 'acknowledge'])->name('acknowledge');
    });
    
    // Trainees
    Route::get('/trainees', fn() => redirect()->route('coordinator.students.index'))->name('trainees.index');
    Route::get('/trainees/{id}', fn($id) => redirect()->route('coordinator.students.show', $id))->name('trainees.show');

});

// Coordinator Routes - with proper /coordinator prefix
Route::middleware(['auth', 'role:coordinator,supervisor'])->prefix('coordinator')->name('coordinator.')->group(function () {
    Route::get('/students', [CoordinatorTraineeController::class, 'index'])->name('students.index');
    Route::get('/students/{trainee}', [CoordinatorTraineeController::class, 'show'])->name('students.show');
    Route::post('/students/{trainee}/transfer', [CoordinatorTraineeController::class, 'transfer'])->name('students.transfer');

    Route::prefix('dtr')->name('dtr.')->group(function () {
        Route::get('/', [CoordinatorDtrController::class, 'index'])->name('index');
        Route::post('/settings', [CoordinatorDtrController::class, 'updateSettings'])->name('settings.update');
        Route::post('/{dtr}/verify', [CoordinatorDtrController::class, 'verify'])->name('verify');
        Route::post('/{dtr}/reject', [CoordinatorDtrController::class, 'reject'])->name('reject');
    });

    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [CoordinatorReportController::class, 'index'])->name('index');
        Route::get('/{report}', [CoordinatorReportController::class, 'show'])->name('show');
        Route::get('/{report}/preview', [CoordinatorReportController::class, 'preview'])->name('preview');
        Route::get('/{report}/download', [CoordinatorReportController::class, 'download'])->name('download');
        Route::post('/{report}/approve', [CoordinatorReportController::class, 'approve'])->name('approve');
        Route::post('/{report}/reject', [CoordinatorReportController::class, 'reject'])->name('reject');
    });

    Route::prefix('evaluations')->name('evaluations.')->group(function () {
        Route::get('/', [CoordinatorEvaluationController::class, 'index'])->name('index');
        Route::get('/create/{student}', [CoordinatorEvaluationController::class, 'create'])->name('create');
        Route::post('/', [CoordinatorEvaluationController::class, 'store'])->name('store');
        Route::get('/{evaluation}', [CoordinatorEvaluationController::class, 'show'])->name('show');
    });

    Route::prefix('issues')->name('issues.')->group(function () {
        Route::get('/', [CoordinatorIssueController::class, 'index'])->name('index');
        Route::get('/create', [CoordinatorIssueController::class, 'create'])->name('create');
        Route::post('/', [CoordinatorIssueController::class, 'store'])->name('store');
        Route::get('/{issue}', [CoordinatorIssueController::class, 'show'])->name('show');
        Route::put('/{issue}', [CoordinatorIssueController::class, 'update'])->name('update');
    });

    Route::get('/supervisor-reports', [CoordinatorSupervisorReportController::class, 'index'])->name('supervisor-reports.index');

    Route::prefix('grades')->name('grades.')->group(function () {
        Route::get('/', [CoordinatorGradeController::class, 'index'])->name('index');
        Route::get('/create/{placement}', [CoordinatorGradeController::class, 'create'])->name('create');
        Route::post('/{placement}', [CoordinatorGradeController::class, 'store'])->name('store');
        Route::post('/evaluate/{placement}', [CoordinatorGradeController::class, 'saveEvaluation'])->name('evaluate');
        Route::get('/{grade}', [CoordinatorGradeController::class, 'show'])->name('show');
    });
});
