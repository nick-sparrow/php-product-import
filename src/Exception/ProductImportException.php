<?php

declare(strict_types=1);

namespace NickSparrow\ProductImport\Exception;

use RuntimeException;

final class ProductImportException extends RuntimeException
{
    public static function fileNotFound(string $path): self
    {
        return new self(sprintf('Import file not found: %s', $path));
    }

    public static function unsupportedFormat(string $path): self
    {
        return new self(sprintf(
            'Unsupported import format "%s". Supported formats: .xlsx, .csv.',
            pathinfo($path, PATHINFO_EXTENSION)
        ));
    }

    public static function unreadableFile(string $path, string $reason): self
    {
        return new self(sprintf('Cannot read "%s": %s', $path, $reason));
    }

    public static function invalidSpreadsheet(string $path, string $reason): self
    {
        return new self(sprintf('Invalid spreadsheet "%s": %s', $path, $reason));
    }

    public static function emptyHeader(string $path): self
    {
        return new self(sprintf('The first non-empty row in "%s" has no usable column headers.', $path));
    }

    public static function duplicateHeader(string $path, string $header): self
    {
        return new self(sprintf('Duplicate column header "%s" in "%s".', $header, $path));
    }
}
