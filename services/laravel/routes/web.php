<?php

use App\Http\Controllers\Admin;
use Illuminate\Support\Facades\Route;

Route::get('/admin/login', [Admin::class, 'loginForm'])->middleware('guest.admin')->name('admin.login');
Route::post('/admin/login', [Admin::class, 'login'])->middleware(['guest.admin', 'throttle:5,1'])->name('admin.login.submit');
Route::post('/admin/logout', [Admin::class, 'logout'])->middleware('auth.admin')->name('admin.logout');

Route::get('/', [Admin::class, 'index'])->middleware(['auth.admin', 'throttle:60,1'])->name('admin.dashboard');
Route::get('/admin/users', [Admin::class, 'users'])->middleware(['auth.admin', 'throttle:60,1']);
Route::get('/admin/finance', [Admin::class, 'finance'])->middleware(['auth.admin', 'throttle:60,1']);
Route::post('/admin/payouts/{id}', [Admin::class, 'reviewPayout'])->middleware(['auth.admin', 'throttle:20,1']);
Route::get('/admin/orders', [Admin::class, 'orders'])->middleware(['auth.admin', 'throttle:60,1']);
Route::get('/admin/deliveries', [Admin::class, 'deliveries'])->middleware(['auth.admin', 'throttle:60,1']);
Route::get('/admin/fleet', [Admin::class, 'fleet'])->middleware(['auth.admin', 'throttle:60,1']);
Route::get('/admin/support', [Admin::class, 'support'])->middleware(['auth.admin', 'throttle:60,1']);
Route::get('/admin/pricing', [Admin::class, 'pricing'])->middleware(['auth.admin', 'throttle:60,1']);
Route::get('/admin/audit', [Admin::class, 'auditTrail'])->middleware(['auth.admin', 'throttle:60,1']);
Route::post('/tariffs', [Admin::class, 'save'])->middleware(['auth.admin', 'throttle:20,1']);

Route::post('/campaigns', [Admin::class, 'campaign'])->middleware(['auth.admin', 'throttle:20,1']);

Route::post('/models', [Admin::class, 'model'])->middleware('auth.admin');
Route::post('/vehicles/{id}', [Admin::class, 'review'])->middleware('auth.admin');
Route::get('/vehicles/{id}/{type}', [Admin::class, 'document'])->middleware('auth.admin');
Route::get('/vehicles/{id}/{type}/signed', [Admin::class, 'signedDocument'])->name('vehicles.signed')->middleware(['auth.admin', 'signed']);

Route::post('/dispatch', [Admin::class, 'dispatch'])->middleware('auth.admin');

Route::post('/support/{id}', [Admin::class, 'resolve'])->middleware('auth.admin');
Route::post('/sos/{id}', [Admin::class, 'resolveSos'])->middleware('auth.admin');
Route::post('/dispatch/assign', [Admin::class, 'manualAssign'])->middleware('auth.admin');
