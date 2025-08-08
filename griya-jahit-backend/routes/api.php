<?php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Admin\OrderManageController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
| Versi Mobile (Pelanggan) & Versi Web (Admin)
*/

// ------------------------
// Auth (Pelanggan - Umum)
// ------------------------
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

// ------------------------
// Route Untuk Pelanggan (Login Dulu)
// ------------------------
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Pesanan (Order)
    Route::get('/orders', [OrderController::class, 'index']);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/orders/{id}', [OrderController::class, 'show']);
    Route::post('/orders/{id}/cancel', [OrderController::class, 'cancel']);
    Route::put('/orders/{id}', [OrderController::class, 'update']);

    // Pembayaran (Payment)
    Route::get('/orders/{id}/payment', [PaymentController::class, 'show']);
    Route::get('/orders/{id}/payment/status', [PaymentController::class, 'getPaymentStatus']); // NEW: Cek status payment
    Route::post('/orders/{id}/payment/upload', [PaymentController::class, 'uploadProof']);
});

// ------------------------
// Route Untuk Admin (Login + is_admin)
// ------------------------
Route::middleware(['auth:sanctum', 'is_admin'])->prefix('admin')->group(function () {
    Route::post('/orders/{id}/measurement', [OrderManageController::class, 'storeMeasurement']);
    Route::post('/orders/{id}/estimate', [OrderManageController::class, 'storeEstimate']);
    Route::post('/orders/{id}/verify-payment', [OrderManageController::class, 'verifyPayment']);
    Route::post('/orders/{id}/mark-finished', [OrderManageController::class, 'markAsFinished']);
});

// ------------------------
// Route Testing (Opsional)
// ------------------------
Route::post('/test', function () {
    return response()->json(['msg' => 'test ok']);
});
