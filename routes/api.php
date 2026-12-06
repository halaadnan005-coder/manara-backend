<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Admin\WorldManagementController;
use App\Http\Controllers\ChildController;
use App\Http\Controllers\ChildProfileController;
use App\Http\Controllers\ChildWorldController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/register', [RegisteredUserController::class, 'store']);
Route::post('/login', [AuthenticatedSessionController::class, 'store']);

Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy']);

    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // Parent Children APIs
    Route::get('/children', [ChildController::class, 'index']);
    Route::post('/children', [ChildController::class, 'store']);
    Route::get('/children/{id}/profile', [ChildProfileController::class, 'show']);

    // Child World Details API
    Route::get('/children/{childId}/worlds/{worldId}', [ChildWorldController::class, 'show']);

    // Admin APIs
    Route::middleware('admin')->group(function () {

        Route::get('/admin/users/statistics', [UserManagementController::class, 'statistics']);
        Route::get('/admin/users', [UserManagementController::class, 'index']);
        Route::delete('/admin/users/{id}', [UserManagementController::class, 'destroy']);

        Route::get('/admin/worlds/statistics', [WorldManagementController::class, 'statistics']);
        Route::get('/admin/worlds', [WorldManagementController::class, 'index']);
        Route::post('/admin/worlds', [WorldManagementController::class, 'store']);
        Route::put('/admin/worlds/{id}', [WorldManagementController::class, 'update']);
        Route::patch('/admin/worlds/{id}/status', [WorldManagementController::class, 'toggleStatus']);
        Route::delete('/admin/worlds/{id}', [WorldManagementController::class, 'destroy']);

    });

});
