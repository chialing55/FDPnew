<?php

namespace App\Services\Fushan;

use App\Jobs\FsSeedlingDataCheck;
use App\Jobs\FsSeedlingRecruitCheck;
use App\Models\FsSeedlingSlrecord1;
use App\Models\FsSeedlingSlrecord2;
use Illuminate\Support\Facades\DB;

/** 福山小苗儲存與整份複核共用的唯讀驗證入口。 */
class SeedlingEntryValidator
{
    public function __construct(
        private FsSeedlingDataCheck $records,
        private FsSeedlingRecruitCheck $recruits,
    ) {}

    private function result(array $row, string $message = ''): array
    {
        return ['pass' => $message === '' ? '1' : '0', 'datasavenote' => $message, 'data' => $row];
    }

    private function basics(array $row, array $required, array $numbers = [], array $choices = []): string
    {
        foreach ($required as $field) {
            if (trim((string) ($row[$field] ?? '')) === '') {
                return $field . ' 資料有空白值';
            }
        }
        $date = (string) ($row['date'] ?? '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)
            || !checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
            return '日期資料有誤，需為有效的 YYYY-MM-DD 日期';
        }
        foreach ($numbers as $field) {
            if (isset($row[$field]) && $row[$field] !== '' && !is_numeric($row[$field])) {
                return $field . ' 需為數字';
            }
        }
        foreach ($choices as $field => $allowed) {
            if (!in_array((string) ($row[$field] ?? ''), $allowed, true)) {
                return $field . ' 資料有誤';
            }
        }

        return '';
    }

    /** 正式期次的唯一年月；不由實際日期推算，容許調查跨月。 */
    public function censusPeriods(): array
    {
        return DB::connection('mysql3')->table('seedling_records')->whereNotNull('census')->where('census', '>', 0)
            ->select('census', 'year', 'month')->distinct()->orderByDesc('census')->get()->groupBy('census')
            ->map(function ($rows, $census) {
                $period = $rows->first();
                $valid = $rows->count() === 1 && (int) $period->year >= 1 && (int) $period->year <= 9999
                    && (int) $period->month >= 1 && (int) $period->month <= 12;
                return ['census' => (int) $census, 'year' => $valid ? (int) $period->year : null,
                    'month' => $valid ? (int) $period->month : null, 'valid' => $valid];
            })->values()->all();
    }

    public function managementIndividual(array $row): array
    {
        $validation = validator($row, ['trap' => ['required', 'integer', 'between:1,107'],
            'plot' => ['required', 'integer', 'between:1,3'], 'csp' => ['required', 'string', 'max:20'],
            'x' => ['required', 'numeric', 'between:-1,100'], 'y' => ['required', 'numeric', 'between:-1,100']]);
        return array_merge($this->result($row, $validation->errors()->first()), ['field' => $validation->errors()->keys()[0] ?? '']);
    }

    /** 歷史資料修改不套用輸入頁對「最新一期子葉數」的限制，也不自動改 Recruit。 */
    public function managementRecord(array $row, ?array $mainStem = null): array
    {
        $message = $this->basics($row, ['date', 'trap', 'plot', 'tag', 'csp', 'ht', 'leafno'],
            ['ht', 'cotno', 'leafno', 'x', 'y'], ['status' => ['A', 'G', 'D', 'N'],
                'recruit' => ['R', 'O', 'T', 'S', 'N'], 'sprout' => ['FALSE', 'TRUE']]);
        if ($message !== '') return $this->result($row, $message);
        $validation = validator($row, ['cotno' => ['nullable', 'integer'], 'leafno' => ['required', 'integer']]);
        if ($validation->fails()) return $this->result($row, $validation->errors()->first());
        return $this->records->check($row, null, $mainStem, false);
    }

    public function environment(array $row): array
    {
        $message = $this->basics($row, ['date', 'cov', 'canopy'], ['cov'], ['canopy' => ['U', 'I', 'G']]);
        if ($message === '' && ($row['cov'] < 0 || $row['cov'] > 100)) {
            $message = '覆蓋度資料有誤，需介於 0 至 100';
        }

        return $this->result($row, $message);
    }

    /** 僅正規化回傳值，是否寫入由儲存端決定。 */
    public function normalizeRecruit(array $row, array $current): array
    {
        $allMinusTwo = $this->allMinusTwo($row);
        if (($current['recruit'] ?? '') === 'O') {
            $row['recruit'] = $allMinusTwo ? 'S' : 'O';
        } elseif (($current['recruit'] ?? '') === 'S') {
            $row['recruit'] = 'S';
            if (!$allMinusTwo && !empty($current['source_id']) && in_array(\App\Models\FsSeedlingRecord::where('id', $current['source_id'])->value('recruit'), ['O', 'R'], true)) {
                $row['recruit'] = 'O';
            }
        } elseif (($current['recruit'] ?? '') === 'T') {
            $row['recruit'] = 'T';
        }
        return $row;
    }

    private function allMinusTwo(array $row): bool
    {
        foreach (['ht', 'cotno', 'leafno'] as $field) {
            if (!isset($row[$field]) || !is_numeric($row[$field]) || (float) $row[$field] !== -2.0) return false;
        }
        return true;
    }

    public function dbhWarnings(array $row): array
    {
        if ($this->allMinusTwo($row)) return [];
        $note = mb_convert_kana((string) ($row['note'] ?? ''), 'as');
        foreach (preg_split('/[，。；,;\r\n]+/u', $note) as $clause) {
            $clause = preg_replace('/[\s\x{3000}]+/u', '', $clause);
            if (preg_match('/尚未|未超過|未達|沒有超過|不超過|不大於|不是|未大於/u', $clause)) continue;
            if (preg_match('/(?:DBH|胸徑)(?:>|大於|超過)1(?:\.0+)?(?:cm|公分|厘米)?(?![\d.])/iu', $clause)) {
                return ['備註提及 DBH > 1 cm，請確認長度、子葉數及真葉數是否應填 -2。'];
            }
        }
        return [];
    }

    public function record(array $row, $table, ?array $mainStem = null): array
    {
        $message = $this->basics($row, ['date', 'trap', 'plot', 'tag', 'csp', 'ht', 'leafno'],
            ['ht', 'cotno', 'leafno', 'x', 'y'], ['status' => ['A', 'G', 'D', 'N'], 'sprout' => ['FALSE', 'TRUE']]);

        if ($message !== '') {
            return $this->result($row, $message);
        }
        $result = $mainStem === null ? $this->records->check($row, $table) : $this->records->check($row, $table, $mainStem);
        if ($result['pass'] === '1' && in_array($row['recruit'] ?? '', ['R', 'T'], true)) {
            if (!empty($row['source_id'])) {
                return $result;
            }
            $entry = $table instanceof FsSeedlingSlrecord1 ? '1' : '2';
            return $this->recruits->check($result['data'], $entry, 0, (int) $row['id']);
        }

        return $result;
    }

    public function recruit(array $row, $entry, int $index, ?array $mainStem = null): array
    {
        $message = $this->basics($row, ['date', 'trap', 'plot', 'tag', 'csp', 'ht', 'leafno'],
            ['ht', 'cotno', 'leafno', 'x', 'y'], ['recruit' => ['R', 'O', 'T'], 'sprout' => ['FALSE', 'TRUE']]);

        if ($message !== '') {
            return $this->result($row, $message);
        }
        $result = $mainStem === null ? $this->recruits->check($row, $entry, $index)
            : $this->recruits->check($row, $entry, $index, null, $mainStem);
        if ($result['pass'] !== '1') {
            return $result;
        }
        // 新增流程固定寫入 A，與儲存後的主表使用同一組量測／狀態規則。
        $row = [...$result['data'], 'status' => 'A'];
        $table = (string) $entry === '1' ? new FsSeedlingSlrecord1 : new FsSeedlingSlrecord2;

        return $mainStem === null ? $this->records->check($row, $table) : $this->records->check($row, $table, $mainStem);
    }

    public function ring(array $row): array
    {
        return $this->result($row, $this->basics($row, ['date', 'trap', 'plot', 'tag']));
    }

    /** 檢查已儲存的工作表；新增苗的重號檢查排除資料本身，也不寫回正規化值。 */
    public function survey(iterable $environment, iterable $records, iterable $rings, $table): array
    {
        $errors = [];
        foreach (['environment' => $environment, 'record' => $records, 'ring' => $rings] as $type => $rows) {
            foreach ($rows as $index => $row) {
                $row = is_array($row) ? $row : $row->toArray();
                $result = $type === 'record' ? $this->record($row, $table) : $this->{$type}($row);
                if ($result['pass'] === '1') {
                    continue;
                }
                $label = ['environment' => '環境資料', 'record' => '小苗調查資料（含新增苗）', 'ring' => '撿到環'][$type];
                $location = '樣站 ' . ($row['trap'] ?? '?') . '／小樣區 ' . ($row['plot'] ?? '?');
                if (($row['tag'] ?? '') !== '') {
                    $location .= '／Tag ' . $row['tag'];
                }
                $errors[] = [
                    'type' => $type, 'row' => $index, 'id' => $row['id'] ?? null,
                    'trap' => $row['trap'] ?? null, 'plot' => $row['plot'] ?? null, 'tag' => $row['tag'] ?? null,
                    'message' => $label . '｜' . $location . '：' . strip_tags($result['datasavenote']),
                ];
            }
        }

        return $errors;
    }
}
