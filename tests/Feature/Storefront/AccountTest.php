<?php

use App\Domain\Cart\CurrentCart;
use App\Domain\Cart\SetCartQuantity;
use App\Domain\Catalog\Product;
use App\Livewire\Account\ForgotPassword;
use App\Livewire\Account\Login;
use App\Livewire\Account\Orders;
use App\Livewire\Account\Register;
use App\Livewire\Account\ResetPassword;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword as ResetLink;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;

beforeEach(fn () => $this->withoutVite());

it('creates a customer with no admin access and keeps their cart', function () {
    $variant = Product::factory()->priced(100)->create()->variants()->sole();
    app(SetCartQuantity::class)->handle(app(CurrentCart::class)->findOrCreate(), $variant->id, 2);

    Livewire::test(Register::class)
        ->set(['name' => 'Asha', 'email' => 'asha@example.com', 'phone' => '0712345678', 'password' => 'a-good-password'])
        ->call('register')
        ->assertRedirect(route('account'));

    $user = User::query()->sole();
    expect($user->phone)->toBe('254712345678')
        ->and(app(CurrentCart::class)->find()->items()->sole()->qty)->toBe(2);
    $this->get('/admin')->assertForbidden();
});

it('rejects a wrong password and locks after five tries', function () {
    $user = User::factory()->create();
    $login = Livewire::test(Login::class)->set('email', $user->email);

    foreach (range(1, 5) as $attempt) {
        $login->set('password', 'wrong')->call('login')->assertSee('do not match');
    }
    $login->set('password', 'password')->call('login')->assertSee('Too many attempts');

    $this->assertGuest();
});

it('shows customers only their own orders', function () {
    $user = User::factory()->create();
    $mine = pendingOrder();
    $mine->update(['user_id' => $user->id]);
    $theirs = pendingOrder();

    $this->actingAs($user);

    Livewire::test(Orders::class)->assertSee($mine->number)->assertDontSee($theirs->number);
});

it('sends guests from the account page to sign in', function () {
    $this->get('/account')->assertRedirect(route('login'));
});

it('answers the same whether or not the email has an account', function (bool $exists) {
    Notification::fake();
    $email = $exists ? User::factory()->create()->email : 'nobody@example.com';

    Livewire::test(ForgotPassword::class)->set('email', $email)->call('send')->assertSee('If that email has an account');

    Notification::assertSentTimes(ResetLink::class, $exists ? 1 : 0);
})->with([true, false]);

it('changes the password with a valid link only', function () {
    $user = User::factory()->create();
    $token = Password::createToken($user);

    Livewire::test(ResetPassword::class, ['token' => 'forged'])
        ->set(['email' => $user->email, 'password' => 'brand-new-password'])->call('save')->assertHasErrors('email');
    Livewire::test(ResetPassword::class, ['token' => $token])
        ->set(['email' => $user->email, 'password' => 'brand-new-password'])->call('save')->assertRedirect(route('login'));

    expect(Hash::check('brand-new-password', $user->refresh()->password))->toBeTrue();
});

it('signs out', function () {
    $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect(route('home'));

    $this->assertGuest();
});
