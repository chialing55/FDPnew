<?php

namespace App\Services\Fushan;

use DomainException;
use Illuminate\Support\Facades\DB;

/** 新增分支時唯讀查找可補入的主幹，不修改正式資料。 */
class SeedlingMainStemService
{
    public function prepare(array $branch, $table): array
    {
        $result = $this->find($branch, $table);
        if (!$result['needs_insert']) return $result;
        $period = $table->newQuery()->first();
        $row = $result['row'];
        $row += ['census' => $period->census, 'year' => $period->year, 'month' => $period->month,
            'date' => $branch['date'], 'alternote' => ''];
        $row['status'] = 'A';
        if (in_array((float) $row['ht'], [-4.0, -6.0], true)) {
            foreach (['ht', 'cotno', 'leafno'] as $field) $row[$field] = -7;
        }
        if ($row['recruit'] === 'R') $row['recruit'] = 'O';
        if ($result['gap']) {
            $note = json_decode($row['alternote'], true);
            if (!is_array($note)) $note = trim($row['alternote']) === '' ? [] : ['other' => $row['alternote']];
            $message = '需補中間調查的舊資料';
            $other = trim((string) ($note['other'] ?? ''));
            if (!in_array($message, explode("\n", $other), true)) $note['other'] = trim($other . "\n" . $message);
            $row['alternote'] = json_encode($note, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        }
        $result['row'] = $row;
        return $result;
    }

    public function find(array $branch, $table): array
    {
        $db = DB::connection('mysql3');
        $mtag = explode('.', $branch['tag'])[0];
        $query = $table->newQuery()->where('mtag', $mtag)->where('tag', $mtag)->where('sprout', 'FALSE');
        if ($table->getTable() === 'record1') $query->whereNull('deleted_at');
        if ($main = $query->first()) return ['row' => $main->toArray(), 'needs_insert' => false, 'gap' => false];

        $stem = $db->table('seedling_stems')->where('tag', $mtag)->orderByRaw('deleted_at IS NOT NULL')->orderByDesc('id')->first();
        if (!$stem) throw new DomainException('該分支的主幹不存在');
        if (!empty($stem->merge_to)) {
            $target = $db->table('seedling_stems')->where('id', $stem->merge_to)->value('tag');
            throw new DomainException('該分支的主幹已改號為 ' . ($target ?? $stem->merge_to));
        }
        if ($stem->deleted_at !== null) throw new DomainException('該分支主幹被軟刪除');
        $individual = $db->table('seedling_individuals')->where('mtag', $stem->mtag)->whereNull('deleted_at')->first();
        if (!$individual || strtoupper($stem->sprout) !== 'FALSE') throw new DomainException('該分支的主幹不存在');
        $period = $table->newQuery()->first();
        if (!$period) throw new DomainException('目前尚未建立小苗輸入表單資料');
        $record = $db->table('seedling_records')->where('tag', $mtag)->whereNull('deleted_at')
            ->where('census', '<', $period->census)->orderByDesc('census')->orderByDesc('id')->first();
        if (!$record) throw new DomainException('該分支的主幹不存在（查無舊調查資料）');
        $row = array_intersect_key((array) $record, array_flip(['ht', 'cotno', 'leafno', 'status', 'recruit', 'note']));
        $row += ['source_id' => $record->id, 'tag' => $stem->tag, 'mtag' => $stem->mtag, 'sprout' => $stem->sprout, 'ind' => $stem->ind,
            'trap' => $individual->trap, 'plot' => $individual->plot, 'csp' => $individual->csp,
            'x' => $individual->x, 'y' => $individual->y];
        return ['row' => $row, 'needs_insert' => true, 'gap' => (int) $record->census !== (int) $period->census - 1];
    }
}
