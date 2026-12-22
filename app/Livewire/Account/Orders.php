<?php

namespace App\Livewire\Account;

use App\Domain\Orders\Order;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.storefront', ['noindex' => true])]
#[Title('Your orders')]
class Orders extends Component
{
    use WithPagination;

    public function render(): View
    {
        return view('livewire.account.orders', [
            'orders' => Order::query()->where('user_id', auth()->id())->latest('id')->paginate(10),
        ]);
    }
}
