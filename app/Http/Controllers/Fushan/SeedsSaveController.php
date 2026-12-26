<?php

namespace App\Http\Controllers\Fushan;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Schema;
// use Illuminate\Support\Facades\Input;
use App\Http\Controllers\Controller;

use App\Models\FsSeedsDateinfo;
use App\Models\FsSeedsFulldata;
use App\Models\FsSeedsRecord1;
use App\Models\FsSeedsFixlog;
use App\Services\PlantCatalog\FushanSeedSpeciesService;
use App\Support\Fushan\SeedTrap;
use App\Support\Fushan\SeedRecordDefaults;

use App\Jobs\FsSeedsCheck;
use App\Jobs\SeedsAddButton;
use App\Support\ResolvesActorAccount;


class SeedsSaveController extends Controller
{
    use ResolvesActorAccount;

    private const REVIEW_SYSTEM_FIELDS = [
        'row_uuid',
        'admin_modified',
        'admin_deleted',
        'updated_at',
        'updated_id',
    ];

    private function checknoteErrors(array $rows): array
    {
        return collect($rows)
            ->values()
            ->map(function (array $row, int $index): ?array {
                $message = trim((string) ($row['checknote'] ?? ''));
                if ($message === '') {
                    return null;
                }

                return [
                    'row' => $index,
                    'recordKey' => (string) ($row['id'] ?? ''),
                    'field' => 'checknote',
                    'code' => 'seed_validation',
                    'message' => $message,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    private function saveFeedback(string $successMessage, array $rows): array
    {
        $errors = $this->checknoteErrors($rows);

        if ($errors !== []) {
            return [
                'status' => 'partial',
                'message' => "資料已儲存，但有 ".count($errors).' 筆未通過檢查，請依檢查欄修正。',
                'errors' => $errors,
            ];
        }

        return [
            'status' => $successMessage !== '' ? 'success' : 'noop',
            'message' => $successMessage !== '' ? $successMessage : '沒有資料異動。',
            'errors' => [],
        ];
    }

    /**
     * 不在種子雨名錄的種類：仍可儲存，但沒有 sp 連結、identified 為 N，需提醒拍照。
     */
    protected function unlistedSpecies(array $rows, array $spinfo): array
    {
        return collect($rows)
            ->reject(fn ($row) => ! empty($row['admin_deleted']))
            ->map(fn ($row) => trim((string) ($row['csp'] ?? '')))
            ->reject(fn (string $csp) => $csp === '' || $csp === 'nothing' || isset($spinfo[$csp]))
            ->unique()
            ->values()
            ->all();
    }

    protected function resolveSeedsPageById(array $rows, $targetId, int $perPage = 29): int
    {
        if (!$targetId || empty($rows)) {
            return 1;
        }

        foreach ($rows as $index => $row) {
            if (($row['id'] ?? null) == $targetId) {
                return (int) floor($index / $perPage) + 1;
            }
        }

        return 1;
    }

    protected function resolveSeedsCensus(string $type, array $row, ?string $fallbackCensus = null): string
    {
        if (($row['census'] ?? '') !== '') {
            return $row['census'];
        }

        if ($fallbackCensus === '__require_census__') {
            return '';
        }

        if (($fallbackCensus ?? '') !== '') {
            return $fallbackCensus;
        }

        if ($type === 'record') {
            return (string) (FsSeedsRecord1::query()->value('census') ?? '');
        }

        return (string) (FsSeedsFulldata::query()->value('census') ?? '');
    }

    protected function normalizeSeedInputRow(array $row): array
    {
        return array_merge([
            'id' => '',
            'census' => '',
            'trap' => '',
            'csp' => '',
            'code' => '',
            'count' => '',
            'seeds' => '',
            'viability' => '',
            'fragments' => '',
            'sex' => '',
            'identifier' => '',
            'note' => '',
            'checknote' => '',
        ], $row);
    }

    protected function prepareInsertRow(array $row, array $spinfo, array $existingSigns, string $type, string $updatedBy, ?string $fallbackCensus = null): array
    {
        $row = $this->normalizeSeedInputRow($row);
        $row['census'] = $this->resolveSeedsCensus($type, $row, $fallbackCensus);
        $row['trap'] = SeedTrap::normalize($row['trap'] ?? '');
        if (($row['code'] ?? '') === '') {
            $row['code'] = '0';
        }
        if (($row['count'] ?? '') === '') {
            $row['count'] = '0';
        }

        unset($row['d']);

        foreach ($row as $key => $val) {
            if (is_string($val)) {
                $row[$key] = trim($val);
            }
        }

        $checker = new \App\Jobs\FsSeedsCheck;
        $result = $checker->check($row, $spinfo, $existingSigns);
        $checkedRow = $result['result'];
        $checknote = $result['checknote'];

        $inlist = [];
        foreach ($checkedRow as $key => $value) {
            if ($key === 'd' || in_array($key, self::REVIEW_SYSTEM_FIELDS, true)) {
                continue;
            }
            if ($value === null) {
                $value = '';
            }
            if ($key === 'id') {
                $value = '0';
            }
            $inlist[$key] = $value;
        }

        $inlist['checknote'] = $checknote;
        $inlist['updated_id'] = $updatedBy;
        $inlist['updated_at'] = now();

        if ($type === 'record') {
            $inlist['row_uuid'] = (string) \Illuminate\Support\Str::uuid();
        }

        if ($type === 'fulldata') {
            $inlist['id'] = '0';
            if (isset($spinfo[$inlist['csp']])) {
                $inlist['sp'] = $spinfo[$inlist['csp']]['sp'];
                $inlist['identified'] = $spinfo[$inlist['csp']]['identified'];
            } else {
                $inlist['sp'] = '';
                $inlist['identified'] = 'N';
            }

            FsSeedsFulldata::where('trap', $inlist['trap'])
                ->where('csp', 'nothing')
                ->where('census', $inlist['census'])
                ->delete();
        }

        return $inlist;
    }


    public function getTableInstance($type)
    {
        if ($type == 'record') {
            return new FsSeedsRecord1;
        } else {
            return new FsSeedsFulldata;
        }
    }

    //產生名錄
    public function spinfo()
    {
        return (new FushanSeedSpeciesService)->keyedByCsp();
    }

    //預設鑑定者
    public $identifier = '黃小俊';

    //重新載入資料
    public function getRedata($census)
    {
        $data1 = FsSeedsRecord1::query()->where('census', $census)->orderBy('id')->get()->toArray();
        $ob_table = new SeedsAddButton;
        $redata = $ob_table->addbutton($data1, 'record');

        return $redata;
    }
    //重新載入資料2
    public function getRedata2($census)
    {

        $data1 = FsSeedsFulldata::where('census', 'like', $census)->orderBy('id')->get()->toArray();
        $ob_table = new SeedsAddButton;
        $redata = $ob_table->addbutton($data1, 'fulldata');

        return $redata;
    }

    public function getUnknownRedata(string $unk): array
    {
        $data = FsSeedsFulldata::query()
            ->where(function ($query) use ($unk) {
                $query->where('csp', $unk)
                    ->orWhere('sp', $unk);
            })
            ->orderBy('census')
            ->orderBy('trap')
            ->orderBy('code')
            ->orderBy('id')
            ->get()
            ->toArray();

        return (new SeedsAddButton)->addbutton($data, 'fulldata');
    }

    private function saveRecordBatch(string $type, callable $save): array
    {
        return DB::connection('mysql2')->transaction($save);
    }

    /**
     * 正式資料寫入前，以「本次送出全部套用後」的狀態檢查 census＋trap＋csp＋code。
     * 只檢查新增列與改變組合的既有列，歷史重複列仍可修改其他欄位或改成不重複。
     */
    private function formalDuplicateResponse(array $data, string $requestCensus): ?array
    {
        $key = fn ($census, $trap, $csp, $code): string => mb_strtolower(implode('|', [
            trim((string) $census),
            SeedTrap::normalize($trap),
            trim((string) $csp),
            trim((string) $code) === '' ? '0' : trim((string) $code),
        ]));

        $ids = collect($data)->pluck('id')->filter()->unique()->all();
        $existing = FsSeedsFulldata::whereIn('id', $ids)->get()->keyBy('id');
        $changedKeys = [];
        $touched = [];
        $censuses = [];

        foreach ($data as $index => $item) {
            $item = $this->normalizeSeedInputRow((array) $item);
            $original = $item['id'] !== '' && $item['id'] !== null ? $existing->get($item['id']) : null;

            if ($original === null) {
                if (trim((string) $item['trap']) === '') {
                    continue;
                }
                $item['census'] = $this->resolveSeedsCensus('fulldata', $item, $requestCensus);
            }

            $newKey = $key($item['census'], $item['trap'], $item['csp'], $item['code']);

            if ($original !== null) {
                if ($newKey === $key($original->census, $original->trap, $original->csp, $original->code)) {
                    continue;
                }
                $changedKeys[$original->id] = $newKey;
            }

            $censuses[] = $item['census'];
            if (trim((string) $item['csp']) !== 'nothing') {
                $touched[$index] = ['key' => $newKey, 'row' => $item];
            }
        }

        if ($touched === []) {
            return null;
        }

        $counts = [];
        $stored = FsSeedsFulldata::query()
            ->whereIn('census', array_values(array_unique($censuses)))
            ->lockForUpdate()
            ->get(['id', 'census', 'trap', 'csp', 'code']);

        foreach ($stored as $row) {
            if (isset($changedKeys[$row->id])) {
                continue;
            }
            $rowKey = $key($row->census, $row->trap, $row->csp, $row->code);
            $counts[$rowKey] = ($counts[$rowKey] ?? 0) + 1;
        }
        // 改變組合的既有列以新組合計入（來源 census 可能不在上面的查詢範圍）。
        foreach ($changedKeys as $newKey) {
            $counts[$newKey] = ($counts[$newKey] ?? 0) + 1;
        }
        foreach ($touched as $index => $entry) {
            if (! isset($existing[$entry['row']['id']])) {
                $counts[$entry['key']] = ($counts[$entry['key']] ?? 0) + 1;
            }
        }

        $errors = [];
        foreach ($touched as $index => $entry) {
            if ($counts[$entry['key']] > 1) {
                $row = $entry['row'];
                $trap = SeedTrap::normalize($row['trap']);
                $errors["data.{$index}.csp"] = ["census {$row['census']}／Trap {$trap}／{$row['csp']}／Code {$row['code']} 重複。"];
            }
        }

        if ($errors === []) {
            return null;
        }

        return [
            'ok' => false,
            'status' => 'error',
            'message' => '同一 census 的 Trap、種類與類別不可重複，本次資料全部未儲存，請修正後再儲存。',
            'errors' => $errors,
        ];
    }

    //已輸入資料的修改與儲存
    public function savedata(Request $request, $type)
    {
        return $this->saveRecordBatch($type, fn () => $this->saveExistingRows($request, $type));
    }

    private function saveExistingRows(Request $request, $type): array
    {
        $this->authorizeFormalDataChange($type);
        $table = $this->getTableInstance($type);
        $data_all = $request->all();
        $data = $data_all['data'];
        $user = $this->actorAccount($request);
        $datasavenote = '';

        $spinfo = $this->spinfo();
        $requestCensus = (string) ($request->input('currentCensus') ?? '');
        $this->authorizeRecordChange($type, $requestCensus);
        if ($type === 'fulldata' && ($rejected = $this->formalDuplicateResponse($data, $requestCensus))) {
            return $rejected;
        }
        $ids = collect($data)->pluck('id')->filter()->unique()->toArray();

        // 一次取得舊資料，用 id 建立 map
        $existingRows = $table::whereIn('id', $ids)
            ->when($type === 'record', fn ($query) => $query->where('census', $requestCensus))
            ->get()->keyBy('id')->toArray();

        // 一次建立所有 checksign（重複比對用）
        $census = $data[0]['census'] ?? '';
        $requestCensuses = collect($data)
            ->pluck('census')
            ->filter(fn ($value) => trim((string) $value) !== '')
            ->unique()
            ->values()
            ->toArray();
        $existingSigns = array_count_values(
            ($type === 'record')
                ? \App\Models\FsSeedsRecord1::where('census', $requestCensus)->where('admin_deleted', false)->selectRaw("CONCAT(census, trap, csp, code) AS sign")->pluck('sign')->toArray()
                : \App\Models\FsSeedsFulldata::query()
                    ->when($requestCensuses !== [], fn ($query) => $query->whereIn('census', $requestCensuses))
                    ->when($requestCensuses === [], fn ($query) => $query->where('census', $census))
                    ->selectRaw("CONCAT(census, trap, csp, code) AS sign")->pluck('sign')->toArray()
        );

        $checker = new \App\Jobs\FsSeedsCheck;
        $lastUpdatedId = null;
        $hasUpdatedRows = false;
        $hasInsertedRows = false;
        $insertedIds = [];
        $savedCells = [];

        foreach ($data as $item) {
            $item = $this->normalizeSeedInputRow($item);
            if ($type === 'record') {
                // 一般輸入一律寫入目前開啟的期次，不採用列上帶的 census。
                $item['census'] = $requestCensus;
            }
            $id = $item['id'] ?? null;
            if (!isset($existingRows[$id])) {
                if (trim((string)($item['trap'] ?? '')) === '') {
                    continue;
                }

                $inlist = $this->prepareInsertRow($item, $spinfo, $existingSigns, $type, $user, $requestCensus);
                $newId = $table::insertGetId($inlist);
                $lastUpdatedId = $newId;
                $hasInsertedRows = true;
                $insertedIds[] = $newId;

                if ($type === 'fulldata') {
                    $updatedes = [
                        'trap' => $inlist['trap'],
                        'csp' => $inlist['csp'],
                        'code' => $inlist['code']
                    ];
                    \App\Models\FsSeedsFixlog::insert([
                        'id' => 0,
                        'type' => 'insert',
                        'census' => $inlist['census'],
                        'descript' => json_encode($updatedes, JSON_UNESCAPED_UNICODE),
                        'updated_id' => $user,
                        'updated_at' => now()
                    ]);
                }
                continue;
            }

            $original = $existingRows[$id];
            $item['trap'] = SeedTrap::normalize($item['trap']);
            $originalSign = ($original['census'] ?? '') . ($original['trap'] ?? '') . ($original['csp'] ?? '') . ($original['code'] ?? '');

            $excludeFields = array_merge(self::REVIEW_SYSTEM_FIELDS, ['checknote']);
            $hasChange = false;
            $updatedes = [];

            foreach ($original as $key => $val) {
                if (in_array($key, $excludeFields)) continue;
                if ((string) $val !== (string) ($item[$key] ?? '')) {
                    $hasChange = true;
                    $updatedes[$key] = $val . "=>" . ($item[$key] ?? '');
                }
            }

            if (!$hasChange) continue;
            foreach ($item as $key => $val) {
                if (is_string($val)) {
                    $item[$key] = trim($val);
                }
            }

            $result = $checker->check($item, $spinfo, $existingSigns, $originalSign);
            $updated = $result['result'];
            $checknote = $result['checknote'];

            $uplist = [];
            foreach ($updated as $key => $val) {
                if ($key === 'd' || in_array($key, self::REVIEW_SYSTEM_FIELDS, true)) continue;
                $uplist[$key] = $val ?? '';
            }

            $uplist['checknote'] = $checknote;
            $uplist['updated_id'] = $user;

            $table::where('id', $id)->update($uplist);
            $hasUpdatedRows = true;
            $lastUpdatedId = $id;
            foreach (array_keys($updatedes) as $field) {
                $savedCells[] = [
                    'recordKey' => (string) $id,
                    'field' => $field,
                ];
            }

            if ($type === 'fulldata' && !empty($updatedes)) {
                $updatedes['id'] = $id;
                \App\Models\FsSeedsFixlog::insert([
                    'id' => 0,
                    'type' => 'update',
                    'census' => $uplist['census'],
                    'descript' => json_encode($updatedes, JSON_UNESCAPED_UNICODE),
                    'updated_id' => $user,
                    'updated_at' => now()
                ]);
            }
        }

        if ($hasUpdatedRows && $hasInsertedRows) {
            $datasavenote = '已更新並新增資料';
        } elseif ($hasInsertedRows) {
            $datasavenote = '已新增資料';
        } elseif ($hasUpdatedRows) {
            $datasavenote = '已更新資料';
        }

        // 回傳更新後頁面與資料
        if ($type === 'record') {
            app(\App\Services\Fushan\SeedsReviewService::class)->validateCensus((int) $requestCensus, $spinfo);
            $redata = $this->getRedata($requestCensus);
            $thispage = $this->resolveSeedsPageById($redata, $lastUpdatedId);
        } else {
            $redata = $this->getRedata2($data[0]['census']);
            $thispage = $this->resolveSeedsPageById($redata, $lastUpdatedId);
        }
        if ($lastUpdatedId === null) {
            $thispage = 1; // 如果沒有更新，則回到第一頁
        }
        $feedback = $this->saveFeedback($datasavenote, $redata);
        return [
            'ok' => true,
            ...$feedback,
            // 資料輸入以整期工作資料提醒；正式資料修改只提醒本次送出的列。
            'unlisted_species' => $this->unlistedSpecies($type === 'record' ? $redata : $data, $spinfo),
            'data' => $redata,
            'thispage' => $thispage,
            'inserted_ids' => $insertedIds,
            'saved_cells' => $savedCells,
        ];
    }

    //空白表單的輸入與儲存
    public function savedata1(Request $request, $type)
    {
        return $this->saveRecordBatch($type, fn () => $this->saveNewRows($request, $type));
    }

    private function saveNewRows(Request $request, $type): array
    {
        $this->authorizeFormalDataChange($type);
        $table = $this->getTableInstance($type);
        $data_all = $request->all();
        $data = $data_all['data'];
        $requestCensus = (string) ($request->input('currentCensus') ?? '');
        $this->authorizeRecordChange($type, $requestCensus);

        if ($type === 'fulldata' && ($rejected = $this->formalDuplicateResponse($data, $requestCensus))) {
            return $rejected;
        }

        $user = $this->actorAccount($request);


        $spinfo = $this->spinfo();

        // 取得該 census 下所有現有資料（避免重複）
        $census = $data[0]['census'];
        if ($type === 'record') {
            $existingSigns = array_count_values(
                FsSeedsRecord1::where('census', $requestCensus)->where('admin_deleted', false)->selectRaw("CONCAT(census, trap, csp, code) AS sign")->pluck('sign')->toArray()
            );
        } else {
            $requestCensuses = collect($data)
                ->pluck('census')
                ->filter(fn ($value) => trim((string) $value) !== '')
                ->unique()
                ->values()
                ->toArray();
            $existingSigns = array_count_values(
                FsSeedsFulldata::query()
                    ->when($requestCensuses !== [], fn ($query) => $query->whereIn('census', $requestCensuses))
                    ->when($requestCensuses === [], fn ($query) => $query->where('census', $census))
                    ->selectRaw("CONCAT(census, trap, csp, code) AS sign")
                    ->pluck('sign')
                    ->toArray()
            );
        }

        $insertedIds = [];
        $fixlogList = [];

        foreach ($data as $row) {
            if (trim((string) ($row['trap'] ?? '')) === '') continue;
            if ($type === 'record') {
                $row['census'] = $requestCensus;
            }
            $inlist = $this->prepareInsertRow($row, $spinfo, $existingSigns, $type, $user, $requestCensus);

            $newId = $table::insertGetId($inlist);
            $insertedIds[] = $newId;

            // 紀錄 fixlog（fulldata）
            if ($type === 'fulldata') {
                $updatedes = [
                    'trap' => $inlist['trap'],
                    'csp' => $inlist['csp'],
                    'code' => $inlist['code']
                ];
                $fixlogList[] = [
                    'id' => '0',
                    'type' => 'insert',
                    'census' => $inlist['census'],
                    'descript' => json_encode($updatedes, JSON_UNESCAPED_UNICODE),
                    'updated_id' => $user,
                    'updated_at' => now()
                ];
            }
        }

        if ($type === 'fulldata' && !empty($fixlogList)) {
            \App\Models\FsSeedsFixlog::insert($fixlogList);
        }

        if ($type === 'record') {
            app(\App\Services\Fushan\SeedsReviewService::class)->validateCensus((int) $requestCensus, $spinfo);
        }

        // 回傳空表格
        $redata = ($type === 'record') ? $this->getRedata($requestCensus) : $this->getRedata2($census);
        $emptytable = [];
        for ($k = 0; $k < 29; $k++) {
            $emptytable[] = [
                'id' => $k + 1,
                'census' => $redata[0]['census'],
                'trap' => '',
                'csp' => '',
                'code' => '',
                'count' => '',
                'seeds' => '',
                'viability' => '',
                'fragments' => '',
                'sex' => '',
                'identifier' => $this->identifier,
                'note' => '',
            ];
        }

        $feedback = $this->saveFeedback($insertedIds !== [] ? '已新增資料' : '', $redata);

        return [
            'ok' => true,
            ...$feedback,
            'unlisted_species' => $this->unlistedSpecies($type === 'record' ? $redata : $data, $spinfo),
            'data' => $redata,
            'emptytable' => $emptytable,
            'inserted_ids' => $insertedIds,
            'saved_cells' => [],
        ];
    }


    //刪除已輸入資料
    public function deletedata(Request $request, $id, $info, $thispage, $type)
    {
        $this->authorizeFormalDataChange($type);
        $user = $this->actorAccount($request);


        $datasavenote = '';
        $table = $this->getTableInstance($type);

        // 找出要刪除的資料
        $record = $table::find($id);

        if (!$record) {
            return [
                'ok' => false,
                'status' => 'error',
                'message' => '指定資料不存在',
                'errors' => [],
            ];
        }

        $census = $record->census;
        $this->authorizeRecordChange($type, (string) $census);
        $trap = $record->trap;

        // 儲存用於 fixlog 的描述
        $updatedes = [
            'trap' => $record->trap,
            'csp' => $record->csp,
            'code' => $record->code,
        ];

        // 刪除資料
        $record->delete();
        $datasavenote = '已刪除 ' . $info . ' 種子雨資料';

        // 如為 fulldata，要記 log 與檢查是否要補 nothing
        if ($type === 'fulldata') {
            \App\Models\FsSeedsFixlog::insert([
                'id' => 0,
                'type' => 'delete',
                'census' => $census,
                'descript' => json_encode($updatedes, JSON_UNESCAPED_UNICODE),
                'updated_id' => $user,
                'updated_at' => now(),
            ]);

            // 若此 trap 該次普查資料皆被刪除，補一筆 nothing
            $stillHasData = \App\Models\FsSeedsFulldata::where('trap', $trap)
                ->where('census', $census)
                ->exists();

            if (!$stillHasData && SeedTrap::isSurveyTrap($trap)) {
                \App\Models\FsSeedsFulldata::insert([
                    'id' => 0,
                    'census' => $census,
                    'trap' => $trap,
                    'csp' => 'nothing',
                    'sp' => 'NOTHING',
                    'identified' => 'Y',
                    'code' => '0',
                    'count' => '0',
                    'seeds' => '0',
                    'viability' => '0',
                    'fragments' => '0',
                    'sex' => '',
                    'identifier' => SeedRecordDefaults::NOTHING_IDENTIFIER,
                    'note' => '',
                    'checknote' => '',
                    'updated_id' => $user,
                    'updated_at' => now(),
                ]);
            }
        }

        // 重新取得資料與頁碼
        if ($type === 'record') {
            app(\App\Services\Fushan\SeedsReviewService::class)->validateCensus((int) $census, $this->spinfo());
            $redata = $this->getRedata($census);
        } else {
            $redata = $this->getRedata2($census);
        }

        // 刪除後原頁可能已不存在；回傳最後一個有效頁碼，避免前端停在空白頁。
        $lastPage = max(1, (int) ceil(count($redata) / 29));
        $thispage = max(1, min((int) $thispage, $lastPage));

        $feedback = $this->saveFeedback($datasavenote, $redata);

        return [
            'ok' => true,
            ...$feedback,
            'data' => $redata,
            'thispage' => $thispage,
            'saved_cells' => [],
        ];
    }

    private function authorizeFormalDataChange(string $type): void
    {
        if ($type === 'fulldata') {
            abort_unless((int) (auth()->user()?->is_admin ?? 0) === 1, 403);
        }
    }

    private function authorizeRecordChange(string $type, string $census): void
    {
        if ($type !== 'record') {
            return;
        }

        abort_if($census === '', 422, 'census 不得為空白。');
        $status = FsSeedsDateinfo::query()->where('census', $census)->value('status');
        $isAdmin = (bool) (auth()->user()?->is_admin ?? false);
        abort_unless($status === 'in_progress' || ($isAdmin && $status === 'pending_review'), 409, '此期次目前不可修改。');
        abort_if($status === 'in_progress' && (int) $census !== FsSeedsDateinfo::currentEntryCensus(), 409, '請先完成前一期的輸入與送審。');
    }

    public function saveUnknownData(Request $request, string $unk, string $type)
    {
        abort_unless((bool) $request->user()?->is_admin, 403);
        if ($errorResponse = $this->rejectUnknownRowsWithoutCensus($request)) {
            return $errorResponse;
        }
        $request->merge(['currentCensus' => '__require_census__']);

        $response = $this->savedata($request, $type);

        return $this->hydrateUnknownSaveResponse($response, $unk);
    }

    public function saveNewUnknownData(Request $request, string $unk, string $type)
    {
        abort_unless((bool) $request->user()?->is_admin, 403);
        if ($errorResponse = $this->rejectUnknownRowsWithoutCensus($request)) {
            return $errorResponse;
        }
        $request->merge(['currentCensus' => '__require_census__']);

        $response = $this->savedata1($request, $type);

        return $this->hydrateUnknownSaveResponse($response, $unk);
    }

    public function deleteUnknownData(Request $request, string $unk, $id, $info, $thispage, $type)
    {
        abort_unless((bool) $request->user()?->is_admin, 403);

        $response = $this->deletedata($request, $id, $info, $thispage, $type);

        return $this->hydrateUnknownSaveResponse($response, $unk);
    }

    private function rejectUnknownRowsWithoutCensus(Request $request): ?array
    {
        foreach ((array) $request->input('data', []) as $row) {
            $hasContent = trim((string) ($row['trap'] ?? '')) !== ''
                || trim((string) ($row['code'] ?? '')) !== ''
                || trim((string) ($row['count'] ?? '')) !== ''
                || trim((string) ($row['note'] ?? '')) !== '';

            if ($hasContent && trim((string) ($row['census'] ?? '')) === '') {
                return [
                    'ok' => false,
                    'status' => 'error',
                    'message' => '新增 UNKNOWN 資料時，census 不得為空白。',
                    'errors' => [],
                ];
            }
        }

        return null;
    }

    private function hydrateUnknownSaveResponse($response, string $unk)
    {
        if (!is_array($response) || !isset($response['data'])) {
            return $response;
        }

        $response['data'] = $this->getUnknownRedata($unk);

        return $response;
    }


    // 舊版直接匯入入口已停用；新流程由 SeedsWorkflowController 送審與結案。
    public function finishnote(Request $request)
    {
        return response()->json([
            'ok' => false,
            'status' => 'error',
            'message' => '請使用「輸入完成，進行檢查」的新送審流程。',
            'errors' => [],
        ], 409);
    }
}
