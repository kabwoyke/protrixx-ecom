<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'storefront.home')->name('home');

if (app()->environment('local', 'testing')) {
    Route::view('/styleguide', 'storefront.styleguide')->name('styleguide');
}
