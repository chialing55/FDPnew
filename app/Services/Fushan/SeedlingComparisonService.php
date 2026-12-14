<?php

namespace App\Services\Fushan;

use App\Support\DataComparison\EntryComparator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class SeedlingComparisonService
{
    public function __construct(private EntryComparator $comparator) {}

    public function compare(): array
    {
        $db = DB::connection('mysql3');
        $schema = Schema::connection('mysql3');
        $definitions = config('data-comparison.fushan_seedling');
        $display = config('data-comparison.seedlingDisplayColumns');
        $queries = [];
        foreach ($definitions as $type => $definition) {
            foreach ($definition['tables'] as $table) {
                if (!$schema->hasTable($table)) {
                    throw new \DomainException('尚未建立兩次輸入工作表，請先建立本次輸入名單。');
                }
                $query = $db->table($table);
                if ($type === 'environment') $query->where('trap', '!=', 42);
                $queries[$type][] = $query;
            }
        }
        $this->comparator->assertQueryDatesComplete(array_values($queries));
        $datasets = [];
        foreach ($queries as $type => $sides) {
            $datasets[$type] = array_map(fn ($query) => $query->get()->map(fn ($row) => (array) $row)->all(), $sides);
        }
        $this->assertSameSurvey($datasets);
        $this->comparator->assertDatesComplete(array_values($datasets));
        $result = ['eligible' => 0, 'differences' => [], 'counts' => []];
        foreach ($definitions as $type => $definition) {
            $rows = array_map(fn ($side) => array_map(fn ($row) => $row + ['type' => $definition['label']], $side), $datasets[$type]);
            $compared = $this->comparator->compare($rows[0], $rows[1], $definition + ['displayColumns' => $display]);
            $result['eligible'] += $compared['eligible'];
            $result['counts'][$type] = $compared['eligible'];
            array_push($result['differences'], ...$compared['differences']);
        }
        return $result;
    }

    private function assertSameSurvey(array $datasets): void
    {
        $periods = [];
        foreach ($datasets['environment'] as $rows) {
            if ($rows === []) throw new \DomainException('尚未備妥兩份環境輸入名單，請先建立本次輸入名單。');
            $values = array_values(array_unique(array_map(fn ($row) => $row['year'].'-'.$row['month'], $rows)));
            if (count($values) !== 1) throw new \DomainException('環境工作表包含不同調查年月，請聯絡資料管理員確認。');
            $periods[] = $values[0];
        }
        if ($periods[0] !== $periods[1]) throw new \DomainException('兩次輸入不屬於相同調查年月，請先確認工作名單。');
        $censuses = [];
        foreach ($datasets['record'] as $rows) {
            foreach ($rows as $row) {
                $censuses[] = (string) $row['census'];
                if ($row['year'].'-'.$row['month'] !== $periods[0]) {
                    throw new \DomainException('小苗工作表與環境資料不屬於相同調查年月，請先確認工作名單。');
                }
            }
        }
        if (count(array_unique($censuses)) > 1) throw new \DomainException('兩次輸入包含不同 census，請先確認工作名單。');
        foreach ($datasets['ring'] as $rows) {
            foreach ($rows as $row) {
                if ($row['year'].'-'.$row['month'] !== $periods[0]) {
                    throw new \DomainException('撿到環工作表與環境資料不屬於相同調查年月，請先確認工作名單。');
                }
            }
        }
    }
}
