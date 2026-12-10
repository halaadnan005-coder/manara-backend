<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Admin\WorldManagementController;
use App\Http\Controllers\Admin\QuestionBankController;
use App\Http\Controllers\Admin\ActivityManagementController;
use App\Http\Controllers\Admin\UserProgressController;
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

    // Children
    Route::get('/children', [ChildController::class, 'index']);
    Route::post('/children', [ChildController::class, 'store']);
    Route::get('/children/{id}/profile', [ChildProfileController::class, 'show']);

    // Child Worlds
    Route::get('/children/{childId}/worlds/{worldId}', [ChildWorldController::class, 'show']);

    // Child Activities
    Route::get('/children/{childId}/activities/{activityId}', [ChildActivityController::class, 'show']);
    Route::post('/children/{childId}/activities/{activityId}/answer', [ChildActivityController::class, 'submitAnswer']);

    // Admin Routes
    Route::middleware('admin')->group(function () {

        // Users
        Route::get('/admin/users/statistics', [UserManagementController::class, 'statistics']);
        Route::get('/admin/users', [UserManagementController::class, 'index']);
        Route::post('/admin/users', [UserManagementController::class, 'store']);
        Route::put('/admin/users/{id}', [UserManagementController::class, 'update']);
        Route::delete('/admin/users/{id}', [UserManagementController::class, 'destroy']);

        // Worlds
        Route::get('/admin/worlds/statistics', [WorldManagementController::class, 'statistics']);
        Route::get('/admin/worlds', [WorldManagementController::class, 'index']);
        Route::post('/admin/worlds', [WorldManagementController::class, 'store']);
        Route::put('/admin/worlds/{id}', [WorldManagementController::class, 'update']);
        Route::patch('/admin/worlds/{id}/status', [WorldManagementController::class, 'toggleStatus']);
        Route::delete('/admin/worlds/{id}', [WorldManagementController::class, 'destroy']);

        // Questions
        Route::get('/admin/questions/statistics', [QuestionBankController::class, 'statistics']);
        Route::get('/admin/questions/export', [QuestionBankController::class, 'export']);
        Route::post('/admin/questions/import', [QuestionBankController::class, 'import']);
        Route::get('/admin/questions', [QuestionBankController::class, 'index']);
        Route::post('/admin/questions', [QuestionBankController::class, 'store']);
        Route::put('/admin/questions/{id}', [QuestionBankController::class, 'update']);
        Route::delete('/admin/questions/{id}', [QuestionBankController::class, 'destroy']);

        // Activities
        Route::get('/admin/activities/statistics', [ActivityManagementController::class, 'statistics']);
        Route::get('/admin/activities', [ActivityManagementController::class, 'index']);
        Route::post('/admin/activities', [ActivityManagementController::class, 'store']);
        Route::put('/admin/activities/{id}', [ActivityManagementController::class, 'update']);
        Route::delete('/admin/activities/{id}', [ActivityManagementController::class, 'destroy']);

        // User Progress
        Route::get('/admin/user-progress/dashboard', [UserProgressController::class, 'dashboard']);
        Route::get('/admin/user-progress/top-students', [UserProgressController::class, 'topStudents']);
        Route::get('/admin/user-progress/levels', [UserProgressController::class, 'progressLevels']);
        Route::get('/admin/user-progress/children', [UserProgressController::class, 'childrenProgress']);
        Route::get('/admin/user-progress/weekly', [UserProgressController::class, 'weeklyProgress']);

    });

});
