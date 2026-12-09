<?php

declare(strict_types=1);

use Cable8mm\Sparko\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

Route::get('/{billable}', [PortalController::class, 'show'])->name('portal');
Route::get('/{billable}/entitlements', [PortalController::class, 'entitlements'])->name('entitlements');
Route::post('/{billable}/discount', [PortalController::class, 'applyDiscount'])->name('discount.store');
Route::get('/{billable}/payment-method', [PortalController::class, 'paymentMethod'])->name('payment-method.show');
Route::post('/{billable}/payment-method/prepare', [PortalController::class, 'preparePaymentMethod'])->name('payment-method.prepare');
Route::get('/{billable}/payment-method/completed/{issueId}', [PortalController::class, 'completePaymentMethod'])->name('payment-method.completed');
Route::post('/{billable}/billing-details', [PortalController::class, 'saveBillingDetails'])->name('billing-details.store');
Route::post('/{billable}/payment-method', [PortalController::class, 'enrollPaymentMethod'])->name('payment-method.store');
Route::post('/{billable}/payment-method/replace', [PortalController::class, 'replacePaymentMethod'])->name('payment-method.replace');
Route::delete('/{billable}/payment-method', [PortalController::class, 'removePaymentMethod'])->name('payment-method.destroy');
Route::post('/{billable}/subscription', [PortalController::class, 'startSubscription'])->name('subscription.store');
Route::post('/{billable}/subscription/plan', [PortalController::class, 'switchPlan'])->name('subscription.plan');
Route::post('/{billable}/subscription/cancel', [PortalController::class, 'cancelSubscription'])->name('subscription.cancel');
Route::post('/{billable}/subscription/resume', [PortalController::class, 'resumeSubscription'])->name('subscription.resume');
Route::get('/{billable}/payments/{payment}/invoice', [PortalController::class, 'downloadInvoice'])->name('invoice.download');
