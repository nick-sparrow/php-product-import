<?php

declare(strict_types=1);

namespace NickSparrow\ProductImport\Tests;

use NickSparrow\ProductImport\Import\ProductImportDefinition;
use NickSparrow\ProductImport\Import\ProductImporter;
use NickSparrow\ProductImport\Spreadsheet\SpreadsheetReader;
use PHPUnit\Framework\TestCase;

final class ProductImporterTest extends TestCase
{
    public function test_maps_rows_and_reports_invalid_ones(): void
    {
        $path = sys_get_temp_dir().'/product-import-'.bin2hex(random_bytes(6)).'.csv';
        $handle = fopen($path, 'wb');
        self::assertIsResource($handle);

        fputcsv($handle, ['Název', 'EAN', 'Cena', 'Popis', 'Krátký popisek', 'Značka', 'qty', 'Typ spotřebiče', 'SEO'], ';', '"', '');
        fputcsv($handle, ['Sporák', '123', '24 990 Kč', "> A\n> B", 'Krátký popis', 'Gorenje', '3', 'Sporáky - Kombinované; Sporáky', 'SP-123'], ';', '"', '');
        fputcsv($handle, ['Duplicitní sporák', '123', '19 990 Kč', '', '', 'Gorenje', '1', 'Sporáky', 'SP-124'], ';', '"', '');
        fputcsv($handle, ['', '456', '9 990 Kč', '', '', 'Gorenje', '1', 'Sporáky', ''], ';', '"', '');
        fputcsv($handle, ['Trouba', '789', 'N/A', '', '', 'Gorenje', '1', 'Vestavné trouby', ''], ';', '"', '');
        fclose($handle);

        $definition = new ProductImportDefinition(
            fieldMap: [
                'code' => 'EAN',
                'title' => 'Název',
                'productName' => 'SEO',
                'info' => 'Krátký popisek',
                'specs' => 'Popis',
                'priceRaw' => 'Cena',
                'brandName' => 'Značka',
                'stock' => 'qty',
                'categoryRaw' => 'Typ spotřebiče',
            ],
            categoryMap: [
                'Sporáky' => 14,
                'Sporáky - Kombinované' => 15,
                'Vestavné trouby' => 38,
            ],
        );

        try {
            $result = (new ProductImporter(new SpreadsheetReader(), $definition))->import($path);
        } finally {
            unlink($path);
        }

        self::assertSame(4, $result->totalRows);
        self::assertSame(1, $result->importedCount());
        self::assertSame(3, $result->rejectedCount());
        self::assertFalse($result->isClean());
        self::assertCount(3, $result->issues);

        $row = $result->rows[0];
        self::assertSame(2, $row->sourceRow);
        self::assertSame('123', $row->code);
        self::assertSame('Sporák', $row->title);
        self::assertSame('SP-123', $row->productName);
        self::assertSame('Gorenje', $row->brandName);
        self::assertSame('Krátký popis', $row->info);
        self::assertSame('> A<br>> B', $row->specs);
        self::assertSame(24990, $row->priceWithVat);
        self::assertSame(20653, $row->priceWithoutVat);
        self::assertSame(3, $row->stock);
        self::assertSame(['Sporáky - Kombinované', 'Sporáky'], $row->categories);
        self::assertSame(['Sporáky - Kombinované' => 15, 'Sporáky' => 14], $row->categoryIds);

        self::assertSame(['code', 'title', 'priceRaw'], array_map(
            static fn ($issue): string => $issue->field,
            $result->issues
        ));
    }
}
