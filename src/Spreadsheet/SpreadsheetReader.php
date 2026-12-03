<?php

declare(strict_types=1);

namespace NickSparrow\ProductImport\Spreadsheet;

use NickSparrow\ProductImport\Exception\ProductImportException;
use NickSparrow\ProductImport\Support\Text;

final class SpreadsheetReader
{
    /**
     * Read the first sheet of an .xlsx file, or a .csv file, into associative
     * rows keyed by normalized column headers.
     *
     * @return array<int, array<string, string>> Row number => normalized row.
     */
    public function read(string $path): array
    {
        if (! is_file($path)) {
            throw ProductImportException::fileNotFound($path);
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        $matrix = match ($extension) {
            'xlsx' => (new XlsxReader())->read($path),
            'csv' => (new CsvReader())->read($path),
            default => throw ProductImportException::unsupportedFormat($path),
        };

        return $this->toAssociativeRows($matrix, $path);
    }

    /**
     * @param array<int, list<string>> $matrix
     * @return array<int, array<string, string>>
     */
    private function toAssociativeRows(array $matrix, string $path): array
    {
        $headers = null;
        $rows = [];

        foreach ($matrix as $rowNumber => $values) {
            $values = array_map(
                static fn (string $value): string => Text::trimValue($value),
                $values
            );

            if (implode('', $values) === '') {
                continue;
            }

            if ($headers === null) {
                $headers = $this->headers($values, $path, $rowNumber);

                continue;
            }

            $row = [];
            foreach ($headers as $index => $header) {
                $row[$header] = $values[$index] ?? '';
            }
            $rows[$rowNumber] = $row;
        }

        if ($headers === null) {
            throw ProductImportException::emptyHeader($path);
        }

        return $rows;
    }

    /**
     * @param list<string> $values
     * @return array<int, string>
     */
    private function headers(array $values, string $path, int $rowNumber): array
    {
        $headers = [];
        $seen = [];

        foreach ($values as $index => $value) {
            $header = Text::normalizeHeader($value);
            if ($header === '') {
                continue;
            }
            if (isset($seen[$header])) {
                throw ProductImportException::duplicateHeader($path, $header);
            }

            $seen[$header] = true;
            $headers[$index] = $header;
        }

        if ($headers === []) {
            throw ProductImportException::emptyHeader($path);
        }

        return $headers;
    }
}
