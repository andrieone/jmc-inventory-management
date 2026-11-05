<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/incoming-goods')->name('home');

Route::middleware('auth')->group(function () {
    Route::inertia('incoming-goods', 'incoming-goods/index')->name('incoming-goods.index');
});
