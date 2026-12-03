# PHP Product Import

A small, framework-agnostic pipeline for importing products from **Excel (.xlsx)**
and **CSV** files into a PHP application.

It handles the boring parts that every e-shop importer needs:

- tolerant column matching (BOM, non-breaking spaces, case, extra whitespace)
- CSV encoding and delimiter detection
- shared strings and cached formula values in XLSX files
- Czech price parsing (`24 990 Kč` → `24990`)
- multi-line descriptions converted to compact HTML
- category splitting and optional ID mapping
- required-field, duplicate-code, and invalid-price reporting

The normalization rules and report shape are based on a production importer used
for an appliance e-shop (Sporaky Hradec). This repository contains only the
generic, reusable part — no customer data or project-specific persistence code.

## Requirements

- PHP 8.2+
- `ext-zip`, `ext-simplexml`, `ext-mbstring`

There are **no runtime Composer dependencies**. The XLSX reader only uses PHP's
built-in ZIP and XML extensions.

## Quick start

```bash
composer install
php examples/import.php
```

The example reads [`examples/products.xlsx`](examples/products.xlsx) and prints:

```text
Imported 2 of 4 rows (2 rejected)

row 2 | 3838782901836 | BFS 6148B | 24 990 Kč | 20 653 Kč without VAT | stock 3 | Sporáky - Kombinované (15), Sporáky (14)
row 3 | 3838782901843 | Vestavná trouba BO 735 E | 12 490 Kč | 10 322 Kč without VAT | stock 5 | Vestavné trouby (38)

Rejected rows:
row 4 [code] Duplicate code; first seen on row 2.
row 5 [title] Missing required value.
```

The last two rows are intentionally invalid so the report is visible.

## Usage

```php
use NickSparrow\ProductImport\Import\ProductImportDefinition;
use NickSparrow\ProductImport\Import\ProductImporter;
use NickSparrow\ProductImport\Spreadsheet\SpreadsheetReader;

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
    defaultStock: 1,
);

$result = (new ProductImporter(new SpreadsheetReader(), $definition))
    ->import(__DIR__.'/products.xlsx');

echo $result->importedCount(); // 2
echo $result->rejectedCount(); // 2

foreach ($result->rows as $row) {
    // $row is an immutable ProductRow DTO
    $row->code;
    $row->title;
    $row->priceWithVat;
    $row->priceWithoutVat;
    $row->stock;
    $row->categories;
    $row->categoryIds;
}
```

### Field map

`code`, `title`, and `brandName` are required. The remaining fields are optional:

| Product field | Purpose | Source example |
| --- | --- | --- |
| `code` | EAN / product code | `EAN` |
| `title` | Internal product name | `Název` |
| `productName` | Display / SEO name; falls back to `title` | `SEO` |
| `info` | Short description | `Krátký popisek` |
| `specs` | Multi-line description; converted to `<br>` HTML | `Popis` |
| `perex` | Marketing perex | `Perex` |
| `priceRaw` | Price including VAT | `Cena` |
| `brandName` | Brand name | `Značka` |
| `stock` | Stock quantity; empty uses `defaultStock` | `qty` |
| `categoryRaw` | Semicolon-separated categories | `Typ spotřebiče` |

Headers are normalized with `Text::normalizeHeader()`, so `" Krátký\u{00A0}popisek "`
matches `"krátký popisek"`.

### Result and issues

```php
$result->totalRows;       // non-empty data rows read
$result->importedCount(); // rows ready for persistence
$result->rejectedCount(); // unique rows with at least one issue
$result->issues;          // ImportIssue[] with row, field, message
$result->toArray();       // JSON-friendly representation
```

A row is rejected when:

- `code`, `title`, or `brandName` is empty
- the same code appears twice in the file (case-insensitive)
- a price is present but contains no digits

Duplicate checks are **per file**. The database still needs a unique index on the
product code, because two imports can run concurrently.

## Persisting rows

The library deliberately does not talk to a database. Map `ProductRow` objects to
your own model:

```php
foreach ($result->rows as $row) {
    $brand = Brand::firstOrCreate(['name' => $row->brandName]);

    Product::updateOrCreate(
        ['code' => $row->code],
        [
            'title' => $row->title,
            'product_name' => $row->productName,
            'info' => $row->info,
            'specs' => $row->specs,
            'perex' => $row->perex,
            'price_vat' => $row->priceWithVat,
            'price' => $row->priceWithoutVat,
            'stock' => $row->stock,
            'brand_id' => $brand->id,
        ],
    );
}
```

In Laravel, wrap the whole import in a transaction, keep the unique index on
`products.code`, and store the `ImportResult` summary for the admin UI.

## Supported input

- `.xlsx` — first worksheet; shared strings, inline strings, numbers, booleans,
  and cached formula values
- `.csv` — UTF-8, Windows-1250, ISO-8859-2, or Windows-1252; `;`, `,`, or tab
  delimiter

Not supported: legacy `.xls`, `.ods`, multiple sheets, formulas without cached
values, images, and styling. Convert those files to `.xlsx` or `.csv` first.

## How it works

```text
SpreadsheetReader
  ├─ XlsxReader   (ZIP + XML, first worksheet)
  └─ CsvReader    (encoding + delimiter detection)
        ↓
normalized associative rows (header => value)
        ↓
ProductImporter
  ├─ ProductImportDefinition (column map + category IDs)
  ├─ Price::fromCzech()
  ├─ Text::formatSpecs()
  └─ Text::splitCategories()
        ↓
ImportResult (ProductRow[] + ImportIssue[])
```

## Development

```bash
composer install
composer test
```

The test suite covers header normalization, XLSX/CSV reading, legacy encoding,
price parsing, description formatting, category mapping, and issue reporting.

## License

MIT © 2026 Mykyta Vorobjov
