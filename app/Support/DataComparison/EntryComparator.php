<?php

namespace App\Support\DataComparison;

/** 共用日期前置檢查與唯讀比較；來源、範圍、排除及研究規則由 adapter 提供。 */
final class EntryComparator
{
    public function compare(array $firstRows, array $secondRows, array $definition, ?callable $additionalColumns = null): array
    {
        $this->assertDatesComplete([[$firstRows, $secondRows]]);
        $keys = $definition['keyFields'];
        if ($keys === []) {
            throw new \InvalidArgumentException('比對必須指定配對欄位。');
        }
        $differences = [];
        $first = $this->index($firstRows, $keys, '第一次', $definition, $differences);
        $second = $this->index($secondRows, $keys, '第二次', $definition, $differences);
        $identities = array_values(array_unique(array_merge(array_keys($first), array_keys($second))));
        usort($identities, fn ($a, $b) => $this->sortKey(($first[$a] ?? $second[$a])[0], $definition)
            <=> $this->sortKey(($first[$b] ?? $second[$b])[0], $definition));

        foreach ($identities as $identity) {
            $group1 = $first[$identity] ?? [];
            $group2 = $second[$identity] ?? [];
            $row1 = $group1[0] ?? null;
            $row2 = $group2[0] ?? null;
            $reference = $row1 ?? $row2;
            if (count($group1) > 1 || count($group2) > 1) {
                foreach (['第一次' => $group1, '第二次' => $group2] as $side => $group) {
                    if (count($group) > 1) {
                        $differences[] = $this->difference($reference, $definition, $side . '輸入配對欄位重複（' . count($group) . ' 筆），請先修正重號');
                    }
                }
                continue;
            }
            $missing1 = $row1 === null || !$this->complete($row1, $definition);
            $missing2 = $row2 === null || !$this->complete($row2, $definition);
            if ($missing1 || $missing2) {
                if ($missing1) $differences[] = $this->difference($reference, $definition, '第一次輸入缺資料');
                if ($missing2) $differences[] = $this->difference($reference, $definition, '第二次輸入缺資料');
                continue;
            }
            $columns = $definition['compareColumns'] + ($additionalColumns ? $additionalColumns($reference) : []);
            foreach ($columns as $field => $label) {
                $value1 = $row1[$field] ?? null;
                $value2 = $row2[$field] ?? null;
                $legacy = ($definition['normalization'] ?? 'standard') === 'legacy-loose';
                $same = $legacy ? $value1 == $value2 : $this->normalize($value1) === $this->normalize($value2);
                if (!$same) {
                    $differences[] = $this->difference($reference, $definition, $label . ' 資料不合', $label,
                        $legacy ? (string) $value1 : $this->normalize($value1),
                        $legacy ? (string) $value2 : $this->normalize($value2));
                }
            }
        }

        return ['eligible' => count($identities), 'differences' => $differences];
    }

    /** 僅查詢是否有缺日期；研究可提供排除判斷，不載入完整比較資料。 */
    public function assertQueryDatesComplete(array $groups, ?callable $hasMissing = null): void
    {
        $incomplete = [];
        foreach ([0 => '第一次', 1 => '第二次'] as $side => $label) {
            foreach ($groups as $queries) {
                $query = clone $queries[$side];
                $query->where(function ($query) {
                    $query->whereNull('date')->orWhere('date', '0000-00-00')->orWhereRaw("TRIM(date) = ''");
                });
                if ($hasMissing ? $hasMissing($query) : $query->exists()) {
                    $incomplete[] = $label;
                    break;
                }
            }
        }
        $this->assertCompleteSides($incomplete);
    }

    public function assertDatesComplete(array $datasets): void
    {
        $incomplete = [];
        foreach ([0 => '第一次', 1 => '第二次'] as $side => $label) {
            foreach ($datasets as $rows) {
                foreach ($rows[$side] as $row) {
                    if (in_array(trim((string) ($row['date'] ?? '')), ['', '0000-00-00'], true)) {
                        $incomplete[] = $label;
                        continue 3;
                    }
                }
            }
        }
        $this->assertCompleteSides($incomplete);
    }

    private function assertCompleteSides(array $incomplete): void
    {
        if ($incomplete !== []) {
            throw new \DomainException(implode('、', $incomplete) . '輸入未完成（日期有缺），請檢查。');
        }
    }

    private function index(array $rows, array $keys, string $side, array $definition, array &$differences): array
    {
        $indexed = [];
        foreach ($rows as $row) {
            $row = (array) $row;
            $values = array_map(fn ($field) => trim((string) ($row[$field] ?? '')), $keys);
            if (in_array('', $values, true)) {
                $differences[] = $this->difference($row, $definition, $side . '輸入缺少配對欄位：' . implode('、', $keys));
                continue;
            }
            $indexed[json_encode($values, JSON_UNESCAPED_UNICODE)][] = $row;
        }
        return $indexed;
    }

    private function complete(array $row, array $definition): bool
    {
        foreach ($definition['requiredFields'] ?? [] as $field) {
            if (in_array(trim((string) ($row[$field] ?? '')), ['', '0000-00-00'], true)) return false;
        }
        return true;
    }

    private function sortKey(array $row, array $definition): array
    {
        $values = [];
        foreach ($definition['sortFields'] ?? array_fill_keys($definition['keyFields'], 'text') as $field => $type) {
            $values[] = $type === 'number' ? (float) ($row[$field] ?? 0) : (string) ($row[$field] ?? '');
        }
        return $values;
    }

    private function difference(array $row, array $definition, string $message, string $field = '', string $first = '', string $second = ''): array
    {
        $result = [];
        foreach ($definition['displayColumns'] as $column) {
            foreach ($column['fields'] as $key) $result[$key] = (string) ($row[$key] ?? '');
        }
        return $result + ['field' => $field, 'first' => $first, 'second' => $second, 'message' => $message];
    }

    private function normalize($value): string
    {
        if ($value === null) return '';
        if (is_bool($value)) return $value ? '1' : '0';
        if (is_numeric($value)) return rtrim(rtrim(sprintf('%.6F', (float) $value), '0'), '.');
        $text = trim((string) $value);
        if (str_starts_with($text, '{') || str_starts_with($text, '[')) {
            // 保留 JSON 物件與陣列的型態，僅排序物件鍵。
            $decoded = json_decode($text);
            if (json_last_error() === JSON_ERROR_NONE) {
                return json_encode($this->sortJson($decoded), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        }
        return $text;
    }

    private function sortJson($value)
    {
        if ($value instanceof \stdClass) {
            $properties = get_object_vars($value);
            ksort($properties);
            foreach ($properties as $key => $item) $properties[$key] = $this->sortJson($item);
            return (object) $properties;
        }
        return is_array($value) ? array_map(fn ($item) => $this->sortJson($item), $value) : $value;
    }
}
