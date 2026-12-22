<?php

namespace App\Filament\Forms;

use App\Support\Money;
use Closure;
use Filament\Forms\Components\TextInput;

/** A shilling field that reads and writes cents without the amount ever becoming a float. */
class MoneyInput
{
    private const PATTERN = '/^\d{1,9}(\.\d{1,2})?$/';

    public static function make(string $name, int $minimumCents = 0): TextInput
    {
        return TextInput::make($name)
            ->required()
            ->inputMode('decimal')
            ->regex(self::PATTERN)
            ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail) use ($minimumCents): void {
                if (preg_match(self::PATTERN, (string) $value) && Money::shillings((string) $value)->cents < $minimumCents) {
                    $fail('The amount must be at least '.Money::cents($minimumCents)->format().'.');
                }
            })
            ->formatStateUsing(fn (int|string|null $state): ?string => is_int($state)
                ? sprintf('%d.%02d', intdiv($state, 100), $state % 100)
                : $state)
            ->dehydrateStateUsing(fn (string $state): Money => Money::shillings($state));
    }
}
