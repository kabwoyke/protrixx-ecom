<?php

namespace App\Domain\Cart;

use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\DB;

/** Moves what a guest picked into their account's cart when they sign in. */
class MergeGuestCart
{
    public function __construct(private SetCartQuantity $setQuantity) {}

    public function handle(Login $event): void
    {
        $token = session()->pull(CurrentCart::SESSION_KEY);

        if (! $token) {
            return;
        }

        DB::transaction(function () use ($token, $event): void {
            $guest = Cart::query()->whereNull('user_id')->where('session_id', $token)->lockForUpdate()->first();

            if (! $guest) {
                return;
            }

            $cart = Cart::query()->createOrFirst(['user_id' => $event->user->getAuthIdentifier()]);

            foreach ($guest->items()->get() as $item) {
                try {
                    $this->setQuantity->add($cart, $item->variant_id, $item->qty);
                } catch (CartException) {
                    // Sold out since it was added, so there is nothing to carry over.
                }
            }

            $guest->delete();
        });
    }
}
