<?php

declare(strict_types=1);

namespace NickSparrow\ProductImport\Tests;

use NickSparrow\ProductImport\Support\Price;
use PHPUnit\Framework\TestCase;

final class PriceTest extends TestCase
{
    public function test_parses_space_separated_czech_price(): void
    {
        $price = Price::fromCzech('24 990 Kč');

        self::assertNotNull($price);
        self::assertSame(24990, $price->withVat);
        self::assertSame(20653, $price->withoutVat);
    }

    public function test_parses_comma_thousands_separator(): void
    {
        $price = Price::fromCzech('10,990 Kč');

        self::assertNotNull($price);
        self::assertSame(10990, $price->withVat);
    }

    public function test_parses_plain_integer(): void
    {
        $price = Price::fromCzech('24990');

        self::assertNotNull($price);
        self::assertSame(24990, $price->withVat);
    }

    public function test_rejects_values_without_digits(): void
    {
        self::assertNull(Price::fromCzech('N/A'));
        self::assertNull(Price::fromCzech(''));
        self::assertNull(Price::fromCzech('-100 Kč'));
    }
}
