<?php

namespace App\Http\Livewire\Fushan;

use Livewire\Component;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

use App\Models\FsSeedlingSlrecord1;

class SeedlingUpdatebackdata extends Component
{
    public $user;
    public $site;
    public $censusPeriods = [];
    public $trap = '';
    public $tag = '';
    public $go = '';
    public $type = '';
    public $from = '';
    public $updateTag = '';
    public $dataNote = '';
    public $updateMtag = '';
    public $dataNoteType = '';
    public $finishnote = '';
    public $goto = '';
    public array $taglist = [];
    public int $alternoteCount = 0;
    public int $workCount = 0;
    public array $csplist = [];
    public array $workRows = [];
    public array $identityRows = [];
    public array $masterRows = [];

    private function seedlingStemBranchColumn(): ?string
    {
        if (Schema::connection('mysql3')->hasColumn('seedling_stems', 'branch')) {
            return 'branch';
        }

        if (Schema::connection('mysql3')->hasColumn('seedling_stems', 'branch_no')) {
            return 'branch_no';
        }

        return null;
    }

    public function mount($user = null, $site = null): void
    {
        abort_unless((int) (auth()->user()?->is_admin ?? 0) === 1, 403);

        $this->user = $user;
        $this->site = $site;

        if (Schema::connection('mysql3')->hasTable('record1')) {
            $this->workCount = FsSeedlingSlrecord1::query()->whereNull('deleted_at')->count();
            $this->alternoteCount = FsSeedlingSlrecord1::query()
                ->whereNull('deleted_at')
                ->where('alternote', '!=', '')
                ->where('alternote_completed', false)
                ->distinct()->count('tag');
        }

        $this->csplist = DB::connection('mysql3')
            ->table('seedling_individuals')
            ->select('csp')
            ->whereNotNull('csp')
            ->distinct()
            ->orderBy('csp')
            ->pluck('csp')
            ->map(fn ($csp) => trim((string) $csp))
            ->filter(fn ($csp) => $csp !== '')
            ->values()
            ->toArray();
    }

    public function alternote(): void
    {
        abort_unless((int) (auth()->user()?->is_admin ?? 0) === 1, 403);

        $this->tag = '';
        $this->taglist = [];
        $this->workRows = [];
        $this->identityRows = [];
        $this->masterRows = [];
        $this->finishnote = '';
        $this->from = 'alternote';
        $this->type = '1';

        $this->trap = '';

        $this->refreshAlternoteTagList();

        if ($this->taglist === []) {
            $this->go = 'no';
            $this->dataNote = '目前沒有特殊修改資料。';
            $this->dataNoteType = 'error';
            return;
        }

        $this->go = 'yes';
        $this->searchTag(0);
    }

    public function indTag(): void
    {
        abort_unless((int) (auth()->user()?->is_admin ?? 0) === 1, 403);

        $tag = strtoupper(trim((string) $this->tag));
        $this->trap = '';
        $this->taglist = [];
        $this->workRows = [];
        $this->identityRows = [];
        $this->masterRows = [];
        $this->finishnote = '';
        $this->from = 'indTag';
        $this->type = '2';

        if ($tag === '') {
            $this->go = 'no';
            $this->dataNote = '請輸入 tag。';
            $this->dataNoteType = 'error';
            return;
        }

        $hasMaster = DB::connection('mysql3')->table('seedling_records')->where('tag', $tag)->exists();
        $hasStem = DB::connection('mysql3')->table('seedling_stems')->where('tag', $tag)->exists();

        if (!$hasMaster && !$hasStem) {
            $this->go = 'no';
            $this->dataNote = '查無此 tag。';
            $this->dataNoteType = 'error';
            return;
        }

        $this->taglist = [$tag];
        $this->go = 'yes';
        $this->loadTag($tag, 'indTag');
    }

    public function searchTag($key): void
    {
        abort_unless((int) (auth()->user()?->is_admin ?? 0) === 1, 403);

        $key = max(0, (int) $key);
        if ($this->taglist === []) {
            $this->go = 'no';
            $this->dataNote = '沒有可修改資料。';
            $this->dataNoteType = 'error';
            return;
        }

        if (!isset($this->taglist[$key])) {
            $key = 0;
            $this->goto = '1';
        }

        $this->loadTag($this->taglist[$key], 'alternote');
    }

    public function nextUnfinished(): void
    {
        abort_unless((int) (auth()->user()?->is_admin ?? 0) === 1, 403);
        $this->refreshAlternoteTagList();
        if ($this->taglist === []) {
            $this->dataNote = '目前沒有特殊修改資料。';
            $this->dataNoteType = 'success';
            return;
        }
        $pending = FsSeedlingSlrecord1::query()->whereNull('deleted_at')
            ->where('alternote', '!=', '')->where('alternote_completed', false)
            ->pluck('tag')->map(fn ($tag) => (string) $tag)->all();
        if ($pending === []) {
            $this->dataNote = '特殊修改已全部完成。';
            $this->dataNoteType = 'success';
            return;
        }
        $current = array_search($this->updateTag, $this->taglist, true);
        $start = $current === false ? 0 : $current + 1;
        $ordered = array_merge(array_slice($this->taglist, $start), array_slice($this->taglist, 0, $start));
        foreach ($ordered as $tag) {
            if (in_array($tag, $pending, true)) {
                $this->go = 'yes';
                $this->type = '1';
                $this->loadTag($tag, 'alternote');
                return;
            }
        }
    }

    #[On('seedlingUpdateSaved')]
    public function refreshAfterSave($data): void
    {
        $tag = $data['tag'] ?? $this->updateTag;
        $from = $data['from'] ?? $this->from;
        $savedNote = (string) ($data['note'] ?? '');
        $savedNoteType = (string) ($data['noteType'] ?? '');

        if ($from === 'alternote') {
            $this->tag = '';
            $this->workRows = [];
            $this->identityRows = [];
            $this->masterRows = [];
            $this->finishnote = '';
            $this->from = 'alternote';
            $this->type = '1';
            $this->trap = '';
            $this->refreshAlternoteTagList();

            if ($this->taglist === []) {
                $this->go = 'no';
                $this->dataNote = '目前沒有特殊修改資料。';
                $this->dataNoteType = 'error';
                return;
            }

            $this->go = 'yes';
            if ($tag !== '' && in_array($tag, $this->taglist, true)) {
                $this->loadTag($tag, 'alternote');
                if ($savedNote !== '') {
                    $this->dataNote = $savedNote;
                    $this->dataNoteType = $savedNoteType;
                }
                return;
            }

            $this->searchTag(0);
            return;
        }

        $this->tag = $tag;
        $this->indTag();
        if ($savedNote !== '') {
            $this->dataNote = $savedNote;
            $this->dataNoteType = $savedNoteType;
        }
    }

    private function refreshAlternoteTagList(): void
    {
        if (!Schema::connection('mysql3')->hasTable('record1')) {
            $this->workCount = 0;
            $this->alternoteCount = 0;
            $this->taglist = [];
            return;
        }
        $this->workCount = FsSeedlingSlrecord1::query()->whereNull('deleted_at')->count();
        $this->alternoteCount = FsSeedlingSlrecord1::query()
            ->whereNull('deleted_at')
            ->where('alternote', '!=', '')
            ->where('alternote_completed', false)
            ->distinct()->count('tag');

        $this->taglist = FsSeedlingSlrecord1::query()
            ->whereNull('deleted_at')
            ->where('alternote', '!=', '')
            ->orderBy('trap')
            ->orderBy('plot')
            ->orderBy('tag')
            ->pluck('tag')
            ->map(fn ($tag) => (string) $tag)
            ->uniqueStrict()
            ->values()
            ->toArray();
    }

    private function loadTag(string $tag, string $from): void
    {
        $this->updateTag = $tag;
        $this->updateMtag = $tag;
        $this->from = $from;
        $this->dataNote = "";
        $this->dataNoteType = "";
        $this->finishnote = "";

        $payload = $this->tagData($tag, $from);

        if ($payload['workRows'] === [] && $payload['identityRows'] === [] && $payload['masterRows'] === []) {
            $this->go = 'no';
            $this->workRows = [];
            $this->identityRows = [];
            $this->masterRows = [];
            $this->dataNote = '查無此 tag。';
            $this->dataNoteType = 'error';
            return;
        }

        $this->updateMtag = (string) ($payload['displayMtag'] ?? $tag);
        $this->workRows = $payload['workRows'];
        $this->identityRows = $payload['identityRows'];
        $this->masterRows = $payload['masterRows'];
        $this->censusPeriods = array_values(array_filter(app(\App\Services\Fushan\SeedlingEntryValidator::class)->censusPeriods(), fn ($period) => $period['valid']));

        if ($from === 'alternote' && $payload['workRows'] === []) {
            $this->dataNote = 'record1 沒有此 tag，僅顯示正式表資料。';
            $this->dataNoteType = 'error';
        }
        if ($from === 'alternote') {
            $formalRows = collect($payload['identityRows'])->merge($payload['masterRows']);
            if ($formalRows->isNotEmpty() && $formalRows->every(fn ($row) => !empty($row['deletion_note']))) {
                $this->dataNote = '無現存其他資料，但有軟刪除資料，可按「顯示已刪除資料」查看。';
                $this->dataNoteType = '';
            }
        }

        $this->dispatch(
            'seedling-update-data',
            tag: $tag,
            workRows: $payload['workRows'],
            identityRows: $payload['identityRows'],
            masterRows: $payload['masterRows'],
            csplist: $this->csplist,
            from: $from,
            censusPeriods: $this->censusPeriods,
        );
    }

    private function tagData(string $tag, string $from = ""): array
    {
        $branchColumn = $this->seedlingStemBranchColumn();
        $branchSelect = $branchColumn
            ? DB::raw('st.`' . $branchColumn . '` as branch')
            : DB::raw('0 as branch');
        $branchOrder = $branchColumn
            ? 'COALESCE(st.`' . $branchColumn . '`, 0)'
            : 'st.tag';

        $formalMtags = DB::connection('mysql3')->table('seedling_stems')->where('tag', $tag)
            ->whereNull('deleted_at')->pluck('mtag');
        if ($formalMtags->isEmpty()) {
            $formalMtags = DB::connection('mysql3')->table('seedling_stems')->where('tag', $tag)->pluck('mtag');
        }
        $mtags = $formalMtags;
        if ($from === 'alternote') {
            $mtags = $mtags->merge(FsSeedlingSlrecord1::query()->where('tag', $tag)->whereNull('deleted_at')->pluck('mtag'));
        }
        if ($mtags->isEmpty()) $mtags = collect([explode('.', $tag)[0]]);
        $mtags = $mtags->map(fn ($mtag) => trim((string) $mtag))
            ->filter(fn ($mtag) => $mtag !== '')->uniqueStrict()->values();

        $displayMtag = (string) ($mtags->first() ?? $tag);

        $relatedTags = collect([$tag])
            ->merge(DB::connection('mysql3')->table('seedling_stems')->whereIn('mtag', $mtags->all())->pluck('tag'));
        if ($from === 'alternote') {
            $relatedTags = $relatedTags->merge(FsSeedlingSlrecord1::query()->whereIn('mtag', $mtags->all())->pluck('tag'));
        }
        $relatedTags = $relatedTags->map(fn ($relatedTag) => strtoupper(trim((string) $relatedTag)))
            ->filter(fn ($relatedTag) => $relatedTag !== '')->uniqueStrict()->values();

        $workRows = $from === 'alternote' ? FsSeedlingSlrecord1::query()
            ->whereIn('tag', $relatedTags->all())->orderBy('mtag')->orderBy('tag')->orderBy('census')
            ->get()->map(fn ($row) => $this->normalizeWorkRow($row->toArray()))->toArray() : [];

        $identityRows = DB::connection("mysql3")
            ->table("seedling_stems as st")
            ->leftJoin("seedling_individuals as i", "st.mtag", "=", "i.mtag")
            ->whereIn("st.mtag", $mtags->all())
            ->select([
                "i.id as individual_id",
                "st.id as stem_id",
                "i.trap",
                "i.plot",
                "st.tag",
                "st.mtag",
                $branchSelect,
                "i.csp",
                "st.ind",
                "st.sprout",
                "i.x",
                "i.y",
                "st.updated_id",
                "st.deleted_at as stem_deleted_at",
                "i.deleted_at as individual_deleted_at",
            ])
            ->orderBy("st.mtag")
            ->orderByRaw($branchOrder)
            ->orderBy("st.tag")
            ->get()
            ->map(fn ($row) => $this->normalizeIdentityRow((array) $row))
            ->toArray();

        $masterRows = DB::connection("mysql3")
            ->table("seedling_records as r")
            ->whereIn("r.tag", $relatedTags->all())
            ->select([
                "r.id as record_id",
                "r.census",
                "r.year",
                "r.month",
                "r.date",
                "r.tag",
                "r.ht",
                "r.cotno",
                "r.leafno",
                "r.note",
                "r.recruit",
                "r.status",
                "r.updated_id",
                "r.deleted_at as record_deleted_at",
            ])
            ->orderBy("r.tag")
            ->orderBy("r.census")
            ->get()
            ->map(fn ($row) => $this->normalizeMasterRow((array) $row))
            ->toArray();

        return compact("workRows", "identityRows", "masterRows", "displayMtag");
    }

    private function normalizeWorkRow(array $row): array
    {
        $row["alternote_completed"] = (bool) ($row["alternote_completed"] ?? false);
        $row["source"] = "work";
        $row["work_id"] = $row["id"] ?? "";
        $row["record_id"] = "";
        $row["individual_id"] = "";
        $row["stem_id"] = "";
        $row["original_tag"] = $row["tag"] ?? "";
        $row["original_mtag"] = $row["mtag"] ?? "";
        $row["original_work_id"] = $row["id"] ?? "";

        return $row;
    }

    private function normalizeIdentityRow(array $row): array
    {
        $deletionNotes = [];
        if (!empty($row["individual_deleted_at"])) {
            $deletionNotes[] = "individual 已被軟刪除";
        }
        if (!empty($row["stem_deleted_at"])) {
            $deletionNotes[] = "stem 已被軟刪除";
        }

        $row["source"] = "identity";
        $row["work_id"] = "";
        $row["record_id"] = "";
        $row["id"] = $row["stem_id"] ?? "";
        $row["alternote"] = "";
        $row["original_tag"] = $row["tag"] ?? "";
        $row["original_mtag"] = $row["mtag"] ?? "";
        $row["original_work_id"] = "";
        $row["deletion_note"] = implode("；", $deletionNotes);

        return $row;
    }

    private function normalizeMasterRow(array $row): array
    {
        $row["source"] = "master";
        $row["work_id"] = "";
        $row["id"] = $row["record_id"] ?? "";
        $row["alternote"] = "";
        $row["original_tag"] = $row["tag"] ?? "";
        $row["original_mtag"] = $row["tag"] ?? "";
        $row["original_work_id"] = "";
        $row["individual_id"] = "";
        $row["stem_id"] = "";
        $row["deletion_note"] = !empty($row["record_deleted_at"])
            ? "record 已被軟刪除"
            : "";

        return $row;
    }

    public function render()
    {
        return view('livewire.fushan.seedling-updatebackdata');
    }
}
