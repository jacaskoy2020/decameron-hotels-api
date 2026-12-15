<?php

use Illuminate\Support\Facades\Route;

/*
| La aplicación es 100% RESTful y desacoplada: la raíz solo informa dónde está la API.
*/
Route::get('/', fn () => response()->json([
    'name' => config('app.name'),
    'api' => url('/api/v1'),
    'health' => url('/api/v1/health'),
]));
