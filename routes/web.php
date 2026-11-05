<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\SubCategoryController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/incoming-goods')->name('home');

Route::middleware('auth')->group(function () {
    Route::inertia('incoming-goods', 'incoming-goods/index')->name('incoming-goods.index');

    Route::middleware('can:admin')->group(function () {
        Route::prefix('master-data')->group(function () {
            Route::resource('categories', CategoryController::class)->except(['create', 'show', 'edit']);
            Route::resource('sub-categories', SubCategoryController::class)
                ->except(['create', 'show', 'edit'])
                ->parameters(['sub-categories' => 'subCategory']);
        });

        Route::patch('users/{user}/lock', [UserController::class, 'toggleLock'])->name('users.toggle-lock');
        Route::resource('users', UserController::class)->except(['create', 'show', 'edit']);
    });
});
