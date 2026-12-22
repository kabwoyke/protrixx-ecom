<?php

use App\Http\Controllers\Storefront\HomeController;
use App\Livewire\Checkout;
use App\Livewire\OrderPage;
use App\Livewire\ProductListing;
use App\Livewire\ProductPage;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::livewire('/shop', ProductListing::class)->name('shop');
Route::livewire('/category/{category:slug}', ProductListing::class)->name('category');
Route::livewire('/products/{product:slug}', ProductPage::class)->name('product');
Route::livewire('/checkout', Checkout::class)->name('checkout');
Route::livewire('/orders/{order:access_token}', OrderPage::class)->name('order');

if (app()->environment('local', 'testing')) {
    Route::view('/styleguide', 'storefront.styleguide')->name('styleguide');
}
