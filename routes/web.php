<?php

use App\Http\Controllers\Admin\RoleChangeController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

Route::middleware(['auth', 'verified', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::patch('users/{user}/role', [UserController::class, 'updateRole'])
            ->middleware('throttle:6,1,role-change:')
            ->name('users.role.update');
        Route::get('role-changes', [RoleChangeController::class, 'index'])->name('role-changes.index');
    });

// My First Laravel Route
Route::get('/hello', function () {
    return 'Hello! Welcome to my first Laravel project!';
})->middleware('throttle:30,1,hello:');

require __DIR__.'/settings.php';
