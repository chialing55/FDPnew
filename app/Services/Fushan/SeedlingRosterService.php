<?php

namespace App\Services\Fushan;

use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** 紀錄紙與雙次輸入初始化共用，僅讀正式三表。 */
class SeedlingRosterService
{
    public function survey(): ?array
    {
        $db = DB::connection('mysql3');
        $census = (int) $db->table('seedling_records')->max('census');
        if (!$census) return null;
        $periods = $db->table('seedling_records')->where('census', $census)->select('year', 'month')->distinct()->get();
        if ($periods->count() !== 1 || (int) $periods[0]->year < 1 || !in_array((int) $periods[0]->month, [2, 8], true)) {
            throw new DomainException('最新一期正式調查的年月不一致或無效，請先確認資料。');
        }
        $previous = $periods[0];
        return ['source_census' => $census, 'census' => $census + 1,
            'year' => (int) $previous->year + ((int) $previous->month === 8 ? 1 : 0),
            'month' => (int) $previous->month === 2 ? 8 : 2];
    }

    public function rows(?int $start = null, ?int $end = null): Collection
    {
        $survey = $this->survey();
        if (!$survey) return collect();
        $query = DB::connection('mysql3')->table('seedling_records as r')
            ->join('seedling_stems as st', 'r.tag', '=', 'st.tag')
            ->join('seedling_individuals as i', 'st.mtag', '=', 'i.mtag')
            ->where('r.census', $survey['source_census'])->where('i.trap', '!=', 42)
            ->where(fn ($query) => $query->where('i.trap', '!=', 33)->orWhere('i.plot', '!=', 3))
            ->whereNull('r.deleted_at')->whereNull('st.deleted_at')->whereNull('i.deleted_at')
            ->select(['r.id as source_id', 'r.ht', 'r.cotno', 'r.leafno', 'r.note', 'r.recruit', 'r.status',
                'st.tag', 'st.mtag', 'st.ind', 'st.sprout', 'i.trap', 'i.plot', 'i.csp', 'i.x', 'i.y'])
            ->orderBy('i.trap')->orderBy('i.plot')->orderBy('st.tag');
        if ($start !== null && $end !== null) $query->whereBetween('i.trap', [$start, $end]);
        $rows = $query->get();
        if ($rows->pluck('tag')->duplicatesStrict()->isNotEmpty()) throw new DomainException('最新一期調查或背景資料有重號，無法唯一建立名單。');
        $result = collect();
        foreach ($rows->groupBy('mtag') as $stems) {
            $mains = $stems->filter(fn ($row) => strtoupper((string) $row->sprout) === 'FALSE');
            if ($mains->count() > 1) throw new DomainException('同株有多筆有效主幹，請先確認資料。');
            $main = $mains->first();
            // 沒有最新一期主幹，不回溯舊期補入，也不列印孤立分支。
            if (!$main || !in_array($main->status, ['A', 'N'], true)) continue;
            $branches = $stems->filter(fn ($row) => strtoupper((string) $row->sprout) === 'TRUE'
                && in_array($row->status, ['A', 'N'], true) && $row->ht !== null
                && !in_array((float) $row->ht, [-7.0, -2.0], true));
            if (in_array($main->recruit, ['T', 'S'], true) && $branches->isEmpty()) continue;
            foreach (collect([$main])->concat($branches) as $row) {
                $row->census = $survey['census'];
                $row->year = $survey['year'];
                $row->month = $survey['month'];
                $row->date = '0000-00-00';
                $row->sprout = strtoupper((string) $row->sprout);
                $row->note ??= '';
                $result->push($row);
            }
        }
        return $result->sortBy([['trap', 'asc'], ['plot', 'asc'], ['tag', 'asc']])->values();
    }
}
