<?php

namespace App\Services\Hapen;

use App\Support\DataEntry\SaveFeedback;
use App\Support\TreeEntry\TreeEntryProfileResolver;
use App\Support\TreeEntry\TreeEntryValidator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TreeEntryService
{
    private const EDITABLE = ['date', 'status', 'code', 'dbh', 'pom', 'note', 'confirm'];

    private const IDENTITY = ['stemid', 'tag', 'branch', 'qx', 'qy', 'sqx', 'sqy', 'csp', 'dbh99'];

    public function query(string $entry): Builder
    {
        if (! in_array($entry, ['1', '2'], true)) {
            throw ValidationException::withMessages(['entry' => '輸入次數不正確。']);
        }

        return DB::connection('hapen_tree')->table('record'.$entry)->where('show', 1);
    }

    public function units(string $entry): array
    {
        $order = ['11' => 0, '12' => 1, '22' => 2, '21' => 3];

        return $this->query($entry)->select(['qx', 'qy', 'sqx', 'sqy'])->distinct()->get()
            ->map(fn ($row) => array_map('intval', (array) $row))
            ->sort(fn ($a, $b) => [$a['qx'], $a['qy'], $order[$a['sqx'].$a['sqy']]] <=> [$b['qx'], $b['qy'], $order[$b['sqx'].$b['sqy']]])
            ->values()->all();
    }

    public function rows(string $entry, array $unit): array
    {
        $fields = array_column(config('tree-entry.surveys.hapen_tree.columns'), 'data');

        return $this->query($entry)->where($unit)->select($fields)->get()
            ->sort(fn ($a, $b) => strnatcmp($a->tag, $b->tag) ?: $a->branch <=> $b->branch)
            ->map(function ($row) {
                $row = (array) $row;
                foreach (['date', 'status', 'code', 'dbh', 'note', 'confirm'] as $field) {
                    $row[$field] ??= '';
                }

                return $row;
            })->values()->all();
    }

    public function firstWithoutDate(string $entry): ?array
    {
        $row = $this->query($entry)
            ->where(fn (Builder $query) => $query->whereNull('date')->orWhere('date', '')->orWhere('date', '0000-00-00'))
            ->orderBy('qx')->orderBy('qy')
            ->orderByRaw('CASE WHEN sqx = 1 AND sqy = 1 THEN 0 WHEN sqx = 1 AND sqy = 2 THEN 1 WHEN sqx = 2 AND sqy = 2 THEN 2 ELSE 3 END')
            ->first(['qx', 'qy', 'sqx', 'sqy']);

        return $row ? array_map('intval', (array) $row) : null;
    }

    public function save(string $entry, array $unit, array $submitted, string $actor): array
    {
        return DB::connection('hapen_tree')->transaction(function () use ($entry, $unit, $submitted, $actor): array {
            $stored = $this->query($entry)->where($unit)->lockForUpdate()->get()->keyBy('stemid');
            $errors = [];
            $rows = array_values($submitted);
            $seen = [];
            $skipped = 0;
            $updates = [];
            $mainStatuses = $stored->where('branch', 0)->pluck('status', 'tag')->all();
            $mainOnly = (bool) config('tree-entry.surveys.hapen_tree.mainStemStatusOnly', false);
            foreach ($rows as $index => $row) {
                if (! is_array($row)) {
                    $errors[] = $this->error($index, 'stemid', '格式不正確，請重新載入。');

                    continue;
                }
                $stemid = is_string($row['stemid'] ?? null) ? $row['stemid'] : '';
                $original = $stored->get($stemid);
                if (! $original || isset($seen[$stemid])) {
                    $errors[] = $this->error($index, 'stemid', '資料重複或不屬於目前小區。');

                    continue;
                }
                $seen[$stemid] = true;
                $badTypes = false;
                foreach (array_merge(self::IDENTITY, self::EDITABLE, ['version']) as $field) {
                    if (isset($row[$field]) && ! is_scalar($row[$field])) {
                        $errors[] = $this->error($index, $field, '欄位格式不正確。');
                        $badTypes = true;
                    }
                }
                if ($badTypes) {
                    continue;
                }
                if (in_array($row['date'] ?? '', ['', null, '0000-00-00'], true)) {
                    $skipped++;

                    continue;
                }
                foreach (self::IDENTITY as $field) {
                    if ((string) ($row[$field] ?? '') !== (string) $original->$field) {
                        $errors[] = $this->error($index, $field, "{$stemid} 的背景欄位不可修改。");
                    }
                }
                if (! array_key_exists('version', $row) || (string) $row['version'] !== (string) $original->version) {
                    $errors[] = $this->error($index, 'date', "{$stemid} 已由其他作業更新，請另開頁面核對最新資料；目前輸入仍保留。");
                }
                if ($mainOnly && $original->status !== '-9' && (int) $original->branch > 0 && ($row['status'] ?? '') !== '' && ($row['status'] ?? null) !== null) {
                    $errors[] = $this->error($index, 'status', "{$stemid} 為分枝，不可直接輸入 Status。");
                }
                $updates[$index] = $row;
                if ((int) $original->branch === 0) {
                    $mainStatuses[$original->tag] = (string) ($row['status'] ?? '');
                }
            }
            if (count($seen) !== $stored->count()) {
                $errors[] = $this->error(0, 'stemid', '送出名單不完整，請保留目前輸入並重新核對小區資料。');
            }
            // Main-stem Status affects its branches, so validate the whole subquadrat before writing.
            $validator = app(TreeEntryValidator::class);
            $rules = app(TreeEntryProfileResolver::class)->validationRules('hapen_tree');
            foreach ($updates as $index => $row) {
                $original = $stored[$row['stemid']];
                $effective = $row;
                $isNew = $original->status === '-9';
                if ($isNew) {
                    $effective['status'] = '';
                    if (! is_numeric($row['dbh'] ?? null) || (float) $row['dbh'] < 1) {
                        $errors[] = $this->error($index, 'dbh', '新增植株 DBH 必須大於或等於 1。');
                    }
                    if (! is_numeric($row['pom'] ?? null) || (float) $row['pom'] <= 0) {
                        $errors[] = $this->error($index, 'pom', '新增植株 POM 必須大於 0。');
                    }
                    if ((string) ($row['status'] ?? '') !== '-9' || ! in_array($row['confirm'] ?? '', ['', null, false], true)) {
                        $errors[] = $this->error($index, 'status', '新增植株的 Status 固定為 -9，不能勾選縮水。');
                    }
                }
                if ($mainOnly && (int) $original->branch > 0) {
                    if (! array_key_exists($original->tag, $mainStatuses)) {
                        $errors[] = $this->error($index, 'status', "{$original->stemid} 缺少主幹，無法驗證狀態。");

                        continue;
                    }
                    $effective['status'] = $mainStatuses[$original->tag] === '-9' ? '' : $mainStatuses[$original->tag];
                }
                $result = $validator->validate([$effective], $isNew ? [] : [$original->stemid => ['dbh' => $original->dbh99, 'pom' => $original->previous_pom]], $rules, $isNew ? 'new' : 'existing');
                foreach ($result->errors as $error) {
                    $errors[] = array_merge($error, ['row' => $index, 'recordKey' => $original->stemid]);
                }
                if (! is_numeric($row['pom'] ?? null) || ! is_finite((float) $row['pom'])) {
                    $errors[] = $this->error($index, 'pom', 'POM 必須為有效數值。');
                }
                if (mb_strlen((string) ($row['note'] ?? '')) > 16000) {
                    $errors[] = $this->error($index, 'note', '備註不可超過 16000 字元。');
                }
                if (! in_array($row['confirm'] ?? '', ['', '1', 1, null, false, true], true)) {
                    $errors[] = $this->error($index, 'confirm', '縮水確認值不正確。');
                }
                $normalized = $result->rows[0];
                if ($isNew) {
                    $normalized['status'] = '-9';
                } elseif ($mainOnly && (int) $original->branch > 0) {
                    $normalized['status'] = '';
                }
                $updates[$index] = $normalized;
            }
            if ($errors !== []) {
                return $this->result(false, 0, $skipped, $errors);
            }
            $changed = 0;
            foreach ($updates as $row) {
                $original = $stored[$row['stemid']];
                $values = [];
                foreach (self::EDITABLE as $field) {
                    $value = $row[$field] ?? '';
                    if (in_array($field, ['dbh', 'pom'], true)) {
                        $value = (float) $value;
                    } elseif ($field === 'confirm') {
                        $value = in_array($value, ['1', 1, true], true) ? '1' : '';
                    } else {
                        $value = (string) $value;
                    }
                    if ((string) $original->$field !== (string) $value) {
                        $values[$field] = $value;
                    }
                }
                if ($values !== []) {
                    $this->query($entry)->where('id', $original->id)->update($values + [
                        'version' => $original->version + 1, 'updated_id' => $actor, 'updated_at' => now(),
                    ]);
                    $changed++;
                }
            }

            return $this->result(true, $changed, $skipped, []) + ['rows' => $this->rows($entry, $unit)];
        });
    }

    public function speciesOptions(): array
    {
        return DB::connection('hapen_tree')->table('fs2ha_splist')->pluck('common_name_c')
            ->filter()->push('unknown')->unique()->sort()->values()->all();
    }

    public function saveSpecialModification(string $entry, array $unit, array $submitted, string $actor): array
    {
        $failure = fn (string $field, string $message) => ['ok' => false, 'errors' => [compact('field', 'message')], 'message' => $message];
        $validation = Validator::make($submitted, [
            'stemid' => ['required', 'string'], 'version' => ['required', 'integer', 'min:0'],
            'qx' => ['nullable', 'integer', 'between:0,9'], 'qy' => ['nullable', 'integer', 'between:0,19'],
            'sqx' => ['nullable', 'integer', 'between:1,2'], 'sqy' => ['nullable', 'integer', 'between:1,2'],
            'tag' => ['nullable', 'string', 'max:100'], 'b' => ['nullable', 'integer', 'between:0,65535'],
            'csp' => ['nullable', 'string', Rule::in($this->speciesOptions())],
            'pom' => ['nullable', 'numeric', 'gt:0'], 'other' => ['nullable', 'string', 'max:16000'],
        ]);
        if ($validation->fails()) {
            $errors = collect($validation->errors()->messages())->flatMap(fn ($messages, $field) => array_map(fn ($message) => ['field' => $field, 'message' => $message], $messages))->values()->all();

            return ['ok' => false, 'errors' => $errors, 'message' => $errors[0]['message']];
        }
        $values = [];
        foreach (['qx', 'qy', 'sqx', 'sqy', 'tag', 'b', 'csp', 'pom', 'other'] as $field) {
            $value = $submitted[$field] ?? null;
            $value = is_string($value) ? trim($value) : $value;
            if ($value === null || $value === '') {
                continue;
            }
            if (in_array($field, ['qx', 'qy', 'sqx', 'sqy', 'b'], true)) {
                $value = (int) $value;
            } elseif ($field === 'pom') {
                if (! is_finite((float) $value)) {
                    return $failure('pom', '原 POM 必須為有效數值。');
                }
                $value = (float) $value;
            }
            $values[$field] = $value;
        }
        if ($values === []) {
            return $failure('stemid', '請至少填寫一個需要修改的欄位。');
        }

        return DB::connection('hapen_tree')->transaction(function () use ($entry, $unit, $submitted, $actor, $values, $failure): array {
            $stored = $this->query($entry)->where($unit)->where('stemid', $submitted['stemid'])->lockForUpdate()->first();
            if (! $stored) {
                return $failure('stemid', '找不到目前小樣區的資料，請重新載入。');
            }
            if ((string) $stored->status === '-9') {
                return $failure('stemid', '新增植株不提供特殊修改，背景錯誤請刪除後重新新增。');
            }
            if ((string) $stored->version !== (string) $submitted['version']) {
                return $failure('stemid', '資料已由其他作業更新，請關閉視窗並重新載入核對；目前修改尚未儲存。');
            }
            $newStemid = ($values['tag'] ?? $stored->tag).'.'.($values['b'] ?? $stored->branch);
            if ($newStemid !== $stored->stemid && $this->query($entry)->where('stemid', $newStemid)->exists()) {
                return $failure('tag', "修改後的 stemid {$newStemid} 已存在，tag 與 b 不會儲存。");
            }
            $this->query($entry)->where('id', $stored->id)->update([
                'alternote' => json_encode($values, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'version' => $stored->version + 1, 'updated_id' => $actor, 'updated_at' => now(),
            ]);

            return ['ok' => true, 'errors' => [], 'message' => "{$stored->stemid} 特殊修改已儲存。", 'rows' => $this->rows($entry, $unit)];
        });
    }

    private function result(bool $ok, int $changed, int $skipped, array $errors): array
    {
        $failed = count(array_unique(array_column($errors, 'row')));
        $status = SaveFeedback::status($changed, $failed);

        return ['ok' => $ok, 'status' => $status, 'message' => SaveFeedback::message($status, $changed, $skipped, $failed),
            'counts' => ['saved' => $changed, 'skipped' => $skipped, 'failed' => $failed], 'errors' => $errors];
    }

    private function error(int $row, string $field, string $message): array
    {
        return ['row' => $row, 'field' => $field, 'code' => 'invalid_entry', 'message' => $message];
    }
}
