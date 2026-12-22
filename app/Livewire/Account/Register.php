<?php

namespace App\Livewire\Account;

use App\Models\User;
use App\Support\PhoneNumber;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.storefront', ['noindex' => true])]
#[Title('Create an account')]
class Register extends Component
{
    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $password = '';

    public function register(): void
    {
        $key = 'register:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('email', 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.');

            return;
        }

        RateLimiter::hit($key);

        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20', function (string $attribute, mixed $value, Closure $fail): void {
                if (PhoneNumber::tryNormalise((string) $value) === null) {
                    $fail('Enter a valid phone number, for example 0712 345 678.');
                }
            }],
            'password' => ['required', 'string', Password::defaults()],
        ]);

        // No role is assigned, so a customer can never open the admin.
        $user = User::query()->create([...$data, 'phone' => $data['phone'] ? PhoneNumber::normalise($data['phone']) : null]);

        Auth::login($user);
        session()->regenerate();

        $this->redirectRoute('account');
    }

    public function render(): View
    {
        return view('livewire.account.register');
    }
}
