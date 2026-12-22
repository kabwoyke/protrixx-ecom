<?php

use App\Support\PhoneNumber;

it('normalises Kenyan mobile numbers', function (string $input, string $expected) {
    expect(PhoneNumber::normalise($input))->toBe($expected);
})->with([
    ['0712345678', '254712345678'],
    ['0112345678', '254112345678'],
    ['712345678', '254712345678'],
    ['254712345678', '254712345678'],
    ['+254 712 345 678', '254712345678'],
    ['(0712) 345-678', '254712345678'],
]);

it('rejects anything else', function (string $input) {
    expect(PhoneNumber::tryNormalise($input))->toBeNull();
})->with(['', '071234567', '07123456789', '0212345678', '+1 712 345 678', '07123abc78', '++254712345678', "0712345678\nx"]);

it('throws when asked to normalise an invalid number', function () {
    PhoneNumber::normalise('123');
})->throws(InvalidArgumentException::class);

it('masks numbers for logs', function () {
    expect(PhoneNumber::mask('0712345678'))->toBe('2547*****678')
        ->and(PhoneNumber::mask('secret'))->toBe('***');
});
