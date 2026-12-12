<?php

use App\Http\Controllers\Admin\AdminAlertController;
use App\Http\Controllers\Admin\AdminCompanyController;
use App\Http\Controllers\Admin\AdminContactController;
use App\Http\Controllers\Admin\AdminPaymentController;
use App\Http\Controllers\Admin\AdminReportController;
use App\Http\Controllers\Admin\AdminRoadClosureController;
use App\Http\Controllers\Admin\AdminSubscriptionController;
use App\Http\Controllers\Admin\AdminSubscriptionPlanController;
use App\Http\Controllers\Admin\AdminUserController;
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
    $resources = [
        'reports' => AdminReportController::class,
        'road-closures' => AdminRoadClosureController::class,
        'alerts' => AdminAlertController::class,
        'users' => AdminUserController::class,
        'companies' => AdminCompanyController::class,
        'subscriptions' => AdminSubscriptionController::class,
        'payments' => AdminPaymentController::class,
        'contacts' => AdminContactController::class,
        'subscription-plans' => AdminSubscriptionPlanController::class,
    ];

    foreach ($resources as $resource => $controller) {
        Route::get($resource, [$controller, 'index']);
        Route::post($resource, [$controller, 'store']);
        Route::get($resource.'/{record}', [$controller, 'show']);
        Route::match(['put', 'patch'], $resource.'/{record}', [$controller, 'update']);
        Route::delete($resource.'/{record}', [$controller, 'destroy']);
    }
});
