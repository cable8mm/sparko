<?php

use Cable8mm\Sparko\Http\Middleware\EnsureActiveSubscription;
use Illuminate\Support\Facades\Route;
use Workbench\App\Http\Controllers\InertiaSampleController;
use Workbench\App\Http\Controllers\LoginController;
use Workbench\App\Http\Controllers\SampleController;

Route::get('/', [SampleController::class, 'index'])->name('sample.index');

Route::get('/plans', [SampleController::class, 'plans'])->name('sample.plans');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
    Route::get('/signup', [SampleController::class, 'signupForm'])->name('sample.signup');
    Route::post('/signup', [SampleController::class, 'signupStore'])->name('sample.signup.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function (): void {
    Route::get('/checkout/{plan}', [SampleController::class, 'checkout'])->name('sample.checkout');
    Route::post('/checkout', [SampleController::class, 'checkoutStore'])->name('sample.checkout.store');
    Route::get('/admin', [SampleController::class, 'admin'])->name('sample.admin');

    // The subscription access gate sample: active subscribers pass, others
    // are redirected to the portal (HTTP 402 for asynchronous requests).
    // Try it as demo@example.com (subscribed) and free@example.com (not).
    Route::middleware(EnsureActiveSubscription::class)
        ->get('/member', fn () => response('member'))
        ->name('member');
});

Route::get('/inertia/plans', [InertiaSampleController::class, 'plans'])->name('inertia.plans');

Route::middleware('guest')->group(function (): void {
    Route::get('/inertia/signup', [InertiaSampleController::class, 'signup'])->name('inertia.signup');
    Route::post('/inertia/signup', [InertiaSampleController::class, 'signupStore'])->name('inertia.signup.store');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/inertia/checkout/{plan}', [InertiaSampleController::class, 'checkout'])->name('inertia.checkout');
    Route::post('/inertia/checkout', [InertiaSampleController::class, 'checkoutStore'])->name('inertia.checkout.store');
    Route::get('/inertia/admin', [InertiaSampleController::class, 'admin'])->name('inertia.admin');
});
