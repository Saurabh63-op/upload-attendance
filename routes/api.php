<?php

use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\LeaveController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FaceController;
use Illuminate\Support\Facades\Route;

Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('me', [AuthController::class, 'me']);
    Route::post('logout', [AuthController::class, 'logout']);

    // Employee self-service
    Route::middleware('role:employee')->group(function () {
        Route::get('face', [FaceController::class, 'status']);
        Route::get('face/photo', [FaceController::class, 'photo']);

        Route::get('leaves', [LeaveController::class, 'index']);
        Route::post('leaves', [LeaveController::class, 'store'])->middleware('throttle:10,1');
        Route::post('leaves/{leave}/cancel', [LeaveController::class, 'cancel'])->whereNumber('leave');
        Route::post('face/enroll', [FaceController::class, 'enroll'])->middleware('throttle:5,1');

        Route::get('attendance/today', [AttendanceController::class, 'today']);
        Route::get('attendance', [AttendanceController::class, 'history']);
        Route::get('attendance/{date}/photo/{type}', [AttendanceController::class, 'photo'])->where('type', 'in|out');
        Route::post('attendance/punch', [AttendanceController::class, 'punch'])->middleware('throttle:10,1');
    });

    // Admin / HR: reset someone's face data
    Route::delete('employees/{employee}/face', [FaceController::class, 'reset'])->middleware('role:admin,hr');
});
