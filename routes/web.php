<?php

use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\ReceiptController;
use App\Livewire\Account\ForgotPassword;
use App\Livewire\Account\Login;
use App\Livewire\Account\Orders;
use App\Livewire\Account\Register;
use App\Livewire\Account\ResetPassword;
use App\Livewire\Checkout;
use App\Livewire\OrderPage;
use App\Livewire\ProductListing;
use App\Livewire\ProductPage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::livewire('/shop', ProductListing::class)->name('shop');
Route::livewire('/category/{category:slug}', ProductListing::class)->name('category');
Route::livewire('/products/{product:slug}', ProductPage::class)->name('product');
Route::livewire('/checkout', Checkout::class)->name('checkout');
Route::livewire('/orders/{order:access_token}', OrderPage::class)->name('order');
Route::get('/orders/{order:access_token}/receipt', ReceiptController::class)->name('receipt');

Route::middleware('guest')->group(function () {
    Route::livewire('/login', Login::class)->name('login');
    Route::livewire('/register', Register::class)->name('register');
    Route::livewire('/forgot-password', ForgotPassword::class)->name('password.request');
    Route::livewire('/reset-password/{token}', ResetPassword::class)->name('password.reset');
});

Route::middleware('auth')->group(function () {
    Route::livewire('/account', Orders::class)->name('account');
    Route::post('/logout', function () {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();

        return redirect()->route('home');
    })->name('logout');
});

if (app()->environment('local', 'testing')) {
    Route::view('/styleguide', 'storefront.styleguide')->name('styleguide');
}
