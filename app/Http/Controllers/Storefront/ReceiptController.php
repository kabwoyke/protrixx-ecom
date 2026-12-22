<?php

namespace App\Http\Controllers\Storefront;

use App\Domain\Orders\Order;
use App\Domain\Orders\OrderStatus;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class ReceiptController extends Controller
{
    public function __invoke(Order $order): View
    {
        if (! in_array($order->status, [...OrderStatus::standingSales(), OrderStatus::Refunded], true)) {
            abort(404);
        }

        return view('storefront.receipt', ['order' => $order->load(['items', 'payments'])]);
    }
}
