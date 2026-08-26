<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\MemberController;
use App\Http\Controllers\Api\CourseController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\TransactionController;

Route::get('/', function () {
    return response()->json([
        'message' => 'Gym Member Management System API',
        'version' => '1.0.0',
        'status' => 'running'
    ]);
});

// Members API Routes
Route::prefix('members')->group(function () {
    Route::get('/', [MemberController::class, 'index']);
    Route::post('/', [MemberController::class, 'store']);
    Route::get('/search/{keyword}', [MemberController::class, 'search']); // 必须在{id}之前
    Route::get('/{id}', [MemberController::class, 'show']);
    Route::put('/{id}', [MemberController::class, 'update']);
    Route::delete('/{id}', [MemberController::class, 'destroy']);
});

// Courses API Routes
Route::prefix('courses')->group(function () {
    Route::get('/', [CourseController::class, 'index']);
    Route::post('/', [CourseController::class, 'store']);
    Route::get('/{id}', [CourseController::class, 'show']);
    Route::put('/{id}', [CourseController::class, 'update']);
    Route::delete('/{id}', [CourseController::class, 'destroy']);
});

// Bookings API Routes
Route::prefix('bookings')->group(function () {
    Route::get('/', [BookingController::class, 'index']);
    Route::post('/', [BookingController::class, 'store']);
    Route::get('/member/{memberId}', [BookingController::class, 'getByMember']);
    // 成交价待人工处理：列表与确认补录后取消（须在 {id} 之前声明）
    Route::get('/price-reviews', [BookingController::class, 'priceReviews']);
    Route::post('/{id}/resolve-price', [BookingController::class, 'resolveAndCancel']);
    Route::delete('/{id}', [BookingController::class, 'destroy']);
});

// Transactions API Routes
Route::prefix('transactions')->group(function () {
    Route::get('/', [TransactionController::class, 'index']);
    Route::get('/member/{memberId}', [TransactionController::class, 'getByMember']);
    Route::post('/recharge', [TransactionController::class, 'recharge']);
});
