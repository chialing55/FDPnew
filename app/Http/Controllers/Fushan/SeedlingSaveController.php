<?php

namespace App\Http\Controllers\Fushan;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Log;
// use Illuminate\Support\Facades\Input;
use App\Http\Controllers\Controller;

use App\Services\Fushan\SeedlingImportService;
use App\Services\Fushan\SeedlingRenumberingService;
use App\Models\FsSeedlingCov;
use App\Models\FsSeedlingSlcov1;
use App\Models\FsSeedlingSlcov2;
use App\Models\FsSeedlingSlrecord1;
use App\Models\FsSeedlingSlrecord2;
use App\Models\FsSeedlingSlroll1;
use App\Models\FsSeedlingSlroll2;
use App\Models\PlantCatalog\SiteSpecies;

use App\Services\Fushan\SeedlingEntryValidator;
use App\Services\Fushan\SeedlingMainStemService;

use App\Jobs\SeedlingAddButton;
use App\Support\ResolvesActorAccount;

//小苗資料輸入後的所有儲存與刪除

class SeedlingSaveController extends Controller
{
    use ResolvesActorAccount;
    private ?array $spcodeByCsp = null;
    private function noteTypeFromMessage(string $message, bool $hasError = false): string
    {
        if ($message === '') {
            return '';
        }

        return $hasError ? 'error' : 'success';
    }

    private function noteField(string $name, string $message, bool $hasError = false): array
    {
        return [
            $name => $message,
            $name . '_type' => $this->noteTypeFromMessage($message, $hasError),
        ];
    }

    private function previousSeedlingRows(string $tag)
    {
        return DB::connection('mysql3')
            ->table('seedling_records as r')
            ->join('seedling_stems as st', 'r.tag', '=', 'st.tag')
            ->join('seedling_individuals as i', 'st.mtag', '=', 'i.mtag')
            ->where('st.tag', 'like', $tag)
            ->orderBy('r.census', 'DESC')
            ->select([
                'r.id',
                'r.census',
                'r.year',
                'r.month',
                DB::raw("COALESCE(DATE_FORMAT(r.date, '%Y-%m-%d'), '0000-00-00') as date"),
                'i.trap',
                'i.plot',
                'st.tag',
                'st.mtag',
                'i.csp',
                'r.ht',
                'r.cotno',
                'r.leafno',
                'st.ind',
                DB::raw("COALESCE(r.note, '') as note"),
                'r.recruit',
                'r.status',
                'st.sprout',
                'i.x',
                'i.y',
            ])
            ->get()
            ->map(fn ($value) => (array) $value);
    }

    private function quoteIdentifier(string $identifier): string
    {
        return "`" . str_replace("`", "``", $identifier) . "`";
    }

    private function activeRowsWhereClause(string $table, string $alias): ?string
    {
        if (!Schema::connection("mysql3")->hasColumn($table, "deleted_at")) {
            return null;
        }

        return $alias . "." . $this->quoteIdentifier("deleted_at") . " IS NULL";
    }

    private function collectAffectedSeedlingTags(array ...$rowGroups): array
    {
        $tags = collect();
        $mtags = collect();

        foreach ($rowGroups as $rows) {
            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }

                foreach (["tag", "original_tag"] as $key) {
                    $value = strtoupper(trim((string) ($row[$key] ?? "")));
                    if ($value !== "") {
                        $tags->push($value);
                    }
                }

                foreach (["mtag", "original_mtag"] as $key) {
                    $value = trim((string) ($row[$key] ?? ""));
                    if ($value !== "") {
                        $mtags->push($value);
                    }
                }
            }
        }

        $mtagValues = $mtags->uniqueStrict()->values()->all();
        if ($mtagValues !== []) {
            DB::connection("mysql3")
                ->table("seedling_stems")
                ->whereIn("mtag", $mtagValues)
                ->pluck("tag")
                ->each(fn ($tag) => $tags->push(strtoupper(trim((string) $tag))));
        }

        return $tags
            ->map(fn ($tag) => strtoupper(trim((string) $tag)))
            ->filter(fn ($tag) => $tag !== "")
            ->uniqueStrict()
            ->values()
            ->all();
    }

    public function getTableInstance($entry)
    {
        if ($entry == '1') {
            return new FsSeedlingSlrecord1;
        } else {
            return new FsSeedlingSlrecord2;
        }
    }

    public function getTableInstanceCov($entry)
    {
        if ($entry == '1') {
            return new FsSeedlingSlcov1;
        } else {
            return new FsSeedlingSlcov2;
        }
    }

    public function getTableInstanceRoll($entry)
    {
        if ($entry == '1') {
            return new FsSeedlingSlroll1;
        } else {
            return new FsSeedlingSlroll2;
        }
    }

    private function entryGridError(int $row, array $data, string $message, string $fallback = 'date'): array
    {
        $field = $fallback;
        if (str_contains($message, '空白') || str_contains($message, '不完整')) {
            foreach (['date', 'plot', 'tag', 'csp', 'ht', 'leafno', 'cov', 'canopy'] as $required) {
                if (array_key_exists($required, $data) && trim((string) $data[$required]) === '') {
                    $field = $required;
                    break;
                }
            }
        }
        foreach (['日期' => 'date', '覆蓋度' => 'cov', '光度' => 'canopy', '長度' => 'ht', '子葉' => 'cotno', '真葉' => 'leafno', '葉片' => 'leafno', '狀態' => 'status', '種類' => 'csp', 'Tag' => 'tag', 'Plot' => 'plot', '位置' => 'x'] as $label => $candidate) {
            if (str_contains($message, $label)) {
                $field = $candidate;
                break;
            }
        }

        if (preg_match('/^([a-z]+) /', $message, $match) && array_key_exists($match[1], $data)) {
            $field = $match[1];
        }

        return ['row' => $row, 'field' => $field, 'code' => 'validation', 'message' => strip_tags($message)];
    }

    public function getRedata($entry, $trap)
    {
        //存檔後都需重新產生資料
        $table = $this->getTableInstance($entry);

        $redata = $table::where('trap', 'like', $trap)->orderBy('plot', 'asc')->orderBy('tag', 'asc')->get();

        $ob_redata = new SeedlingAddButton;
        $redata = $ob_redata->addbutton($redata, $entry);

        return $redata;
    }

    //輸入完成後檢查
    public function finishnote(Request $request, $entry)
    {

        $tablecov = $this->getTableInstanceCov($entry);
        $table = $this->getTableInstance($entry);
        $tableroll = $this->getTableInstanceRoll($entry);
        $errors = app(SeedlingEntryValidator::class)->survey(
            $tablecov::query()->orderBy('trap')->orderBy('plot')->get(),
            $table::query()->orderBy('trap')->orderBy('plot')->orderBy('tag')->get(),
            $tableroll::query()->orderBy('trap')->orderBy('plot')->orderBy('tag')->get(),
            $table,
        );
        $pass = $errors === [] ? '1' : '0';
        $finishnote = $errors === [] ? '輸入完成' : '尚有 ' . count($errors) . ' 筆資料未通過檢查，請修正後重新儲存。';

        return [
            'result' => 'ok',
            'pass' => $pass,
            'errors' => $errors,
            ...$this->noteField('finishnote', $finishnote, $pass !== '1'),
        ];
    }
    //地被資料儲存
    public function savecov(Request $request)
    {
        $user = $this->actorAccount($request);

        $data_all = request()->all();
        // print_r($savecov);
        $savecov = $data_all['data'];
        $entry = $data_all['entry'];

        $covsavenote = '';
        $hasCovError = false;

        $tablecov = $this->getTableInstanceCov($entry);

        for ($i = 0; $i < count($savecov); $i++) {

            if ($savecov[$i]['date'] == '') {
                $savecov[$i]['date'] = '0000-00-00';
            }
            $check = app(SeedlingEntryValidator::class)->environment($savecov[$i]);
            if ($check['pass'] !== '1') {
                $covsavenote = $check['datasavenote'];
                $hasCovError = true;
                break;
            } else {

                $tablecov::where('id', $savecov[$i]['id'])->update(['cov' => $savecov[$i]['cov'], 'date' => $savecov[$i]['date'], 'canopy' => $savecov[$i]['canopy'], 'note' => $savecov[$i]['note'], 'updated_id' => $user]);
                //重新下載資料

                $covsavenote = '已儲存環境資料';
            }
        }

        return [
            'result' => 'ok',
            'errors' => $hasCovError ? [$this->entryGridError($i, $savecov[$i], $covsavenote)] : [],
            'covs' => $tablecov::where('trap', $savecov[0]['trap'])->orderBy('plot')->get(),
            // 'covs' => $slcov,
            ...$this->noteField('covsavenote', $covsavenote, $hasCovError),

        ];
    }

    //小苗後端資料修改
    public function saveupdate(Request $request)
    {
        abort_unless((int) ($request->user()?->is_admin ?? 0) === 1, 403);

        $payload = $request->all();
        $workRows = $payload['workRows'] ?? [];
        $identityRows = $payload['identityRows'] ?? [];
        $masterRows = $payload['masterRows'] ?? [];
        $individualRows = $payload['individualRows'] ?? [];
        $user = $this->actorAccount($request);
        $from = (string) ($payload['from'] ?? '');
        $currentTag = (string) ($payload['tag'] ?? '');

        if (!is_array($workRows) || !is_array($identityRows) || !is_array($masterRows) || !is_array($individualRows)) {
            return [
                'result' => 'error',
                'datasavenote' => '資料格式錯誤。',
                'datasavenote_type' => 'error',

            ];
        }

        $request->validate([
            'tag' => ['required', 'string'],
            'workRows.*.alternote_completed' => ['sometimes', 'required', 'boolean'],
        ]);
        if ($from !== 'alternote') {
            $workRows = [];
        }

        $savedTag = $currentTag;
        $updatedAt = now()->toDateTimeString();

        $errorContext = null;
        try {
            DB::connection('mysql3')->transaction(function () use ($workRows, $identityRows, $masterRows, $individualRows, $user, $updatedAt, $currentTag, $from, &$savedTag, &$errorContext) {
            $this->assertSeedlingUpdateScope($individualRows, $identityRows, $masterRows, $workRows, $currentTag, $from);
            $renumbering = app(SeedlingRenumberingService::class);
            $plan = $renumbering->plan($individualRows, $identityRows, $currentTag);
            // 儲存後需同步整併表的植株：目前查詢的植株，以及改號的來源與目標。
            $mtags = DB::connection('mysql3')->table('seedling_stems')->where('tag', $currentTag)->whereNull('deleted_at')->pluck('mtag')
                ->merge(DB::connection('mysql3')->table('seedling_individuals')->where('mtag', $currentTag)->whereNull('deleted_at')->pluck('mtag'))
                ->merge(collect($plan['individuals'])->flatMap(fn ($item) => [$item['old']->mtag, $item['mtag']]))
                ->merge(collect($plan['stems'])->flatMap(fn ($item) => [$item['old']->mtag, $item['mtag']]))
                ->unique()->values()->all();
            // 驗證以 sprout 辨識主幹，因此先校正再檢查。
            $analysis = app(SeedlingImportService::class);
            $analysis->normalizeSprout($mtags);
            $newRecords = $this->prepareSeedlingNewRecords($masterRows, $currentTag, $errorContext);
            $validateRecordIds = [];
            $validateRelatedIds = [];
            $completions = [];
            $workIds = collect($workRows)->filter(fn ($row) => is_array($row))
                ->map(fn ($row) => $row['work_id'] ?? $row['id'] ?? null)->filter()->all();
            $workSources = $workIds === [] ? collect() : DB::connection('mysql3')->table('record1')->whereIn('id', $workIds)
                ->whereNull('deleted_at')->lockForUpdate()->get()->keyBy('id');
            $completionSources = $workSources->isEmpty() ? collect() : DB::connection('mysql3')->table('record1')->whereIn('tag', $workSources->pluck('tag')->all())
                ->whereNull('deleted_at')->get(['id', 'tag'])->groupBy('tag');
            $workValidation = [];
            $workCensus = null;
            foreach ($workRows as $index => $row) {
                $errorContext = "workRows.$index";
                if (!is_array($row)) continue;
                $workId = $row['work_id'] ?? $row['id'] ?? null;
                $source = $workSources->get($workId);
                if (!$source && $workId) continue;
                $fields = ['year', 'month', 'date', 'trap', 'plot', 'tag', 'mtag', 'csp', 'ht', 'cotno', 'leafno',
                    'ind', 'recruit', 'status', 'sprout', 'x', 'y', 'note', 'alternote'];
                $values = $this->onlySeedlingUpdateFields($row, $fields);
                $textRules = ['note' => ['nullable', 'string', 'max:255'], 'alternote' => ['nullable', 'string']];
                validator($values, $textRules)->validate();
                if (!$source) {
                    // 年月為畫面預帶值；完全未填的新增列不寫入。
                    $filled = collect($values)->except(['year', 'month'])
                        ->contains(fn ($value) => $value !== null && trim((string) $value) !== '');
                    if (!$filled) continue;
                    if ($workCensus === null) {
                        $periods = DB::connection('mysql3')->table('record1')->whereNull('deleted_at')
                            ->select('census')->distinct()->get();
                        if ($periods->count() !== 1 || (int) $periods->first()->census < 1) {
                            throw new \DomainException('record1 的工作期次不唯一或無效，無法新增資料。');
                        }
                        $workCensus = (int) $periods->first()->census;
                    }
                    foreach (['cotno', 'ind'] as $field) {
                        if (($values[$field] ?? '') === '') $values[$field] = null;
                    }
                    validator($values, $this->seedlingWorkRules())->validate();
                    $values['census'] = $workCensus;
                    $values['note'] = $values['note'] ?? '';
                    $values['alternote'] = $values['alternote'] ?? '';
                    $values['alternote_completed'] = trim((string) $values['alternote']) !== '' && (bool) ($row['alternote_completed'] ?? false);
                    $values['updated_id'] = $user;
                    $values['updated_at'] = $updatedAt;
                    if (Schema::connection('mysql3')->hasColumn('record1', 'created_at')) $values['created_at'] = $updatedAt;
                    $newId = DB::connection('mysql3')->table('record1')->insertGetId($values);
                    $workValidation[$newId] = ['index' => $index,
                        'source' => (object) ['mtag' => $values['mtag'] ?? '', 'census' => $workCensus],
                        'changes' => ['tag' => $values['tag'] ?? '']];
                    continue;
                }
                $originalTag = (string) $source->tag;
                $changes = collect($values)->filter(fn ($value, $field) => (string) ($source->{$field} ?? '') !== (string) ($value ?? ''))->all();
                if ($changes !== []) {
                    DB::connection('mysql3')->table('record1')->where('id', $workId)
                        ->update($changes + ['updated_id' => $user, 'updated_at' => $updatedAt]);
                }
                if (array_diff(array_keys($changes), ['note', 'alternote']) !== []) {
                    $workValidation[$workId] = ['index' => $index, 'source' => $source, 'changes' => $changes];
                }
                if ($originalTag === $currentTag && isset($changes['tag'])) $savedTag = (string) $changes['tag'];
                if (!array_key_exists('alternote_completed', $row) || trim((string) ($values['alternote'] ?? $source->alternote)) === '') continue;
                $value = (bool) $row['alternote_completed'];
                if (isset($completions[$originalTag]) && $completions[$originalTag]['value'] !== $value) {
                    throw new \DomainException('同一分支的特殊修改完成狀態必須一致。');
                }
                $completions[$originalTag] = [
                    'value' => $value,
                    'ids' => $completionSources->get($originalTag, collect())->pluck('id')->all(),
                ];
            }
            $this->validateSeedlingWorkUpdates($workValidation, $errorContext);
            $errorContext = null;
            foreach ($individualRows as $index => $row) {
                $errorContext = "individualRows.$index";
                if (!is_array($row) || empty($row['individual_id'])) {
                    continue;
                }
                $individual = DB::connection('mysql3')->table('seedling_individuals')
                    ->where('id', $row['individual_id'])->first();
                if (!$individual || $individual->deleted_at !== null) {
                    continue;
                }
                $values = $this->onlySeedlingUpdateFields($row, ['trap', 'plot', 'csp', 'x', 'y']);
                if (Schema::connection('mysql3')->hasColumn('seedling_individuals', 'spcode')
                    && array_key_exists('csp', $values)) {
                    $values['spcode'] = $this->spcodeForCsp($values['csp']);
                }
                $changedValues = $this->changedSeedlingUpdateFields('seedling_individuals', $individual->id, $values);
                if ($changedValues !== []) {
                    $validation = app(SeedlingEntryValidator::class)->managementIndividual(array_merge((array) $individual, $values));
                    if ($validation['pass'] !== '1') {
                        $errorContext .= empty($validation['field']) ? '' : '.'.$validation['field'];
                        throw new \DomainException($validation['datasavenote']);
                    }
                    $this->updateChangedSeedlingRow('seedling_individuals', $individual->id, $changedValues, $user, $updatedAt);
                }
                $workValues = $this->onlySeedlingUpdateFields($changedValues, ['trap', 'plot', 'csp', 'x', 'y']);
                if ($from === 'alternote' && $workValues !== []) {
                    DB::connection('mysql3')->table('record1')->where('mtag', $individual->mtag)->whereNull('deleted_at')
                        ->update(array_merge($workValues, ['updated_id' => $user]));
                }
            }

            foreach ($masterRows as $index => $row) {
                $errorContext = "masterRows.$index";
                if (!is_array($row)) {
                    continue;
                }

                $recordId = $row["record_id"] ?? $row["id"] ?? null;
                if (!$recordId || !DB::connection('mysql3')->table('seedling_records')->where('id', $recordId)->whereNull('deleted_at')->exists()) {
                    continue;
                }

                $recordUpdate = $this->onlySeedlingUpdateFields($row, [
                    "date", "ht", "cotno", "leafno",
                    "recruit", "status", "note",
                ]);
                validator($recordUpdate, ['note' => ['nullable', 'string', 'max:255']])->validate();
                $recordChanges = $this->changedSeedlingUpdateFields('seedling_records', $recordId, $recordUpdate);
                if ($recordChanges !== []) {
                    if (array_intersect(array_keys($recordChanges), ['date', 'ht', 'cotno', 'leafno', 'recruit', 'status']) !== []) $validateRecordIds[] = $recordId;
                    if (array_intersect(array_keys($recordChanges), ['ht', 'status']) !== []) $validateRelatedIds[] = $recordId;
                    $this->updateChangedSeedlingRow('seedling_records', $recordId, $recordUpdate, $user, $updatedAt);
                }
            }

            foreach ($newRecords as $record) {
                $record['updated_id'] = $user;
                $record['updated_at'] = $updatedAt;
                if (Schema::connection('mysql3')->hasColumn('seedling_records', 'created_at')) {
                    $record['created_at'] = $updatedAt;
                }
                $newId = DB::connection('mysql3')->table('seedling_records')->insertGetId($record);
                $validateRecordIds[] = $newId;
                $validateRelatedIds[] = $newId;
            }

            $this->validateSeedlingManagedRecords($validateRecordIds, $validateRelatedIds, $masterRows, $errorContext);
            $errorContext = null;

            foreach ($completions as $originalTag => $completion) {
                if ($originalTag === $currentTag) {
                    $savedTag = (string) DB::connection('mysql3')->table('record1')
                        ->whereIn('id', $completion['ids'])->value('tag');
                }
                DB::connection('mysql3')->table('record1')->whereIn('id', $completion['ids'])
                    ->whereNull('deleted_at')->where('alternote_completed', '!=', $completion['value'])->update([
                        'alternote_completed' => $completion['value'],
                        'updated_id' => $user,
                        'updated_at' => $updatedAt,
                    ]);
            }
            $map = $renumbering->apply($plan, $from, $user, $updatedAt);
            $savedTag = $map[$currentTag] ?? $savedTag;
            $analysis->syncAnalysis($mtags);
            });
        } catch (\Throwable $e) {
            Log::error('seedling.saveupdate.failed', [
                'tag' => $currentTag,
                'from' => $from,
                'message' => $e->getMessage(),
            ]);

            return [
                'result' => 'error',
                'datasavenote' => '資料儲存失敗：' . $e->getMessage(),
                'datasavenote_type' => 'error',
                'errors' => $errorContext === null ? [] : ($e instanceof \Illuminate\Validation\ValidationException
                    ? collect($e->errors())->mapWithKeys(fn ($messages, $field) => [$errorContext.'.'.$field => $messages])->all()
                    : [$errorContext => [$e->getMessage()]]),
            ];
        }

        return [
            'result' => 'ok',
            'tag' => $savedTag,
            'from' => $from,
            'datasavenote' => '資料已儲存',
            'datasavenote_type' => 'success',
        ];
    }

    private function seedlingWorkRules(): array
    {
        return [
            'year' => ['required', 'integer', 'between:1,9999'], 'month' => ['required', 'integer', 'between:1,12'],
            'date' => ['required', 'date_format:Y-m-d'], 'trap' => ['required', 'integer', 'between:1,107'],
            'plot' => ['required', 'integer', 'between:1,3'], 'tag' => ['required', 'string', 'max:12'],
            'mtag' => ['required', 'string', 'max:12'], 'csp' => ['required', 'string', 'max:20'],
            'ht' => ['required', 'numeric'], 'cotno' => ['nullable', 'integer'], 'leafno' => ['required', 'integer'],
            'ind' => ['nullable', 'integer'], 'recruit' => ['required', 'in:R,O,T,S,N'],
            'status' => ['required', 'in:A,G,D,N'], 'sprout' => ['required', 'in:TRUE,FALSE'],
            'x' => ['required', 'numeric', 'between:-1,100'], 'y' => ['required', 'numeric', 'between:-1,100'],
        ];
    }

    private function validateSeedlingWorkUpdates(array $updates, ?string &$errorContext): void
    {
        $db = DB::connection('mysql3');
        if ($updates === []) return;
        $validator = app(SeedlingEntryValidator::class);
        $updatedRows = $db->table('record1')->whereIn('id', array_keys($updates))->get()->keyBy('id');
        $relatedGroups = [];
        $validatedRows = [];
        // 先逐列檢查欄位，錯誤才能定位到實際填錯的列。
        foreach ($updates as $id => $update) {
            $errorContext = 'workRows.'.$update['index'];
            validator((array) $updatedRows->get($id), $this->seedlingWorkRules())->validate();
        }
        foreach ($updates as $id => $update) {
            $errorContext = 'workRows.'.$update['index'];
            $row = (array) $updatedRows->get($id);
            $parts = explode('.', $row['tag']);
            if ($parts[0] !== $row['mtag'] || count($parts) > 2 || ($row['sprout'] === 'TRUE') !== (count($parts) === 2)
                || (isset($parts[1]) && $parts[1] === '')) {
                $errorContext .= '.tag';
                throw new \DomainException('tag、mtag 與萌櫱設定不一致。');
            }
            if (isset($update['changes']['tag']) && $db->table('record1')->where('tag', $row['tag'])
                ->where('census', $row['census'])->whereNull('deleted_at')->where('id', '!=', $id)->exists()) {
                $errorContext .= '.tag';
                throw new \DomainException('同一期工作資料已有此 tag。');
            }
            // 以交易內全部修改後的工作資料驗證，不以送出列順序或正式三表判斷。
            $groups = [[$row['mtag'], $row['census']], [$update['source']->mtag, $update['source']->census]];
            foreach ($groups as [$mtag, $census]) {
                $groupKey = json_encode([(string) $mtag, (string) $census]);
                $related = $relatedGroups[$groupKey] ??= $db->table('record1')->where('mtag', $mtag)->where('census', $census)->whereNull('deleted_at')->get();
                $mains = $related->where('sprout', 'FALSE');
                if ($mains->count() > 1 || ($mains->isEmpty() && $related->where('sprout', 'TRUE')->isNotEmpty())) {
                    throw new \DomainException('工作資料需有唯一主幹，請一併修正同株主幹與分支。');
                }
                $main = $mains->first();
                foreach ($related as $relatedRow) {
                    // 主幹異動時一併核對其有效分支，避免留下不一致的關係。
                    if (($relatedRow->id != $id && $relatedRow->sprout !== 'TRUE') || isset($validatedRows[$relatedRow->id])) continue;
                    $validation = $validator->managementRecord((array) $relatedRow, $main ? (array) $main : null);
                    if ($validation['pass'] !== '1') {
                        // 同株分支的錯誤標在該分支本身的送出列。
                        if (isset($updates[$relatedRow->id])) $errorContext = 'workRows.'.$updates[$relatedRow->id]['index'];
                        throw new \DomainException($validation['datasavenote']);
                    }
                    $validatedRows[$relatedRow->id] = true;
                }
            }
        }
    }

    private function assertSeedlingUpdateScope(array $individualRows, array $stemRows, array $recordRows, array $workRows, string $tag, string $from): void
    {
        $db = DB::connection('mysql3');
        $mtags = $db->table('seedling_stems')->where('tag', $tag)->whereNull('deleted_at')->pluck('mtag')
            ->merge($db->table('seedling_individuals')->where('mtag', explode('.', $tag)[0])->whereNull('deleted_at')->pluck('mtag'));
        if ($from === 'alternote') {
            $mtags = $mtags->merge($db->table('record1')->where('tag', $tag)->whereNull('deleted_at')->pluck('mtag'));
        }
        $mtags = $mtags->filter()->unique()->all();
        $tags = $db->table('seedling_stems')->whereIn('mtag', $mtags)->pluck('tag')->push($tag);
        if ($from === 'alternote') $tags = $tags->merge($db->table('record1')->whereIn('mtag', $mtags)->pluck('tag'));
        $groups = [
            ['seedling_individuals', $individualRows, 'individual_id', 'mtag', $mtags],
            ['seedling_stems', $stemRows, 'stem_id', 'mtag', $mtags],
            ['seedling_records', $recordRows, 'record_id', 'tag', $tags->uniqueStrict()->all()],
            ['record1', $workRows, 'work_id', 'tag', $tags->uniqueStrict()->all()],
        ];
        foreach ($groups as [$table, $rows, $idField, $field, $allowed]) {
            $ids = collect($rows)->filter(fn ($row) => is_array($row))
                ->map(fn ($row) => $row[$idField] ?? $row['id'] ?? null)->filter()->unique()->all();
            if ($ids === []) continue;
            if ($db->table($table)->whereIn('id', $ids)->whereNull('deleted_at')->whereNotIn($field, $allowed)->exists()) {
                throw new \DomainException('修改資料不屬於目前查詢的小苗，請重新載入。');
            }
        }
    }

    private function prepareSeedlingNewRecords(array $rows, string $currentTag, ?string &$errorContext = null): array
    {
        if (!collect($rows)->contains(fn ($row) => is_array($row) && empty($row['record_id']) && empty($row['id']))) return [];
        $db = DB::connection('mysql3');
        $fields = ['census', 'year', 'month', 'date', 'tag', 'ht', 'cotno', 'leafno', 'recruit', 'status', 'note'];
        $records = [];
        $keys = [];
        $periods = collect(app(SeedlingEntryValidator::class)->censusPeriods())->keyBy('census');
        $mtags = $db->table('seedling_stems')->where('tag', $currentTag)->whereNull('deleted_at')->pluck('mtag')
            ->merge($db->table('seedling_individuals')->where('mtag', $currentTag)->whereNull('deleted_at')->pluck('mtag'))->uniqueStrict()->all();
        $allowedTags = $db->table('seedling_stems as st')
            ->join('seedling_individuals as i', 'st.mtag', '=', 'i.mtag')
            ->whereIn('st.mtag', $mtags)->whereNull('st.deleted_at')->whereNull('i.deleted_at')
            ->lockForUpdate()->pluck('st.tag')->all();
        foreach ($rows as $index => $row) {
            $errorContext = "masterRows.$index";
            if (!is_array($row) || !empty($row['record_id']) || !empty($row['id'])) continue;
            $data = $this->onlySeedlingUpdateFields($row, $fields);
            // 忽略完全空白的新增列，不將預設空值當成新增調查。
            if (!collect(array_intersect_key($row, array_flip($fields)))->contains(fn ($value) => $value !== null && trim((string) $value) !== '')) continue;
            $data['tag'] = strtoupper(trim((string) ($data['tag'] ?? '')));
            $data = validator($data, [
                'census' => ['required', 'integer', 'min:1'],
                'date' => ['required', 'date_format:Y-m-d'],
                'tag' => ['required', 'string', 'max:12'],
                'ht' => ['nullable', 'numeric'],
                'cotno' => ['nullable', 'integer'],
                'leafno' => ['nullable', 'integer'],
                'recruit' => ['nullable', 'string', 'max:2'],
                'status' => ['nullable', 'in:A,G,D,N'],
                'note' => ['nullable', 'string', 'max:255'],
            ])->validate();
            $period = $periods->get((int) $data['census']);
            if (!$period) throw new \DomainException('新增調查僅限已存在的 census：'.$data['census']);
            if (!$period['valid']) throw new \DomainException('該 census 的調查年月不唯一或無效，請先確認正式資料：'.$data['census']);
            $data['year'] = $period['year'];
            $data['month'] = $period['month'];
            if (!in_array($data['tag'], $allowedTags, true)) {
                throw new \DomainException('新增調查 tag 必須是目前小苗有效的主幹或分支：' . $data['tag']);
            }
            $key = $data['tag'] . ':' . (int) $data['census'];
            if (isset($keys[$key]) || $db->table('seedling_records')->where('tag', $data['tag'])
                ->where('census', $data['census'])->lockForUpdate()->first(['id'])) {
                throw new \DomainException('同一 tag 與 census 已有調查紀錄（包含已軟刪除資料），請先確認舊資料：' . $key);
            }
            $keys[$key] = true;
            foreach (['ht', 'cotno', 'leafno', 'recruit', 'status', 'note'] as $field) {
                if (($data[$field] ?? '') === '') $data[$field] = null;
            }
            $data['cotno'] ??= 0;
            $records[] = $data;
        }
        $errorContext = null;
        return $records;
    }

    private function validateSeedlingManagedRecords(array $ids, array $relatedIds, array $submittedRows = [], ?string &$errorContext = null): void
    {
        $db = DB::connection('mysql3');
        foreach (array_unique($relatedIds) as $id) {
            $main = $db->table('seedling_records as r')->join('seedling_stems as st', 'r.tag', '=', 'st.tag')
                ->where('r.id', $id)->whereNull('st.deleted_at')->where('st.sprout', 'FALSE')->select('st.mtag', 'r.census')->first();
            if ($main) $ids = array_merge($ids, $db->table('seedling_records as r')->join('seedling_stems as st', 'r.tag', '=', 'st.tag')
                ->where('st.mtag', $main->mtag)->where('r.census', $main->census)->whereNull('st.deleted_at')->whereNull('r.deleted_at')->pluck('r.id')->all());
        }
        foreach (array_unique($ids) as $id) {
            $record = $db->table('seedling_records')->where('id', $id)->first();
            $errorContext = "recordKeys.$id";
            foreach ($submittedRows as $index => $submitted) {
                if (!is_array($submitted)) continue;
                if ((string) ($submitted['record_id'] ?? $submitted['id'] ?? '') === (string) $id
                    || (empty($submitted['record_id']) && empty($submitted['id'])
                        && strtoupper(trim((string) ($submitted['tag'] ?? ''))) === $record->tag
                        && (string) ($submitted['census'] ?? '') === (string) $record->census)) {
                    $errorContext = "masterRows.$index";
                    break;
                }
            }

            $stem = $db->table('seedling_stems')->where('tag', $record->tag)->whereNull('deleted_at')->first();
            $individual = $stem ? $db->table('seedling_individuals')->where('mtag', $stem->mtag)->whereNull('deleted_at')->first() : null;
            if (!$stem || !$individual) throw new \DomainException('調查紀錄沒有有效的個體與枝幹關聯：'.$record->tag);
            $row = array_merge((array) $individual, (array) $stem, (array) $record,
                ['csp' => $individual->csp, 'trap' => $individual->trap, 'plot' => $individual->plot, 'x' => $individual->x, 'y' => $individual->y, 'sprout' => $stem->sprout]);
            $main = null;
            if (strtoupper((string) $stem->sprout) === 'TRUE') {
                $main = $db->table('seedling_stems as st')->join('seedling_records as r', 'st.tag', '=', 'r.tag')
                    ->where('st.mtag', $stem->mtag)->where('st.sprout', 'FALSE')->where('r.census', $record->census)
                    ->whereNull('st.deleted_at')->whereNull('r.deleted_at')->select('r.ht', 'r.status')->first();
                if ($main) $main = array_merge((array) $main, ['csp' => $individual->csp, 'trap' => $individual->trap, 'plot' => $individual->plot]);
            }
            $validation = app(SeedlingEntryValidator::class)->managementRecord($row, $main);
            if ($validation['pass'] !== '1') throw new \DomainException($record->tag.'：'.$validation['datasavenote']);
        }
    }

    public function deleteupdate(Request $request)
    {
        abort_unless((int) ($request->user()?->is_admin ?? 0) === 1, 403);
        $request->validate([
            'tableType' => ['required', 'in:work,identity,records,all'],
            'tag' => ['required', 'string'],
            'rows' => ['sometimes', 'array'],
        ]);
        $db = DB::connection('mysql3');
        $hasWork = Schema::connection('mysql3')->hasTable('record1');
        if (!$hasWork && $request->input('tableType') === 'work') {
            return ['result' => 'error', 'datasavenote' => '目前沒有工作資料。', 'datasavenote_type' => 'error'];
        }
        $tag = strtoupper(trim($request->input('tag')));
        $type = $request->input('tableType');
        $rows = $request->input('rows', []);
        $from = (string) $request->input('from', '');
        $user = $this->actorAccount($request);
        $stamp = now()->toDateTimeString();
        $changes = ['deleted_at' => $stamp, 'updated_id' => $user, 'updated_at' => $stamp];
        try {
            $deletedCount = $db->transaction(function () use ($db, $tag, $type, $rows, $changes, $hasWork, $from) {
                // 關聯範圍從資料庫取得，不以畫面篩選或送出的資料列決定。
                $mtags = $db->table('seedling_stems')->where('tag', $tag)->whereNull('deleted_at')->pluck('mtag')
                    ->merge($db->table('seedling_individuals')->where('mtag', explode('.', $tag)[0])->whereNull('deleted_at')->pluck('mtag'));
                if ($mtags->isEmpty() && $from === 'alternote' && $hasWork) {
                    $mtags = $db->table('record1')->where('tag', $tag)->whereNull('deleted_at')->pluck('mtag');
                }
                $mtags = $mtags->filter()->unique()->all();
                $tags = $db->table('seedling_stems')->whereIn('mtag', $mtags)->pluck('tag')
                    ->merge($hasWork ? $db->table('record1')->whereIn('mtag', $mtags)->pluck('tag') : [])
                    ->push($tag)->uniqueStrict()->all();
                if ($type === 'all') {
                    $count = $db->table('seedling_individuals')->whereIn('mtag', $mtags)->whereNull('deleted_at')->update($changes);
                    $count += $db->table('seedling_stems')->whereIn('mtag', $mtags)->whereNull('deleted_at')->update($changes);
                    $count += $db->table('seedling_records')->whereIn('tag', $tags)->whereNull('deleted_at')->update($changes);
                    if ($hasWork) $count += $db->table('record1')->whereIn('tag', $tags)->whereNull('deleted_at')
                        ->update($changes + ['alternote_completed' => true]);
                    app(SeedlingImportService::class)->syncAnalysis($mtags);
                    return $count;
                }
                $table = ['work' => 'record1', 'identity' => 'seedling_stems', 'records' => 'seedling_records'][$type];
                $idField = ['work' => 'work_id', 'identity' => 'stem_id', 'records' => 'record_id'][$type];
                $ids = collect($rows)->map(fn ($row) => is_array($row) ? ($row[$idField] ?? $row['id'] ?? null) : null)
                    ->filter()->unique()->values()->all();
                $targets = $db->table($table)->whereIn('id', $ids)->whereNull('deleted_at')->get();
                if ($targets->count() !== count($ids)) throw new \DomainException('資料已刪除或不存在，請重新載入。');
                foreach ($targets as $target) {
                    if (!in_array($target->tag, $tags, true)) throw new \DomainException('不能刪除其他小苗的資料。');
                    if ($type === 'identity') {
                        if (strtoupper((string) $target->sprout) !== 'TRUE' && (string) $target->sprout !== '1') {
                            throw new \DomainException('主幹不可單獨刪除，請使用「刪除此苗全部資料」。');
                        }
                    } elseif (($type === 'work' ? $target->recruit : $target->status) !== 'N') {
                        throw new \DomainException($type === 'work' ? '只有新舊 recruit 為 N 的工作資料可單筆刪除。' : '只有狀態為 N 的調查資料可單筆刪除。');
                    }
                }
                $count = $db->table($table)->whereIn('id', $ids)->whereNull('deleted_at')
                    ->update($type === 'work' ? $changes + ['alternote_completed' => true] : $changes);
                if ($type === 'identity') {
                    $branchTags = $targets->pluck('tag')->uniqueStrict()->all();
                    $count += $db->table('seedling_records')->whereIn('tag', $branchTags)->whereNull('deleted_at')->update($changes);
                    if ($hasWork) $count += $db->table('record1')->whereIn('tag', $branchTags)->whereNull('deleted_at')
                        ->update($changes + ['alternote_completed' => true]);
                }
                if ($type !== 'work') app(SeedlingImportService::class)->syncAnalysis($mtags);
                return $count;
            });
        } catch (\DomainException $e) {
            return ['result' => 'error', 'datasavenote' => $e->getMessage(), 'datasavenote_type' => 'error'];
        } catch (\Throwable $e) {
            Log::error('seedling.deleteupdate.failed', ['tag' => $tag, 'message' => $e->getMessage()]);
            return ['result' => 'error', 'datasavenote' => '資料刪除失敗，未儲存本次刪除，請稍後重試。', 'datasavenote_type' => 'error'];
        }
        return [
            'result' => 'ok', 'tag' => $tag, 'from' => $request->input('from'),
            'datasavenote' => $deletedCount > 0 ? '已軟刪除資料。' : '沒有可刪除資料。',
            'datasavenote_type' => $deletedCount > 0 ? 'success' : 'error',
        ];
    }

    private function seedlingBranchFromTag(string $tag): int
    {
        $parts = explode(".", $tag);

        return isset($parts[1]) ? (int) $parts[1] : 0;
    }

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

    private function withSeedlingStemBranch(array $values, string $tag): array
    {
        $branchColumn = $this->seedlingStemBranchColumn();
        if ($branchColumn !== null) {
            $values[$branchColumn] = $this->seedlingBranchFromTag($tag);
        }

        return $values;
    }

    private function seedlingIdentityValues(array $row): array
    {
        $tag = strtoupper(trim((string) ($row['tag'] ?? '')));
        $mtag = trim((string) ($row['mtag'] ?? ''));
        $originalTag = strtoupper(trim((string) ($row['original_tag'] ?? '')));
        $originalMtag = trim((string) ($row['original_mtag'] ?? ''));
        $isSprout = strtoupper(trim((string) ($row['sprout'] ?? ''))) === 'TRUE';

        if ($mtag !== '' && $mtag !== $originalMtag && ($tag === '' || $tag === $originalTag)) {
            $tag = $originalMtag !== '' && str_starts_with($originalTag, $originalMtag)
                ? $mtag . substr($originalTag, strlen($originalMtag))
                : $mtag;
        }

        if ($tag !== '' && ($mtag === '' || ($tag !== $originalTag && $mtag === $originalMtag))) {
            $mtag = explode('.', $tag)[0];
        }

        return compact('tag', 'mtag', 'originalTag', 'originalMtag', 'isSprout');
    }

    private function updateChangedSeedlingRow(string $table, $id, array $values, string $user, string $updatedAt): void
    {
        $changes = $this->changedSeedlingUpdateFields($table, $id, $values);
        if ($changes === []) {
            return;
        }

        $changes['updated_id'] = $user;
        $changes['updated_at'] = $updatedAt;

        DB::connection('mysql3')
            ->table($table)
            ->where('id', $id)
            ->update($changes);
    }

    private function spcodeForCsp($csp): string
    {
        if ($this->spcodeByCsp === null) {
            $this->spcodeByCsp = SiteSpecies::query()->fushan()
                ->whereNotNull('csp')->where('csp', '<>', '')
                ->pluck('spcode', 'csp')->all();
        }

        $spcode = trim((string) ($this->spcodeByCsp[trim((string) $csp)] ?? ''));

        return $spcode !== '' && ! str_starts_with(strtoupper($spcode), 'UNK') ? $spcode : 'UNKUNK';
    }

    private function changedSeedlingUpdateFields(string $table, $id, array $values): array
    {
        if ($values === []) {
            return [];
        }

        $current = DB::connection('mysql3')
            ->table($table)
            ->where('id', $id)
            ->first(array_keys($values));

        if (!$current) {
            return $values;
        }

        return collect($values)
            ->filter(fn ($value, $field) => (string) ($current->{$field} ?? '') !== (string) ($value ?? ''))
            ->toArray();
    }

    private function onlySeedlingUpdateFields(array $row, array $allowed): array
    {
        $update = [];

        foreach ($allowed as $field) {
            if (!array_key_exists($field, $row)) {
                continue;
            }

            $value = $row[$field];
            if (is_string($value)) {
                $value = trim($value);
            }
            if (in_array($field, ['note', 'alternote', 'recruit', 'status', 'sprout', 'csp', 'tag', 'mtag'], true) && $value === null) {
                $value = '';
            }
            if ($field === 'date' && ($value === '' || $value === null)) {
                $value = '0000-00-00';
            }

            $update[$field] = $value;
        }

        return $update;
    }

    //小苗資料儲存
    public function savedata(Request $request)
    {

        $data_all = request()->all();
        // // print_r($savecov);
        $data = $data_all['data'];
        $entry = $data_all['entry'];
        $user = $this->actorAccount($request);

        // $user=$data[0]['user'];
        // // $temp=[];
        // $list='';
        $datasavenote = '';
        $hasDataError = false;
        $notices = [];
        $warnings = [];

        $table = $this->getTableInstance($entry);

        for ($i = 0; $i < count($data); $i++) {
            if ($data[$i]['date'] == '') {
                $data[$i]['date'] = '0000-00-00';
            }

            // $list[]=$data[$i]['tag'];
            $uplist = [];
            //需有資料  
            $datacheck = ['pass' => '1', 'datasavenote' => ''];
            $current = $table::where('id', $data[$i]['id'])->first();
            if (!$current) {
                $datasavenote = '找不到要儲存的小苗資料。';
                $hasDataError = true;
                break;
            }
            $data[$i]['source_id'] = $current->source_id; // 隱藏來源只信任資料庫原值。
            $validator = app(SeedlingEntryValidator::class);
            $data[$i] = $validator->normalizeRecruit($data[$i], $current->toArray());
            //舊苗檢查
            $datacheck = $validator->record($data[$i], $table);
            $data[$i] = $datacheck['data'];

            //修改tag  //如果是修改新增小苗的號碼，則mtag也要一起修改
            $alterdata = [];
            $slrecord = $current;

            if (!$slrecord) {
                $datasavenote = '找不到要儲存的小苗資料。';
                $hasDataError = true;
                break;
            }

            $slrecord = $slrecord->toArray();

            if ($data[$i]['tag'] != $slrecord['tag']) {
                $data[$i]['tag'] = strtoupper($data[$i]['tag']);
                $mtag = explode('.', trim($data[$i]['tag']));
                $data[$i]['mtag'] = $mtag[0];
            }
            //如果原本的status是N，後來不是N (A, G, D)，新增alternote說明
            //echo 'recruit: '.$data[$i]['recruit'];
            if ($slrecord['recruit'] == 'N' && $data[$i]['status'] != 'N') {

                if ($data[$i]['alternote'] != '') {
                    $alterdata = json_decode($data[$i]['alternote'], true);  //把json轉array
                }
                $alterdata['other'] = '原消失已被找到';

                $data[$i]['alternote'] = json_encode($alterdata, JSON_UNESCAPED_UNICODE);  //把array轉json
            }

            // if ($data[$i]['ht'] !='-2' && $slrecord['ht']!='-2'){
            //     $data[$i]['recruit'] ='S';
            // }

            if ($datacheck['pass'] == 1) {
                // ['year' => date('Y'), 'month' => $month, 'date' => '0000-00-00']
                foreach ($data[$i] as $key => $value) {
                    // dd($key);
                    if (!in_array($key, ['user', 'entry', 'updated_at', 'updated_id', 'alternotetable', 'alternote_completed', 'deleted_at', 'source_id'])) {
                        if ($slrecord[$key] != $value) {
                            $uplist[$key] = trim($value);
                        }
                    }
                }
                // dd($uplist);
                // $uplist2="['updated_id' => 'test']";
                if ($uplist != []) {  //有資料要存
                    $list = $data[$i]['tag'];
                    $uplist['updated_id'] = $user;

                    $table::where('id', 'like', $data[$i]['id'])->update($uplist);

                    $datasavenote = '資料已儲存';
                    if (($uplist['recruit'] ?? null) !== null) {
                        $notices[] = $data[$i]['tag'] . ' 已將新舊類型改為 ' . $uplist['recruit'] . '。';
                    }
                }
                foreach ($validator->dbhWarnings($data[$i]) as $warning) $warnings[] = $data[$i]['tag'] . ' ' . $warning;
            } else {
                $datasavenote = $datacheck['datasavenote'];
                $hasDataError = true;
                break;
            }
        } //最外層

        if ($notices !== [] || $warnings !== []) $datasavenote .= ' ' . implode(' ', array_unique([...$notices, ...$warnings]));

        $redata = $this->getRedata($entry, $data[0]['trap']);

        return [
            'result' => 'ok',
            'warnings' => array_values(array_unique($warnings)),
            'errors' => $hasDataError ? [$this->entryGridError($i, $data[$i], $datasavenote, 'ht')] : [],
            // 'uplist' => $uplist,
            'data' => $redata,
            // 'list' => $list,
            ...$this->noteField('datasavenote', $datasavenote, $hasDataError)

        ];
    }
    //新增苗儲存

    public function saverecruit(Request $request)
    {

        $data = request()->all();
        // print_r($savecov);
        $recruit = $data['data'];
        $entry = $data['entry'];
        $user = $this->actorAccount($request);
        $pps = (int) ($data['pps'] ?? 20);
        if (!in_array($pps, [20, 40], true)) {
            $pps = 20;
        }
        $recruitsavenote = '';
        $hasRecruitError = false;
        $warnings = [];
        $nonsavelist = [];
        $appendRecruitNote = function (string $message) use (&$recruitsavenote) {
            $recruitsavenote .= ($recruitsavenote === '' ? '' : '<br>') . $message;
        };
        $savedRecruitTag = null;
        $savedRecruitTrap = null;

        $table = $this->getTableInstance($entry);

        // 同批先存主幹，再存分支；沿用原列索引顯示錯誤及回傳草稿。
        $saveOrder = array_keys($recruit);
        usort($saveOrder, fn ($left, $right) =>
            (($recruit[$left]['sprout'] ?? '') === 'TRUE') <=> (($recruit[$right]['sprout'] ?? '') === 'TRUE')
            ?: $left <=> $right);

        foreach ($saveOrder as $i) {
            // $recruitsavenote='';

            if ($recruit[$i]['date'] == '') {
                // $recruitsavenote = '資料不完整';
                $nonsavelist[$i] = $recruit[$i];
                continue;
            }

            if ($recruit[$i]['tag'] == '') {
                $nonsavelist[$i] = $recruit[$i];
                continue;
            } else {
                $recruit[$i]['tag'] = strtoupper($recruit[$i]['tag']); //轉為大寫

                if ($recruit[$i]['plot'] == '' || $recruit[$i]['csp'] == '' || $recruit[$i]['ht'] == '' || $recruit[$i]['leafno'] == '') {
                    $appendRecruitNote('第' . ($i + 1) . '筆資料 資料不完整');
                    $hasRecruitError = true;
                    $nonsavelist[$i] = $recruit[$i];
                    continue;
                }
                if ($recruit[$i]['cotno'] == '') {
                    $recruit[$i]['cotno'] = 0;
                }
                $mtag = explode('.', $recruit[$i]['tag']);
                $recruit[$i]['mtag'] = $mtag[0];

                $datacheck = ['pass' => '1', 'datasavenote' => ''];

                unset($recruit[$i]['source_id']);
                $recoveredSourceId = null;
                $mainStem = null;
                if ($recruit[$i]['sprout'] === 'TRUE') {
                    try {
                        $mainStem = app(SeedlingMainStemService::class)->prepare($recruit[$i], $table);
                    } catch (\DomainException $exception) {
                        $appendRecruitNote('第' . ($i + 1) . '筆資料 ' . $exception->getMessage());
                        $hasRecruitError = true;
                        $nonsavelist[$i] = $recruit[$i];
                        continue;
                    }
                }

                if ($recruit[$i]['tofix'] == '1') {  //勾選為漏資料
                    //找舊資料
                    $seedling = $this->previousSeedlingRows($recruit[$i]['tag']);
                    if ($seedling->isEmpty()) {
                        $datacheck['datasavenote'] = ($datacheck['datasavenote'] === '' ? '' : '<br>') . '第' . ($i + 1) . '筆 查無舊資料';
                        $datacheck['pass'] = "0";
                        $hasRecruitError = true;
                    } else {

                        if ($recruit[$i]['x'] == '') {
                            $base = DB::connection('mysql3')
                                ->table('seedling_individuals')
                                ->where('mtag', 'like', $recruit[$i]['mtag'])
                                ->first();
                            $base = $base ? (array) $base : null;

                            if ($base) {
                                $recruit[$i]['x'] = $base['x'];
                                $recruit[$i]['y'] = $base['y'];
                            }
                        }

                        $recoveredSourceId = $seedling[0]['id'];
                        $recruit[$i]['status'] = 'A';
                        $recruit[$i]['recruit'] = 'O';
                        $recruit[$i]['alternotetable'] = "{\"other\":\"漏資料\"}";

                        $includeKeys = ['trap', 'plot', 'csp', 'sprout'];
                        foreach ($recruit[$i] as $key => $value) {

                            if (in_array($key, $includeKeys)) {
                                if ($seedling[0][$key] != $value) {
                                    $appendRecruitNote($recruit[$i]['tag'] . ' 漏資料，但基本資料 ' . $key . ' 與原始資料不符。以舊資料儲存，如需修改，請填寫特殊修改。');
                                    $hasRecruitError = true;
                                    $recruit[$i][$key] = $seedling[0][$key];
                                }
                            }
                        }
                        //漏資料的舊苗走舊苗的檢查
                        $datacheck = app(SeedlingEntryValidator::class)->record($recruit[$i], $table, $mainStem['row'] ?? null);
                    }
                } else {
                    //新增苗檢查
                    $datacheck = app(SeedlingEntryValidator::class)->recruit($recruit[$i], $entry, $i, $mainStem['row'] ?? null);
                }

                // //補上資料庫其他欄位的資料       
                if ($datacheck['pass'] == 1) {

                    $recruit[$i] = $datacheck['data'];

                    $census = $table::first();
                    $recruit[$i]['status'] = 'A';
                    $recruit[$i]['census'] = $census['census'];
                    $recruit[$i]['year'] = $census['year'];
                    $recruit[$i]['month'] = $census['month'];

                    $recruit[$i]['id'] = '0';
                    $recruit[$i]['ind'] = '1';
                    if (!isset($recruit[$i]['note'])) {
                        $recruit[$i]['note'] = '';
                    }
                    if (!isset($recruit[$i]['alternotetable'])) {
                        $recruit[$i]['alternote'] = '';
                    } else {
                        $recruit[$i]['alternote'] = $recruit[$i]['alternotetable'];
                        unset($recruit[$i]['alternotetable']);
                    }
                    unset($recruit[$i]['source_id'], $recruit[$i]['tofix'], $recruit[$i]['alternote_completed'], $recruit[$i]['deleted_at']);

                    $recruit[$i]['source_id'] = $recoveredSourceId;
                    $recruit[$i]['updated_id'] = $user;
                    $recruit[$i]['updated_at'] = date("Y-m-d H:i:s");

                    //存檔
                    $insert2 = [];

                    foreach ($recruit[$i] as $key => $value) {
                        $insert2[$key] = $value;
                        // $insertkey=$insertkey.$key.",";
                        // $insertvalue=$insertvalue."'".trim($value)."',";

                    }
                    //產生空白表
                    $nonsavelist[$i]['date'] = '';
                    $nonsavelist[$i]['trap'] = $recruit[$i]['trap'];
                    $nonsavelist[$i]['recruit'] = 'R';
                    $nonsavelist[$i]['sprout'] = 'FALSE';
                    $nonsavelist[$i]['tag'] = '';
                    $nonsavelist[$i]['csp'] = '';
                    $nonsavelist[$i]['ht'] = '';
                    $nonsavelist[$i]['cotno'] = '';
                    $nonsavelist[$i]['leafno'] = '';
                    $nonsavelist[$i]['x'] = '';
                    $nonsavelist[$i]['y'] = '';
                    $nonsavelist[$i]['note'] = '';
                    $nonsavelist[$i]['tofix'] = '';

                    unset($insert2['id']); // 新增列由資料庫配置流水號。
                    if ($mainStem['needs_insert'] ?? false) {
                        $parent = $mainStem['row'] + ['updated_id' => $user, 'updated_at' => $recruit[$i]['updated_at']];
                        // 同一 INSERT 寫入主幹與分支，驗證失敗時不先留下主幹。
                        $columns = array_unique([...array_keys($parent), ...array_keys($insert2)]);
                        $defaults = array_fill_keys($columns, '');
                        $defaults['source_id'] = null;
                        $table::insert([array_replace($defaults, $parent), array_replace($defaults, $insert2)]);
                    } else {
                        $table::insert($insert2);
                    }

                    $appendRecruitNote('第' . ($i + 1) . '筆資料已儲存');
                    foreach (app(SeedlingEntryValidator::class)->dbhWarnings($recruit[$i]) as $warning) {
                        $warnings[] = $recruit[$i]['tag'] . ' ' . $warning;
                    }
                    $savedRecruitTag = $recruit[$i]['tag'];
                    $savedRecruitTrap = $recruit[$i]['trap'];
                } else {  // $datacheck['pass']!=1
                    $appendRecruitNote($datacheck['datasavenote']);
                    $hasRecruitError = true;
                    $nonsavelist[$i] = $recruit[$i];
                    // break;

                }
            }  //來自 tag
        } //最外層

        //maxid
        $maxid = 0;

        //重新載入資料
        $thispage = '1';

        $resultTrap = $savedRecruitTrap ?? ($recruit[0]['trap'] ?? null);
        $redata = $resultTrap ? $this->getRedata($entry, $resultTrap) : [];
        if ($savedRecruitTag !== null) {
            foreach ($redata as $key => $value) {
                if ($value['tag'] == $savedRecruitTag) {
                    $thispage = (string) ceil(($key + 1) / $pps);
                    break;
                }
            }
        }

        if ($warnings !== []) $appendRecruitNote(implode(' ', array_unique($warnings)));
        ksort($nonsavelist);
        $entryErrors = [];
        foreach ($nonsavelist as $rowIndex => $remaining) {
            if (trim((string) ($remaining['tag'] ?? '')) !== '' || trim((string) ($remaining['date'] ?? '')) !== '') {
                $entryErrors[] = $this->entryGridError($rowIndex, $remaining, $recruitsavenote, 'tag');
            }
        }

        return [
            'result' => 'ok',
            'warnings' => array_values(array_unique($warnings)),
            'errors' => $entryErrors,
            'data' => $recruit,
            'recruit' => $redata,
            'thispage' => $thispage,
            'maxid' => $maxid,
            'nonsavelist' => $nonsavelist,
            // 'temp' => $temp,
            ...$this->noteField('recruitsavenote', $recruitsavenote, $hasRecruitError)
            // 'insert' => $insert2

        ];
    }

    //刪除新增苗資料

    public function deletedata(Request $request, $tag, $entry, $thispage)
    {

        // $user='chialing';
        $datasavenote = '';

        $table = $this->getTableInstance($entry);

        $candidate = $table::where('tag', $tag)->first();
        if (!$candidate || $candidate->source_id !== null) {
            return response()->json(['result' => 'error', 'datasavenote' => '原有調查名單不能在新增苗功能刪除。', 'datasavenote_type' => 'error'], 403);
        }

        $trap = $table::where('tag', 'like', $tag)->get();
        $thistrap = $trap[0]['trap'];
        $total = $table::where('trap', 'like', $thistrap)->orderBy('plot', 'asc')->orderBy('tag', 'asc')->get();

        $d_record = $table::where('tag', 'like', $tag)->delete();

        $datasavenote = '已刪除 ' . $tag . ' 新增小苗資料';
        $maxid = 0;

        $redata = $this->getRedata($entry, $thistrap);

        return [
            'result' => 'ok',
            // 'test'=> $test,
            'thispage' => $thispage,
            'recruit' => $redata,
            'maxid' => $maxid,
            ...$this->noteField('datasavenote', $datasavenote)
        ];
    }

    //撿到環儲存
    public function saveslroll(Request $request, $entry, $trap)
    {
        // $test='';
        $user = $this->actorAccount($request);

        $tableroll = $this->getTableInstanceRoll($entry);
        $tablecov = $this->getTableInstanceCov($entry);
        $slrollsavenote = '';
        $hasRollError = false;
        $slrolldata = request()->all();
        $slrollnew = $slrolldata['data'];

        $insert1 = '';
        for ($i = 0; $i < count($slrollnew); $i++) {
            $uplist = [];
            if (empty($slrollnew[$i])) break;

            // 全空白草稿不儲存；已開始輸入的列使用與整份複核相同的規則。
            if (collect(['date', 'trap', 'plot', 'tag', 'note'])->every(
                fn ($field) => trim((string) ($slrollnew[$i][$field] ?? '')) === ''
            )) {
                continue;
            }
            $check = app(SeedlingEntryValidator::class)->ring($slrollnew[$i]);
            if ($check['pass'] !== '1') {
                $slrollsavenote = $check['datasavenote'];
                $hasRollError = true;
                break;
            }

            if (isset($slrollnew[$i]['id'])) {
                // 比對舊資料

                $olddata = $tableroll::where('id', 'like', $slrollnew[$i]['id'])->get();

                foreach ($slrollnew[$i] as $key => $value) {
                    if ($key != 'updated_id' && $key != 'updated_at' && $key != 'delete') {
                        if ($olddata[0][$key] != $value) {
                            $uplist[$key] = trim($value);
                        }
                    }
                }

                if ($uplist != []) {  //有資料要存
                    // $list=$data[$i]['tag'];
                    $uplist['updated_id'] = $user;

                    $tableroll::where('id', 'like', $slrollnew[$i]['id'])->update($uplist);

                    $slrollsavenote = '資料已儲存';
                }
            } else { //新資料
                $insertkey = '';
                $insertvalue = '';
                $insert2 = [];
                $slrollnew[$i]['updated_at'] = date("Y-m-d H:i:s");
                $cov = $tablecov::first();
                if (!$cov) {
                    $slrollsavenote = '找不到本次輸入對應的環境資料，無法儲存撿到環。';
                    $hasRollError = true;
                    break;
                }
                // 存檔
                $slrollnew[$i]['month'] = $cov['month'];
                $slrollnew[$i]['year'] = $cov['year'];
                $slrollnew[$i]['id'] = '0';

                foreach ($slrollnew[$i] as $key => $value) {
                    if ($key != 'delete' && $key != 'updated_id') {
                        $insertkey = $insertkey . $key . ",";
                        $insertvalue = $insertvalue . "'" . trim($value) . "',";
                        $insert2[$key] = $value;
                    }
                }

                $insertkey = $insertkey . 'updated_id';
                $insertvalue = $insertvalue . "'" . $user . "'";
                $insert2['updated_id'] = $user;

                $tableroll::insert($insert2);

                $slrollsavenote = '資料已儲存';
            }
        }

        // //重新載入資料

        $slroll = $tableroll::query()
            ->when(!request()->boolean('all_traps'), fn ($query) => $query->where('trap', 'like', $trap))
            ->orderBy('trap', 'asc')->orderBy('plot', 'asc')->orderBy('tag', 'asc')->get();

        if (!$slroll->isEmpty()) {
            $slroll = $slroll->toArray();
            for ($m = 0; $m < count($slroll); $m++) {
                $slroll[$m]['delete'] = "<button class='deleteroll' deleteid='" . $slroll[$m]['id'] . "' tag='" . $slroll[$m]['tag'] . "' entry='" . $entry . "' trap='" . $trap . "'>X</button>";
            }
        } else {
            $slroll = [];
        }

        return [
            'result' => 'ok',
            'errors' => $hasRollError ? [$this->entryGridError($i, $slrollnew[$i], $slrollsavenote)] : [],
            'entry' => $entry,
            'data' => $slroll,
            'text' => $slrollnew,
            'trap' => $trap,
            ...$this->noteField('slrollsavenote', $slrollsavenote, $hasRollError)

        ];
    }
    //刪除撿到環資料

    public function deleteslroll($tag, $id, $entry, $trap)
    {

        $slrollsavenote = '';
        $tableroll = $this->getTableInstanceRoll($entry);

        $tableroll::where('id', 'like', $id)->delete();

        $slrollsavenote = '已刪除 ' . $tag . ' 撿到環資料';

        // 重新載入資料

        $slroll = $tableroll::query()
            ->when(!request()->boolean('all_traps'), fn ($query) => $query->where('trap', 'like', $trap))
            ->orderBy('trap', 'asc')->orderBy('plot', 'asc')->orderBy('tag', 'asc')->get();

        if (!$slroll->isEmpty()) {
            $slroll = $slroll->toArray();
            for ($m = 0; $m < count($slroll); $m++) {
                $slroll[$m]['delete'] = "<button class='deleteroll' deleteid='" . $slroll[$m]['id'] . "' tag='" . $slroll[$m]['tag'] . "' entry='" . $entry . "' trap='" . $trap . "'>X</button>";
            }
        } else {
            $slroll = [];
            $slroll[0]['year'] = '';
            $slroll[0]['month'] = '';
        }

        return [
            'result' => 'ok',
            'data' => $slroll,
            'trap' => $trap,
            ...$this->noteField('slrollsavenote', $slrollsavenote)
        ];
    }

    //儲存特殊修改

    public function savealternote(Request $request)
    {

        $data_all = request()->all();

        $data = $data_all['data'][0];
        $entry = $data_all['entry'];
        $thispage = $data_all['thispage'];
        $authUser = $request->user();
        $user = $authUser?->account
            ?? $authUser?->name
            ?? ($authUser?->id ? (string) $authUser->id : null)
            ?? ($data_all['user'] ?? '');
        $datasavenote = '';
        $table = $this->getTableInstance($entry);
        $olddata = $table::where('id', 'like', $data['id'])->first();

        if (!$olddata) {
            Log::warning('seedling.savealternote.not_found', [
                'entry' => $entry,
                'thispage' => $thispage,
                'record_id' => $data['id'] ?? null,
                'payload' => $data,
            ]);

            return response()->json([
                'result' => 'error',
                'datasavenote' => '找不到要儲存特殊修改的小苗資料。',
                'datasavenote_type' => 'error',
            ], 404);
        }

        $data2 = array_filter($data, function ($value, $key) {
            return $key !== 'id' && $value !== null && $value !== '';
        }, ARRAY_FILTER_USE_BOTH);

        $alterdata = !empty($data2)
            ? json_encode($data2, JSON_UNESCAPED_UNICODE)
            : '';

        $affectedRows = 0;

        if ($olddata->alternote != $alterdata) {
            $uplist = ['alternote' => $alterdata];

            $uplist['updated_id'] = $user !== ''
                ? $user
                : ($olddata->updated_id ?: 'system');

            $affectedRows = $table::where('id', 'like', $data['id'])->update($uplist);
        }

        $datasavenote = '資料已儲存';

        Log::info('seedling.savealternote.result', [
            'entry' => $entry,
            'thispage' => $thispage,
            'record_id' => $data['id'] ?? null,
            'tag' => $olddata->tag ?? null,
            'trap' => $olddata->trap ?? null,
            'user' => $user,
            'affected_rows' => $affectedRows,
            'alterdata' => $alterdata,
        ]);

        //重新載入資料
        $maxid = 0;

        $redata = $this->getRedata($entry, $olddata->trap);

        return [
            'result' => 'ok',
            ...$this->noteField('datasavenote', $datasavenote),
            'data' => $redata,
            'maxid' => $maxid,
            'thispage' => $thispage
            // 'thispage' => $thispage
            // 'inlist'=>$sql
        ];
    }

    //刪除特殊修改
    public function deletealter(Request $request, $tag, $entry, $thispage)
    {
        Log::info('seedling.deletealter.start', [
            'tag' => $tag,
            'entry' => $entry,
            'thispage' => $thispage,
            'method' => $request->method(),
            'user' => $request->user()?->account ?? $request->user()?->name,
        ]);

        $table = $this->getTableInstance($entry);

        $datasavenote = '';

        $table::where('tag', 'like', $tag)->update(['alternote' => '']);
        // $test='y';

        $datasavenote = '已刪除 ' . $tag . ' 特殊修改資料';

        //重新載入資料
        $olddata = $table::where('tag', 'like', $tag)->get()->toArray();
        if (empty($olddata)) {
            Log::warning('seedling.deletealter.not_found', [
                'tag' => $tag,
                'entry' => $entry,
            ]);

            return response()->json([
                'result' => 'error',
                'datasavenote' => '找不到要刪除特殊修改的小苗資料。',
                'datasavenote_type' => 'error',
            ], 404);
        }
        $maxid = 0;

        // $redata='1';

        $redata = $this->getRedata($entry, $olddata[0]['trap']);

        $realterdata = ['Tag' => '', 'Trap' => '', 'Plot' => '', '原長度' => '', '原葉片數' => '', '狀態' => '', 'id' => $olddata[0]['id']];
        $havedata = 'no';

        return [
            'result' => 'ok',
            // 'test'=> $test,
            'thispage' => $thispage,
            'data' => $redata,
            'maxid' => $maxid,
            'realterdata' => $realterdata,
            'havedata' => $havedata,

            ...$this->noteField('datasavenote', $datasavenote)
        ];
    }
}
