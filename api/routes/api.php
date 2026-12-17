<?php

use App\Http\Controllers\{AdminController, AlertController, AuthController, CheckoutController, FarmerController, OrderController, PaymentController, ProductController, MessageController, SurplusController};
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::get('/trace/{code}', function ($code) {
    $b = \App\Models\Batch::with('farmer')
        ->where('code', strtoupper($code))
        ->first();

    if (!$b) {
        return response()->json(['message' => 'Batch not found'], 404);
    }

    return [
        'code' => $b->code,
        'veg' => $b->veg,
        'quantity_kg' => $b->quantity_kg,
        'harvested_on' => $b->harvested_on->format('Y-m-d'),
        'farm' => $b->farmer?->farm_name ?? $b->farmer?->name ?? '-',
        'fertilizer' => '',
    ];
});
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::patch('/me', [AuthController::class, 'updateMe']);
    Route::put('/me/password', [AuthController::class, 'changePassword']);
    Route::put('/me/preferences', [AuthController::class, 'updatePreferences']);
    Route::get('/messages/partners', [MessageController::class, 'partners']);
    Route::get('/chat/partners', [MessageController::class, 'partners']);
    Route::get('/messages/{user}', [MessageController::class, 'index']);
    Route::post('/messages', [MessageController::class, 'store']);
    Route::get('products', [ProductController::class, 'index']);
    Route::get('products/{product}', [ProductController::class, 'show']);
    Route::get('my-products', [ProductController::class, 'myProducts']);
    Route::post('products', [ProductController::class, 'store']);
    Route::put('products/{product}', [ProductController::class, 'update']);
    Route::delete('products/{product}', [ProductController::class, 'destroy']);
    Route::get('farmers', [FarmerController::class, 'index']);

    Route::post('checkout', [CheckoutController::class, 'store']);
    Route::get('orders', [OrderController::class, 'index']);
    Route::post('orders', [CheckoutController::class, 'store']);
    Route::post('pay', [PaymentController::class, 'pay']);
    Route::put('orders/{order}/status', [OrderController::class, 'updateStatus']);
    Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus']);
    Route::post('orders/{order}/pay', [OrderController::class, 'pay']);
    Route::post('orders/{order}/dispute', [OrderController::class, 'dispute']);
    Route::post('orders/{order}/rating', [OrderController::class, 'rate']);
    Route::post('admin/orders/{order}/resolve', [AdminController::class, 'resolve']);
    Route::post('admin/orders/{order}/cancel', [AdminController::class, 'cancel']);
    Route::get('alerts', [AlertController::class, 'index']);
    Route::post('alerts', [AlertController::class, 'store']);
    Route::delete('alerts/{id}', [AlertController::class, 'destroy']);

    Route::post('admin/users', [AdminController::class, 'createUser']);
    Route::get('admin/users', [AdminController::class, 'listUsers']);
    Route::put('admin/users/{id}', [AdminController::class, 'updateUser']);
    Route::delete('admin/users/{id}', [AdminController::class, 'deleteUser']);
    Route::get('admin/sales-summary', [AdminController::class, 'salesSummary']);
    Route::get('admin/recent-orders', [AdminController::class, 'recentOrders']);
    Route::get('admin/top-products', [AdminController::class, 'topProducts']);
    Route::get('admin/low-stock', [AdminController::class, 'lowStock']);
    Route::get('admin/stats', [AdminController::class, 'stats']);
    Route::get('batches', function () {
    return response()->json([]);
});
Route::get('surplus', [SurplusController::class, 'index']);
Route::post('surplus', [SurplusController::class, 'store']);
Route::post('surplus/{surplus}/claim', [SurplusController::class, 'claim']);
Route::post('batches', [ProductController::class, 'store']);
Route::post('orders/{order}/confirm-payment', [OrderController::class, 'confirmPayment']);
Route::post('orders/{order}/payment-reference', [OrderController::class, 'paymentReference']);
});
Route::post('/payments/card', [PaymentController::class, 'pay']);
Route::get('/db-check', function () {
    try {
        DB::connection()->getPdo();
        return response()->json(['ok' => true, 'database' => DB::connection()->getDatabaseName()]);
    } catch (\Throwable $e) {
        Log::error('db-check failed', ['error' => $e->getMessage()]);
        return response()->json(['ok' => false, 'error' => $e->getMessage()], 500);
    }
});
