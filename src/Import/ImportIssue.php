<?php

declare(strict_types=1);

namespace NickSparrow\ProductImport\Import;

final readonly class ImportIssue
{
    public function __construct(
        public int $row,
        public string $field,
        public string $message,
    ) {
    }

    /**
     * @return array{row: int, field: string, message: string}
     */
    public function toArray(): array
    {
        return [
            'row' => $this->row,
            'field' => $this->field,
            'message' => $this->message,
        ];
    }
}
