<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login')->name('home');

Route::middleware('auth')->group(function () {
    Route::get('dashboard', fn () => auth()->user()->isAdmin()
        ? redirect()->route('admin.bookings')
        : redirect()->route('bookings.index')
    )->name('dashboard');

    Route::middleware('user')->group(function () {
        Route::livewire('bookings', 'pages::bookings.index')->name('bookings.index');
        Route::livewire('bookings/create', 'pages::bookings.create')->name('bookings.create');
    });

    Route::middleware('admin')->group(function () {
        Route::livewire('admin/bookings', 'pages::admin.bookings')->name('admin.bookings');
    });
});

require __DIR__.'/settings.php';
