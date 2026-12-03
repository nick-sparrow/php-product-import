<?php

declare(strict_types=1);

namespace NickSparrow\ProductImport\Spreadsheet;

use NickSparrow\ProductImport\Exception\ProductImportException;
use NickSparrow\ProductImport\Support\Text;

final class CsvReader
{
    /**
     * @return array<int, list<string>>
     */
    public function read(string $path): array
    {
        $contents = file_get_contents($path);
        if ($contents === false) {
            throw ProductImportException::unreadableFile($path, 'cannot read the CSV file');
        }

        $contents = str_replace("\xEF\xBB\xBF", '', $contents);
        if (! mb_check_encoding($contents, 'UTF-8')) {
            $contents = $this->toUtf8($contents);
        }

        $delimiter = $this->detectDelimiter($contents);
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            throw ProductImportException::unreadableFile($path, 'cannot create a temporary stream');
        }

        fwrite($stream, $contents);
        rewind($stream);

        $rows = [];
        $rowNumber = 1;
        while (($values = fgetcsv($stream, 0, $delimiter, '"', '')) !== false) {
            $values = array_map(
                static fn (mixed $value): string => Text::trimValue((string) $value),
                $values
            );

            if (implode('', $values) !== '') {
                $rows[$rowNumber] = $values;
            }

            $rowNumber++;
        }

        fclose($stream);

        return $rows;
    }

    /**
     * Czech supplier exports are commonly Windows-1250. Some minimal PHP
     * builds omit that encoding, so fall back to ISO-8859-2 (which shares the
     * Czech letters used by most product feeds) and then Windows-1252.
     */
    private function toUtf8(string $contents): string
    {
        foreach (['Windows-1250', 'ISO-8859-2', 'Windows-1252'] as $encoding) {
            if (in_array($encoding, mb_list_encodings(), true)) {
                return mb_convert_encoding($contents, 'UTF-8', $encoding);
            }
        }

        return $contents;
    }

    private function detectDelimiter(string $contents): string
    {
        $firstLine = strtok($contents, "\r\n");
        if ($firstLine === false) {
            return ',';
        }

        $candidates = [
            ';' => substr_count($firstLine, ';'),
            ',' => substr_count($firstLine, ','),
            "\t" => substr_count($firstLine, "\t"),
        ];

        arsort($candidates);
        $delimiter = array_key_first($candidates);

        return is_string($delimiter) ? $delimiter : ',';
    }
}
