<?php

declare(strict_types=1);

namespace NickSparrow\ProductImport\Import;

final readonly class ProductRow
{
    /**
     * @param list<string> $categories Category names as they appear in the feed.
     * @param array<string, int> $categoryIds Names that matched the configured map.
     */
    public function __construct(
        public int $sourceRow,
        public string $code,
        public string $title,
        public string $productName,
        public string $brandName,
        public string $info = '',
        public string $specs = '',
        public string $perex = '',
        public ?int $priceWithVat = null,
        public ?int $priceWithoutVat = null,
        public int $stock = 1,
        public array $categories = [],
        public array $categoryIds = [],
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'sourceRow' => $this->sourceRow,
            'code' => $this->code,
            'title' => $this->title,
            'productName' => $this->productName,
            'brandName' => $this->brandName,
            'info' => $this->info,
            'specs' => $this->specs,
            'perex' => $this->perex,
            'priceWithVat' => $this->priceWithVat,
            'priceWithoutVat' => $this->priceWithoutVat,
            'stock' => $this->stock,
            'categories' => $this->categories,
            'categoryIds' => $this->categoryIds,
        ];
    }
}
