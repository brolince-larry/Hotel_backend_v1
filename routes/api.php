<?php

use App\Http\Controllers\Api\DeliveryController;
use App\Http\Controllers\Api\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CashierController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\AdminDashboardController;
use App\Http\Controllers\Api\SuperAdminController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\FoodController;

/*
|--------------------------------------------------------------------------
| PUBLIC ROUTES
|--------------------------------------------------------------------------
*/

// Authentication
Route::post('/login', [AuthController::class, 'login']);

/*
|--------------------------------------------------------------------------
| PUBLIC CUSTOMER ROUTES (Tracking & Ordering)
|--------------------------------------------------------------------------
*/

// Orders
Route::post('/orders', [OrderController::class, 'store']);
Route::get('/orders/{orderNumber}/status', [OrderController::class, 'checkStatus']);
Route::patch('/orders/{orderNumber}/cancel', [OrderController::class, 'cancel']); // Using orderNumber for public cancel
Route::get('/orders/track/{orderNumber}', [OrderController::class, 'track']);

// Receipt Verification (Scanner endpoint)
Route::get('/orders/verify/{orderNumber}', [OrderController::class, 'verifyReceipt'])
    ->name('api.orders.verify')
    ->middleware(['signed']);

// Food Menu
Route::prefix('foods')->group(function () {
    Route::get('/', [FoodController::class, 'index']);
    Route::get('/categories', [FoodController::class, 'categories']);
    Route::get('/trending', [FoodController::class, 'trending']);
    Route::get('/search', [FoodController::class, 'searchFoods']);
    Route::get('/category/{id}', [FoodController::class, 'byCategory']);
    Route::get('/similar/{id}', [FoodController::class, 'similar']);
    Route::get('/{id}', [FoodController::class, 'show']);
});

/*
|--------------------------------------------------------------------------
| PAYMENT ROUTES
|--------------------------------------------------------------------------
*/

Route::prefix('payments')->group(function () {
    Route::post('/{order:order_number}/pay', [PaymentController::class, 'pay']);
    Route::post('cash/confirm/{order}', [PaymentController::class, 'confirmCash']);
    Route::post('mpesa/callback', [PaymentController::class, 'mpesaCallback']);
    Route::post('paypal/webhook', [PaymentController::class, 'paypalWebhook']);
    Route::get('paypal/success', [PaymentController::class, 'paypalSuccess'])->name('paypal.success');
    Route::get('paypal/cancel', [PaymentController::class, 'paypalCancel'])->name('paypal.cancel');
});

/*
|--------------------------------------------------------------------------
| AUTHENTICATED ROUTES (Sanctum)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum', 'idle.logout'])->group(function () {

    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('/profile', [ProfileController::class, 'profile']);
    Route::post('/profile/update', [ProfileController::class, 'update']);
    Route::post('/profile/change-password', [ProfileController::class, 'changePassword']);

    /*
    |--------------------------------------------------------------------------
    | KITCHEN & RIDER (Delivery) ROUTES
    |--------------------------------------------------------------------------
    */
    Route::get('kitchen/orders', [OrderController::class, 'kitchen']);

    // Delivery / Mapbox Map endpoint for Riders
    Route::get('rider/delivery-queue', [OrderController::class, 'deliveryQueue']);
    Route::get('rider/order-location/{orderNumber}', [OrderController::class, 'getOrderLocation']);

    Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus']);
    Route::patch('orders/{order}/paid', [OrderController::class, 'markPaid']);

    /*
    |--------------------------------------------------------------------------
    | CASHIER
    |--------------------------------------------------------------------------
    */
    Route::prefix('cashier')->group(function () {
        // Receipt generation
        Route::get('/orders/{orderNumber}/receipt', [OrderController::class, 'downloadReceipt'])
            ->name('api.orders.receipt');

        Route::get('/dashboard', [CashierController::class, 'dashboard']);
        Route::get('/orders', [CashierController::class, 'myOrders']);
        Route::get('/orders/pending', [CashierController::class, 'pendingOrders']);
        Route::put('/orders/{order}/status', [CashierController::class, 'updateOrderStatus']);
        Route::put('/orders/{order}/undo', [CashierController::class, 'undoOrderStatus']);
        Route::put('/orders/{order}/cash-payment', [CashierController::class, 'confirmCashPayment']);
        Route::get('/orders/search', [CashierController::class, 'searchCustomer']);
        Route::get('/revenue-trend', [CashierController::class, 'revenueTrend']);
        Route::get('/orders/{order}/receipt', [CashierController::class, 'printReceipt']);
        Route::get('cashier/delivered', [DeliveryController::class, 'delivered']);

    });


    Route::prefix('superadmin')
        ->middleware('role:superadmin')
        ->group(function () {

            // Admin Management
            Route::get('admins', [SuperAdminController::class, 'admins']);
            Route::get('admins/search', [SuperAdminController::class, 'searchAdmin']);
            Route::post('admins', [SuperAdminController::class, 'storeAdmin']);
            Route::put('admins/{user}', [SuperAdminController::class, 'updateAdmin']);
            Route::delete('admins/{user}', [SuperAdminController::class, 'destroyAdmin']);

            // Worker Management
            Route::get('workers', [SuperAdminController::class, 'workers']);
            Route::get('workers/search', [SuperAdminController::class, 'searchWorker']);
            Route::put('workers/{user}', [SuperAdminController::class, 'updateWorker']);

            // Cashier Performance
            Route::get('cashierPerformance', [SuperAdminController::class, 'cashierPerformance']);
            Route::get('cashier/today', [SuperAdminController::class, 'cashierToday']);

            // Analytics
            Route::get('analytics/sectors', [SuperAdminController::class, 'sectorDistribution']);
            Route::get('analytics/workforce-growth', [SuperAdminController::class, 'workforceGrowth']);
            Route::get('analytics/active-workers', [SuperAdminController::class, 'mostActiveWorkers']);
            Route::get('analytics/revenue-trend', [SuperAdminController::class, 'yearlyRevenueTrend']);
            Route::get('analytics/payment-methods', [SuperAdminController::class, 'paymentMethodAnalytics']);
        });


    /*
    |--------------------------------------------------------------------------
    | ADMIN
    |--------------------------------------------------------------------------
    */

    Route::prefix('admin')
        ->middleware('role:admin')
        ->group(function () {

            Route::get('statistics', [OrderController::class, 'statistics']);
            Route::get('workforce', [AdminDashboardController::class, 'workforceDistribution']);
            Route::get('workers', [AdminDashboardController::class, 'workers']);

            Route::post('workers', [AdminDashboardController::class, 'createWorker']);
            Route::put('workers/{user}', [AdminDashboardController::class, 'updateWorker']);
            Route::delete('workers/{user}', [AdminDashboardController::class, 'deleteWorker']);

            Route::post('foods', [FoodController::class, 'store']);
            Route::get('foods', [FoodController::class, 'foods']);
            Route::put('foods/{food}', [FoodController::class, 'update']);
            Route::delete('foods/{food}', [FoodController::class, 'destroy']);
        });
    Route::middleware(['auth:sanctum', 'role:worker'])
        ->prefix('rider')
        ->group(function () {
            Route::get('stats',                   [DeliveryController::class, 'stats']); // Add this
            Route::get('queue',                   [DeliveryController::class, 'queue']);
            Route::get('active',                  [DeliveryController::class, 'active']);
            Route::get('search',                  [DeliveryController::class, 'search']);
            Route::patch('pick/{orderNumber}',    [DeliveryController::class, 'pick']);
            Route::post('pick-multiple',         [DeliveryController::class, 'pick']);
            Route::patch('arrived/{orderNumber}', [DeliveryController::class, 'arrived']);
            Route::patch('complete/{orderNumber}',[DeliveryController::class, 'complete']);
        });

});
