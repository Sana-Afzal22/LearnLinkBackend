<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ConnectionController;
use App\Http\Controllers\LearnerController;
use App\Http\Controllers\FirebaseController;
use App\Http\Controllers\DeviceTokenController;
use App\Http\Controllers\NotificationController;

// API Test
Route::get('/test', function () {
    return response()->json([
        'success' => true,
        'message' => 'LearnLink API is working!'
    ]);
});

// Signup and Login
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected Routes
Route::middleware('auth:sanctum')->group(function () {

    // Logout
    Route::post('/logout', [AuthController::class, 'logout']);

    // Send Connection Request
    Route::post('/connections/send', [ConnectionController::class, 'sendRequest']);

    // Accept Request
    Route::post('/connections/{id}/accept', [ConnectionController::class, 'acceptRequest']);

    // Decline Request
    Route::post('/connections/{id}/decline', [ConnectionController::class, 'declineRequest']);

    // Cancel Request
    Route::post('/connections/{id}/cancel', [ConnectionController::class, 'cancelRequest']);
// Find and Search Learners
    Route::get('/learners', [LearnerController::class, 'index']);
    // Received Connection Requests
Route::get('/connections/received', [ConnectionController::class, 'receivedRequests']);
// Sent Connection Requests
Route::get('/connections/sent', [ConnectionController::class, 'sentRequests']);
Route::get('/connections/my-learners', [ConnectionController::class, 'myLearners']);
Route::get('/learners/suggestions', [LearnerController::class, 'suggestions']);
Route::get('/connections/sent', [ConnectionController::class, 'sentRequests']);
Route::get('/firebase/token', [FirebaseController::class, 'createToken']);
// Push Notification Device Token
Route::post('/device-token', [DeviceTokenController::class, 'store']);
Route::delete('/device-token', [DeviceTokenController::class, 'destroy']);
Route::post('/notifications/chat', [NotificationController::class, 'sendChatNotification']);
});