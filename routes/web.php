<?php

use App\Http\Controllers\SessionController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->file(resource_path('landing.html'), [
    'Content-Type' => 'text/html; charset=UTF-8',
    'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; img-src data:; frame-ancestors 'none'; base-uri 'none'; form-action 'none'",
]))->withoutMiddleware('web')->name('home');

Route::middleware('guest')->group(function (): void {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:admin-login');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');
    Route::get('/admin', fn () => Route::has('resume.dashboard')
        ? to_route('resume.dashboard')
        : redirect()->route('home'))->name('admin.home');
});
