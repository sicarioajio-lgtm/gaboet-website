<?php

use App\Http\Controllers\DemoPayController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\XenditWebhookController;
use Illuminate\Support\Facades\Route;

// Beranda = website statis di public/index.html
Route::get('/', fn () => response()->file(public_path('index.html')));

Route::get('/order', [OrderController::class, 'create'])->name('order.create');
Route::post('/order', [OrderController::class, 'store'])->middleware('throttle:orders')->name('order.store');
Route::get('/order/{code}', [OrderController::class, 'status'])->name('order.status');
Route::get('/order/{code}/status.json', [OrderController::class, 'statusJson'])->middleware('throttle:60,1')->name('order.status.json');

Route::get('/demo-pay/{invoice}', [DemoPayController::class, 'show'])->name('demo-pay.show');
Route::post('/demo-pay/{invoice}', [DemoPayController::class, 'pay'])->name('demo-pay.pay');

Route::post('/webhooks/xendit', XenditWebhookController::class)->middleware('throttle:120,1')->name('webhooks.xendit');
