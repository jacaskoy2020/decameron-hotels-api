<?php

use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\HotelController;
use App\Http\Controllers\Api\V1\HotelRoomController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/health', HealthController::class)->name('api.v1.health');
    Route::get('/catalogs', [CatalogController::class, 'index'])->name('api.v1.catalogs.index');

    Route::apiResource('hotels', HotelController::class)
        ->whereNumber('hotel')
        ->names('api.v1.hotels');

    Route::prefix('hotels/{hotel}')->whereNumber('hotel')->group(function (): void {
        Route::get('/rooms', [HotelRoomController::class, 'index'])->name('api.v1.hotels.rooms.index');
        Route::post('/rooms', [HotelRoomController::class, 'store'])->name('api.v1.hotels.rooms.store');
        Route::put('/rooms/{room}', [HotelRoomController::class, 'update'])
            ->whereNumber('room')
            ->name('api.v1.hotels.rooms.update');
        Route::delete('/rooms/{room}', [HotelRoomController::class, 'destroy'])
            ->whereNumber('room')
            ->name('api.v1.hotels.rooms.destroy');
    });
});
