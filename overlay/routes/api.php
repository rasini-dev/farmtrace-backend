<?php
use App\Http\Controllers\{AdminController, AlertController, AuthController, BatchController, MessageController, OrderController, ProductController, ProfileController, SurplusController};
use App\Http\Middleware\RoleMiddleware as Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;

Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::get('trace/{code}', [BatchController::class, 'trace'])->middleware('throttle:60,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('me', [AuthController::class, 'me']);
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('products', [ProductController::class, 'index']);
    Route::get('orders', [OrderController::class, 'index']);
    Route::post('orders/{order}/dispute', [OrderController::class, 'dispute']);
    Route::get('surplus', [SurplusController::class, 'index']);
    Route::get('alerts', [AlertController::class, 'index']);
    Route::post('alerts/read', [AlertController::class, 'read']);
    Route::get('chat/partners', [MessageController::class, 'partners']);
    Route::put('me/preferences', [ProfileController::class, 'preferences']);
    Route::patch('me', [ProfileController::class, 'update']);
    Route::put('me/password', [ProfileController::class, 'password']);
    Route::post('broadcasting/auth', fn (Request $r) => Broadcast::auth($r));
    Route::get('messages/{user}', [MessageController::class, 'index']);
    Route::post('messages', [MessageController::class, 'store']);

    Route::middleware(Role::class . ':farmer')->group(function () {
        Route::post('products', [ProductController::class, 'store']);
        Route::patch('products/{product}', [ProductController::class, 'update']);
        Route::delete('products/{product}', [ProductController::class, 'destroy']);
        Route::post('batches', [BatchController::class, 'store']);
        Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus']);
        Route::post('orders/{order}/confirm-payment', [OrderController::class, 'confirmPayment']);
        Route::post('surplus', [SurplusController::class, 'store']);
    });
    Route::get('batches', [BatchController::class, 'index'])->middleware(Role::class . ':farmer,admin');
    Route::middleware(Role::class . ':retailer')->group(function () {
        Route::post('orders', [OrderController::class, 'store']);
        Route::post('orders/{order}/payment-reference', [OrderController::class, 'paymentReference']);
        Route::post('orders/{order}/rating', [OrderController::class, 'rate']);
        Route::post('surplus/{surplus}/claim', [SurplusController::class, 'claim']);
    });
    Route::middleware(Role::class . ':admin')->prefix('admin')->group(function () {
        Route::get('stats', [AdminController::class, 'stats']);
        Route::get('users', [AdminController::class, 'users']);
        Route::patch('users/{user}/status', [AdminController::class, 'setStatus']);
        Route::get('audit', [AdminController::class, 'audit']);
        Route::post('orders/{order}/resolve', [AdminController::class, 'resolve']);
        Route::post('orders/{order}/cancel', [AdminController::class, 'cancel']);
        Route::delete('products/{product}', [AdminController::class, 'removeProduct']);
        Route::post('announcements', [AdminController::class, 'announce']);
    });
});
