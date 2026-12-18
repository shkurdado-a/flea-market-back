<?php

use App\Http\Controllers\Auth\AuthMeController;
use App\Http\Controllers\Profile\UpdatePasswordController;
use App\Http\Controllers\Profile\UpdateProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', AuthMeController::class)->name('auth.me');
    Route::put('/profile', UpdateProfileController::class)->name('profile.update');
    Route::put('/profile/password', UpdatePasswordController::class)->name('profile.password.update');
});
