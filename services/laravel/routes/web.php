<?php

use App\Http\Controllers\Admin;
use Illuminate\Support\Facades\Route;

Route::get('/', [Admin::class, 'index'])->middleware('throttle:60,1');
Route::get('/admin/users', [Admin::class, 'users'])->middleware('throttle:60,1');
Route::get('/admin/finance', [Admin::class, 'finance'])->middleware('throttle:60,1');
Route::get('/admin/orders', [Admin::class, 'orders'])->middleware('throttle:60,1');
Route::get('/admin/deliveries', [Admin::class, 'deliveries'])->middleware('throttle:60,1');
Route::get('/admin/fleet', [Admin::class, 'fleet'])->middleware('throttle:60,1');
Route::get('/admin/support', [Admin::class, 'support'])->middleware('throttle:60,1');
Route::get('/admin/pricing', [Admin::class, 'pricing'])->middleware('throttle:60,1');
Route::get('/admin/audit', [Admin::class, 'auditTrail'])->middleware('throttle:60,1');
Route::post('/tariffs', [Admin::class, 'save'])->middleware('throttle:20,1');

Route::post('/campaigns', [Admin::class, 'campaign'])->middleware('throttle:20,1');

Route::post('/models', [Admin::class, 'model']);
Route::post('/vehicles/{id}', [Admin::class, 'review']);
Route::get('/vehicles/{id}/{type}', [Admin::class, 'document']);
Route::get('/vehicles/{id}/{type}/signed', [Admin::class, 'signedDocument'])->name('vehicles.signed')->middleware('signed');

Route::post('/dispatch', [Admin::class, 'dispatch']);

Route::post('/support/{id}', [Admin::class, 'resolve']);
Route::post('/sos/{id}', [Admin::class, 'resolveSos']);
Route::post('/dispatch/assign', [Admin::class, 'manualAssign']);
