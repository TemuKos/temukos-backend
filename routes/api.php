<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BoardingHouseController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\UploadController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login',    [AuthController::class, 'login']);
});

// Pencarian & detail kos — publik tanpa autentikasi
Route::get('/boarding-houses',                                  [BoardingHouseController::class, 'index']);
Route::get('/boarding-houses/{slug}',                           [BoardingHouseController::class, 'show']);
Route::get('/boarding-houses/{boardingHouseId}/rooms',          [RoomController::class, 'index']);
Route::get('/boarding-houses/{boardingHouseId}/reviews',        [ReviewController::class, 'index']);

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {

    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me',      [AuthController::class, 'me']);
    Route::put('/auth/profile', [AuthController::class, 'updateProfile']);

    // Upload file
    Route::post('/upload',   [UploadController::class, 'upload']);
    Route::delete('/upload', [UploadController::class, 'delete']);

    // Ulasan
    Route::post('/boarding-houses/{boardingHouseId}/reviews',   [ReviewController::class, 'store']);
    Route::delete('/boarding-houses/{boardingHouseId}/reviews', [ReviewController::class, 'destroy']);

    // Favorit
    Route::get('/favorites',                    [FavoriteController::class, 'index']);
    Route::post('/favorites',                   [FavoriteController::class, 'store']);
    Route::delete('/favorites/{boardingHouseId}', [FavoriteController::class, 'destroy']);

    // Booking — untuk pencari kos
    Route::post('/bookings',                          [BookingController::class, 'store']);
    Route::get('/my-bookings',                        [BookingController::class, 'myBookings']);
    Route::get('/bookings/{id}',                      [BookingController::class, 'show']);
    Route::patch('/bookings/{id}/cancel',             [BookingController::class, 'cancel']);
    Route::post('/bookings/{id}/payment-proof',       [BookingController::class, 'uploadPaymentProof']);

    // Percakapan
    Route::get('/conversations',                         [ConversationController::class, 'index']);
    Route::post('/conversations',                        [ConversationController::class, 'store']);
    Route::get('/conversations/{id}/messages',           [ConversationController::class, 'messages']);
    Route::post('/conversations/{id}/messages',          [ConversationController::class, 'sendMessage']);

    /*
    |----------------------------------------------------------------------
    | Owner-only Routes
    |----------------------------------------------------------------------
    */
    Route::middleware('owner')->prefix('owner')->group(function () {

        // CRUD Kos
        Route::get('/boarding-houses',         [BoardingHouseController::class, 'myBoardingHouses']);
        Route::get('/boarding-houses/{id}',    [BoardingHouseController::class, 'showOwner']);
        Route::post('/boarding-houses',        [BoardingHouseController::class, 'store']);
        Route::put('/boarding-houses/{id}',    [BoardingHouseController::class, 'update']);
        Route::delete('/boarding-houses/{id}', [BoardingHouseController::class, 'destroy']);

        // CRUD Kamar (nested di bawah kos)
        Route::post('/boarding-houses/{boardingHouseId}/rooms',            [RoomController::class, 'store']);
        Route::put('/boarding-houses/{boardingHouseId}/rooms/{roomId}',    [RoomController::class, 'update']);
        Route::delete('/boarding-houses/{boardingHouseId}/rooms/{roomId}', [RoomController::class, 'destroy']);

        // Kelola Booking
        Route::get('/bookings',                    [BookingController::class, 'ownerBookings']);
        Route::patch('/bookings/{id}',             [BookingController::class, 'ownerUpdate']);
        Route::patch('/bookings/{id}/confirm',     [BookingController::class, 'confirm']);
        Route::patch('/bookings/{id}/reject',      [BookingController::class, 'reject']);
    });
});
