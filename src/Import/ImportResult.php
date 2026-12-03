<?php

declare(strict_types=1);

namespace NickSparrow\ProductImport\Import;

final readonly class ImportResult
{
    /**
     * @param list<ProductRow> $rows
     * @param list<ImportIssue> $issues
     */
    public function __construct(
        public array $rows,
        public array $issues,
        public int $totalRows,
    ) {
    }

    public function importedCount(): int
    {
        return count($this->rows);
    }

    public function rejectedCount(): int
    {
        $rejectedRows = [];
        foreach ($this->issues as $issue) {
            $rejectedRows[$issue->row] = true;
        }

        return count($rejectedRows);
    }

    public function isClean(): bool
    {
        return $this->issues === [];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'summary' => [
                'totalRows' => $this->totalRows,
                'imported' => $this->importedCount(),
                'rejected' => $this->rejectedCount(),
            ],
            'rows' => array_map(
                static fn (ProductRow $row): array => $row->toArray(),
                $this->rows
            ),
            'issues' => array_map(
                static fn (ImportIssue $issue): array => $issue->toArray(),
                $this->issues
            ),
        ];
    }
}
