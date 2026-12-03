<?php

declare(strict_types=1);

namespace NickSparrow\ProductImport\Support;

final readonly class Price
{
    private const VAT_RATE = 0.21;

    public function __construct(
        public int $withVat,
        public int $withoutVat,
    ) {
    }

    /**
     * Parse a whole-crown price from a supplier feed.
     *
     * Non-digit characters are ignored, so "24 990 Kč", "24,990 Kč", and
     * "24990" all produce 24990. This matches the source e-shop feeds, where
     * prices are always whole CZK amounts and the comma is a thousands
     * separator.
     */
    public static function fromCzech(string $raw): ?self
    {
        $raw = trim($raw);
        if ($raw === '' || str_contains($raw, '-')) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $raw);
        if ($digits === null || $digits === '') {
            return null;
        }

        $withVat = (int) $digits;

        return new self(
            $withVat,
            $withVat > 0 ? (int) round($withVat / (1 + self::VAT_RATE)) : 0,
        );
    }
}
