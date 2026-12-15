<?php

use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\HotelController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', HealthController::class)->name('api.v1.health');
    Route::get('/catalogs', [CatalogController::class, 'index'])->name('api.v1.catalogs.index');

    Route::apiResource('hotels', HotelController::class)
        ->whereNumber('hotel')
        ->names('api.v1.hotels');
});
