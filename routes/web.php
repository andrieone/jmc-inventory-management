<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\IncomingGoodController;
use App\Http\Controllers\SubCategoryController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/incoming-goods')->name('home');

Route::middleware('auth')->group(function () {
    Route::get('incoming-goods/export', [IncomingGoodController::class, 'export'])->name('incoming-goods.export');
    Route::get('incoming-goods/{incomingGood}/print', [IncomingGoodController::class, 'print'])->name('incoming-goods.print');
    Route::patch('incoming-goods/{incomingGood}/verify', [IncomingGoodController::class, 'toggleVerification'])->name('incoming-goods.toggle-verification');
    Route::get('incoming-goods/{incomingGood}/attachment', [IncomingGoodController::class, 'attachment'])->name('incoming-goods.attachment');
    Route::resource('incoming-goods', IncomingGoodController::class)
        ->except(['show'])
        ->parameters(['incoming-goods' => 'incomingGood']);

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
