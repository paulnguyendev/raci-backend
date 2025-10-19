<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\FileUploadController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserPreferenceController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public auth routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    // Auth endpoints
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // Task CRUD endpoints
    Route::apiResource('tasks', TaskController::class);

    // Task status change endpoint
    Route::post('/tasks/{task}/status', [TaskController::class, 'setStatus']);

    // Task mentor review endpoint
    Route::post('/tasks/{task}/review', [TaskController::class, 'review']);

    // Task comments endpoints
    Route::get('/tasks/{task}/comments', [CommentController::class, 'index']);
    Route::post('/tasks/{task}/comments', [CommentController::class, 'store']);
    Route::get('/tasks/{task}/comments/{comment}', [CommentController::class, 'show']);
    Route::delete('/tasks/{task}/comments/{comment}', [CommentController::class, 'destroy']);

    // File upload endpoints
    Route::post('/tasks/{task}/attachments', [FileUploadController::class, 'uploadTaskAttachments']);
    Route::post('/tasks/{task}/comments/{comment}/attachments', [FileUploadController::class, 'uploadCommentAttachments']);
    Route::get('/tasks/{task}/files/{fileId}/download', [FileUploadController::class, 'downloadFile']);
    Route::get('/tasks/{task}/files/{fileId}/preview', [FileUploadController::class, 'previewFile']);
    Route::get('/tasks/{task}/comments/{comment}/files/{fileId}/download', [FileUploadController::class, 'downloadCommentFile']);
    Route::get('/tasks/{task}/comments/{comment}/files/{fileId}/preview', [FileUploadController::class, 'previewCommentFile']);
    Route::delete('/tasks/{task}/files/{fileId}', [FileUploadController::class, 'deleteTaskFile']);

    // Notification endpoints
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead']);
    Route::get('/notifications/stats', [NotificationController::class, 'stats']);
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead']);

    // User endpoints
    Route::get('/users', [UserController::class, 'index']);
    Route::get('/users/{user}', [UserController::class, 'show']);

    // Contact endpoints
    Route::get('/contacts', [ContactController::class, 'index']);
    Route::get('/contacts/{contact}', [ContactController::class, 'show']);

    // User preference endpoints
    Route::get('/preferences', [UserPreferenceController::class, 'getPreferences']);
    Route::post('/preferences', [UserPreferenceController::class, 'updatePreferences']);
});
