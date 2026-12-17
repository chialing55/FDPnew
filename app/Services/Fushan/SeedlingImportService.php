<?php

namespace App\Services\Fushan;

use App\Models\PlantCatalog\SiteSpecies;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class SeedlingImportService
{
    private const WORK_TABLES = ['record1', 'record2', 'slcov1', 'slcov2', 'slroll1', 'slroll2'];
    private const RECEIPT = 'seedling-import/current.json';
    // 備註為枯枝萌蘗的主幹，sprout 保留 TRUE，不自動校正。
    private const SPROUT_MAIN_EXCEPTIONS = ['4207', '4213', 'A984', 'E850'];
    private array $spcodes = [];
    private bool $allIssues = false;

    private function db()
    {
        return DB::connection('mysql3');
    }

    private function receipt(): ?array
    {
        $disk = Storage::disk('local');
        return $disk->exists(self::RECEIPT) ? json_decode($disk->get(self::RECEIPT), true, 512, JSON_THROW_ON_ERROR) : null;
    }

    private function saveReceipt(array $receipt): void
    {
        // 先寫暫存檔再替換，避免中斷留下半份進度紀錄。
        $disk = Storage::disk('local');
        if (!$disk->put(self::RECEIPT . '.tmp', json_encode($receipt, JSON_THROW_ON_ERROR))
            || !$disk->move(self::RECEIPT . '.tmp', self::RECEIPT)) {
            throw new \RuntimeException('無法保存匯入進度，停止後續操作，請確認 storage 可寫入。');
        }
    }

    private function active(string $table)
    {
        return $this->db()->table($table)->whereNull('deleted_at');
    }

    private function issue(array &$issues, string $message, $row = null): void
    {
        if (!$this->allIssues && isset($row->id)) {
            foreach ($issues as $index => $issue) {
                if ($issue['work_id'] !== $row->id) continue;
                if ($issue['message'] === '特殊修改尚未勾選完成。') $issues[$index]['message'] = $message;
                return;
            }
        }
        $issues[] = ['message' => $message, 'tag' => $row->tag ?? '', 'work_id' => $row->id ?? null];
    }

    public function preliminaryStatus(): array
    {
        $receipt = $this->receipt();
        if ($receipt && $receipt['stage'] !== 'completed') {
            return ['can_check' => true, 'message' => '有未完成的處理進度，請按「開始檢查」核對後繼續。', 'type' => ''];
        }
        if (!$this->active('record1')->exists()) {
            return ['can_check' => false, 'message' => '目前沒有待匯入資料。', 'type' => ''];
        }
        if ($this->active('record1')->where(fn ($query) => $query->whereNull('date')
            ->orWhereRaw("TRIM(date) = ''")->orWhere('date', '0000-00-00'))->exists()) {
            return ['can_check' => false, 'message' => '資料尚未輸入完成，請先填齊所有調查日期。', 'type' => 'error'];
        }
        if ($this->active('record1')->whereRaw("TRIM(COALESCE(alternote, '')) <> ''")
            ->where(fn ($query) => $query->where('alternote_completed', false)->orWhereNull('alternote_completed'))->exists()) {
            return ['can_check' => false, 'message' => '特殊修改尚未完成。', 'type' => 'error'];
        }
        return ['can_check' => true, 'message' => '尚未執行匯入前檢查，請按「開始檢查」。', 'type' => ''];
    }

    public function check(bool $allIssues = false): array
    {
        $this->allIssues = $allIssues;
        $issues = [];
        $receipt = $this->receipt();
        $resuming = $receipt && $receipt['stage'] !== 'completed';
        if ($resuming && in_array($receipt['stage'], ['clearing', 'pruning'], true)) {
            return ['issues' => [], 'census' => $receipt['census'], 'suffix' => $receipt['suffix'], 'resuming' => true,
                'counts' => $receipt['counts'], 'official_census' => $this->db()->table('seedling_records')->max('census')];
        }
        $rows = $this->active('record1')->orderBy('id')->get();
        $official = $this->db()->table('seedling_records')->max('census');
        $censuses = $rows->pluck('census')->unique()->values();
        $periods = $rows->map(fn ($row) => $row->year . ':' . $row->month)->unique();
        $census = (int) ($censuses->first() ?? 0);
        $first = $rows->first();
        $suffix = $first ? sprintf('%04d%02d', $first->year, $first->month) : '';
        $counts = ['records' => $rows->count(), 'deleted' => $this->db()->table('record1')->whereNotNull('deleted_at')->count(),
            'individuals' => 0, 'stems' => 0, 'cov' => $this->db()->table('slcov1')->count(),
            'roll' => $this->db()->table('slroll1')->count()];
        if ($rows->isEmpty()) $this->issue($issues, 'record1 沒有有效的待匯入資料。');
        if ($censuses->count() !== 1 || $census < 1) $this->issue($issues, '工作資料必須只有一個有效 census。');
        if ($periods->count() !== 1 || !$first || !checkdate((int) $first->month, 1, (int) $first->year)) {
            $this->issue($issues, '工作資料必須屬於同一個有效調查年月。');
        }
        if ($resuming) {
            if ($census !== $receipt['census'] || $suffix !== $receipt['suffix']) $this->issue($issues, '工作資料與未完成的匯入期次不同，請先確認處理進度。');
            if ((int) $official > $census) $this->issue($issues, '正式資料已有較新的 census，請先盤點未完成的匯入。');
            foreach ($receipt['work_hashes'] as $table => $hash) {
                if ($this->tableHash($table) !== $hash) $this->issue($issues, $table . ' 已在匯入期間變更，停止重試以保留現場資料。');
            }
        } elseif ($census !== (int) $official + 1) {
            $this->issue($issues, '本次 census 必須為正式資料最新 census ＋ 1。');
        }
        $individuals = $this->active('seedling_individuals')->get()->groupBy('mtag');
        $stems = $this->active('seedling_stems')->get()->groupBy('tag');
        $mainRows = $rows->where('sprout', 'FALSE')->keyBy('mtag');
        $existingRecords = $this->active('seedling_records')->where('census', $census)->get()->groupBy('tag');
        $newIndividuals = [];
        $newStems = [];
        $coordinateRule = function (string $attribute, mixed $value, \Closure $fail): void {
            if (is_numeric($value) && (float) $value !== -1.0 && ($value < 0 || $value > 100)) {
                $fail(strtoupper($attribute) . ' 須為 0～100；缺資料請填 -1。');
            }
        };
        foreach ($rows->groupBy('tag') as $tag => $group) {
            if ($group->count() > 1) $this->issue($issues, '本次工作資料 tag 重複：' . $tag, $group->first());
        }
        foreach ($rows as $row) {
            $data = (array) $row;
            $validation = validator($data, [
                'date' => ['required', 'date_format:Y-m-d'], 'year' => ['required', 'integer', 'between:1,9999'],
                'month' => ['required', 'integer', 'between:1,12'], 'tag' => ['required', 'string', 'max:12'],
                'mtag' => ['required', 'string', 'max:12'], 'csp' => ['required', 'string'],
                'trap' => ['required', 'integer'], 'plot' => ['required', 'integer'],
                'ht' => ['required', 'numeric'], 'cotno' => ['nullable', 'integer'], 'leafno' => ['required', 'integer'],
                'x' => ['required', 'numeric', $coordinateRule], 'y' => ['required', 'numeric', $coordinateRule],
                'recruit' => ['required', 'in:R,O,T,N,S'], 'status' => ['required', 'in:A,G,D,N'],
                'sprout' => ['required', 'in:TRUE,FALSE'], 'note' => ['nullable', 'string', 'max:255'],
            ]);
            if ($validation->fails()) $this->issue($issues, implode('；', $validation->errors()->all()), $row);
            if (trim((string) $row->alternote) !== '' && !$row->alternote_completed) $this->issue($issues, '特殊修改尚未勾選完成。', $row);
            $individualGroup = $individuals->get($row->mtag, collect());
            $stemGroup = $stems->get($row->tag, collect());
            $individual = $individualGroup->first();
            $stem = $stemGroup->first();
            if ($individualGroup->count() > 1 || $stemGroup->count() > 1) {
                $this->issue($issues, '正式個體或枝幹有重複的有效編號。', $row);
                continue;
            }
            if ($stem && $stem->mtag !== $row->mtag) $this->issue($issues, '正式枝幹與工作資料的 mtag 歸屬不符。', $row);
            if ($individual && ($individual->trap != $row->trap || $individual->plot != $row->plot || $individual->csp !== $row->csp)) {
                $this->issue($issues, '工作資料與有效個體的樣站、小樣區或種類不同，請先處理特殊修改。', $row);
            }
            $isNew = in_array($row->recruit, ['R', 'T'], true);
            if (!$individual || !$stem) {
                if (!$isNew) {
                    $this->issue($issues, '舊苗找不到有效個體或枝幹；請填寫特殊修改後處理（可查看歷史軟刪除資料）。', $row);
                } elseif ($this->db()->table('seedling_stems')->where('tag', $row->tag)->whereNotNull('deleted_at')->exists()
                    || (!$individual && $this->db()->table('seedling_individuals')->where('mtag', $row->mtag)->whereNotNull('deleted_at')->exists())) {
                    $this->issue($issues, '此新增編號有軟刪除／改號歷史，請先在特殊修改確認有效資料。', $row);
                } else {
                    if (!$individual) $newIndividuals[$row->mtag] = true;
                    if (!$stem) $newStems[$row->tag] = true;
                }
            } elseif ($row->recruit === 'R' && !$resuming
                && !(trim((string) $row->alternote) !== '' && $row->alternote_completed)) {
                $this->issue($issues, '新增苗 R 的 tag 已有有效枝幹，請確認是否重號。', $row);
            }
            $main = $mainRows->get($row->mtag);
            if (!$individual && !$main) $this->issue($issues, '新增個體沒有主幹工作資料。', $row);
            if ($row->sprout === 'FALSE' && $row->tag !== $row->mtag) $this->issue($issues, '主幹 tag 必須等於 mtag。', $row);
            if ($row->sprout === 'TRUE' && (!str_starts_with($row->tag, $row->mtag . '.') || !ctype_digit(substr($row->tag, strlen($row->mtag) + 1)))) {
                $this->issue($issues, '分支 tag 必須是 mtag 加數字枝號。', $row);
            }
            $records = $existingRecords->get($row->tag, collect());
            if ($records->count() > 1) $this->issue($issues, '同一 tag／census 有多筆有效正式調查。', $row);
            foreach ($records as $existing) {
                if (!$resuming || !$this->matches((array) $existing, $this->recordValues($data))) {
                    $this->issue($issues, '同一 tag／census 已有正式調查資料，無法直接重複匯入。', $row);
                }
            }
        }
        if ($existingRecords->keys()->diff($rows->pluck('tag'))->isNotEmpty()) $this->issue($issues, '本期正式調查含工作表以外的有效編號，請先盤點。');
        // 同株資料共用座標；分支的 0／0 不可覆寫主幹位置。
        foreach ($rows->groupBy('mtag') as $group) {
            $main = $group->first(fn ($row) => $row->sprout === 'FALSE');
            foreach ($group as $row) {
                if ($main && ($main->trap != $row->trap || $main->plot != $row->plot || $main->csp !== $row->csp)) {
                    $this->issue($issues, '同株主幹與分支的樣站、小樣區或種類不一致。', $row);
                }
            }
        }
        foreach (['record2', 'slcov1', 'slcov2', 'slroll1', 'slroll2'] as $table) {
            foreach ($this->db()->table($table)->get() as $row) {
                $valid = validator((array) $row, ['date' => ['required', 'date_format:Y-m-d']]);
                if ($valid->fails() || ($first && ((int) $row->year !== (int) $first->year || (int) $row->month !== (int) $first->month))
                    || ($table === 'record2' && (int) $row->census !== $census)) {
                    $this->issue($issues, $table . ' 的日期或調查期次不正確。');
                    break;
                }
            }
        }
        $existingCov = $this->db()->table('seedling_cov')->where('census', $census)->get()->groupBy(fn ($row) => $row->trap . ':' . $row->plot);
        $covColumns = Schema::connection('mysql3')->getColumnListing('seedling_cov');
        $covGroups = $this->db()->table('slcov1')->get()->groupBy(fn ($row) => $row->trap . ':' . $row->plot);
        foreach ($covGroups as $key => $group) {
            if ($group->count() > 1) $this->issue($issues, '覆蓋度有重複的 Trap／Plot：' . $group->first()->trap . '/' . $group->first()->plot);
            $row = (array) $group->first();
            $validation = app(SeedlingEntryValidator::class)->environment($row);
            if ($validation['pass'] !== '1') $this->issue($issues, '覆蓋度：' . $validation['datasavenote']);
            $values = array_intersect_key($row, array_flip($covColumns));
            unset($values['id']);
            $values['census'] = $census;
            $values['ht'] = 0;
            $values['note'] = $values['note'] ?? '';
            $existing = $existingCov->get($key, collect());
            if ($existing->isNotEmpty() && (!$resuming || $existing->count() !== 1 || !$this->matches((array) $existing->first(), $values))) {
                $this->issue($issues, '同一期次已有覆蓋度資料或內容不符：' . $key);
            }
        }
        if ($existingCov->keys()->diff($covGroups->keys())->isNotEmpty()) $this->issue($issues, '本期正式覆蓋度含工作表以外的 Trap／Plot，請先盤點。');
        $rolls = $this->db()->table('slroll1')->orderBy('id')->get();
        foreach ($rolls as $row) {
            $validation = app(SeedlingEntryValidator::class)->ring((array) $row);
            if ($validation['pass'] !== '1') $this->issue($issues, '撿到環 ' . $row->tag . '：' . strip_tags($validation['datasavenote']));
        }
        if (!Schema::connection('mysql3')->hasTable('seedling_roll')) {
            $this->issue($issues, '正式撿到環表 seedling_roll 不存在，請先執行 migration。');
        } else {
            $existingRolls = $this->db()->table('seedling_roll')->where('census', $census)->get();
            if ($existingRolls->isNotEmpty() && (!$resuming || $this->rollSignature($existingRolls) !== $this->rollSignature($rolls, $census))) {
                $this->issue($issues, '同一期次已有撿到環資料或內容不符，請先盤點。');
            }
        }
        $counts['individuals'] = count($newIndividuals);
        $counts['stems'] = count($newStems);
        return compact('issues', 'census', 'suffix', 'counts', 'resuming') + ['official_census' => $official];
    }

    private function recordValues(array $row): array
    {
        $fields = ['census', 'tag', 'year', 'month', 'date', 'ht', 'cotno', 'leafno', 'recruit', 'status', 'note'];
        return array_intersect_key($row, array_flip($fields));
    }

    private function rollValues(object $row, int $census): array
    {
        return ['census' => $census, 'year' => $row->year, 'month' => $row->month, 'date' => $row->date,
            'trap' => $row->trap, 'plot' => $row->plot, 'tag' => $row->tag,
            'note' => trim((string) $row->note) === '' ? null : $row->note];
    }

    /** 撿到環可重複記錄同一 tag，以排序後的內容清單核對。 */
    private function rollSignature($rows, ?int $census = null): array
    {
        return collect($rows)->map(function ($row) use ($census) {
            $values = $census === null ? $this->rollValues($row, (int) $row->census) : $this->rollValues($row, $census);
            return json_encode(array_map(fn ($value) => (string) $value, $values));
        })->sort()->values()->all();
    }

    private function matches(array $existing, array $values): bool
    {
        foreach ($values as $key => $value) {
            if ((string) ($existing[$key] ?? '') !== (string) ($value ?? '')) {
                if (is_numeric($existing[$key] ?? null) && is_numeric($value) && $existing[$key] == $value) continue;
                return false;
            }
        }
        return true;
    }

    private function tableHash(string $table, bool $ignoreId = false): string
    {
        $hash = hash_init('sha256');
        foreach ($this->db()->table($table)->orderBy('id')->cursor() as $row) {
            $values = (array) $row;
            if ($ignoreId) unset($values['id']);
            hash_update($hash, json_encode($values, JSON_THROW_ON_ERROR) . "\n");
        }
        return hash_final($hash);
    }

    private function quote(string $table): string
    {
        return '`' . str_replace('`', '``', $table) . '`';
    }

    private function backup(string $source, string $target): void
    {
        $schema = Schema::connection('mysql3');
        if (!$schema->hasTable($target)) {
            $sql = $this->db()->getDriverName() === 'sqlite'
                ? 'CREATE TABLE ' . $this->quote($target) . ' AS SELECT * FROM ' . $this->quote($source) . ' WHERE 1=0'
                : 'CREATE TABLE ' . $this->quote($target) . ' LIKE ' . $this->quote($source);
            $this->db()->statement($sql);
            $this->db()->statement('INSERT INTO ' . $this->quote($target) . ' SELECT * FROM ' . $this->quote($source));
        }
        if ($schema->getColumnListing($source) !== $schema->getColumnListing($target)
            || $this->tableHash($source, $source === 'seedling') !== $this->tableHash($target, $source === 'seedling')) {
            throw new \DomainException('備份表已存在但與來源內容不符，未覆蓋：' . $target);
        }
    }

    private function importRows(int $census, string $actor): void
    {
        $rows = $this->active('record1')->orderBy('id')->get();
        $stamp = now()->toDateTimeString();
        $individuals = $this->active('seedling_individuals')->get()->keyBy('mtag');
        $stems = $this->active('seedling_stems')->get()->keyBy('tag');
        $records = $this->active('seedling_records')->where('census', $census)->get()->keyBy('tag');
        $newRecords = [];
        foreach ($rows->groupBy('mtag') as $mtag => $group) {
            $main = $group->first(fn ($row) => $row->sprout === 'FALSE');
            $individual = $individuals->get($mtag);
            if (!$individual) {
                $this->spcodes = $this->spcodes ?: SiteSpecies::query()->fushan()->pluck('spcode', 'csp')->all();
                $spcode = trim((string) ($this->spcodes[$main->csp] ?? ''));
                $this->db()->table('seedling_individuals')->insert([
                    'mtag' => $mtag, 'trap' => $main->trap, 'plot' => $main->plot, 'csp' => $main->csp,
                    'x' => $main->x, 'y' => $main->y, 'spcode' => $spcode !== '' && !str_starts_with(strtoupper($spcode), 'UNK') ? $spcode : 'UNKUNK',
                    'created_at' => $stamp, 'updated_id' => $actor,
                ]);
            } elseif ($main && ($individual->x != $main->x || $individual->y != $main->y)) {
                $this->db()->table('seedling_individuals')->where('id', $individual->id)->update([
                    'x' => $main->x, 'y' => $main->y, 'updated_at' => $stamp, 'updated_id' => $actor,
                ]);
            }
            foreach ($group as $row) {
                if (!$stems->has($row->tag)) {
                    $parts = explode('.', $row->tag, 2);
                    $values = ['tag' => $row->tag, 'mtag' => $row->mtag, 'ind' => $row->ind, 'sprout' => $row->sprout,
                        'created_at' => $stamp, 'updated_id' => $actor];
                    if (Schema::connection('mysql3')->hasColumn('seedling_stems', 'branch')) $values['branch'] = (int) ($parts[1] ?? 0);
                    $this->db()->table('seedling_stems')->insert($values);
                }
                $values = $this->recordValues((array) $row);
                $existing = $records->get($row->tag);
                if (!$existing) $newRecords[] = $values + ['created_at' => $stamp, 'updated_id' => $actor];
                elseif (!$this->matches((array) $existing, $values)) throw new \DomainException('已匯入的調查內容不符：' . $row->tag);
            }
        }
        foreach (array_chunk($newRecords, 500) as $chunk) $this->db()->table('seedling_records')->insert($chunk);
        $columns = Schema::connection('mysql3')->getColumnListing('seedling_cov');
        foreach ($this->db()->table('slcov1')->orderBy('id')->get() as $row) {
            $values = array_intersect_key((array) $row, array_flip($columns));
            unset($values['id']);
            $values['census'] = $census;
            $values['ht'] = 0;
            $values['note'] = $values['note'] ?? '';
            $existing = $this->db()->table('seedling_cov')->where('census', $census)->where('trap', $row->trap)->where('plot', $row->plot)->get();
            if ($existing->isEmpty()) $this->db()->table('seedling_cov')->insert($values);
            elseif ($existing->count() !== 1 || !$this->matches((array) $existing->first(), $values)) {
                throw new \DomainException('已匯入的覆蓋度內容不符：' . $row->trap . '/' . $row->plot);
            }
        }
        $rolls = $this->db()->table('slroll1')->orderBy('id')->get();
        $existingRolls = $this->db()->table('seedling_roll')->where('census', $census)->get();
        if ($existingRolls->isEmpty() && $rolls->isNotEmpty()) {
            $this->db()->table('seedling_roll')->insert($rolls->map(fn ($row) => $this->rollValues($row, $census)
                + ['created_at' => $stamp, 'updated_id' => $actor])->all());
        }
        if ($this->rollSignature($this->db()->table('seedling_roll')->where('census', $census)->get()) !== $this->rollSignature($rolls, $census)) {
            throw new \DomainException('撿到環匯入後核對失敗。');
        }
        // 檢查每筆來源都有有效且一致的正式列，才進入重建與清理。
        $officialRecords = $this->active('seedling_records')->where('census', $census)->get()->groupBy('tag');
        foreach ($rows as $row) {
            $existing = $officialRecords->get($row->tag, collect());
            if ($existing->count() !== 1 || !$this->matches((array) $existing->first(), $this->recordValues((array) $row))) {
                throw new \DomainException('匯入後核對失敗：' . $row->tag);
            }
        }
    }

    private function analysisQuery()
    {
        return $this->db()->table('seedling_records as r')->join('seedling_stems as st', 'r.tag', '=', 'st.tag')
            ->join('seedling_individuals as i', 'st.mtag', '=', 'i.mtag')
            ->whereNull('r.deleted_at')->whereNull('st.deleted_at')->whereNull('i.deleted_at');
    }

    private function analysisColumns(): array
    {
        $sources = [];
        foreach (['r' => 'seedling_records', 'st' => 'seedling_stems', 'i' => 'seedling_individuals'] as $alias => $table) {
            foreach (Schema::connection('mysql3')->getColumnListing($table) as $column) $sources[$column] ??= $alias;
        }
        // 整併表欄名與來源欄名不同者：sp 取個體的 spcode。
        $renamed = ['sp' => 'COALESCE(i.' . $this->quote('spcode') . ", '')"];
        $columns = [];
        $select = [];
        foreach (Schema::connection('mysql3')->getColumnListing('seedling') as $column) {
            if ($column === 'id') continue;
            if (isset($renamed[$column]) && isset($sources['spcode'])) {
                $expression = $renamed[$column];
            } elseif (isset($sources[$column])) {
                $expression = $sources[$column] . '.' . $this->quote($column);
            } else {
                continue;
            }
            $columns[] = $column;
            $select[] = DB::raw($column === 'note' ? 'COALESCE(' . $expression . ", '')" : $expression);
        }
        if ($columns === []) throw new \DomainException('seedling 沒有可重建的共同欄位。');
        return [$columns, $select];
    }

    /** 主幹（tag 等於 mtag）為 FALSE，分支為 TRUE；不符者直接校正，不另記修改者。 */
    public function normalizeSprout(array $mtags): void
    {
        foreach (['FALSE' => '=', 'TRUE' => '<>'] as $sprout => $operator) {
            $this->active('seedling_stems')->whereIn('mtag', array_map('strval', $mtags))
                ->whereColumn('tag', $operator, 'mtag')
                ->when($sprout === 'FALSE', fn ($query) => $query->whereNotIn('tag', self::SPROUT_MAIN_EXCEPTIONS))
                ->where(fn ($query) => $query->whereNull('sprout')->orWhere('sprout', '<>', $sprout))
                ->update(['sprout' => $sprout]);
        }
    }

    /** 依正式三表重建指定植株的整併列；與資料修改共用呼叫端的 transaction。 */
    public function syncAnalysis(array $mtags): void
    {
        $mtags = array_values(array_unique(array_map('strval', $mtags)));
        if ($mtags === []) return;
        $this->normalizeSprout($mtags);
        [$columns, $select] = $this->analysisColumns();
        $this->db()->table('seedling')->whereIn('mtag', $mtags)->delete();
        $this->db()->table('seedling')->insertUsing($columns, $this->analysisQuery()->whereIn('st.mtag', $mtags)
            ->select($select)->orderBy('r.census')->orderBy('st.tag'));
    }

    private function rebuildAnalysis(): void
    {
        [$columns, $select] = $this->analysisColumns();
        $this->db()->transaction(function () use ($columns, $select) {
            $this->db()->table('seedling')->delete();
            $this->db()->table('seedling')->insertUsing($columns, $this->analysisQuery()->select($select)->orderBy('r.census')->orderBy('st.tag'));
            if ($this->db()->table('seedling')->count() !== $this->analysisQuery()->count()) throw new \DomainException('整併表重建筆數不符。');
        });
    }

    public function run(string $actor): array
    {
        $disk = Storage::disk('local');
        $disk->makeDirectory('seedling-import');
        $lock = fopen($disk->path('seedling-import/run.lock'), 'c');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
            if ($lock) fclose($lock);
            throw new \DomainException('已有資料整理匯入正在執行，請稍後查看結果。');
        }
        try {
            $check = $this->check();
            if ($check['issues'] !== []) throw new \DomainException('檢查未通過，請先處理頁面列出的問題。');
            $receipt = $this->receipt();
            if (!$check['resuming']) {
                $receipt = ['census' => $check['census'], 'suffix' => $check['suffix'], 'counts' => $check['counts'],
                    'actor' => $actor, 'started_at' => now()->toIso8601String(), 'stage' => 'prepared', 'work_hashes' => [], 'cleared' => []];
                foreach (self::WORK_TABLES as $table) $receipt['work_hashes'][$table] = $this->tableHash($table);
                $this->saveReceipt($receipt);
            }
            if (in_array($receipt['stage'], ['prepared', 'importing'], true)) {
                foreach (['record2' => 'record_', 'slcov1' => 'slcov_', 'slroll1' => 'slroll_'] as $source => $prefix) {
                    $this->backup($source, $prefix . $receipt['suffix']);
                }
                foreach ($receipt['work_hashes'] as $table => $hash) {
                    if ($this->tableHash($table) !== $hash) throw new \DomainException('工作表已變更，停止匯入：' . $table);
                }
                $receipt['stage'] = 'importing';
                $this->saveReceipt($receipt);
                $this->importRows($receipt['census'], $actor);
                $this->rebuildAnalysis();
                $this->backup('seedling', 'seedling_' . $receipt['suffix']);
                $receipt['stage'] = 'clearing';
                $this->saveReceipt($receipt);
            }
            if ($receipt['stage'] === 'clearing') {
                $this->clearWorkTables($receipt);
                $receipt['stage'] = 'pruning';
                $this->saveReceipt($receipt);
            }
            $receipt['retention'] = $this->pruneBackups($receipt['census'], $receipt['suffix']);
            $receipt['stage'] = 'completed';
            $receipt['completed_at'] = now()->toIso8601String();
            $this->saveReceipt($receipt);
            return $receipt;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private function clearWorkTables(array &$receipt): void
    {
        // 清理跨資料表及檔案進度；鎖住全部工作表後先核對，再逐表記錄，保留中斷接續。
        $mysql = $this->db()->getDriverName() === 'mysql';
        if ($mysql) $this->db()->statement('LOCK TABLES ' . implode(', ', array_map(fn ($table) => $this->quote($table) . ' WRITE', self::WORK_TABLES)));
        try {
            foreach (self::WORK_TABLES as $table) {
                if (in_array($table, $receipt['cleared'], true)) {
                    if ($this->db()->table($table)->exists()) throw new \DomainException('已清理的工作表又有資料，停止以免刪除新資料：' . $table);
                } elseif ($this->db()->table($table)->exists() && $this->tableHash($table) !== $receipt['work_hashes'][$table]) {
                    throw new \DomainException('工作表內容已變更，未清空：' . $table);
                }
            }
            foreach (self::WORK_TABLES as $table) {
                if (in_array($table, $receipt['cleared'], true)) continue;
                $this->db()->table($table)->delete();
                $receipt['cleared'][] = $table;
                $this->saveReceipt($receipt);
            }
        } finally {
            if ($mysql) $this->db()->statement('UNLOCK TABLES');
        }
    }

    private function pruneBackups(int $currentCensus, string $currentSuffix): string
    {
        $schema = Schema::connection('mysql3');
        $groups = [];
        foreach ($schema->getTableListing() as $table) {
            $table = basename(str_replace('.', '/', $table));
            if (!preg_match('/^(record|slrecord|slcov|slroll|seedling)_(\d{6})$/D', $table, $match)) continue;
            $groups[$match[2]][$match[1]] = $table;
        }
        $identified = [];
        foreach ($groups as $suffix => $tables) {
            $census = null;
            foreach (['record', 'slrecord'] as $prefix) {
                if (!isset($tables[$prefix]) || !$schema->hasColumn($tables[$prefix], 'census')) continue;
                $values = $this->db()->table($tables[$prefix])->distinct()->pluck('census');
                if ($values->count() !== 1 || (int) $values->first() < 1) return '備份保留未執行：' . $tables[$prefix] . ' 無法唯一判定 census，未刪除舊備份。';
                if ($census !== null && $census !== (int) $values->first()) return '備份保留未執行：新舊命名備份的 census 不一致，未刪除舊備份。';
                $census = (int) $values->first();
            }
            if (isset($tables['seedling']) && $schema->hasColumn($tables['seedling'], 'census')) {
                // 整併表包含全部歷史，最大 census 才是快照所屬期次。
                $max = (int) $this->db()->table($tables['seedling'])->max('census');
                if ($max < 1 || ($census !== null && $max !== $census)) return '備份保留未執行：同年月備份的 census 不一致，未刪除舊備份。';
                $census ??= $max;
            }
            if ($census === null || $census > $currentCensus) return '備份保留未執行：存在無法判定或較新的備份期次，未刪除舊備份。';
            $identified[$suffix] = $census;
        }
        $keep = collect($identified)->values()->unique()->sortDesc()->take(4)->all();
        if (!in_array($currentCensus, $keep, true) || !isset($identified[$currentSuffix])) throw new \DomainException('本次備份未納入保留名單，停止刪除備份。');
        $dropped = 0;
        foreach ($groups as $suffix => $tables) {
            if (in_array($identified[$suffix], $keep, true)) continue;
            // 先刪附屬表，最後刪識別期次的表；中斷重試仍可辨識剩餘群組。
            foreach (['slroll', 'slcov', 'seedling', 'record', 'slrecord'] as $prefix) {
                if (isset($tables[$prefix])) {
                    $schema->drop($tables[$prefix]);
                    $dropped++;
                }
            }
        }
        return '已保留最近四次調查備份，刪除 ' . $dropped . ' 張較早備份表。';
    }
}
