<?php

namespace App\Livewire;

use App\Domain\Cart\CartException;
use App\Domain\Cart\CartItem;
use App\Domain\Cart\CurrentCart;
use App\Domain\Orders\CheckoutDetails;
use App\Domain\Orders\PlaceOrder;
use App\Domain\Orders\Totals;
use App\Domain\Payments\PaymentException;
use App\Domain\Payments\StartPayment;
use App\Domain\Shipping\DeliveryZone;
use App\Support\Money;
use App\Support\PhoneNumber;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.storefront', ['noindex' => true])]
#[Title('Checkout')]
class Checkout extends Component
{
    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $zoneId = '';

    public string $address = '';

    public string $note = '';

    /** The total last shown, in cents. Locked, and only ever used to reject a stale order. */
    #[Locked]
    public ?int $quotedTotal = null;

    public function mount(): void
    {
        if ($user = auth()->user()) {
            $this->name = $user->name;
            $this->email = $user->email;
            $this->phone = (string) $user->phone;
        }
    }

    #[On('cart-changed')]
    public function refreshSummary(): void {}

    /** A field's old error goes as soon as its value changes. */
    public function updated(string $property): void
    {
        $this->resetErrorBag($property);
    }

    public function placeOrder(PlaceOrder $placeOrder, CurrentCart $currentCart, StartPayment $startPayment): void
    {
        $data = $this->validate();
        $this->resetErrorBag('order');

        $keys = ['checkout:ip:'.request()->ip(), 'checkout:phone:'.PhoneNumber::normalise($data['phone'])];
        $limit = (int) config('shop.checkout_attempts_per_minute');

        foreach ($keys as $key) {
            // Every order holds stock, so this also stops someone reserving the whole shop.
            if (RateLimiter::tooManyAttempts($key, $limit)) {
                $this->addError('order', 'Too many attempts. Wait '.RateLimiter::availableIn($key).' seconds and try again.');

                return;
            }
        }

        array_map(fn (string $key) => RateLimiter::hit($key), $keys);

        $cart = $currentCart->find();

        try {
            if (! $cart) {
                throw new CartException('Your cart is empty.');
            }

            $order = $placeOrder->handle($cart, new CheckoutDetails(
                name: $data['name'],
                phone: $data['phone'],
                email: $data['email'] ?: null,
                deliveryZoneId: (int) $data['zoneId'],
                address: $data['address'],
                note: $data['note'] ?: null,
            ), auth()->id(), $this->quotedTotal);
        } catch (CartException $e) {
            $this->addError('order', $e->getMessage());
            $this->dispatch('cart-updated');

            return;
        }

        try {
            $startPayment->handle($order, $data['phone'], request()->ip());
        } catch (PaymentException $e) {
            // The order stands. Its page shows the pay button again.
            session()->flash('payment_error', $e->getMessage());
        }

        $this->redirectRoute('order', ['order' => $order->access_token]);
    }

    public function render(CurrentCart $currentCart): View
    {
        /** @var Collection<int, CartItem> $items */
        $items = $currentCart->find()?->items()->with(['variant.product'])->get() ?? new Collection;
        $zones = DeliveryZone::query()->active()->orderBy('fee')->orderBy('name')->get();
        $zone = $zones->firstWhere('id', (int) $this->zoneId);

        $subtotal = $items->reduce(fn (Money $sum, CartItem $item) => $sum->add($item->variant->price->multiply($item->qty)), Money::zero());
        $totals = Totals::calculate($subtotal, $zone->fee ?? Money::zero());
        $this->quotedTotal = $zone ? $totals->total->cents : null;

        return view('livewire.checkout', [
            'items' => $items,
            'zones' => $zones,
            'zone' => $zone,
            'totals' => $totals,
        ]);
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20', function (string $attribute, mixed $value, Closure $fail): void {
                if (PhoneNumber::tryNormalise((string) $value) === null) {
                    $fail('Enter a Safaricom or Airtel number, for example 0712 345 678.');
                }
            }],
            'email' => ['nullable', 'email', 'max:255'],
            'zoneId' => ['required', 'integer'],
            'address' => ['required', 'string', 'max:500'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return ['zoneId' => 'delivery zone', 'address' => 'delivery address'];
    }
}
