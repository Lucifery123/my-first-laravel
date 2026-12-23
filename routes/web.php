<?php

use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

// My First Laravel Route
Route::get('/hello', function () {
    return 'Hello! Welcome to my first Laravel project!';
})->middleware('throttle:30,1,hello:');

require __DIR__.'/settings.php';
