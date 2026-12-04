<?php

namespace App\Services\Hapen;

use App\Support\TreeEntry\TreeEntryProfileResolver;
use App\Support\TreeEntry\TreeEntryValidator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class TreeRecruitService
{
    public function schemaReady(string $entry): bool
    {
        $this->table($entry);
        $columns = collect(Schema::connection('hapen_tree')->getColumns('record'.$entry))->keyBy('name');

        return collect(['source_id', 'dbh99', 'previous_pom'])->every(fn ($field) => (bool) ($columns[$field]['nullable'] ?? false));
    }

    public function blankRows(array $unit): array
    {
        return array_fill(0, config('tree-entry.surveys.hapen_tree.recruit.initialRows'), array_replace($unit, [
            'sqx' => '', 'sqy' => '',
            'date' => '', 'tag' => '', 'branch' => 0, 'csp' => '', 'code' => '', 'dbh' => '', 'pom' => 1.3, 'note' => '',
        ]));
    }

    public function speciesOptions(string $entry): array
    {
        $used = $this->table($entry)->where('show', 1)->select('csp')->selectRaw('COUNT(*) AS total')
            ->groupBy('csp')->orderByDesc('total')->orderBy('csp')->pluck('csp');

        return $used->merge(app(TreeEntryService::class)->speciesOptions())->filter()->unique()->values()->all();
    }

    public function save(string $entry, array $unit, array $submitted, string $actor): array
    {
        $this->table($entry);
        if (! $this->schemaReady($entry)) {
            return $this->failure([['row' => 0, 'field' => 'tag', 'message' => '請先執行新增植株資料表 migration。']]);
        }
        if (count($submitted) > 100) {
            return $this->failure([['row' => 0, 'field' => 'tag', 'message' => '一次最多處理 100 筆新增植株。']]);
        }
        $rows = [];
        $errors = [];
        $seen = [];
        $rules = app(TreeEntryProfileResolver::class)->validationRules('hapen_tree');
        foreach (array_values($submitted) as $index => $source) {
            if (! is_array($source)) {
                $errors[] = ['row' => $index, 'field' => 'tag', 'message' => '新增資料格式不正確。'];
                continue;
            }
            // Untouched preset rows are not input; a partially filled row must be validated.
            $defaults = $this->blankRows($unit)[0];
            $active = collect($defaults)->contains(fn ($value, $field) => (string) (is_scalar($source[$field] ?? null) ? $source[$field] : '') !== (string) $value);
            if (! $active) {
                continue;
            }
            $row = array_intersect_key($source, $defaults);
            foreach (['tag', 'csp', 'code', 'note', 'date'] as $field) {
                if (is_string($row[$field] ?? null)) {
                    $row[$field] = trim($row[$field]);
                }
            }
            $validation = Validator::make($row, [
                'date' => ['required', 'string', 'date_format:Y-m-d'],
                'qx' => ['required', 'integer', 'between:0,9', 'in:'.$unit['qx']],
                'qy' => ['required', 'integer', 'between:0,19', 'in:'.$unit['qy']],
                'sqx' => ['required', 'integer', 'between:1,2'], 'sqy' => ['required', 'integer', 'between:1,2'],
                'tag' => ['required', 'string', 'max:100'], 'branch' => ['required', 'integer', 'between:0,65535'],
                'csp' => ['required', 'string', 'max:255'], 'code' => ['nullable', 'string', 'max:20'],
                'dbh' => ['required', 'numeric', 'min:1'], 'pom' => ['required', 'numeric', 'gt:0'],
                'note' => ['nullable', 'string', 'max:16000'],
            ]);
            if ($validation->fails()) {
                foreach ($validation->errors()->messages() as $field => $messages) {
                    foreach ($messages as $message) {
                        $errors[] = ['row' => $index, 'field' => $field, 'message' => $message];
                    }
                }
                continue;
            }
            foreach (['qx', 'qy', 'sqx', 'sqy', 'branch'] as $field) {
                $row[$field] = (int) $row[$field];
            }
            if (! is_finite((float) $row['dbh']) || ! is_finite((float) $row['pom'])) {
                $errors[] = ['row' => $index, 'field' => 'dbh', 'message' => 'DBH 與 POM 必須為有效數值。'];
                continue;
            }
            $row['stemid'] = $row['tag'].'.'.$row['branch'];
            $row['status'] = '';
            $row['confirm'] = '';
            $result = app(TreeEntryValidator::class)->validate([$row], [], $rules, 'new');
            foreach ($result->errors as $error) {
                $errors[] = array_replace($error, ['row' => $index]);
            }
            if (isset($seen[$row['stemid']])) {
                $errors[] = ['row' => $index, 'field' => 'tag', 'message' => '本次新增表內有重複的 tag／b。'];
            }
            $seen[$row['stemid']] = true;
            $rows[$index] = $result->rows[0];
        }
        if ($errors !== []) {
            return $this->failure($errors);
        }
        if ($rows === []) {
            return ['ok' => true, 'status' => 'noop', 'message' => '沒有新增植株。', 'errors' => [], 'rows' => $this->blankRows($unit)];
        }

        return DB::connection('hapen_tree')->transaction(function () use ($entry, $unit, $rows, $actor): array {
            // Serialize additions to this input table; the unique stemid index is the final safeguard.
            $this->table($entry)->orderBy('id')->lockForUpdate()->first();
            $errors = [];
            $known = $this->table($entry)->whereIn('stemid', array_column($rows, 'stemid'))->lockForUpdate()->get()->keyBy('stemid');
            $mains = $this->table($entry)->where('branch', 0)->where('show', 1)
                ->whereIn('tag', array_column($rows, 'tag'))->lockForUpdate()->get()->keyBy('tag');
            $newMains = collect($rows)->where('branch', 0)->keyBy('tag');
            foreach ($rows as $index => $row) {
                if ($known->has($row['stemid'])) {
                    $errors[] = ['row' => $index, 'field' => 'tag', 'message' => $row['stemid'].' 已存在，不可重複新增。'];
                }
                if ($row['branch'] > 0) {
                    $main = $newMains->get($row['tag']) ?? ($mains->has($row['tag']) ? (array) $mains[$row['tag']] : null);
                    if (! $main) {
                        $errors[] = ['row' => $index, 'field' => 'branch', 'message' => '分枝必須有主幹，可於同批次一起新增。'];
                    } else {
                        foreach (array_keys($unit) as $field) {
                            if ((int) $main[$field] !== (int) $row[$field]) {
                                $errors[] = ['row' => $index, 'field' => 'sqx', 'message' => '分枝與主幹須在同一小區，R 分株實際位置請記於備註。'];
                                break;
                            }
                        }
                    }
                    if ($main && ! in_array((string) ($main['status'] ?? ''), ['', '-9'], true)) {
                        $errors[] = ['row' => $index, 'field' => 'branch', 'message' => '主幹目前不是可新增分枝的存活狀態，請先核對。'];
                    }
                }
            }
            if ($errors !== []) {
                return $this->failure($errors);
            }
            $names = DB::connection('hapen_tree')->table('fs2ha_splist')->get(['spcode', 'common_name_c'])->groupBy('common_name_c');
            foreach ($rows as $row) {
                $codes = ($names->get($row['csp']) ?? collect())->pluck('spcode')->filter()->unique()->values();
                $this->table($entry)->insert(array_intersect_key($row, array_flip(['date', 'qx', 'qy', 'sqx', 'sqy', 'tag', 'branch', 'csp', 'code', 'dbh', 'pom', 'note', 'stemid'])) + [
                    'source_id' => null, 'dbh99' => null, 'previous_pom' => null,
                    'spcode' => $row['csp'] === 'unknown' ? 'UNKUNK' : ($codes->count() === 1 ? $codes[0] : null),
                    'status' => '-9', 'show' => 1, 'confirm' => '', 'version' => 0,
                    'created_by' => $actor, 'updated_id' => $actor, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            return ['ok' => true, 'status' => 'success', 'message' => '已新增 '.count($rows).' 筆植株資料。',
                'errors' => [], 'rows' => $this->blankRows($unit)];
        });
    }

    public function delete(string $entry, array $unit, string $stemid, int $version): array
    {
        return DB::connection('hapen_tree')->transaction(function () use ($entry, $unit, $stemid, $version): array {
            $this->table($entry)->orderBy('id')->lockForUpdate()->first();
            $record = $this->table($entry)->where($unit)->where('stemid', $stemid)->lockForUpdate()->first();
            $message = null;
            if (! $record || $record->status !== '-9' || $record->source_id !== null) {
                $message = '只能刪除目前小區的新增植株。';
            } elseif ((int) $record->version !== $version) {
                $message = '資料已更新，請重新載入後再刪除。';
            } elseif ((int) $record->branch === 0 && $this->table($entry)->where('tag', $record->tag)->where('branch', '>', 0)->exists()) {
                $message = '此主幹仍有分枝，請先刪除分枝。';
            }
            if ($message !== null) {
                return ['ok' => false, 'status' => 'error', 'message' => $message, 'errors' => []];
            }
            $this->table($entry)->where('id', $record->id)->delete();

            return ['ok' => true, 'status' => 'success', 'message' => '已刪除新增植株 '.$stemid.'。', 'errors' => []];
        });
    }

    private function table(string $entry): \Illuminate\Database\Query\Builder
    {
        if (! in_array($entry, ['1', '2'], true)) {
            throw ValidationException::withMessages(['entry' => '輸入次數不正確。']);
        }

        return DB::connection('hapen_tree')->table('record'.$entry);
    }

    private function failure(array $errors): array
    {
        return ['ok' => false, 'status' => 'error', 'message' => '新增資料檢查未通過，本批次未寫入。', 'errors' => $errors];
    }
}
