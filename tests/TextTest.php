<?php

declare(strict_types=1);

namespace NickSparrow\ProductImport\Tests;

use NickSparrow\ProductImport\Support\Text;
use PHPUnit\Framework\TestCase;

final class TextTest extends TestCase
{
    public function test_normalize_header_ignores_case_bom_and_nbsp(): void
    {
        self::assertSame(
            'krátký popisek',
            Text::normalizeHeader(" \u{FEFF}Krátký\u{00A0}POPISEK ")
        );
    }

    public function test_clean_collapses_whitespace(): void
    {
        self::assertSame('BFS 6148B', Text::clean(" BFS\t6148B\n"));
    }

    public function test_format_specs_keeps_bullet_markers_and_normalizes_lines(): void
    {
        self::assertSame(
            '> Kombinovaný sporák<br>> Objem: 77 l',
            Text::formatSpecs("> Kombinovaný sporák\r\n> Objem: 77 l")
        );
    }

    public function test_format_specs_skips_empty_and_marker_only_lines(): void
    {
        self::assertSame('> A<br>> B', Text::formatSpecs("> A\n>\n\n> B"));
    }

    public function test_split_categories_trims_deduplicates_and_removes_empty_parts(): void
    {
        self::assertSame(
            ['Sporáky - Kombinované', 'Sporáky'],
            Text::splitCategories(' Sporáky - Kombinované; Sporáky; ; Sporáky ')
        );
    }

    public function test_split_categories_returns_empty_list_for_empty_input(): void
    {
        self::assertSame([], Text::splitCategories("  \n "));
    }
}
