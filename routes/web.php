<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BulkImportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// --- Public ---------------------------------------------------------------
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.attempt');
});

Route::post('logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    // "/" sends employees to their portal and everyone else to the dashboard.
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // --- Employee portal: an employee sees ONLY their own data -----------
    Route::middleware('role:employee')->prefix('me')->name('portal.')->group(function () {
        Route::get('/', [PortalController::class, 'home'])->name('home');
        Route::get('attendance', [PortalController::class, 'attendance'])->name('attendance');
        Route::get('leaves', [PortalController::class, 'leaves'])->name('leaves');
        Route::post('leaves', [PortalController::class, 'storeLeave'])->name('leaves.store');
        Route::post('leaves/{leave}/cancel', [PortalController::class, 'cancelLeave'])->name('leaves.cancel');
        Route::get('profile', [PortalController::class, 'profile'])->name('profile');
        Route::put('password', [PortalController::class, 'password'])->name('password');
    });

    // --- Staff (admin, hr, viewer): read-only pages -----------------------
    Route::middleware('role:admin,hr,viewer')->group(function () {
        Route::get('employees', [EmployeeController::class, 'index'])->name('employees.index');
        Route::get('shifts', [ShiftController::class, 'index'])->name('shifts.index');
        Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::get('attendance/export', [AttendanceController::class, 'export'])->name('attendance.export');
        Route::get('attendance/print', [AttendanceController::class, 'print'])->name('attendance.print');
        Route::get('leaves', [LeaveController::class, 'index'])->name('leaves.index');
    });

    // --- Admin + HR: create / edit / delete -------------------------------
    Route::middleware('role:admin,hr')->group(function () {
        Route::resource('employees', EmployeeController::class)->except(['show', 'index']);

        Route::post('shifts', [ShiftController::class, 'store'])->name('shifts.store');
        Route::put('shifts/{shift}', [ShiftController::class, 'update'])->name('shifts.update');
        Route::delete('shifts/{shift}', [ShiftController::class, 'destroy'])->name('shifts.destroy');

        Route::get('attendance/{attendance}/photo/{type}', [AttendanceController::class, 'photo'])
            ->where('type', 'in|out')->name('attendance.photo');
        Route::get('attendance/create', [AttendanceController::class, 'create'])->name('attendance.create');
        Route::post('attendance', [AttendanceController::class, 'store'])->name('attendance.store');
        Route::get('attendance/{attendance}/edit', [AttendanceController::class, 'edit'])->name('attendance.edit');
        Route::put('attendance/{attendance}', [AttendanceController::class, 'update'])->name('attendance.update');
        Route::delete('attendance/{attendance}', [AttendanceController::class, 'destroy'])->name('attendance.destroy');

        Route::get('leaves/create', [LeaveController::class, 'create'])->name('leaves.create');
        Route::post('leaves', [LeaveController::class, 'store'])->name('leaves.store');
        Route::post('leaves/{leave}/approve', [LeaveController::class, 'approve'])->name('leaves.approve');
        Route::post('leaves/{leave}/reject', [LeaveController::class, 'reject'])->name('leaves.reject');
        Route::post('leaves/{leave}/cancel', [LeaveController::class, 'cancel'])->name('leaves.cancel');

        Route::get('import', [BulkImportController::class, 'form'])->name('import.form');
        Route::get('import/sample', [BulkImportController::class, 'sample'])->name('import.sample');
        Route::post('import/preview', [BulkImportController::class, 'preview'])->name('import.preview');
        Route::post('import/confirm', [BulkImportController::class, 'confirm'])->name('import.confirm');
        Route::get('import/done', [BulkImportController::class, 'done'])->name('import.done');
    });

    // --- Admin only -------------------------------------------------------
    Route::middleware('role:admin')->group(function () {
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::post('users', [UserController::class, 'store'])->name('users.store');
        Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });
});
