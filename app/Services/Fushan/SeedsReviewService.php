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
    private const VIABILITY_RATE_TOLERANCE = 0.10;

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

        $historicViability = $this->weeklyViabilityRates(
            DB::connection('mysql2')->table('fulldata')
                ->whereIn('code', ['1', '2'])
                ->whereNotIn('csp', ['', 'nothing'])
                ->get(['census', 'csp', 'seeds', 'viability'])
        )->groupBy('csp')->map(fn (Collection $rates): float => (float) $rates->avg('rate'));

        $currentViability = $this->weeklyViabilityRates(
            $rows->whereIn('code', [1, 2, '1', '2'])
                ->map(fn ($row): object => (object) [
                    'census' => $row->census,
                    'csp' => $row->csp,
                    'seeds' => $row->seeds,
                    'viability' => $row->viability,
                ])
        )->keyBy('csp');
        $viabilityReviewRows = $currentViability
            ->filter(fn (array $current, string $csp): bool => $historicViability->has($csp)
                && $this->isViabilityOutlier($current['rate'], $historicViability->get($csp)))
            ->mapWithKeys(function (array $current, string $csp) use ($rows): array {
                $row = $rows->first(fn ($row): bool => trim((string) $row->csp) === $csp
                    && in_array((string) $row->code, ['1', '2'], true)
                    && is_numeric($row->seeds) && (float) $row->seeds > 0
                    && is_numeric($row->viability));

                return $row ? [(int) $row->id => true] : [];
            });

        $activeRecordIds = [];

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
            $viabilityOutlier = $viabilityReviewRows->has((int) $row->id);

            if (! $newToTrap && ! $outOfSeason && ! $uncertain && ! $viabilityOutlier) {
                continue;
            }

            $activeRecordIds[] = (int) $row->id;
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
            }
            if ($viabilityOutlier) {
                $currentRate = $currentViability->get($csp)['rate'];
                $historicRate = $historicViability->get($csp);
                $reasons[] = sprintf(
                    '本週成熟種子活性率 %.1f%%，與歷史每週平均 %.1f%% 相差超過 10 個百分點',
                    $currentRate * 100,
                    $historicRate * 100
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
            if ($item->wasRecentlyCreated || $item->status === 'pending') {
                $item->update(['requires_species_photo' => $uncertain]);
            }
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

    public function recordAdminChange(FsSeedsRecord1 $row, array $before, array $after, string $actor): FsSeedsReviewItem
    {
        $changedFields = collect(array_unique(array_merge(array_keys($before), array_keys($after))))
            ->filter(fn (string $field): bool => (string) ($before[$field] ?? '') !== (string) ($after[$field] ?? ''));
        $deleted = ! empty($after['admin_deleted']);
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
            'description' => '管理員指定人工審核',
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

    private function weeklyViabilityRates(Collection $rows): Collection
    {
        return $rows
            ->filter(fn ($row): bool => trim((string) $row->csp) !== ''
                && is_numeric($row->seeds) && (float) $row->seeds > 0
                && is_numeric($row->viability))
            ->groupBy(fn ($row): string => (string) $row->census.'|'.trim((string) $row->csp))
            ->map(function (Collection $group): array {
                $seeds = (float) $group->sum(fn ($row): float => (float) $row->seeds);
                $viability = (float) $group->sum(fn ($row): float => (float) $row->viability);

                return [
                    'csp' => trim((string) $group->first()->csp),
                    'rate' => $viability / $seeds,
                ];
            })->values();
    }

    private function isViabilityOutlier(float $currentRate, float $historicRate): bool
    {
        return abs($currentRate - $historicRate) > self::VIABILITY_RATE_TOLERANCE;
    }
}
