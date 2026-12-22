<?php

namespace App\Http\Controllers\Storefront;

use App\Domain\Orders\Order;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class OrderController extends Controller
{
    /** The unguessable token in the URL is what grants access, so guests can see their order. */
    public function __invoke(Order $order): View
    {
        return view('storefront.order', ['order' => $order->load('items')]);
    }
}
