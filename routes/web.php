<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ApiController;

Route::middleware(['verify.shopify'])->prefix('api')->group(function () {
    Route::post('/sync-products', [ApiController::class, 'syncProducts']);
    Route::post('/sync-customers', [ApiController::class, 'syncCustomers']);
    Route::get('/sync-status', [ApiController::class, 'getSyncStatus']);
});
