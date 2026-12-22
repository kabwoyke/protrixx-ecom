<?php

namespace App\Domain\Orders;

use App\Domain\Payments\Payment;
use App\Domain\Payments\PaymentStatus;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Sales between two Nairobi dates, both included. A sale counts on the day it was paid for,
 * and only while the order still stands: cancelled and refunded orders drop out.
 */
class SalesReport
{
    private const TIMEZONE = 'Africa/Nairobi';

    private function __construct(public readonly CarbonImmutable $from, public readonly CarbonImmutable $to) {}

    /** Takes raw filter values, which may be missing or nonsense. Defaults to the last 30 days. */
    public static function between(?string $from = null, ?string $to = null): self
    {
        $parse = function (?string $value, CarbonImmutable $fallback): CarbonImmutable {
            try {
                return $value ? CarbonImmutable::parse($value, self::TIMEZONE) : $fallback;
            } catch (Throwable) {
                return $fallback;
            }
        };
        $today = CarbonImmutable::now(self::TIMEZONE);

        return new self($parse($from, $today->subDays(29))->startOfDay(), $parse($to, $today)->endOfDay());
    }

    /** @return array{orders: int, revenue: Money, delivery: Money, tax: Money} */
    public function totals(): array
    {
        $row = $this->sales()->selectRaw('count(*) as orders, sum(total) as revenue, sum(delivery_fee) as delivery, sum(tax) as tax')->first();

        return [
            'orders' => (int) $row->orders,
            'revenue' => Money::cents((int) $row->revenue),
            'delivery' => Money::cents((int) $row->delivery),
            'tax' => Money::cents((int) $row->tax),
        ];
    }

    /** @return list<array{day: string, orders: int, revenue: Money}> */
    public function daily(): array
    {
        // Kenya is UTC+3 all year.
        return $this->sales()
            ->selectRaw('date(date_add(paid_at, interval 3 hour)) as day, count(*) as orders, sum(total) as revenue')
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->map(fn (object $row) => ['day' => $row->day, 'orders' => (int) $row->orders, 'revenue' => Money::cents((int) $row->revenue)])
            ->all();
    }

    /** @return list<array{name: string, units: int, revenue: Money}> */
    public function topProducts(int $limit = 10): array
    {
        return DB::table('order_items')
            ->whereIn('order_id', $this->sales()->select('id'))
            ->selectRaw('name, sum(qty) as units, sum(qty * unit_price) as revenue')
            ->groupBy('name')
            ->orderByDesc('units')
            ->orderBy('name')
            ->limit($limit)
            ->get()
            ->map(fn (object $row) => ['name' => $row->name, 'units' => (int) $row->units, 'revenue' => Money::cents((int) $row->revenue)])
            ->all();
    }

    private function sales(): Builder
    {
        $orders = Order::query()
            ->select('orders.*')
            ->addSelect(['paid_at' => Payment::query()
                ->selectRaw('min(created_at)')
                ->whereColumn('order_id', 'orders.id')
                ->where('status', PaymentStatus::Success)])
            ->whereIn('status', OrderStatus::standingSales());

        return DB::query()->fromSub($orders, 'sales')->whereBetween('paid_at', [$this->from->utc(), $this->to->utc()]);
    }
}
