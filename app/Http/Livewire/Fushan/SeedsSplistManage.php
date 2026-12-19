<?php

namespace App\Http\Livewire\Fushan;

use App\Models\FsSeedsSplist;
use App\Models\PlantCatalog\SiteSpecies;
use App\Models\PlantCatalog\TaiwanChecklist;
use App\Services\PlantCatalog\FushanSeedSpeciesService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

// 種子雨名錄管理：維護 fs_seeds.splist，分類資訊以 sp 對應 plant_catalog 福山名錄。
class SeedsSplistManage extends Component
{
    public const SIZES = ['B' => 'B 大種子', 'S' => 'S 小種子'];

    public const FRUITING_HEIGHTS = ['A' => 'A 高於種子網', 'B' => 'B 低於種子網'];

    public $user;

    public string $keyword = '';

    public string $identifiedFilter = '';

    public string $sizeFilter = '';

    public string $fruitingHtFilter = '';

    public string $catalogFilter = '';

    public bool $editorOpen = false;

    public string $editorMode = 'edit';

    public ?int $editingId = null;

    public string $formSp = '';

    public string $formCsp = '';

    public string $formIdentified = 'Y';

    public string $formSize = 'B';

    public string $formFruitingHt = '';

    public string $originalSize = '';

    public string $message = '';

    public function mount($user = null, $site = null): void
    {
        $this->user = $user;
    }

    public function openCreate(string $csp = ''): void
    {
        $this->authorizeAdmin();
        $this->resetEditor();
        $this->editorMode = 'create';
        $this->formFruitingHt = 'A';
        // 由缺漏清單帶入資料中的種類名稱。
        $this->formCsp = trim($csp);
        $this->precheck();
        $this->editorOpen = true;
        $this->dispatch('splist-editor-opened');
    }

    public function openEdit(int $id): void
    {
        $this->authorizeAdmin();
        $this->resetEditor();
        $row = FsSeedsSplist::query()->toBase()->find($id);

        if (! $row) {
            $this->message = '找不到這筆種類。';

            return;
        }

        $this->editorMode = 'edit';
        $this->editingId = $row->id;
        $this->formSp = trim((string) $row->sp);
        $this->formCsp = trim((string) $row->csp);
        $this->formIdentified = trim((string) $row->identified);
        $this->formSize = trim((string) $row->size);
        $this->originalSize = $this->formSize;
        $this->formFruitingHt = trim((string) $row->fruiting_ht);
        $this->editorOpen = true;
        $this->dispatch('splist-editor-opened');
    }

    public function closeEditor(): void
    {
        $this->resetEditor();
        $this->dispatch('splist-editor-closed');
    }

    public function save(): void
    {
        $this->authorizeAdmin();
        $this->message = '';
        $this->editorMode === 'create' ? $this->createRow() : $this->updateRow();
    }

    public function delete(int $id): void
    {
        $this->authorizeAdmin();
        $this->message = '';
        $row = FsSeedsSplist::query()->find($id);

        if (! $row) {
            $this->message = '找不到這筆種類。';

            return;
        }

        $usage = $this->fulldataCount(trim((string) $row->csp));
        if ($usage > 0) {
            $this->message = "{$row->csp} 已用於 {$usage} 筆正式資料，不可刪除。";

            return;
        }

        $row->delete();
        $this->resetEditor();
        $this->dispatch('splist-editor-closed');
        $this->message = "{$row->csp}（{$row->sp}）已刪除。";
    }

    public function render()
    {
        $rows = $this->rows();

        return view('livewire.fushan.seeds-splist-manage', [
            'rows' => $this->filter($rows),
            'total' => $rows->count(),
            'unlisted' => (new FushanSeedSpeciesService)->unlistedInData(),
            'sizes' => self::SIZES,
            'fruitingHeights' => self::FRUITING_HEIGHTS,
            'checklistPreview' => $this->editorMode === 'create' ? $this->checklistFor(trim($this->formCsp)) : null,
            'siteSpecies' => $this->editorMode === 'create' ? $this->siteSpeciesByName(trim($this->formCsp)) : null,
        ]);
    }

    /**
     * splist 全部列，附上 plant_catalog 對應；一般種類依 sp 排序，UNK 與 nothing 排最後。
     */
    public function rows(): Collection
    {
        $catalog = SiteSpecies::query()->fushan()->withChecklistTaxonomy()->get()->keyBy('spcode');
        $fulldataCounts = DB::connection('mysql2')->table('fulldata')
            ->select('csp', DB::raw('count(*) as total'))
            ->groupBy('csp')
            ->get()
            ->mapWithKeys(fn ($row) => [trim((string) $row->csp) => (int) $row->total]);

        // toBase()：updated_at 為字串欄位，避免 Eloquent 依 timestamps 轉換空值。
        return FsSeedsSplist::query()->toBase()->get()->map(function ($row) use ($catalog, $fulldataCounts) {
            $sp = trim((string) $row->sp);
            $csp = trim((string) $row->csp);
            $species = $catalog->get($sp);

            return [
                'id' => $row->id,
                'csp' => $csp,
                'sp' => $sp,
                'fulldata_count' => $fulldataCounts->get($csp, 0),
                'identified' => trim((string) $row->identified),
                'size' => trim((string) $row->size),
                'fruiting_ht' => trim((string) $row->fruiting_ht),
                'linked' => $species !== null,
                'tai2_code' => $species?->code,
                'catalog_csp' => $species?->csp,
                'chfamily' => $species?->chapgfamily,
                'family' => $species?->apgfamily,
                'full_name' => $species?->full_name,
                'group' => $this->sortGroup($sp),
            ];
        })->sortBy([['group', 'asc'], ['sp', 'asc']])->values();
    }

    private function filter(Collection $rows): Collection
    {
        $keyword = mb_strtolower(trim($this->keyword));

        return $rows->filter(function (array $row) use ($keyword): bool {
            if ($keyword !== '') {
                $haystack = mb_strtolower(implode(' ', [$row['csp'], $row['sp'], $row['catalog_csp'], $row['full_name'], $row['chfamily'], $row['family'], $row['tai2_code']]));
                if (! str_contains($haystack, $keyword)) {
                    return false;
                }
            }

            if ($this->identifiedFilter !== '' && $row['identified'] !== $this->identifiedFilter) {
                return false;
            }

            if ($this->sizeFilter !== '' && $row['size'] !== $this->sizeFilter) {
                return false;
            }

            if ($this->fruitingHtFilter === 'none') {
                if ($row['fruiting_ht'] !== '') {
                    return false;
                }
            } elseif ($this->fruitingHtFilter !== '' && $row['fruiting_ht'] !== $this->fruitingHtFilter) {
                return false;
            }

            return match ($this->catalogFilter) {
                'linked' => $row['linked'],
                'unlinked' => ! $row['linked'],
                default => true,
            };
        })->values();
    }

    public function updatedFormCsp(): void
    {
        $this->precheck();
    }

    public function updatedFormSp(): void
    {
        $this->precheck();
    }

    /**
     * 輸入中即時預檢中名與 sp 是否重複，並清除前次送出的過時錯誤。
     */
    private function precheck(): void
    {
        if ($this->editorMode !== 'create') {
            return;
        }

        $this->resetErrorBag(['formCsp', 'formSp']);
        foreach ($this->createConflicts($this->resolvedCreateSp()) as $field => $message) {
            $this->addError($field, $message);
        }
    }

    private function resolvedCreateSp(): string
    {
        $site = $this->siteSpeciesByName(trim($this->formCsp));

        return $site !== null ? trim((string) $site->spcode) : strtoupper(trim($this->formSp));
    }

    private function createConflicts(string $sp): array
    {
        $csp = trim($this->formCsp);
        $errors = [];

        if ($csp !== '' && FsSeedsSplist::query()->where('csp', $csp)->exists()) {
            $errors['formCsp'] = "中名 {$csp} 已在名錄中。";
        }

        if ($sp === '') {
            return $errors;
        }

        if (FsSeedsSplist::query()->where('sp', $sp)->exists()) {
            $errors['formSp'] = "sp {$sp} 已在名錄中。";
        } elseif ($this->siteSpeciesByName($csp) === null
            && ($other = SiteSpecies::query()->fushan()->where('spcode', $sp)->first())) {
            $errors['formSp'] = "sp {$sp} 在福山名錄的中名為「{$other->csp}」，請確認中名或改用其他 sp。";
        }

        return $errors;
    }

    private function createRow(): void
    {
        // 以中名為準：福山名錄已有此中名時直接使用其 sp，否則手動輸入 sp。
        $this->formCsp = trim($this->formCsp);
        $this->formSp = $this->resolvedCreateSp();

        $this->resetErrorBag();
        $this->validate([
            'formCsp' => ['required', 'string', 'max:50'],
            'formSp' => ['required', 'string', 'max:10'],
        ] + $this->settingRules(), $this->validationMessages(), $this->attributeNames());

        if (($conflicts = $this->createConflicts($this->formSp)) !== []) {
            foreach ($conflicts as $field => $message) {
                $this->addError($field, $message);
            }

            return;
        }

        // splist 沒有 created_at，不經 Eloquent timestamps。
        FsSeedsSplist::query()->insert($this->settingValues() + [
            'csp' => $this->formCsp,
            'sp' => $this->formSp,
        ]);

        $backfilled = $this->backfillFulldata($this->formCsp, $this->formSp, $this->formIdentified);
        $this->message = "{$this->formCsp}（{$this->formSp}）已新增。"
            .($backfilled > 0 ? "已回填 {$backfilled} 筆正式資料的 sp 與 identified。" : '');
        $this->resetEditor(keepMessage: true);
        $this->dispatch('splist-editor-closed');
    }

    private function updateRow(): void
    {
        $row = FsSeedsSplist::query()->find($this->editingId);

        if (! $row) {
            $this->message = '找不到這筆種類。';

            return;
        }

        $this->validate($this->settingRules(), $this->validationMessages(), $this->attributeNames());

        FsSeedsSplist::query()->whereKey($row->id)->update($this->settingValues());
        $this->message = "{$row->csp}（{$row->sp}）已儲存。";
        $this->resetEditor(keepMessage: true);
        $this->dispatch('splist-editor-closed');
    }

    private function settingRules(): array
    {
        // 歷史值 NA 可維持不動，但不可新設。
        $sizes = array_keys(self::SIZES);
        if ($this->editorMode === 'edit' && $this->originalSize !== '' && ! in_array($this->originalSize, $sizes, true)) {
            $sizes[] = $this->originalSize;
        }

        return [
            'formIdentified' => ['required', 'in:Y,N'],
            'formSize' => ['required', 'in:'.implode(',', $sizes)],
            'formFruitingHt' => ['nullable', 'in:'.implode(',', array_keys(self::FRUITING_HEIGHTS))],
        ];
    }

    private function settingValues(): array
    {
        return [
            'identified' => $this->formIdentified,
            'size' => $this->formSize,
            'fruiting_ht' => $this->formFruitingHt === '' ? null : $this->formFruitingHt,
            'updated_id' => $this->userName(),
            'updated_at' => now()->toDateTimeString(),
        ];
    }

    private function validationMessages(): array
    {
        return [
            'required' => ':attribute 不得為空白。',
            'max' => ':attribute 最多 :max 字。',
            'in' => ':attribute 的選項不正確。',
        ];
    }

    private function attributeNames(): array
    {
        return [
            'formSp' => 'sp',
            'formCsp' => '中名',
            'formIdentified' => '已鑑定',
            'formSize' => '種子大小',
            'formFruitingHt' => '結果高度',
        ];
    }

    private function siteSpeciesByName(string $csp): ?SiteSpecies
    {
        if ($csp === '') {
            return null;
        }

        return SiteSpecies::query()->fushan()->where('csp', $csp)->orderBy('spcode')->first();
    }

    /**
     * 台灣物種名錄：福山名錄有此中名且有分類代碼時以代碼對應；否則以中名比對（含臺／台寫法），同名多列優先 active。
     */
    private function checklistFor(string $csp): ?TaiwanChecklist
    {
        if ($csp === '') {
            return null;
        }

        $code = trim((string) $this->siteSpeciesByName($csp)?->code);
        if ($code !== '' && $code !== 'NA' && ($item = TaiwanChecklist::query()->where('spcode', $code)->first())) {
            return $item;
        }

        $names = array_unique([$csp, str_replace('臺', '台', $csp), str_replace('台', '臺', $csp)]);

        return TaiwanChecklist::query()->whereIn('chname', $names)
            ->orderByRaw("CASE WHEN spcode_status = 'active' THEN 0 ELSE 1 END")
            ->orderBy('spcode')
            ->first();
    }

    private function fulldataCount(string $csp): int
    {
        return DB::connection('mysql2')->table('fulldata')->where('csp', $csp)->count();
    }

    /**
     * 新增名錄後回填既有正式資料的 sp、identified，並依 census 寫入 fixlog。
     */
    private function backfillFulldata(string $csp, string $sp, string $identified): int
    {
        $db = DB::connection('mysql2');

        return $db->transaction(function () use ($db, $csp, $sp, $identified): int {
            $rows = $db->table('fulldata')->where('csp', $csp)
                ->where(fn ($query) => $query->where('sp', '<>', $sp)->orWhere('identified', '<>', $identified)->orWhereNull('sp'))
                ->get(['id', 'census']);
            if ($rows->isEmpty()) {
                return 0;
            }

            $db->table('fulldata')->whereIn('id', $rows->pluck('id'))->update(['sp' => $sp, 'identified' => $identified]);
            $now = now()->toDateTimeString();
            $db->table('fixlog')->insert($rows->groupBy('census')->map(fn ($group, $census) => [
                'type' => 'update',
                'census' => $census,
                'descript' => json_encode(['splist_backfill' => $csp, 'sp' => $sp, 'identified' => $identified, 'rows' => $group->count()], JSON_UNESCAPED_UNICODE),
                'updated_id' => $this->userName(),
                'updated_at' => $now,
            ])->values()->all());

            return $rows->count();
        });
    }

    private function sortGroup(string $sp): int
    {
        $upper = strtoupper($sp);

        return match (true) {
            $upper === 'NOTHING' => 3,
            str_starts_with($upper, 'UNK') => 2,
            default => 1,
        };
    }

    private function resetEditor(bool $keepMessage = false): void
    {
        $message = $this->message;
        $this->reset(['editorOpen', 'editorMode', 'editingId', 'formSp', 'formCsp', 'formIdentified', 'formSize', 'formFruitingHt', 'originalSize', 'message']);
        $this->resetValidation();
        if ($keepMessage) {
            $this->message = $message;
        }
    }

    private function authorizeAdmin(): void
    {
        abort_unless((bool) Auth::user()?->is_admin, 403);
    }

    private function userName(): string
    {
        return $this->user ?: (Auth::user()?->account ?? Auth::user()?->name ?? 'system');
    }
}
