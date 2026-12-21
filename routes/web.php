<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('home', ['locale' => config('app.locale', 'id')]);
});

Route::prefix('{locale}')
    ->whereIn('locale', ['id', 'en', 'ar'])
    ->middleware('set-locale')
    ->group(function () {
        Route::livewire('/', 'pages::home')->name('home');
    });