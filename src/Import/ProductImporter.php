<?php

declare(strict_types=1);

namespace NickSparrow\ProductImport\Import;

use NickSparrow\ProductImport\Spreadsheet\SpreadsheetReader;
use NickSparrow\ProductImport\Support\Price;
use NickSparrow\ProductImport\Support\Text;

final class ProductImporter
{
    public function __construct(
        private readonly SpreadsheetReader $reader,
        private readonly ProductImportDefinition $definition,
    ) {
    }

    public function import(string $path): ImportResult
    {
        $records = $this->reader->read($path);

        $rows = [];
        $issues = [];
        $seenCodes = [];

        foreach ($records as $rowNumber => $record) {
            $code = $this->value($record, 'code');
            $title = $this->value($record, 'title');
            $brandName = $this->value($record, 'brandName');

            $valid = true;
            foreach (['code' => $code, 'title' => $title, 'brandName' => $brandName] as $field => $value) {
                if ($value === '') {
                    $issues[] = new ImportIssue($rowNumber, $field, 'Missing required value.');
                    $valid = false;
                }
            }

            if (! $valid) {
                continue;
            }

            $codeKey = mb_strtoupper($code);
            if (isset($seenCodes[$codeKey])) {
                $issues[] = new ImportIssue(
                    $rowNumber,
                    'code',
                    sprintf('Duplicate code; first seen on row %d.', $seenCodes[$codeKey])
                );

                continue;
            }
            $seenCodes[$codeKey] = $rowNumber;

            $price = null;
            $priceRaw = $this->value($record, 'priceRaw');
            if ($priceRaw !== '') {
                $price = Price::fromCzech($priceRaw);
                if ($price === null) {
                    $issues[] = new ImportIssue(
                        $rowNumber,
                        'priceRaw',
                        sprintf('Invalid price "%s".', $priceRaw)
                    );

                    continue;
                }
            }

            $categories = Text::splitCategories($this->value($record, 'categoryRaw'));
            $categoryIds = [];
            foreach ($categories as $category) {
                $categoryId = $this->definition->categoryId($category);
                if ($categoryId !== null) {
                    $categoryIds[$category] = $categoryId;
                }
            }

            $rows[] = new ProductRow(
                sourceRow: $rowNumber,
                code: $code,
                title: $title,
                productName: $this->value($record, 'productName') ?: $title,
                brandName: $brandName,
                info: $this->value($record, 'info'),
                specs: Text::formatSpecs($this->value($record, 'specs')),
                perex: $this->value($record, 'perex'),
                priceWithVat: $price?->withVat,
                priceWithoutVat: $price?->withoutVat,
                stock: $this->stock($this->value($record, 'stock')),
                categories: $categories,
                categoryIds: $categoryIds,
            );
        }

        return new ImportResult($rows, $issues, count($records));
    }

    /**
     * @param array<string, string> $record
     */
    private function value(array $record, string $field): string
    {
        $source = $this->definition->sourceFor($field);
        if ($source === null) {
            return '';
        }

        return Text::trimValue($record[Text::normalizeHeader($source)] ?? '');
    }

    private function stock(string $raw): int
    {
        if ($raw === '') {
            return $this->definition->defaultStock();
        }

        $digits = preg_replace('/\D+/', '', $raw);
        if ($digits === null || $digits === '') {
            return 0;
        }

        return max(0, (int) $digits);
    }
}
