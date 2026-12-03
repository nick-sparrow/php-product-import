#!/usr/bin/env php
<?php

declare(strict_types=1);

require __DIR__.'/../vendor/autoload.php';

use NickSparrow\ProductImport\Import\ProductImportDefinition;
use NickSparrow\ProductImport\Import\ProductImporter;
use NickSparrow\ProductImport\Spreadsheet\SpreadsheetReader;

$path = $argv[1] ?? __DIR__.'/products.xlsx';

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

$result = (new ProductImporter(new SpreadsheetReader(), $definition))->import($path);

printf(
    "Imported %d of %d rows (%d rejected)\n\n",
    $result->importedCount(),
    $result->totalRows,
    $result->rejectedCount(),
);

foreach ($result->rows as $row) {
    $categories = [];
    foreach ($row->categories as $category) {
        $id = $row->categoryIds[$category] ?? null;
        $categories[] = $id === null ? $category : sprintf('%s (%d)', $category, $id);
    }

    printf(
        "row %d | %s | %s | %s Kč | %s Kč without VAT | stock %d | %s\n",
        $row->sourceRow,
        $row->code,
        $row->title,
        number_format($row->priceWithVat ?? 0, 0, ',', ' '),
        number_format($row->priceWithoutVat ?? 0, 0, ',', ' '),
        $row->stock,
        implode(', ', $categories),
    );
}

if ($result->issues !== []) {
    echo "\nRejected rows:\n";
    foreach ($result->issues as $issue) {
        printf("row %d [%s] %s\n", $issue->row, $issue->field, $issue->message);
    }
}

exit($result->importedCount() > 0 ? 0 : 1);
