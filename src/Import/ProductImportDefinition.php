<?php

declare(strict_types=1);

namespace NickSparrow\ProductImport\Import;

use InvalidArgumentException;

final class ProductImportDefinition
{
    /**
     * @param array<string, string> $fieldMap Product field => source column.
     * @param array<string, int> $categoryMap Category name => application category ID.
     */
    public function __construct(
        private readonly array $fieldMap,
        private readonly array $categoryMap = [],
        private readonly int $defaultStock = 1,
    ) {
        foreach (['code', 'title', 'brandName'] as $requiredField) {
            if (trim($this->fieldMap[$requiredField] ?? '') === '') {
                throw new InvalidArgumentException(sprintf(
                    'The field map must contain a source column for "%s".',
                    $requiredField
                ));
            }
        }
    }

    public function sourceFor(string $field): ?string
    {
        $source = $this->fieldMap[$field] ?? null;

        return is_string($source) && trim($source) !== '' ? $source : null;
    }

    public function categoryId(string $category): ?int
    {
        return $this->categoryMap[$category] ?? null;
    }

    public function defaultStock(): int
    {
        return max(0, $this->defaultStock);
    }

    /**
     * @return array<string, string>
     */
    public function fieldMap(): array
    {
        return $this->fieldMap;
    }

    /**
     * @return array<string, int>
     */
    public function categoryMap(): array
    {
        return $this->categoryMap;
    }
}
