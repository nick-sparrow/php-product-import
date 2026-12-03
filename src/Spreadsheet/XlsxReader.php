<?php

declare(strict_types=1);

namespace NickSparrow\ProductImport\Spreadsheet;

use NickSparrow\ProductImport\Exception\ProductImportException;
use NickSparrow\ProductImport\Support\Text;
use SimpleXMLElement;
use ZipArchive;

/**
 * Minimal XLSX reader for the first worksheet.
 *
 * It intentionally supports only the parts of the OOXML format that product
 * feeds use: shared strings, inline strings, cached formula values, numbers,
 * and booleans. Keeping the reader small avoids pulling a spreadsheet engine
 * into small integrations.
 */
final class XlsxReader
{
    private const RELATIONSHIP_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    /**
     * @return array<int, list<string>>
     */
    public function read(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw ProductImportException::unreadableFile($path, 'cannot open the XLSX archive');
        }

        try {
            $sharedStrings = $this->sharedStrings($zip, $path);
            $sheetPath = $this->firstSheetPath($zip);

            $xml = $zip->getFromName($sheetPath);
            if ($xml === false) {
                throw ProductImportException::invalidSpreadsheet($path, sprintf('worksheet "%s" is missing', $sheetPath));
            }

            $sheet = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);
            if ($sheet === false) {
                throw ProductImportException::invalidSpreadsheet($path, 'worksheet XML is not valid');
            }

            $rows = [];
            $sheetRows = $sheet->xpath('//*[local-name()="sheetData"]/*[local-name()="row"]') ?: [];

            foreach ($sheetRows as $row) {
                $values = [];
                $maxIndex = -1;

                $cells = $row->xpath('./*[local-name()="c"]') ?: [];
                foreach ($cells as $cell) {
                    $index = self::columnIndex((string) ($cell['r'] ?? ''));
                    $maxIndex = max($maxIndex, $index);

                    $values[$index] = $this->cellValue($cell, $sharedStrings);
                }

                if ($maxIndex >= 0) {
                    $values = array_replace(array_fill(0, $maxIndex + 1, ''), $values);
                }

                $rowNumber = (int) ($row['r'] ?? 0);
                if ($rowNumber <= 0) {
                    $rowNumber = count($rows) + 1;
                }

                $rows[$rowNumber] = array_values($values);
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    /**
     * @return list<string>
     */
    private function sharedStrings(ZipArchive $zip, string $path): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');
        if ($xml === false) {
            return [];
        }

        $shared = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);
        if ($shared === false) {
            throw ProductImportException::invalidSpreadsheet($path, 'shared strings XML is not valid');
        }

        $strings = [];
        foreach ($shared->xpath('//*[local-name()="si"]') ?: [] as $item) {
            $strings[] = $this->richText($item);
        }

        return $strings;
    }

    private function firstSheetPath(ZipArchive $zip): string
    {
        $workbookXml = $zip->getFromName('xl/workbook.xml');
        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if ($workbookXml === false || $relsXml === false) {
            return 'xl/worksheets/sheet1.xml';
        }

        $workbook = simplexml_load_string($workbookXml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);
        $rels = simplexml_load_string($relsXml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);

        if ($workbook === false || $rels === false) {
            return 'xl/worksheets/sheet1.xml';
        }

        $sheets = $workbook->xpath('//*[local-name()="sheets"]/*[local-name()="sheet"]') ?: [];
        $firstSheet = $sheets[0] ?? null;
        if ($firstSheet === null) {
            return 'xl/worksheets/sheet1.xml';
        }

        $attributes = $firstSheet->attributes(self::RELATIONSHIP_NS);
        $relationshipId = (string) ($attributes['id'] ?? '');
        if ($relationshipId === '') {
            return 'xl/worksheets/sheet1.xml';
        }

        foreach ($rels->xpath('//*[local-name()="Relationship"]') ?: [] as $relationship) {
            if ((string) ($relationship['Id'] ?? '') !== $relationshipId) {
                continue;
            }

            $target = ltrim((string) ($relationship['Target'] ?? ''), '/');
            if ($target === '') {
                break;
            }

            return str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
        }

        return 'xl/worksheets/sheet1.xml';
    }

    /**
     * @param list<string> $sharedStrings
     */
    private function cellValue(SimpleXMLElement $cell, array $sharedStrings): string
    {
        $type = (string) ($cell['t'] ?? '');

        if ($type === 'inlineStr') {
            $inlineNodes = $cell->xpath('./*[local-name()="is"]') ?: [];
            $inline = $inlineNodes[0] ?? null;

            return $inline instanceof SimpleXMLElement ? $this->richText($inline) : '';
        }

        $valueNodes = $cell->xpath('./*[local-name()="v"]') ?: [];
        $value = (string) ($valueNodes[0] ?? '');

        return match ($type) {
            's' => Text::trimValue($sharedStrings[(int) $value] ?? ''),
            'e' => '',
            'b' => $value === '1' ? '1' : '0',
            default => Text::trimValue($value),
        };
    }

    private function richText(SimpleXMLElement $node): string
    {
        $text = '';
        foreach ($node->xpath('.//*[local-name()="t"]') ?: [] as $part) {
            $text .= (string) $part;
        }

        return Text::trimValue($text);
    }

    private static function columnIndex(string $reference): int
    {
        if (preg_match('/^([A-Z]+)/i', $reference, $matches) !== 1) {
            return 0;
        }

        $index = 0;
        foreach (str_split(strtoupper($matches[1])) as $character) {
            $index = ($index * 26) + (ord($character) - 64);
        }

        return $index - 1;
    }
}
