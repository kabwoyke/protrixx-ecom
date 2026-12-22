<?php

use App\Domain\Orders\Order;
use App\Domain\Orders\OrderStatus;
use App\Domain\Orders\SalesReport;
use App\Domain\Orders\TransitionOrder;
use App\Domain\Payments\Payment;
use App\Domain\Payments\PaymentStatus;
use App\Notifications\OrderStatusUpdated;
use App\Support\Sms\SmsSender;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

beforeEach(fn () => $this->withoutVite());

/** A paid order for two units at KES 500, with its successful payment. */
function paidOrder(string $paidAt = 'now'): Order
{
    $order = pendingOrder();
    $payment = Payment::query()->create([
        'order_id' => $order->id, 'gateway' => 'mpesa', 'amount' => $order->total, 'phone' => $order->phone,
        'status' => PaymentStatus::Success, 'mpesa_receipt' => 'R'.$order->id,
    ]);
    $payment->forceFill(['created_at' => CarbonImmutable::parse($paidAt)])->save();
    app(TransitionOrder::class)->handle($order, OrderStatus::Paid);

    return $order;
}

it('follows a paid order to delivery, telling the customer at each step that matters', function () {
    Notification::fake();
    $order = paidOrder();
    $order->update(['email' => 'asha@example.com']);

    foreach ([OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Delivered] as $status) {
        app(TransitionOrder::class)->handle($order, $status);
        $this->get(route('order', $order->access_token))->assertOk()->assertSee('View receipt');
    }

    // Paid, shipped and delivered. Packing is not worth a message.
    Notification::assertSentToTimes($order, OrderStatusUpdated::class, 3);
});

it('emails only customers who gave an address', function (?string $email, int $channels) {
    $order = pendingOrder();
    $order->email = $email;

    expect((new OrderStatusUpdated(OrderStatus::Paid))->via($order))->toHaveCount($channels);
})->with([[null, 1], ['asha@example.com', 2]]);

it('sends the text message through whichever sender is configured', function () {
    $sender = new class implements SmsSender
    {
        /** @var list<array{string, string}> */
        public array $sent = [];

        public function send(string $phone, string $message): void
        {
            $this->sent[] = [$phone, $message];
        }
    };
    $this->app->instance(SmsSender::class, $sender);

    $order = paidOrder();

    expect($sender->sent)->toHaveCount(1)
        ->and($sender->sent[0][0])->toBe('254712345678')
        ->and($sender->sent[0][1])->toContain($order->number)->toContain($order->access_token);
});

it('keeps the phone number and order link out of the SMS log', function () {
    Log::spy();

    $order = paidOrder();

    Log::shouldHaveReceived('info')->withArgs(fn (string $message, array $context) => $context['phone'] === '2547*****678'
        && ! str_contains($context['message'], $order->access_token));
});

it('has a receipt only once the order is paid', function () {
    $order = pendingOrder();
    $this->get(route('receipt', $order->access_token))->assertNotFound();

    $paid = paidOrder();

    $this->get(route('receipt', $paid->access_token))->assertOk()->assertSee('M-Pesa R'.$paid->id)->assertSee('KES 1,000');
});

it('reports sales by the Nairobi day they were paid, leaving out unpaid and refunded orders', function () {
    paidOrder('2026-03-01 20:59:00 UTC');
    paidOrder('2026-03-01 21:00:00 UTC');
    $refunded = paidOrder('2026-03-01 10:00:00 UTC');
    app(TransitionOrder::class)->handle($refunded, OrderStatus::Refunded);
    pendingOrder();

    $first = SalesReport::between('2026-03-01', '2026-03-01');
    $both = SalesReport::between('2026-03-01', '2026-03-02');

    expect($first->totals()['orders'])->toBe(1)
        ->and($first->totals()['revenue']->cents)->toBe(100_000)
        ->and(array_column($both->daily(), 'day'))->toBe(['2026-03-01', '2026-03-02'])
        ->and($both->topProducts()[0]['units'])->toBe(4);
});

it('falls back to the last 30 days when a report date is nonsense', function () {
    $this->travelTo('2026-03-30 12:00:00 UTC');

    $report = SalesReport::between('nonsense', null);

    expect([$report->from->toDateString(), $report->to->toDateString()])->toBe(['2026-03-01', '2026-03-30']);
});
