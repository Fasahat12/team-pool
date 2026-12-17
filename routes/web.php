<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AllocationRunController;
use App\Http\Controllers\ContributorController;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/contributions', [ContributorController::class, 'index'])
    ->name('contributions.index');
});

Route::middleware(['auth', 'admin'])
    ->prefix('pools/{pool}/allocations')
    ->group(function () {
        Route::get('/current', [AllocationRunController::class, 'current']);
        Route::get('/history', [AllocationRunController::class, 'history']);
        Route::post('/', [AllocationRunController::class, 'store']);
    });

require __DIR__ . '/auth.php';
