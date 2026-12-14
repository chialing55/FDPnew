<?php

namespace App\Services\Fushan;

use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class SeedlingRenumberingService
{
    public function plan(array $individualRows, array $stemRows, string $currentTag): array
    {
        $db = DB::connection('mysql3');
        $plan = ['individuals' => [], 'stems' => [], 'retire' => []];
        foreach ($individualRows as $row) {
            if (!is_array($row) || !array_key_exists('mtag', $row)) continue;
            $old = $db->table('seedling_individuals')->where('id', $row['individual_id'] ?? null)->whereNull('deleted_at')->first();
            if (!$old) continue;
            $new = strtoupper(trim((string) $row['mtag']));
            if ($new === $old->mtag) continue;
            $this->validateTag($new, false);
            if ($db->table('seedling_individuals')->where('mtag', $new)->whereNull('deleted_at')->exists()) {
                throw new DomainException("mtag {$new} 已存在，整株換號不可合併既有個體。");
            }
            $plan['individuals'][$old->id] = ['old' => $old, 'mtag' => $new];
            foreach ($db->table('seedling_stems')->where('mtag', $old->mtag)->whereNull('deleted_at')->get() as $stem) {
                if ($stem->tag !== $old->mtag && !str_starts_with($stem->tag, $old->mtag . '.')) {
                    throw new DomainException("分支 {$stem->tag} 與主編號不一致，請先確認。");
                }
                $plan['stems'][$stem->id] = ['old' => $stem, 'tag' => $new . substr($stem->tag, strlen($old->mtag)), 'mtag' => $new];
            }
        }
        foreach ($stemRows as $row) {
            if (!is_array($row) || !array_key_exists('tag', $row)) continue;
            $old = $db->table('seedling_stems')->where('id', $row['stem_id'] ?? null)->whereNull('deleted_at')->first();
            if (!$old) continue;
            $new = strtoupper(trim((string) $row['tag']));
            if ($new === $old->tag) continue;
            foreach ($plan['individuals'] as $individual) {
                if ($individual['old']->mtag === $old->mtag) throw new DomainException('同株一次只能修改 individuals.mtag 或 stems.tag，請擇一操作。');
            }
            $this->validateTag($new, true);
            $mtag = explode('.', $new)[0];
            $target = $db->table('seedling_individuals')->where('mtag', $mtag)->whereNull('deleted_at')->first();
            if (!$target) throw new DomainException("目標個體 {$mtag} 不存在或已刪除。");
            $isMain = !in_array(strtoupper((string) $old->sprout), ['TRUE', '1'], true);
            if ($isMain && $mtag === $old->mtag) throw new DomainException('主幹不可改為自己植株的分支。');
            $plan['stems'][$old->id] = ['old' => $old, 'tag' => $new, 'mtag' => $mtag];
            if ($isMain) $plan['retire'][$old->mtag] = $target->id;
        }
        foreach ($plan['retire'] as $mtag => $targetId) {
            $missing = $db->table('seedling_stems')->where('mtag', $mtag)->whereNull('deleted_at')->get()
                ->filter(fn ($stem) => !isset($plan['stems'][$stem->id]) || $plan['stems'][$stem->id]['mtag'] === $mtag)
                ->pluck('tag')->all();
            if ($missing) throw new DomainException('主幹轉移前，請指定所有未刪除分支的新編號：' . implode('、', $missing));
        }
        $newTags = [];
        $newMtags = [];
        foreach ($plan['individuals'] as $item) {
            if (isset($newMtags[$item['mtag']])) throw new DomainException('本次整株新編號重複。');
            $newMtags[$item['mtag']] = true;
        }
        foreach ($plan['stems'] as $item) {
            if (isset($newTags[$item['tag']]) || $db->table('seedling_stems')->where('tag', $item['tag'])->whereNull('deleted_at')->exists()) {
                throw new DomainException("tag {$item['tag']} 已存在或本次送出重複。");
            }
            if (isset($plan['retire'][$item['mtag']])) throw new DomainException('目標個體也正在轉移，請分次操作。');
            $newTags[$item['tag']] = true;
        }
        if ($plan['stems'] || $plan['individuals']) {
            foreach (['seedling_individuals', 'seedling_stems'] as $table) {
                if (!Schema::connection('mysql3')->hasColumn($table, 'merge_to')) {
                    throw new DomainException('請先執行改號 merge_to migration，再進行改號。');
                }
            }
            $scope = $db->table('seedling_stems')->where('tag', $currentTag)->whereNull('deleted_at')->pluck('mtag')
                ->merge($db->table('seedling_individuals')->where('mtag', $currentTag)->whereNull('deleted_at')->pluck('mtag'))->unique()->all();
            foreach ($plan['stems'] as $item) {
                if (!in_array($item['old']->mtag, $scope, true)) throw new DomainException('改號資料不屬於目前查詢的小苗。');
            }
            foreach ($plan['individuals'] as $item) {
                if (!in_array($item['old']->mtag, $scope, true)) throw new DomainException('改號個體不屬於目前查詢的小苗。');
            }
        }
        return $plan;
    }

    private function validateTag(string $tag, bool $branch): void
    {
        $pattern = $branch ? '/^[A-Z0-9_-]+\.[1-9][0-9]*$/' : '/^[A-Z0-9_-]+$/';
        if (!preg_match($pattern, $tag)) throw new DomainException($branch ? '請在 stems 填入分支 tag（例如 B.3）；整株換號請修改 individuals.mtag。' : '個體新 mtag 不可空白或包含分支尾碼。');
    }

    public function apply(array $plan, string $from, string $user, string $stamp): array
    {
        $db = DB::connection('mysql3');
        $audit = ['updated_id' => $user, 'updated_at' => $stamp];
        foreach ($plan['individuals'] as $id => $item) {
            $copy = (array) $db->table('seedling_individuals')->where('id', $id)->first();
            unset($copy['id']);
            $newId = $db->table('seedling_individuals')->insertGetId(array_merge($copy, $audit, ['mtag' => $item['mtag'], 'deleted_at' => null, 'merge_to' => null]));
            $db->table('seedling_individuals')->where('id', $id)->update($audit + ['deleted_at' => $stamp, 'merge_to' => $newId]);
        }
        $map = [];
        foreach ($plan['stems'] as $id => $item) {
            $old = $item['old'];
            $copy = (array) $db->table('seedling_stems')->where('id', $id)->first();
            unset($copy['id']);
            $branch = str_contains($item['tag'], '.') ? (int) explode('.', $item['tag'])[1] : 0;
            $values = ['tag' => $item['tag'], 'mtag' => $item['mtag'], 'sprout' => $branch ? 'TRUE' : 'FALSE', 'merge_to' => null, 'deleted_at' => null];
            foreach (['branch', 'branch_no'] as $column) {
                if (array_key_exists($column, $copy)) $values[$column] = $branch;
            }
            $newId = $db->table('seedling_stems')->insertGetId(array_merge($copy, $audit, $values));
            $db->table('seedling_stems')->where('id', $id)->update($audit + ['deleted_at' => $stamp, 'merge_to' => $newId]);
            $target = $db->table('seedling_individuals')->where('mtag', $item['mtag'])->whereNull('deleted_at')->first();
            $common = array_intersect_key((array) $target, array_flip(['trap', 'plot', 'csp', 'spcode', 'x', 'y']));
            foreach ($from === 'alternote' ? ['seedling_records', 'record1'] : ['seedling_records'] as $table) {
                if (!Schema::connection('mysql3')->hasTable($table)) continue;
                foreach ($db->table($table)->where('tag', $old->tag)->get() as $record) {
                    $new = (array) $record;
                    unset($new['id']);
                    $new = array_merge($new, $audit, ['tag' => $item['tag']]);
                    if ($table === 'record1') {
                        $new = array_merge($new, array_intersect_key($common, $new), ['mtag' => $item['mtag'], 'sprout' => $values['sprout']]);
                    }
                    if (array_key_exists('stem_id', $new)) $new['stem_id'] = $newId;
                    if (array_key_exists('individual_id', $new)) $new['individual_id'] = $target->id;
                    $db->table($table)->insert($new);
                    if ($record->deleted_at === null) $db->table($table)->where('id', $record->id)->update($audit + ['deleted_at' => $stamp]);
                }
            }
            $map[$old->tag] = $item['tag'];
        }
        foreach ($plan['retire'] as $mtag => $targetId) {
            $db->table('seedling_individuals')->where('mtag', $mtag)->whereNull('deleted_at')->update($audit + ['deleted_at' => $stamp, 'merge_to' => $targetId]);
        }
        return $map;
    }
}
