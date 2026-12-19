<?php

namespace App\Services\PlantCatalog;

use App\Models\FsSeedsSplist;
use App\Models\PlantCatalog\SiteSpecies;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FushanSeedSpeciesService
{
    /**
     * Seed-rain settings remain in fs_seeds.splist. For identified species,
     * site csp/spcode and all taxonomy are supplied by plant_catalog.
     */
    public function rows(): Collection
    {
        $catalog = SiteSpecies::query()
            ->fushan()
            ->withChecklistTaxonomy()
            ->get()
            ->keyBy('spcode');

        return FsSeedsSplist::query()->get()->map(function ($setting) use ($catalog) {
            $row = $setting->toArray();
            $species = $catalog->get(trim((string) $setting->sp));

            if ($species !== null) {
                $row['csp'] = $species->csp;
                $row['sp'] = $species->spcode;
                $row['canonical_name'] = $species->now_simname;
                $row['full_name'] = $species->full_name;
                $row['family'] = $species->apgfamily;
                $row['chfamily'] = $species->chapgfamily;
                $row['genus'] = $species->genus;
                $row['growth_form'] = $species->life_form;
            }

            return $row;
        });
    }

    public function keyedByCsp(): array
    {
        return $this->rows()->keyBy('csp')->all();
    }

    public function cspList(): array
    {
        return $this->rows()->pluck('csp')->filter()->values()->all();
    }

    /**
     * fulldata 或 record1 已使用、但不在名錄的種類（不含空白與 nothing）。
     * 名錄名稱包含 splist.csp 與植物名錄覆寫後的 csp。
     */
    public function unlistedInData(): Collection
    {
        $listed = FsSeedsSplist::query()->pluck('csp')
            ->merge($this->cspList())
            ->map(fn ($csp) => trim((string) $csp))
            ->filter()
            ->flip();
        $counts = fn (string $table) => DB::connection('mysql2')->table($table)
            ->select('csp', DB::raw('count(*) as total'))
            ->groupBy('csp')
            ->get()
            ->mapWithKeys(fn ($row) => [trim((string) $row->csp) => (int) $row->total]);
        $fulldata = $counts('fulldata');
        $record1 = $counts('record1');

        return $fulldata->keys()->merge($record1->keys())->unique()
            ->reject(fn (string $csp) => $csp === '' || $csp === 'nothing' || $listed->has($csp))
            ->sort()
            ->values()
            ->map(fn (string $csp) => [
                'csp' => $csp,
                'fulldata' => $fulldata->get($csp, 0),
                'record1' => $record1->get($csp, 0),
            ]);
    }
}
