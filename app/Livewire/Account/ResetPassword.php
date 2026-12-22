<?php

namespace App\Livewire\Account;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.storefront', ['noindex' => true])]
#[Title('Choose a new password')]
class ResetPassword extends Component
{
    #[Locked]
    public string $token = '';

    public string $email = '';

    public string $password = '';

    public function mount(string $token): void
    {
        $this->token = $token;
        $this->email = (string) request()->query('email', '');
    }

    public function save(): void
    {
        $data = $this->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string', PasswordRule::defaults()],
        ]);

        $status = Password::reset(
            [...$data, 'password_confirmation' => $data['password'], 'token' => $this->token],
            function (User $user, string $password): void {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            $this->addError('email', 'This link is no longer valid. Ask for a new one.');

            return;
        }

        session()->flash('status', 'Your password has been changed. Sign in with it.');
        $this->redirectRoute('login');
    }

    public function render(): View
    {
        return view('livewire.account.reset-password');
    }
}
