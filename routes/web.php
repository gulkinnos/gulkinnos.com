<?php

use App\Http\Controllers\AdministrationController;
use App\Http\Controllers\SessionController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->file(resource_path('landing.html'), [
    'Content-Type' => 'text/html; charset=UTF-8',
    'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; img-src 'self' data:; manifest-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'",
]))->withoutMiddleware('web')->name('home');

Route::middleware('guest')->group(function (): void {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:admin-login');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');
});

Route::middleware(['auth', 'can:manage-site'])->group(function (): void {
    Route::get('/admin', [AdministrationController::class, 'index'])->name('admin.home');
    Route::post('/admin/deploy', [AdministrationController::class, 'deploy'])
        ->middleware('throttle:5,1')->name('admin.deploy');
});

// Nginx uses this endpoint for every phpMyAdmin request, including its assets.
Route::get('/admin/phpmyadmin/authorize', [AdministrationController::class, 'authorizePhpMyAdmin']);
