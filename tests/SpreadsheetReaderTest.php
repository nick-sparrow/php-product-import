<?php

declare(strict_types=1);

namespace NickSparrow\ProductImport\Tests;

use NickSparrow\ProductImport\Spreadsheet\SpreadsheetReader;
use PHPUnit\Framework\TestCase;

final class SpreadsheetReaderTest extends TestCase
{
    public function test_reads_the_example_xlsx(): void
    {
        $rows = (new SpreadsheetReader())->read(dirname(__DIR__).'/examples/products.xlsx');

        self::assertCount(4, $rows);
        self::assertSame('BFS 6148B', $rows[2]['název']);
        self::assertSame('24 990 Kč', $rows[2]['cena']);
        self::assertSame('Sporáky - Kombinované; Sporáky', $rows[2]['typ spotřebiče']);
    }

    public function test_reads_csv_with_bom_nbsp_and_semicolon_delimiter(): void
    {
        $path = $this->temporaryPath('csv');
        file_put_contents(
            $path,
            "\xEF\xBB\xBFNázev;EAN;Krátký\u{00A0}popisek\nSporák;123;Kompaktní model\n"
        );

        try {
            $rows = (new SpreadsheetReader())->read($path);
        } finally {
            unlink($path);
        }

        self::assertCount(1, $rows);
        self::assertSame('Sporák', $rows[2]['název']);
        self::assertSame('Kompaktní model', $rows[2]['krátký popisek']);
    }

    public function test_converts_legacy_single_byte_csv_to_utf8(): void
    {
        $path = $this->temporaryPath('csv');
        $utf8 = "Název;EAN\nSporák;123\n";
        $legacyEncoding = in_array('Windows-1250', mb_list_encodings(), true)
            ? 'Windows-1250'
            : 'ISO-8859-2';
        file_put_contents($path, mb_convert_encoding($utf8, $legacyEncoding, 'UTF-8'));

        try {
            $rows = (new SpreadsheetReader())->read($path);
        } finally {
            unlink($path);
        }

        self::assertSame('Sporák', $rows[2]['název']);
    }

    private function temporaryPath(string $extension): string
    {
        return sys_get_temp_dir().'/product-import-'.bin2hex(random_bytes(6)).'.'.$extension;
    }
}
