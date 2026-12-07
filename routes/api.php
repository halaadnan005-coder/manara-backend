<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Admin\WorldManagementController;
use App\Http\Controllers\Admin\QuestionBankController;
use App\Http\Controllers\ChildController;
use App\Http\Controllers\ChildProfileController;
use App\Http\Controllers\ChildWorldController;
use App\Http\Controllers\ChildActivityController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/register', [RegisteredUserController::class, 'store']);
Route::post('/login', [AuthenticatedSessionController::class, 'store']);

Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy']);

    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::get('/children', [ChildController::class, 'index']);
    Route::post('/children', [ChildController::class, 'store']);
    Route::get('/children/{id}/profile', [ChildProfileController::class, 'show']);

    Route::get('/children/{childId}/worlds/{worldId}', [ChildWorldController::class, 'show']);

    Route::get('/children/{childId}/activities/{activityId}', [ChildActivityController::class, 'show']);
    Route::post('/children/{childId}/activities/{activityId}/answer', [ChildActivityController::class, 'submitAnswer']);

    Route::middleware('admin')->group(function () {

        Route::get('/admin/users/statistics', [UserManagementController::class, 'statistics']);
        Route::get('/admin/users', [UserManagementController::class, 'index']);
        Route::post('/admin/users', [UserManagementController::class, 'store']);
        Route::put('/admin/users/{id}', [UserManagementController::class, 'update']);
        Route::delete('/admin/users/{id}', [UserManagementController::class, 'destroy']);

        Route::get('/admin/worlds/statistics', [WorldManagementController::class, 'statistics']);
        Route::get('/admin/worlds', [WorldManagementController::class, 'index']);
        Route::post('/admin/worlds', [WorldManagementController::class, 'store']);
        Route::put('/admin/worlds/{id}', [WorldManagementController::class, 'update']);
        Route::patch('/admin/worlds/{id}/status', [WorldManagementController::class, 'toggleStatus']);
        Route::delete('/admin/worlds/{id}', [WorldManagementController::class, 'destroy']);

        Route::get('/admin/questions/statistics', [QuestionBankController::class, 'statistics']);
        Route::get('/admin/questions/export', [QuestionBankController::class, 'export']);
        Route::post('/admin/questions/import', [QuestionBankController::class, 'import']);
        Route::get('/admin/questions', [QuestionBankController::class, 'index']);
        Route::post('/admin/questions', [QuestionBankController::class, 'store']);
        Route::put('/admin/questions/{id}', [QuestionBankController::class, 'update']);
        Route::delete('/admin/questions/{id}', [QuestionBankController::class, 'destroy']);

    });

});
