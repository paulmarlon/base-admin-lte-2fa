<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\InstitutionSettingController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware(['guest', 'prevent.back'])->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware(['auth', 'prevent.back'])->group(function () {
    Route::get('/dashboard', fn () => view('dashboard'))->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/institution/settings', [InstitutionSettingController::class, 'edit'])
        ->name('institution.edit');
    Route::put('/institution/settings', [InstitutionSettingController::class, 'update'])
        ->name('institution.update');
});
