<?php

use Cable8mm\Sparko\Http\Middleware\EnsureActiveSubscription;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['auth', EnsureActiveSubscription::class])
    ->get('/member', fn () => response('member'))
    ->name('member');
