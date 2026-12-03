<?php

declare(strict_types=1);

namespace NickSparrow\ProductImport\Support;

final class Text
{
    /**
     * Trim a cell value and normalize its encoding artifacts without
     * destroying internal line breaks. Multi-line descriptions rely on those
     * breaks until formatSpecs() turns them into HTML.
     */
    public static function trimValue(string $value): string
    {
        $value = str_replace("\xEF\xBB\xBF", '', $value);
        $value = str_replace("\u{00A0}", ' ', $value);

        return trim($value);
    }

    /**
     * Remove BOM characters, collapse all whitespace (including non-breaking
     * spaces) into one regular space, and trim the result.
     */
    public static function clean(string $value): string
    {
        $value = self::trimValue($value);
        $value = preg_replace('/[\s\x{00A0}\x{FEFF}]+/u', ' ', $value) ?? $value;

        return trim($value);
    }

    /**
     * Normalize a column header for tolerant matching. Diacritics are kept,
     * but case, BOM, non-breaking spaces, and repeated whitespace are ignored.
     */
    public static function normalizeHeader(string $header): string
    {
        return mb_strtolower(self::clean($header));
    }

    /**
     * Convert a multi-line supplier description into a compact HTML fragment.
     *
     * Leading ">" markers are preserved because the source feed uses them as
     * bullet markers in the storefront. Empty lines and marker-only lines are
     * dropped.
     */
    public static function formatSpecs(string $value): string
    {
        $value = str_replace(["\r\n", "\r"], "\n", $value);

        $lines = [];
        foreach (explode("\n", $value) as $line) {
            $line = self::clean($line);
            if ($line === '' || preg_match('/^(?:>\s*)+$/u', $line) === 1) {
                continue;
            }
            $lines[] = $line;
        }

        return implode('<br>', $lines);
    }

    /**
     * Split a supplier category field into unique, trimmed names.
     *
     * @return list<string>
     */
    public static function splitCategories(string $value): array
    {
        if (self::clean($value) === '') {
            return [];
        }

        $categories = array_map(
            static fn (string $part): string => self::clean($part),
            explode(';', $value)
        );

        return array_values(array_unique(array_filter(
            $categories,
            static fn (string $part): bool => $part !== ''
        )));
    }
}
