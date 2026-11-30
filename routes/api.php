<?php

use App\Http\Controllers\Admin\AdminDataController;
use App\Http\Controllers\Admin\RoadClosureDraftController;
use App\Http\Controllers\PublicMapDataController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\SafetyAssistantController;
use Illuminate\Support\Facades\Route;

Route::get('weather', [PublicMapDataController::class, 'weather'])->middleware('throttle:30,1');
Route::get('rainfall', [PublicMapDataController::class, 'rainfall'])
    ->middleware(['web', 'auth', 'role:admin,company', 'throttle:30,1'])->name('rainfall');
Route::get('hospitals', [PublicMapDataController::class, 'hospitals'])->middleware('throttle:10,1');
Route::post('stripe/webhook', StripeWebhookController::class)->name('stripe.webhook');
Route::post('safety-assistant', SafetyAssistantController::class)->middleware(['web', 'throttle:20,1'])->name('safety-assistant');

Route::middleware(['web', 'auth', 'role:admin'])->prefix('admin')->group(function () {
    Route::post('road-closure-drafts', RoadClosureDraftController::class)->middleware('throttle:8,1')->name('admin.road-closure-drafts');
    Route::get('{resource}', [AdminDataController::class, 'index'])->whereIn('resource', AdminDataController::RESOURCES);
    Route::post('{resource}', [AdminDataController::class, 'store'])->whereIn('resource', AdminDataController::RESOURCES);
    Route::get('{resource}/{record}', [AdminDataController::class, 'show'])->whereIn('resource', AdminDataController::RESOURCES);
    Route::match(['put', 'patch'], '{resource}/{record}', [AdminDataController::class, 'update'])->whereIn('resource', AdminDataController::RESOURCES);
    Route::delete('{resource}/{record}', [AdminDataController::class, 'destroy'])->whereIn('resource', AdminDataController::RESOURCES);
});
