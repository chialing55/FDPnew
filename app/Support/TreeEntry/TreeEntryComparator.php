<?php

namespace App\Support\TreeEntry;

use App\Support\DataComparison\EntryComparator;

/** 每木 adapter：保留既有呼叫契約，實際比對委由跨研究核心。 */
final class TreeEntryComparator
{
    public function compare(array $firstRows, array $secondRows, array $columns, array $lockedStemids = [], array $additionalColumnsByStemid = []): array
    {
        $locked = array_fill_keys(array_map('strval', $lockedStemids), true);
        $filter = fn ($row) => (int) ($row['show'] ?? 1) === 1 && !isset($locked[(string) ($row['stemid'] ?? '')]);
        $definition = config('data-comparison.tree') + ['compareColumns' => $columns];

        return (new EntryComparator)->compare(
            array_values(array_filter($firstRows, $filter)),
            array_values(array_filter($secondRows, $filter)),
            $definition,
            fn ($row) => $additionalColumnsByStemid[(string) ($row['stemid'] ?? '')] ?? [],
        );
    }
}
