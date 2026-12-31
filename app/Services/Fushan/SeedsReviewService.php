<?php

namespace App\Services\Fushan;

use App\Jobs\FsSeedsCheck;
use App\Models\FsSeedsCensusFile;
use App\Models\FsSeedsDateinfo;
use App\Models\FsSeedsRecord1;
use App\Models\FsSeedsReviewItem;
use App\Services\PlantCatalog\FushanSeedSpeciesService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Support\Fushan\SeedTrap;

class SeedsReviewService
{
    /** 審核時可修改、並記入修改前後內容的工作資料欄位。 */
    public const RECORD_FIELDS = [
        'trap', 'csp', 'code', 'count', 'seeds', 'viability', 'fragments', 'sex', 'identifier', 'note',
    ];

    /** 逐筆活性率與歷史加權活性率相差超過 15 個百分點才提醒。 */
    private const VIABILITY_RATE_TOLERANCE = 0.15;

    /** 種子數未達此值的資料不檢查活性，避免少量種子造成的誤差。 */
    private const VIABILITY_MIN_SEEDS = 10;

    public function validateCensus(int $census, ?array $spinfo = null): array
    {
        $rows = FsSeedsRecord1::query()
            ->where('census', $census)
            ->where('admin_deleted', false)
            ->orderBy('id')
            ->get();

        if ($rows->isEmpty()) {
            return ['valid' => false, 'errors' => ['本期尚無輸入資料。'], 'count' => 0];
        }

        $spinfo ??= (new FushanSeedSpeciesService)->keyedByCsp();
        $signs = array_count_values($rows->map(
            fn ($row): string => $this->sign($row->toArray())
        )->all());
        $checker = new FsSeedsCheck;
        $errors = [];

        foreach ($rows as $row) {
            $data = $row->toArray();
            $result = $checker->check($data, $spinfo, $signs, $this->sign($data));
            $note = (string) $result['checknote'];

            if ((string) $row->checknote !== $note) {
                DB::connection('mysql2')->table('record1')->where('id', $row->id)->update(['checknote' => $note]);
            }

            if ($note !== '') {
                $errors[] = "Trap {$row->trap}／{$row->csp}／Code {$row->code}：{$note}";
            }
        }

        return ['valid' => $errors === [], 'errors' => $errors, 'count' => $rows->count()];
    }

    public function syncAutomaticItems(int $census, ?string $actor = null): Collection
    {
        $dateinfo = FsSeedsDateinfo::query()->where('census', $census)->firstOrFail();
        $month = str_pad((string) $dateinfo->month, 2, '0', STR_PAD_LEFT);
        $rows = FsSeedsRecord1::query()
            ->where('census', $census)
            ->where('admin_deleted', false)
            ->orderBy('id')
            ->get();

        $species = collect((new FushanSeedSpeciesService)->cspList())
            ->mapWithKeys(fn ($csp): array => [trim((string) $csp) => true]);

        $historicTrapSpecies = DB::connection('mysql2')->table('fulldata')
            ->where('csp', '<>', '')
            ->where('csp', '<>', 'nothing')
            ->distinct()
            ->get(['trap', 'csp'])
            ->mapWithKeys(fn ($row): array => [$this->trapSpeciesKey($row->trap, $row->csp) => true]);

        $historicFlower = DB::connection('mysql2')->table('fulldata as f')
            ->join('dateinfo as d', 'd.census', '=', 'f.census')
            ->where('d.month', $month)
            ->where('f.code', '6')
            ->distinct()
            ->pluck('f.csp')
            ->mapWithKeys(fn ($csp): array => [(string) $csp => true]);

        $historicFruit = DB::connection('mysql2')->table('fulldata as f')
            ->join('dateinfo as d', 'd.census', '=', 'f.census')
            ->where('d.month', $month)
            ->whereIn('f.code', ['1', '2'])
            ->distinct()
            ->pluck('f.csp')
            ->mapWithKeys(fn ($csp): array => [(string) $csp => true]);

        $historicViability = $this->historicViabilityRates(
            DB::connection('mysql2')->table('fulldata')
                ->whereIn('code', ['1', '2'])
                ->whereNotIn('csp', ['', 'nothing'])
                ->get(['csp', 'seeds', 'viability'])
        );

        $activeRecordIds = [];
        $activeRowUuids = [];
        $existingItems = FsSeedsReviewItem::query()
            ->where('census', $census)
            ->where('source', 'automatic')
            ->get()
            ->keyBy('row_uuid');

        foreach ($rows as $row) {
            $csp = trim((string) $row->csp);
            if ($csp === '' || $csp === 'nothing') {
                continue;
            }

            $newToTrap = ! $historicTrapSpecies->has($this->trapSpeciesKey($row->trap, $csp));
            $outOfSeason = ((string) $row->code === '6' && ! $historicFlower->has($csp))
                || (in_array((string) $row->code, ['1', '2'], true) && ! $historicFruit->has($csp));
            $upperCsp = mb_strtoupper($csp);
            $uncertain = str_starts_with($upperCsp, 'UNK') || ! $species->has($csp);
            $rowViabilityRate = $this->rowViabilityRate($row);
            $viabilityOutlier = $rowViabilityRate !== null
                && $historicViability->has($csp)
                && $this->isViabilityOutlier($rowViabilityRate, $historicViability->get($csp));

            if (! $newToTrap && ! $outOfSeason && ! $uncertain && ! $viabilityOutlier) {
                continue;
            }

            $activeRecordIds[] = (int) $row->id;
            $activeRowUuids[] = (string) $row->row_uuid;
            $existing = $existingItems->get($row->row_uuid);
            $reasons = [];
            if ($newToTrap) {
                $reasons[] = '該物種過去未曾出現在此 Trap';
            }
            if ($outOfSeason) {
                $reasons[] = (string) $row->code === '6'
                    ? '該物種在本月份沒有歷史開花紀錄'
                    : '該物種在本月份沒有歷史成熟果實或種子紀錄';
            }
            if ($uncertain) {
                $reasons[] = 'UNK 或不在種子雨種類名單';
            } elseif ($renamedFrom = $this->renamedFromUncertain($existing)) {
                // 原為 UNK／名單外，管理員改名後仍有其他原因：保留改名說明，不再要求樣本照片。
                $reasons[] = "原種類「{$renamedFrom}」為 UNK 或不在種子雨種類名單，已改名為「{$csp}」";
            }
            if ($viabilityOutlier) {
                $reasons[] = sprintf(
                    '此筆種子活性率 %.1f%%，與該物種歷史活性率 %.1f%% 相差超過 15 個百分點',
                    $rowViabilityRate * 100,
                    $historicViability->get($csp) * 100
                );
            }

            $item = FsSeedsReviewItem::query()->updateOrCreate(
                ['row_uuid' => $row->row_uuid, 'source' => 'automatic'],
                [
                    'census' => $census,
                    'record1_id' => $row->id,
                    'trap' => $row->trap,
                    'csp' => $csp,
                    'code' => $row->code,
                    'new_to_trap' => $newToTrap,
                    'out_of_season' => $outOfSeason,
                    'uncertain_species' => $uncertain,
                    'viability_outlier' => $viabilityOutlier,
                    'description' => implode('；', $reasons),
                    'event_type' => 'automatic_check',
                    'created_by' => $actor,
                ]
            );
            if ($item->isAutoConfirmed()) {
                // 復原刪除或再次修改後條件又成立：系統自動確認的項目改回待確認。
                $item->update(['status' => 'pending', 'confirmed_by' => null, 'confirmed_at' => null]);
            }
            if ($item->wasRecentlyCreated || $item->status === 'pending') {
                $item->update(['requires_species_photo' => $uncertain]);
            }
        }

        if ($dateinfo->status === 'pending_review') {
            // 送審後管理員修改或刪除資料，使原檢查條件全部不成立：系統自動確認，保留項目與照片。
            // 只限管理員實際異動過的資料，避免歷史資料變動造成未異動資料被自動確認。
            $adminChangedRowUuids = FsSeedsRecord1::query()
                ->where('census', $census)
                ->where(fn ($query) => $query->where('admin_modified', true)->orWhere('admin_deleted', true))
                ->pluck('row_uuid')
                ->map(fn ($uuid): string => (string) $uuid)
                ->all();
            $existingItems
                ->filter(fn (FsSeedsReviewItem $item): bool => $item->status !== 'confirmed'
                    && in_array((string) $item->row_uuid, $adminChangedRowUuids, true)
                    && ! in_array((string) $item->row_uuid, $activeRowUuids, true))
                ->each(fn (FsSeedsReviewItem $item) => $item->update([
                    'status' => 'confirmed',
                    'requires_species_photo' => false,
                    'confirmed_by' => FsSeedsReviewItem::AUTO_CONFIRMER,
                    'confirmed_at' => now(),
                ]));
            $this->syncAdminItems($census);
        }

        if ($dateinfo->status === 'in_progress') {
            $obsolete = FsSeedsReviewItem::query()
                ->where('census', $census)
                ->where('source', 'automatic')
                ->when($activeRecordIds !== [], fn ($query) => $query->whereNotIn('record1_id', $activeRecordIds))
                ->with('files')
                ->get();

            foreach ($obsolete as $item) {
                foreach ($item->files as $file) {
                    Storage::disk('fdp_files')->delete($file->storage_path);
                }
                $item->delete();
            }
        }

        return FsSeedsReviewItem::query()
            ->where('census', $census)
            ->with('files')
            ->orderBy('trap')
            ->orderBy('id')
            ->get();
    }

    /** 更新一筆工作資料並記錄修改前後內容；沒有變更時不寫入並回傳 null。 */
    public function updateRow(FsSeedsRecord1 $row, array $attributes, string $actor): ?FsSeedsReviewItem
    {
        $isChanged = collect(self::RECORD_FIELDS)->contains(
            fn (string $field): bool => (string) $row->{$field} !== (string) ($attributes[$field] ?? '')
        );
        if (! $isChanged) {
            return null;
        }
        $fields = array_merge(self::RECORD_FIELDS, ['admin_deleted']);
        $before = collect($row->toArray())->only($fields)->all();
        $row->forceFill(array_merge($attributes, [
            'admin_modified' => true, 'updated_id' => $actor, 'updated_at' => now(),
        ]))->save();

        return $this->recordAdminChange($row, $before, collect($row->fresh()->toArray())->only($fields)->all(), $actor);
    }

    /**
     * 標記刪除一筆工作資料並記錄原因；管理員審核與完整資料檢查共用。
     * 呼叫端須在交易內鎖定資料列，並於之後執行 syncAutomaticItems()。
     */
    public function deleteRow(FsSeedsRecord1 $row, string $reason, bool $inputError, string $actor): void
    {
        $fields = array_merge(self::RECORD_FIELDS, ['admin_deleted']);
        $before = collect($row->toArray())->only($fields)->all();
        $row->forceFill([
            'admin_deleted' => true,
            'admin_modified' => true,
            'updated_id' => $actor,
            'updated_at' => now(),
        ])->save();
        $after = collect($row->fresh()->toArray())->only($fields)->all();

        $this->recordAdminChange($row, $before, $after, $actor)->update([
            'description' => '刪除原因：'.$reason,
            'requires_paper_update' => ! $inputError,
        ]);
        if (! $inputError) {
            FsSeedsDateinfo::query()->where('census', $row->census)->update(['scan_status' => 'update_required']);
        }
    }

    /** 復原標記刪除，並移除刪除事件（含原因）。 */
    public function restoreRow(FsSeedsRecord1 $row, string $actor): void
    {
        $events = FsSeedsReviewItem::query()->where('census', $row->census)->where('row_uuid', $row->row_uuid);
        (clone $events)->where('event_type', 'admin_delete')->delete();
        $row->forceFill([
            'admin_deleted' => false,
            'admin_modified' => (clone $events)->whereIn('event_type', ['admin_add', 'admin_change'])->exists(),
            'updated_id' => $actor,
            'updated_at' => now(),
        ])->save();
        // 依剩餘需更正紙本的修改重新判斷掃描檔要求。
        $this->syncScanRequirement((int) $row->census);
    }

    /**
     * 同步管理員建立的待辦：資料已刪除，或標籤照片要求已被同一筆較新的種類／Code 修改取代時，
     * 由系統自動確認；條件解除（如復原刪除）時恢復待辦。管理員親手確認的項目不變。
     */
    public function syncAdminItems(int $census): void
    {
        $deletedRowUuids = FsSeedsRecord1::query()->where('census', $census)->where('admin_deleted', true)
            ->pluck('row_uuid')->mapWithKeys(fn ($uuid): array => [(string) $uuid => true]);

        FsSeedsReviewItem::query()->where('census', $census)->where('source', 'admin')
            ->whereNotNull('row_uuid')->orderBy('id')->get()
            ->groupBy('row_uuid')
            ->each(function (Collection $items, string $rowUuid) use ($deletedRowUuids): void {
                $latestLabelId = $items->filter(fn (FsSeedsReviewItem $item): bool => $item->changesLabel())->max('id');
                foreach ($items as $item) {
                    $settled = $deletedRowUuids->has($rowUuid)
                        || ($item->isPostChange() && $item->id < $latestLabelId);
                    if ($settled && $item->status !== 'confirmed') {
                        $item->update([
                            'status' => 'confirmed',
                            'confirmed_by' => FsSeedsReviewItem::AUTO_CONFIRMER,
                            'confirmed_at' => now(),
                        ]);
                    } elseif (! $settled && $item->isAutoConfirmed()) {
                        $item->update([
                            'status' => $item->requires_label_photo || $item->requires_species_photo ? 'needs_supplement' : 'pending',
                            'confirmed_by' => null,
                            'confirmed_at' => null,
                        ]);
                    }
                }
            });
    }

    public function recordAdminChange(FsSeedsRecord1 $row, array $before, array $after, string $actor): FsSeedsReviewItem
    {
        $changedFields = collect(array_unique(array_merge(array_keys($before), array_keys($after))))
            ->filter(fn (string $field): bool => (string) ($before[$field] ?? '') !== (string) ($after[$field] ?? ''));
        $deleted = ! empty($after['admin_deleted']) && empty($before['admin_deleted']);
        $added = empty($before);
        $labelChanged = ! $added && ! $deleted
            && $changedFields->contains(fn (string $field): bool => in_array($field, ['csp', 'code'], true));
        $description = $deleted ? '管理員審查時刪除資料' : ($added ? '管理員審查時新增資料' : '管理員審查時修正資料輸入錯誤');

        return FsSeedsReviewItem::query()->create([
            'census' => $row->census,
            'record1_id' => $row->id,
            'row_uuid' => $row->row_uuid,
            'trap' => $after['trap'] ?? $before['trap'] ?? $row->trap,
            'csp' => $after['csp'] ?? $before['csp'] ?? $row->csp,
            'code' => $after['code'] ?? $before['code'] ?? $row->code,
            'source' => 'admin',
            'event_type' => $deleted ? 'admin_delete' : ($added ? 'admin_add' : 'admin_change'),
            'description' => $description,
            'before_data' => $before ?: null,
            'after_data' => $after ?: null,
            'status' => $labelChanged ? 'needs_supplement' : 'confirmed',
            'requires_label_photo' => $labelChanged,
            'requires_paper_update' => true,
            'supplement_requested_at' => $labelChanged ? now() : null,
            'created_by' => $actor,
            'confirmed_by' => $labelChanged ? null : $actor,
            'confirmed_at' => $labelChanged ? null : now(),
        ]);
    }

    /**
     * 標記（或復原）管理員修改為「輸入錯誤，紙本無需更正」。
     * 標記時一併取消標籤照片要求並確認此項；復原時恢復紙本更正，種類或 Code 變更另恢復標籤照片要求。
     */
    public function setInputError(FsSeedsReviewItem $item, bool $inputError, string $actor): void
    {
        DB::connection('mysql2')->transaction(function () use ($item, $inputError, $actor): void {
            if ($inputError) {
                $item->update(array_merge(
                    ['requires_paper_update' => false],
                    $item->requires_label_photo ? [
                        'requires_label_photo' => false,
                        'status' => 'confirmed',
                        'supplement_requested_at' => null,
                        'confirmed_by' => $actor,
                        'confirmed_at' => now(),
                    ] : []
                ));
            } else {
                $labelChanged = $item->changesLabel();
                $item->update(array_merge(
                    ['requires_paper_update' => true],
                    $labelChanged ? [
                        'requires_label_photo' => true,
                        'status' => 'needs_supplement',
                        'supplement_requested_at' => now(),
                        'responded_by' => null,
                        'responded_at' => null,
                        'confirmed_by' => null,
                        'confirmed_at' => null,
                    ] : []
                ));
            }

            // 復原時若資料已刪除或已有較新的種類／Code 修改，標籤照片維持不需補。
            $this->syncAdminItems((int) $item->census);
            $this->syncScanRequirement((int) $item->census);
        });
    }

    /**
     * 依各筆管理員修改是否仍需更正紙本，調整整期掃描檔狀態：
     * 仍有需更正者時要求重新上傳；全部無需更正時還原為已上傳或尚未上傳。
     */
    public function syncScanRequirement(int $census): void
    {
        $dateinfo = FsSeedsDateinfo::query()->where('census', $census)->firstOrFail();
        $needsUpdate = FsSeedsReviewItem::query()->where('census', $census)->requiresPaperUpdate()->exists();

        if ($needsUpdate) {
            if (in_array($dateinfo->scan_status, ['missing', 'uploaded'], true)) {
                $dateinfo->update(['scan_status' => 'update_required']);
            }

            return;
        }

        if (in_array($dateinfo->scan_status, ['update_required', 'reuploaded'], true)) {
            $hasScan = FsSeedsCensusFile::query()->where('census', $census)
                ->where('file_type', 'survey_scan')->whereNull('review_item_id')->exists();
            $dateinfo->update(['scan_status' => $hasScan ? 'uploaded' : 'missing']);
        }
    }

    public function requestSamplePhoto(FsSeedsRecord1 $row, string $actor): FsSeedsReviewItem
    {
        return FsSeedsReviewItem::query()->create([
            'census' => $row->census,
            'record1_id' => $row->id,
            'row_uuid' => $row->row_uuid,
            'trap' => $row->trap,
            'csp' => $row->csp,
            'code' => $row->code,
            'source' => 'admin',
            'event_type' => 'admin_sample_request',
            'description' => '管理員指定確認樣本',
            'status' => 'needs_supplement',
            'requires_species_photo' => true,
            'supplement_requested_at' => now(),
            'created_by' => $actor,
        ]);
    }

    public function createAdminReview(FsSeedsRecord1 $row, string $actor): FsSeedsReviewItem
    {
        return FsSeedsReviewItem::query()->create([
            'census' => $row->census,
            'record1_id' => $row->id,
            'row_uuid' => $row->row_uuid,
            'trap' => $row->trap,
            'csp' => $row->csp,
            'code' => $row->code,
            'source' => 'admin',
            'event_type' => 'admin_review',
            'description' => '管理員指定審核',
            'status' => 'pending',
            'created_by' => $actor,
        ]);
    }

    public function reasons(FsSeedsReviewItem $item): array
    {
        return array_values(array_filter([
            $item->new_to_trap ? '首次出現在此 Trap' : null,
            $item->out_of_season ? '本月份無歷史花果紀錄' : null,
            $item->uncertain_species ? 'UNK 或不在種類名單' : null,
            $item->viability_outlier ? '成熟種子活性比例異常' : null,
        ]));
    }

    private function sign(array $row): string
    {
        return (string) ($row['census'] ?? '')
            . SeedTrap::normalize($row['trap'] ?? '')
            . (string) ($row['csp'] ?? '')
            . (string) ($row['code'] ?? '');
    }

    private function trapSpeciesKey($trap, $csp): string
    {
        return SeedTrap::normalize($trap).'|'.trim((string) $csp);
    }

    /** 原為 UNK／名單外而已被管理員改名的原種類名稱；沒有改名時回傳 null。 */
    private function renamedFromUncertain(?FsSeedsReviewItem $item): ?string
    {
        if (! $item) {
            return null;
        }
        foreach ($item->reasonList() as $reason) {
            if (preg_match('/^原種類「(.+?)」為 UNK/u', $reason, $match)) {
                return $match[1];
            }
        }

        return $item->uncertain_species ? (string) $item->csp : null;
    }

    /** 各物種歷史加權活性率：總 viability ÷ 總 seeds，種子數多的資料影響較大。 */
    private function historicViabilityRates(Collection $rows): Collection
    {
        return $rows
            ->filter(fn ($row): bool => trim((string) $row->csp) !== ''
                && is_numeric($row->seeds) && (float) $row->seeds > 0
                && is_numeric($row->viability))
            ->groupBy(fn ($row): string => trim((string) $row->csp))
            ->map(fn (Collection $group): float => (float) $group->sum(fn ($row): float => (float) $row->viability)
                / (float) $group->sum(fn ($row): float => (float) $row->seeds));
    }

    /** Code 1／2 且種子數 ≥ 10、活性為數值的資料才計算逐筆活性率。 */
    private function rowViabilityRate($row): ?float
    {
        if (! in_array((string) $row->code, ['1', '2'], true)
            || ! is_numeric($row->seeds) || (float) $row->seeds < self::VIABILITY_MIN_SEEDS
            || ! is_numeric($row->viability)) {
            return null;
        }

        return (float) $row->viability / (float) $row->seeds;
    }

    private function isViabilityOutlier(float $currentRate, float $historicRate): bool
    {
        return abs($currentRate - $historicRate) > self::VIABILITY_RATE_TOLERANCE;
    }
}
