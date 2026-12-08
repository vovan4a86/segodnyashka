<?php

use App\Http\Controllers\ProfileController;
use App\Http\Middleware\EnsureOnboarded;
use App\Livewire\Dashboard;
use App\Livewire\Onboarding;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : view('welcome');
})->name('home');

Route::middleware('auth')->group(function () {
    // Онбординг доступен сразу после регистрации.
    Route::livewire('/onboarding', Onboarding::class)->name('onboarding');

    // Кабинет — только после заполнения профиля.
    Route::middleware(EnsureOnboarded::class)->group(function () {
        Route::livewire('/dashboard', Dashboard::class)->name('dashboard');
    });
});

// Настройки аккаунта (стандартные маршруты Breeze: имя, email, пароль, удаление).
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
