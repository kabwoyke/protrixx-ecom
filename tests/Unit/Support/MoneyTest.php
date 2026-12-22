<?php

use App\Support\Money;

it('parses shillings into cents', function (int|string $input, int $cents) {
    expect(Money::shillings($input)->cents)->toBe($cents);
})->with([
    [1250, 125_000],
    ['1,250.50', 125_050],
    ['0.5', 50],
    ['0.07', 7],
    ['-3.25', -325],
]);

it('refuses amounts it cannot hold exactly', function (string $input) {
    Money::shillings($input);
})->with(['', 'abc', '1.234', '1e3', '12.'])->throws(InvalidArgumentException::class);

it('adds, subtracts and multiplies', function () {
    $total = Money::cents(1999)->multiply(3)->add(Money::shillings(200))->subtract(Money::cents(97));

    expect($total->cents)->toBe(25_900);
});

it('takes a percentage in basis points, rounding half up', function () {
    expect(Money::cents(1003)->percentage(1600)->cents)->toBe(160)
        ->and(Money::cents(25)->percentage(5000)->cents)->toBe(13);
});

it('rounds to whole shillings for STK Push', function (int $cents, int $shillings) {
    expect(Money::cents($cents)->toWholeShillings())->toBe($shillings)
        ->and(Money::cents($cents)->roundToShilling()->cents)->toBe($shillings * 100);
})->with([
    [149, 1],
    [150, 2],
    [199, 2],
    [-150, -2],
    [0, 0],
]);

it('formats for display', function (int $cents, string $text) {
    expect(Money::cents($cents)->format())->toBe($text);
})->with([
    [125_000, 'KES 1,250'],
    [125_005, 'KES 1,250.05'],
    [-50, '-KES 0.50'],
]);
