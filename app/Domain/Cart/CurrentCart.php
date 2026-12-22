<?php

namespace App\Domain\Cart;

use Illuminate\Support\Str;

/** The cart of whoever is making this request. */
class CurrentCart
{
    public const SESSION_KEY = 'cart_token';

    public function find(): ?Cart
    {
        if ($userId = auth()->id()) {
            return Cart::query()->where('user_id', $userId)->first();
        }

        $token = session(self::SESSION_KEY);

        return $token ? Cart::query()->whereNull('user_id')->where('session_id', $token)->first() : null;
    }

    public function findOrCreate(): Cart
    {
        if ($cart = $this->find()) {
            return $cart;
        }

        if ($userId = auth()->id()) {
            return Cart::query()->createOrFirst(['user_id' => $userId]);
        }

        $token = Str::random(40);
        session()->put(self::SESSION_KEY, $token);

        return Cart::query()->create(['session_id' => $token]);
    }
}
