<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductTypeController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\PurchaseOrderDetailController;
use App\Http\Controllers\SalesOrderController;
use App\Http\Controllers\SalesOrderDetailController;
use App\Http\Controllers\StockInController;
use App\Http\Controllers\StockOutController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Public
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/me', [UserController::class, 'me']);
    Route::get('/user', [UserController::class, 'index'])->middleware('check.role:owner,owner master');
    Route::post('/admin/users/owner', [UserController::class, 'createOwner'])
        ->middleware(['check.role:owner master', 'throttle:10,1']);

    // Hanya owner master
    Route::middleware('check.role:owner master')->get('/o-master', function () {
        return response()->json(['message' => 'Dashboard Owner Master']);
    });

    // Hanya kasir
    Route::middleware('check.role:kasir')->get('/kasir', function () {
        return response()->json(['message' => 'Dashboard Kasir']);
    });

    Route::get('unit/low-stock', [UnitController::class, 'getLowStock'])->middleware('check.role:owner,owner master');
    Route::get('unit/batch-predictions', [UnitController::class, 'getBatchPredictions'])->middleware('check.role:owner,owner master');
    Route::get('unit/dashboard-predictions', [UnitController::class, 'getDashboardPredictions'])->middleware('check.role:owner,owner master');
    Route::get('safety-stock', [UnitController::class, 'getSafetyStock'])->middleware('check.role:owner,owner master');

    Route::middleware('check.role:owner,owner master')->group(function () {
        Route::apiResource('product', ProductController::class);
        Route::apiResource('product-types', ProductTypeController::class);
        Route::apiResource('unit', UnitController::class);

        Route::apiResource('purchase-order', PurchaseOrderController::class);
        Route::post('/purchase-order/complete', [PurchaseOrderController::class, 'complete']);
        Route::apiResource('purchase-order-detail', PurchaseOrderDetailController::class);

        Route::apiResource('customer', CustomerController::class);
        Route::apiResource('delivery', DeliveryController::class);
    });

    Route::middleware('check.role:owner,owner master,karyawan')->group(function () {
        Route::apiResource('sales-order', SalesOrderController::class);
        Route::post('/sales-order/complete', [SalesOrderController::class, 'complete']);
        Route::get('/sales-order/latest', [SalesOrderController::class, 'latest']);
        Route::apiResource('sales-order-detail', SalesOrderDetailController::class);

        Route::apiResource('stock-in', StockInController::class);
        Route::apiResource('stock-out', StockOutController::class);
    });
});
