<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * 福山種子雨活性檢查改為逐筆（seeds ≥ 10、與歷史加權活性率相差 > 15 個百分點）後，
 * 只重算已送審未匯入（pending_review）期次的活性項目；其他自動檢查原因不重算。
 *
 * - 已確認的舊活性項目維持不動。
 * - 未確認的舊活性項目：該筆仍異常則改寫原因；不再異常時，若還有其他原因只移除活性原因，
 *   若只有活性原因且沒有照片與補件紀錄則刪除。
 * - 新判定異常的資料加入活性原因；該筆既有自動項目已確認時改回待確認。
 */
return new class extends Migration
{
    private const MIN_SEEDS = 10;

    private const TOLERANCE = 0.15;

    private const OLD_REASON_PREFIX = '本週成熟種子活性率';

    private const NEW_REASON_PREFIX = '此筆種子活性率';

    public function up(): void
    {
        $db = DB::connection('mysql2');
        $censuses = $db->table('dateinfo')->where('status', 'pending_review')->orderBy('census')->pluck('census');
        if ($censuses->isEmpty()) {
            return;
        }

        $history = $db->table('fulldata')
            ->whereIn('code', ['1', '2'])
            ->whereNotIn('csp', ['', 'nothing'])
            ->get(['csp', 'seeds', 'viability'])
            ->filter(fn ($row): bool => trim((string) $row->csp) !== ''
                && is_numeric($row->seeds) && (float) $row->seeds > 0
                && is_numeric($row->viability))
            ->groupBy(fn ($row): string => trim((string) $row->csp))
            ->map(fn (Collection $group): float => (float) $group->sum(fn ($row): float => (float) $row->viability)
                / (float) $group->sum(fn ($row): float => (float) $row->seeds));

        foreach ($censuses as $census) {
            $db->transaction(fn () => $this->resyncCensus($db, (int) $census, $history));
        }
    }

    public function down(): void
    {
        // 資料修正不可自動還原；需要時請以部署前備份還原。
    }

    private function resyncCensus($db, int $census, Collection $history): void
    {
        $outliers = $db->table('record1')
            ->where('census', $census)
            ->where('admin_deleted', false)
            ->whereIn('code', ['1', '2'])
            ->get()
            ->mapWithKeys(function ($row) use ($history): array {
                $csp = trim((string) $row->csp);
                if ($csp === '' || $csp === 'nothing' || ! $history->has($csp)
                    || ! is_numeric($row->seeds) || (float) $row->seeds < self::MIN_SEEDS
                    || ! is_numeric($row->viability)) {
                    return [];
                }
                $rate = (float) $row->viability / (float) $row->seeds;
                if (abs($rate - $history->get($csp)) <= self::TOLERANCE) {
                    return [];
                }

                return [$row->row_uuid => [
                    'row' => $row,
                    'reason' => sprintf(
                        '此筆種子活性率 %.1f%%（活性 %s／種子數 %s），與該物種歷史活性率 %.1f%% 相差超過 15 個百分點',
                        $rate * 100, $row->viability, $row->seeds, $history->get($csp) * 100
                    ),
                ]];
            });

        $items = $db->table('review_items')
            ->where('census', $census)
            ->where('source', 'automatic')
            ->get()
            ->keyBy('row_uuid');
        $now = now();

        // 舊活性項目：未確認者依新判斷改寫或移除。
        foreach ($items->where('viability_outlier', true) as $item) {
            if ($item->status === 'confirmed') {
                continue;
            }
            $others = $this->otherReasons($item->description);
            if ($outliers->has($item->row_uuid)) {
                $db->table('review_items')->where('id', $item->id)->update([
                    'description' => implode('；', array_merge($others, [$outliers->get($item->row_uuid)['reason']])),
                    'updated_at' => $now,
                ]);

                continue;
            }
            if ($item->new_to_trap || $item->out_of_season || $item->uncertain_species) {
                $db->table('review_items')->where('id', $item->id)->update([
                    'viability_outlier' => false,
                    'description' => implode('；', $others),
                    'updated_at' => $now,
                ]);

                continue;
            }
            $hasActivity = $item->status !== 'pending' || $item->supplement_requested_at || $item->responded_at
                || $db->table('census_files')->where('review_item_id', $item->id)->exists();
            if (! $hasActivity) {
                $db->table('review_items')->where('id', $item->id)->delete();
            }
        }

        // 新判定異常的資料加入活性原因。
        foreach ($outliers as $rowUuid => $outlier) {
            $item = $items->get($rowUuid);
            $row = $outlier['row'];
            if (! $item) {
                $db->table('review_items')->insert([
                    'census' => $census,
                    'record1_id' => $row->id,
                    'row_uuid' => $rowUuid,
                    'trap' => $row->trap,
                    'csp' => trim((string) $row->csp),
                    'code' => $row->code,
                    'source' => 'automatic',
                    'event_type' => 'automatic_check',
                    'viability_outlier' => true,
                    'description' => $outlier['reason'],
                    'status' => 'pending',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                continue;
            }
            if ($item->viability_outlier) {
                continue;
            }
            $update = [
                'viability_outlier' => true,
                'description' => implode('；', array_merge($this->otherReasons($item->description), [$outlier['reason']])),
                'updated_at' => $now,
            ];
            if ($item->status === 'confirmed') {
                $update += ['status' => 'pending', 'confirmed_by' => null, 'confirmed_at' => null];
            }
            $db->table('review_items')->where('id', $item->id)->update($update);
        }
    }

    /** 移除新舊活性原因，保留其他自動檢查原因。 */
    private function otherReasons(?string $description): array
    {
        return array_values(array_filter(
            preg_split('/；\s*/u', trim((string) $description)) ?: [],
            fn (string $reason): bool => $reason !== ''
                && ! str_starts_with($reason, self::OLD_REASON_PREFIX)
                && ! str_starts_with($reason, self::NEW_REASON_PREFIX)
        ));
    }
};
