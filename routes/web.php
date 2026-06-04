<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BulkImportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ShiftController;
use Illuminate\Support\Facades\Route;

// Authentication Routes (Public)
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);

// Protected Routes (Require Authentication)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('employees', EmployeeController::class)->except(['show']);

    Route::get('shifts', [ShiftController::class, 'index'])->name('shifts.index');
    Route::post('shifts', [ShiftController::class, 'store'])->name('shifts.store');
    Route::put('shifts/{shift}', [ShiftController::class, 'update'])->name('shifts.update');
    Route::delete('shifts/{shift}', [ShiftController::class, 'destroy'])->name('shifts.destroy');

    Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::get('attendance/export', [AttendanceController::class, 'export'])->name('attendance.export');

    Route::get('import', [BulkImportController::class, 'form'])->name('import.form');
    Route::get('import/sample', [BulkImportController::class, 'sample'])->name('import.sample');
    Route::post('import/preview', [BulkImportController::class, 'preview'])->name('import.preview');
    Route::post('import/confirm', [BulkImportController::class, 'confirm'])->name('import.confirm');
    Route::get('import/failed-rows', [BulkImportController::class, 'failedRows'])->name('import.failed_rows');
    Route::get('import/done', [BulkImportController::class, 'done'])->name('import.done');

    Route::get('trash/employees', [EmployeeController::class, 'trash'])->name('trash.employees');
    Route::post('employees/{employee}/restore', [EmployeeController::class, 'restore'])->name('employees.restore');
    Route::delete('employees/{employee}/force-delete', [EmployeeController::class, 'forceDelete'])->name('employees.forceDelete');
});