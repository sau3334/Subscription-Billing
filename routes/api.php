<?php

use App\Http\Controllers\MeterController;
use App\Http\MerchantKey;
use Illuminate\Support\Facades\Route;

Route::middleware(MerchantKey::class)->group(function () {
    Route::post('usage', [MeterController::class,'usage'])->middleware('throttle:meter');
    Route::get('merchants/{merchant}/dashboard', [MeterController::class,'dashboard']);
    Route::get('merchants/{merchant}/invoices', [MeterController::class,'invoices']);
    Route::post('customers/{customer}/plan', [MeterController::class,'change']);
});
