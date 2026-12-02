<?php

use App\Http\Controllers\Operations;
use App\Http\Controllers\Vehicles;
use Illuminate\Support\Facades\Route;

Route::post('/preview', [Operations::class, 'preview'])->middleware('throttle:20,1');
Route::get('/workspace', [Operations::class, 'workspace']);
Route::post('/quote', [Operations::class, 'quote']);
Route::post('/jobs/{id}', [Operations::class, 'transition']);

Route::get('/me', [Operations::class, 'identity']);

Route::post('/vehicles', [Vehicles::class, 'submit']);

Route::post('/jobs/{id}/support', [Operations::class, 'report']);

require __DIR__.'/api_v1.php';
