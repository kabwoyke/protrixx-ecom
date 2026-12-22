<?php

namespace App\Support;

use InvalidArgumentException;
use Stringable;

/** An amount in Kenyan shillings, held as integer cents. */
final readonly class Money implements Stringable
{
    private function __construct(public int $cents) {}

    public static function cents(int $cents): self
    {
        return new self($cents);
    }

    public static function zero(): self
    {
        return new self(0);
    }

    /** Accepts whole shillings or a decimal string such as "1,250.50". Floats are refused on purpose. */
    public static function shillings(int|string $amount): self
    {
        if (is_int($amount)) {
            return new self($amount * 100);
        }

        $clean = str_replace([',', ' '], '', $amount);

        if (preg_match('/^(-?)(\d{1,15})(?:\.(\d{1,2}))?$/', $clean, $parts) !== 1) {
            throw new InvalidArgumentException("Invalid amount: {$amount}");
        }

        $cents = (int) $parts[2] * 100 + (int) str_pad($parts[3] ?? '', 2, '0');

        return new self($parts[1] === '-' ? -$cents : $cents);
    }

    public function add(self $other): self
    {
        return new self($this->cents + $other->cents);
    }

    public function subtract(self $other): self
    {
        return new self($this->cents - $other->cents);
    }

    public function multiply(int $quantity): self
    {
        return new self($this->cents * $quantity);
    }

    /** A share given in basis points (1600 = 16%), rounded half up to the nearest cent. */
    public function percentage(int $basisPoints): self
    {
        return new self(self::divideRounded($this->cents * $basisPoints, 10_000));
    }

    /** STK Push only takes whole shillings, so order totals are rounded half up. */
    public function roundToShilling(): self
    {
        return new self(self::divideRounded($this->cents, 100) * 100);
    }

    /** The whole-shilling figure to send to the payment gateway. */
    public function toWholeShillings(): int
    {
        return self::divideRounded($this->cents, 100);
    }

    public function equals(self $other): bool
    {
        return $this->cents === $other->cents;
    }

    public function format(): string
    {
        $absolute = abs($this->cents);
        $text = 'KES '.number_format(intdiv($absolute, 100));

        if ($absolute % 100 !== 0) {
            $text .= '.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
        }

        return $this->cents < 0 ? "-{$text}" : $text;
    }

    public function __toString(): string
    {
        return $this->format();
    }

    /** Integer division rounding half away from zero. */
    private static function divideRounded(int $value, int $divisor): int
    {
        $rounded = intdiv(abs($value) + intdiv($divisor, 2), $divisor);

        return $value < 0 ? -$rounded : $rounded;
    }
}
