
<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\ParticipantController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

// Authentication - Public
Route::post('/login', [AuthController::class, 'login']);

// Protected Routes
Route::middleware('auth:sanctum')->group(function () {

    // Authentication
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    Route::put('/change-password', [AuthController::class, 'changePassword']);

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get(
        '/dashboard/progress-history',
        [DashboardController::class, 'progressHistory']
    );

    // Groups
    Route::get('/groups', [GroupController::class, 'index']);
    Route::post('/groups', [GroupController::class, 'store']);
    Route::get('/groups/{id}', [GroupController::class, 'show']);
    Route::put('/groups/{id}', [GroupController::class, 'update']);
    Route::delete('/groups/{id}', [GroupController::class, 'destroy']);

    // Participants
    Route::get(
        '/groups/{groupId}/participants',
        [ParticipantController::class, 'index']
    );

    Route::post(
        '/groups/{groupId}/participants',
        [ParticipantController::class, 'store']
    );

    Route::get('/participants', [ParticipantController::class, 'all']);

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index']);

    Route::get(
        '/dashboard/notifications',
        [NotificationController::class, 'latest']
    );
    Route::get(
    '/notifications/unread-count',
    [NotificationController::class, 'unreadCount']
);

});
