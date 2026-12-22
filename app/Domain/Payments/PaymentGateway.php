<?php

namespace App\Domain\Payments;

use App\Domain\Orders\Order;

interface PaymentGateway
{
    public function initiate(Order $order, string $phone): Payment;

    public function query(Payment $payment): PaymentResult;
}
