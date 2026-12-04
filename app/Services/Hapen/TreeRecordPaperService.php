<?php

namespace App\Services\Hapen;

use Illuminate\Support\Facades\DB;

class TreeRecordPaperService
{
    // Quarter-row units avoid floating-point arithmetic: data = 1, heading = 1.25.
    private const PAGE_CAPACITY = 32 * 4;

    private const DATA_ROW_COST = 4;

    private const SUBQUADRAT_HEADING_COST = 5;

    public function source(): array
    {
        $db = DB::connection('hapen_tree');
        $bases = $db->table('fs2ha_base')->orderBy('id')->get()->groupBy('tag');
        $species = $db->table('fs2ha_splist')->get()->groupBy('spcode');
        $survey = $db->table('fs2ha_survey1999')->orderBy('id')->get();
        $stemCounts = $survey->countBy('stemid');
        $rows = [];
        $excluded = [];

        foreach ($survey as $record) {
            $reason = null;
            $base = null;
            $name = null;
            if ($record->tag === null || trim($record->tag) === '') {
                $reason = '缺少 tag';
            } elseif (($stemCounts[$record->stemid] ?? 0) > 1) {
                $reason = 'stemid 重複，無法唯一配對';
            } elseif (($bases->get($record->tag)?->count() ?? 0) !== 1) {
                $reason = 'base 的 tag 缺少或重複';
            } else {
                $base = $bases->get($record->tag)->first();
                $names = $species->get($base->spcode);
                $name = $names?->first();
                if ($base->qx === null || $base->qy === null || ! in_array((int) $base->subqx, [1, 2], true) || ! in_array((int) $base->subqy, [1, 2], true)) {
                    $reason = '缺少有效樣區或小區位置';
                } elseif ($base->spcode !== 'UNKUNK' && (($names?->count() ?? 0) !== 1 || trim((string) $name->common_name_c) === '')) {
                    $reason = '物種名錄缺少、重複或中文名空白';
                }
            }
            if ($reason !== null) {
                $excluded[] = ['source_id' => $record->id, 'tag' => $record->tag, 'stemid' => $record->stemid, 'reason' => $reason];

                continue;
            }
            $rows[] = [
                'source_id' => $record->id, 'tag' => $record->tag, 'stemid' => $record->stemid,
                'branch' => (int) $record->branch, 'qx' => (int) $base->qx, 'qy' => (int) $base->qy,
                'subqx' => (int) $base->subqx, 'subqy' => (int) $base->subqy,
                'csp' => $base->spcode === 'UNKUNK' ? 'unknown' : $name->common_name_c, 'dbh' => $record->dbh,
                'note' => $record->note, 'pom' => 1.3,
            ];
        }

        return ['rows' => $rows, 'excluded' => $excluded, 'source_count' => $survey->count()];
    }

    public function overview(): array
    {
        $source = $this->source();
        $lines = [];
        foreach (collect($source['rows'])->groupBy('qx')->sortKeys() as $qx => $rows) {
            $pages = $this->pages($rows->all());
            $lines[] = ['qx' => (int) $qx, 'rows' => $rows->count(), 'quadrats' => $rows->pluck('qy')->unique()->count(), 'pages' => count($pages)];
        }

        return $source + ['lines' => $lines];
    }

    public function build(int $qx, ?int $qy = null, ?int $qyEnd = null): array
    {
        $source = $this->source();
        $rows = array_values(array_filter($source['rows'], fn ($row) => $row['qx'] === $qx && ($qy === null || ($row['qy'] >= $qy && $row['qy'] <= ($qyEnd ?? $qy)))));

        return ['title' => "福山試驗林哈盆溪樣區(2公頃)\n2027 第二次每木調查", 'pages' => $this->pages($rows)];
    }

    public function pages(array $rows): array
    {
        $order = ['11' => 0, '12' => 1, '22' => 2, '21' => 3];
        $rows = collect($rows)->sort(function ($a, $b) use ($order): int {
            return [$a['qx'], $a['qy'], $order[$a['subqx'].$a['subqy']]] <=> [$b['qx'], $b['qy'], $order[$b['subqx'].$b['subqy']]]
                ?: strnatcmp($a['tag'], $b['tag']) ?: $a['branch'] <=> $b['branch'];
        });
        $pages = [];
        foreach ($rows->groupBy(fn ($row) => $row['qx'].':'.$row['qy']) as $quadrat) {
            $subquadratCounts = $quadrat->groupBy(fn ($row) => $row['subqx'].','.$row['subqy'])
                ->map(fn ($group) => ['rows' => $group->count(), 'trees' => $group->pluck('tag')->unique()->count()])->all();
            $chunks = [];
            $chunk = [];
            $used = 0;
            $previousGroup = null;
            foreach ($quadrat as $row) {
                $group = $row['subqx'].','.$row['subqy'];
                $cost = self::DATA_ROW_COST + ($group !== $previousGroup ? self::SUBQUADRAT_HEADING_COST : 0);
                if ($used + $cost > self::PAGE_CAPACITY) {
                    $chunks[] = $chunk;
                    $chunk = [];
                    $used = 0;
                    // Every continuation page repeats its subquadrat heading.
                    $cost = self::DATA_ROW_COST + self::SUBQUADRAT_HEADING_COST;
                }
                $chunk[] = $row;
                $used += $cost;
                $previousGroup = $group;
            }
            if ($chunk !== []) {
                $chunks[] = $chunk;
            }
            foreach ($chunks as $index => $chunk) {
                $pages[] = [
                    'qx' => $quadrat->first()['qx'], 'qy' => $quadrat->first()['qy'],
                    'number' => $index + 1, 'total_pages' => count($chunks),
                    'quadrat_rows' => $quadrat->count(), 'rows' => $chunk,
                    'subquadrat_counts' => $subquadratCounts,
                ];
            }
        }

        return $pages;
    }
}
