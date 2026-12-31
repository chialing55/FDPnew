<?php

namespace App\Http\Controllers\Fushan;

use App\Http\Controllers\Controller;
use App\Jobs\FsSeedsCheck;
use App\Models\FsSeedsCensusFile;
use App\Models\FsSeedsDateinfo;
use App\Models\FsSeedsFulldata;
use App\Models\FsSeedsRecord1;
use App\Models\FsSeedsReviewItem;
use App\Services\Fushan\SeedsReviewService;
use App\Services\PlantCatalog\FushanSeedSpeciesService;
use App\Support\Fushan\SeedTrap;
use App\Support\Fushan\SeedRecordDefaults;
use App\Support\ResolvesActorAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SeedsWorkflowController extends Controller
{
    use ResolvesActorAccount;

    private const EDITABLE_FIELDS = SeedsReviewService::RECORD_FIELDS;

    private const DELETE_MESSAGES = [
        'reason.required_if_accepted' => '請填寫刪除原因。',
        'reason.max' => '刪除原因不可超過 200 字。',
    ];

    public function check(Request $request, int $census, SeedsReviewService $reviews)
    {
        $dateinfo = $this->dateinfo($census);
        abort_unless($dateinfo->status === 'in_progress', 409, '只有輸入中的期次可以進行送審檢查。');
        abort_unless($census === FsSeedsDateinfo::currentEntryCensus(), 409, '請先完成前一期的輸入與送審。');

        $validation = $reviews->validateCensus($census);
        $items = $validation['valid']
            ? $reviews->syncAutomaticItems($census, $this->actorAccount($request))
            : collect();
        $scan = $this->surveyScan($census);

        return $this->view('pages.fushan.seeds_submission_check', compact('dateinfo', 'validation', 'items', 'scan'));
    }

    public function submit(Request $request, int $census, SeedsReviewService $reviews): RedirectResponse
    {
        $dateinfo = $this->dateinfo($census);
        abort_unless($dateinfo->status === 'in_progress', 409);
        abort_unless($census === FsSeedsDateinfo::currentEntryCensus(), 409, '請先完成前一期的輸入與送審。');

        $validation = $reviews->validateCensus($census);
        if (! $validation['valid']) {
            return back()->withErrors(['submission' => '基本資料檢查尚未通過，請返回輸入頁修正。']);
        }

        $reviews->syncAutomaticItems($census, $this->actorAccount($request));

        $dateinfo->update([
            'status' => 'pending_review',
            'review_started' => false,
        ]);

        return redirect()->route('admin.fushan.seeds.submissions')
            ->with('status', "第 {$census} 次資料已送審，該期資料已鎖定。");
    }

    public function submissions(Request $request)
    {
        $pending = $this->pendingBatches();
        $inProgress = FsSeedsDateinfo::query()->where('status', 'in_progress')->orderBy('census')->first();

        return $this->view('pages.fushan.seeds_submissions', compact('pending', 'inProgress'));
    }

    public function submissionDetail(Request $request, int $census)
    {
        $dateinfo = $this->openDateinfo($census);
        $items = FsSeedsReviewItem::query()->where('census', $census)->with('files')->orderBy('trap')->orderBy('id')->get();
        $recordRows = FsSeedsRecord1::query()->where('census', $census)->get()->keyBy('row_uuid');
        $scan = $this->surveyScan($census);

        return $this->view('pages.fushan.seeds_submission_detail', compact('dateinfo', 'items', 'recordRows', 'scan'));
    }

    public function pendingData(Request $request, ?int $census = null)
    {
        if (! $census) {
            return redirect()->route('admin.fushan.seeds.submissions');
        }

        $selected = $this->openDateinfo($census);
        $query = FsSeedsRecord1::query()->where('census', $selected->census);
        $activeCount = (clone $query)->where('admin_deleted', false)->count();
        $modifiedCount = (clone $query)->where('admin_modified', true)->count();
        $rows = $query->orderBy('id')->paginate(29)->withQueryString();

        return $this->view('pages.fushan.seeds_pending_data', compact(
            'selected', 'rows', 'activeCount', 'modifiedCount'
        ));
    }

    public function scans(Request $request)
    {
        $query = FsSeedsDateinfo::query()->orderByDesc('census');
        if ($request->filled('census')) {
            $query->where('census', $request->integer('census'));
        }
        if ($request->filled('scan_status')) {
            $query->where('scan_status', $request->string('scan_status')->toString());
        }
        $batches = $query->paginate(50)->withQueryString();
        $files = FsSeedsCensusFile::query()
            ->whereIn('census', $batches->pluck('census'))
            ->where('file_type', 'survey_scan')
            ->get()->keyBy('census');
        $currentEntryCensus = FsSeedsDateinfo::currentEntryCensus();

        return $this->view('pages.fushan.seeds_scans', compact('batches', 'files', 'currentEntryCensus'));
    }

    public function reviews(Request $request)
    {
        $this->admin($request);
        $pending = $this->pendingBatches();

        return $this->view('pages.fushan.seeds_reviews', compact('pending'));
    }

    public function edit(Request $request, int $census)
    {
        $this->admin($request);
        $dateinfo = $this->openDateinfo($census);
        $scan = $this->surveyScan($census);

        // 匯入大表後 record1 為審核完成時的快照，只顯示唯讀表格。
        if ($dateinfo->status === 'imported_pending') {
            $query = FsSeedsRecord1::query()->where('census', $census);
            $activeCount = (clone $query)->where('admin_deleted', false)->count();
            $rows = $query->orderBy('id')->paginate(29)->withQueryString();
            $readOnly = true;

            return $this->view('pages.fushan.seeds_review_edit', compact('dateinfo', 'rows', 'activeCount', 'scan', 'readOnly'));
        }

        if (! $dateinfo->review_started) {
            $dateinfo->update(['review_started' => true]);
        }
        $rows = FsSeedsRecord1::query()->where('census', $census)->orderBy('id')->get();
        $reviewItems = FsSeedsReviewItem::query()->where('census', $census)->with('files')->orderBy('id')->get();
        $species = (new FushanSeedSpeciesService)->cspList();
        $readOnly = false;

        return $this->view('pages.fushan.seeds_review_edit', compact('dateinfo', 'rows', 'reviewItems', 'species', 'scan', 'readOnly'));
    }

    public function reviewItems(Request $request, int $census)
    {
        $this->admin($request);
        $dateinfo = $this->openDateinfo($census);
        if (! $dateinfo->review_started) {
            $dateinfo->update(['review_started' => true]);
        }
        $items = FsSeedsReviewItem::query()->where('census', $census)->with('files')->orderBy('trap')->orderBy('id')->get();
        $recordRows = FsSeedsRecord1::query()->where('census', $census)->get()->keyBy('row_uuid');
        $scan = $this->surveyScan($census);
        $species = $dateinfo->status === 'pending_review' ? (new FushanSeedSpeciesService)->cspList() : [];
        $importBlockers = $this->importBlockers($dateinfo);
        $closeBlockers = $this->closeBlockers($dateinfo);
        // 上一週／下一週僅在尚未結案的期次間切換。
        $openCensuses = FsSeedsDateinfo::query()->whereIn('status', FsSeedsDateinfo::OPEN_STATUSES);
        $previousCensus = (clone $openCensuses)->where('census', '<', $census)->max('census');
        $nextCensus = (clone $openCensuses)->where('census', '>', $census)->min('census');

        return $this->view('pages.fushan.seeds_review_items', compact(
            'dateinfo', 'items', 'recordRows', 'scan', 'importBlockers', 'closeBlockers', 'previousCensus', 'nextCensus', 'species'
        ));
    }

    public function saveTable(Request $request, int $census, SeedsReviewService $reviews)
    {
        $this->admin($request);
        $dateinfo = $this->pendingDateinfo($census);
        $payload = $request->validate(['rows' => ['required', 'array']]);
        $inputRows = collect($payload['rows'])->filter(function ($row): bool {
            if (! is_array($row)) {
                return false;
            }

            return collect(self::EDITABLE_FIELDS)->contains(fn (string $field): bool => trim((string) ($row[$field] ?? '')) !== '')
                || ! empty($row['id']);
        })->values();

        // 刪除與復原只能由各自的操作執行（須填原因）；已標記刪除的列不接受整表修改。
        $deletedIds = FsSeedsRecord1::query()->where('census', $census)->where('admin_deleted', true)
            ->pluck('id')->mapWithKeys(fn ($id): array => [(int) $id => true]);
        $normalized = [];
        $errors = [];
        foreach ($inputRows as $index => $row) {
            if ($deletedIds->has((int) ($row['id'] ?? 0))) {
                continue;
            }
            $candidate = collect(self::EDITABLE_FIELDS)->mapWithKeys(
                fn (string $field): array => [$field => $row[$field] ?? '']
            )->all();
            $candidate['trap'] = SeedTrap::validationValue($candidate['trap'] ?? '');
            $validator = Validator::make($candidate, $this->rowRules());
            if ($validator->fails()) {
                foreach ($validator->errors()->messages() as $field => $messages) {
                    $errors["rows.{$index}.{$field}"] = $messages;
                }
                continue;
            }
            $candidate = $validator->validated();
            $candidate['trap'] = SeedTrap::normalize($candidate['trap']);
            $candidate['id'] = isset($row['id']) && $row['id'] !== '' ? (int) $row['id'] : null;
            $candidate['request_sample_photo'] = filter_var($row['request_sample_photo'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $normalized[] = $candidate;
        }

        $signs = array_count_values(array_map(
            fn (array $row): string => $this->recordSign(array_merge($row, ['census' => $census])),
            $normalized
        ));
        foreach ($signs as $sign => $count) {
            if ($count > 1) {
                $errors['duplicates'][] = 'Trap、種類與 Code 不可重複：'.$sign;
            }
        }
        if ($errors) {
            return response()->json(['message' => '基本資料檢查未通過。', 'errors' => $errors], 422);
        }

        $actor = $this->actorAccount($request);
        $changed = false;
        $requiresScanUpdate = false;
        DB::connection('mysql2')->transaction(function () use ($normalized, $census, $actor, $reviews, &$changed, &$requiresScanUpdate): void {
            $existing = FsSeedsRecord1::query()->where('census', $census)->lockForUpdate()->get()->keyBy('id');
            $spinfo = (new FushanSeedSpeciesService)->keyedByCsp();
            $signs = array_count_values(array_map(
                fn (array $row): string => $this->recordSign(array_merge($row, ['census' => $census])),
                $normalized
            ));

            foreach ($normalized as $data) {
                $id = $data['id'];
                $requestSamplePhoto = $data['request_sample_photo'];
                unset($data['id'], $data['request_sample_photo']);
                $row = $id ? $existing->get($id) : null;
                abort_if($id && ! $row, 422, '包含不屬於本 census 的資料列。');
                abort_if((bool) $row?->admin_deleted, 409, '有資料列剛被標記刪除，請重新整理頁面。');
                $candidate = array_merge($data, ['census' => $census]);
                $check = (new FsSeedsCheck)->check(
                    $candidate,
                    $spinfo,
                    $signs,
                    $this->recordSign($candidate)
                );
                $checkedData = collect(self::EDITABLE_FIELDS)->mapWithKeys(
                    fn (string $field): array => [$field => $check['result'][$field] ?? '']
                )->all();
                $attributes = array_merge($checkedData, [
                    'census' => $census,
                    'checknote' => $check['checknote'],
                    'admin_deleted' => false,
                ]);

                if (! $row) {
                    $row = FsSeedsRecord1::query()->create(array_merge($attributes, [
                        'admin_modified' => true, 'updated_id' => $actor, 'updated_at' => now(),
                    ]));
                    $reviews->recordAdminChange($row, [], collect($row->toArray())->only(array_merge(self::EDITABLE_FIELDS, ['admin_deleted']))->all(), $actor);
                    if ($requestSamplePhoto) {
                        $reviews->requestSamplePhoto($row, $actor);
                    }
                    $changed = true;
                    $requiresScanUpdate = true;
                    continue;
                }
                if ($reviews->updateRow($row, $attributes, $actor)) {
                    $changed = true;
                    $requiresScanUpdate = true;
                }
                if ($requestSamplePhoto) {
                    $reviews->requestSamplePhoto($row, $actor);
                    $changed = true;
                }
            }
        });

        if ($changed) {
            $dateinfo->update(array_filter([
                'review_started' => true,
                'scan_status' => $requiresScanUpdate ? 'update_required' : null,
            ], fn ($value): bool => $value !== null));
            $reviews->syncAutomaticItems($census, $actor);
        }
        $rows = FsSeedsRecord1::query()->where('census', $census)->orderBy('id')->get();

        return response()->json([
            'message' => ! $changed
                ? '資料沒有變更。'
                : ($requiresScanUpdate ? '完整表格已儲存；請調查者依修改結果更新紙本掃描檔。' : '樣本照片補件要求已建立。'),
            'rows' => $rows,
        ]);
    }

    /** 管理員審核表的「修改資料」：修改單筆工作資料，未通過基本檢查時不儲存。 */
    public function updateRow(Request $request, int $census, int $id, SeedsReviewService $reviews)
    {
        $this->admin($request);
        $dateinfo = $this->pendingDateinfo($census);
        $input = collect(self::EDITABLE_FIELDS)->mapWithKeys(
            fn (string $field): array => [$field => $request->input($field) ?? '']
        )->all();
        $input['trap'] = SeedTrap::validationValue($input['trap']);
        $data = Validator::make($input, $this->rowRules(), [
            'required' => '請填寫:attribute。',
            'max.string' => ':attribute不可超過 :max 字。',
            'trap.*' => 'Trap 不正確。',
            'code.in' => 'Code 只能為 1 至 6。',
            'sex.in' => '性別只能為 F、M 或 MF。',
        ], [
            'trap' => 'Trap', 'csp' => '種類', 'code' => 'Code', 'count' => '數量', 'seeds' => '種子數',
            'viability' => '活性', 'fragments' => '碎片', 'sex' => '性別', 'identifier' => '鑑定者', 'note' => '備註',
        ])->validate();
        $data['trap'] = SeedTrap::normalize($data['trap']);
        $data['census'] = $census;
        $inputError = $request->boolean('input_error');
        $actor = $this->actorAccount($request);

        $changed = DB::connection('mysql2')->transaction(function () use ($id, $census, $data, $inputError, $actor, $reviews, $dateinfo): bool {
            $rows = FsSeedsRecord1::query()->where('census', $census)->lockForUpdate()->get()->keyBy('id');
            $row = $rows->get($id);
            abort_unless((bool) $row, 404);
            abort_if($row->admin_deleted, 409, '此筆資料已標記刪除，請先復原資料。');

            $sign = $this->recordSign($data);
            if ($rows->except($id)->contains(fn ($other): bool => ! $other->admin_deleted && $this->recordSign($other->toArray()) === $sign)) {
                throw ValidationException::withMessages(['duplicates' => '同期已有相同 Trap、種類與 Code 的資料。']);
            }
            $check = (new FsSeedsCheck)->check($data, (new FushanSeedSpeciesService)->keyedByCsp());
            if ($check['checknote'] !== '') {
                throw ValidationException::withMessages(['check' => $check['checknote']]);
            }

            $attributes = collect(self::EDITABLE_FIELDS)->mapWithKeys(
                fn (string $field): array => [$field => $check['result'][$field] ?? '']
            )->all();
            $item = $reviews->updateRow($row, $attributes + ['checknote' => ''], $actor);
            if (! $item) {
                return false;
            }
            $dateinfo->update(['review_started' => true]);
            if ($inputError) {
                $reviews->setInputError($item, true, $actor);
            } else {
                $dateinfo->update(['scan_status' => 'update_required']);
            }

            return true;
        });
        if ($changed) {
            $reviews->syncAutomaticItems($census, $actor);
        }
        $message = $changed ? '已修改此筆資料。' : '資料沒有變更。';
        // 前端成功後重新載入頁面，由頁首顯示結果。
        $request->session()->flash('status', $message);

        return response()->json(['message' => $message]);
    }

    public function createRowReview(Request $request, int $census, int $id, SeedsReviewService $reviews)
    {
        $this->admin($request);
        $dateinfo = $this->pendingDateinfo($census);
        $data = $request->validate([
            'requires_sample_photo' => ['nullable', 'boolean'],
            'delete_record' => ['nullable', 'boolean'],
        ] + $this->deleteRules('delete_record'), self::DELETE_MESSAGES);
        $actor = $this->actorAccount($request);
        $deleteRecord = (bool) ($data['delete_record'] ?? false);

        DB::connection('mysql2')->transaction(function () use ($id, $census, $data, $actor, $reviews, $dateinfo, $deleteRecord): void {
            $row = FsSeedsRecord1::query()->where('census', $census)->lockForUpdate()->findOrFail($id);
            abort_if($row->admin_deleted, 409, '此筆資料已標記刪除，請先復原資料。');

            if ($deleteRecord) {
                $reviews->deleteRow($row, $data['reason'], (bool) ($data['input_error'] ?? false), $actor);
            } elseif ((bool) ($data['requires_sample_photo'] ?? false)) {
                $reviews->requestSamplePhoto($row, $actor);
            } else {
                $reviews->createAdminReview($row, $actor);
            }

            $dateinfo->update(['review_started' => true]);
        });
        if ($deleteRecord) {
            // 刪除後不需再處理的檢查與待辦由系統自動確認。
            $reviews->syncAutomaticItems($census, $actor);
        }

        return response()->json(['message' => $deleteRecord ? '已標記刪除此筆資料。' : '管理員審核已新增。']);
    }

    /** 標記刪除（須填原因）或復原一筆工作資料。 */
    public function toggleDelete(Request $request, int $census, int $id, SeedsReviewService $reviews): RedirectResponse
    {
        $this->admin($request);
        $dateinfo = $this->pendingDateinfo($census);
        $data = $request->validate([
            'deleted' => ['required', 'boolean'],
        ] + $this->deleteRules('deleted'), self::DELETE_MESSAGES);
        $deleting = (bool) $data['deleted'];
        $actor = $this->actorAccount($request);

        $changed = DB::connection('mysql2')->transaction(function () use ($id, $census, $data, $deleting, $actor, $reviews, $dateinfo): bool {
            $row = FsSeedsRecord1::query()->where('census', $census)->lockForUpdate()->findOrFail($id);
            // 其他分頁已先處理時不重複建立事件。
            if ((bool) $row->admin_deleted === $deleting) {
                return false;
            }
            $dateinfo->update(['review_started' => true]);
            $deleting
                ? $reviews->deleteRow($row, $data['reason'], (bool) ($data['input_error'] ?? false), $actor)
                : $reviews->restoreRow($row, $actor);

            return true;
        });
        if (! $changed) {
            return back()->with('status', $deleting ? '此筆資料先前已標記刪除。' : '此筆資料先前已復原。');
        }
        // 刪除時自動確認不需再處理的項目；復原時條件再度成立者改回待處理。
        $reviews->syncAutomaticItems($census, $actor);

        return back()->with('status', $deleting ? '已標記刪除此筆資料。' : '已復原此筆資料，並移除原刪除審核紀錄。');
    }

    public function requestSupplement(Request $request, int $item): RedirectResponse
    {
        $this->admin($request);
        $review = FsSeedsReviewItem::query()->findOrFail($item);
        $dateinfo = $this->openDateinfo((int) $review->census);
        abort_if($review->status === 'confirmed', 409, '已確認的項目不可再要求補件。');
        $postChange = $review->isPostChange();
        // 資料確認項目只能在匯入大表前要求補樣本照片；修改後確認項目可重新要求補標籤照片。
        abort_unless($postChange || $dateinfo->status === 'pending_review', 409, '已匯入大表，資料確認項目不可再要求補件。');
        $dateinfo->update(['review_started' => true]);
        $review->update([
            ($postChange ? 'requires_label_photo' : 'requires_species_photo') => true,
            'status' => 'needs_supplement',
            'supplement_requested_at' => now(),
            'responded_at' => null,
            'responded_by' => null,
            'confirmed_at' => null,
            'confirmed_by' => null,
        ]);

        return back()->with('status', $postChange ? '已要求補標籤照片。' : '已要求補樣本照片。');
    }

    public function completeSupplement(Request $request, int $item): RedirectResponse
    {
        $review = FsSeedsReviewItem::query()->with('files')->findOrFail($item);
        abort_unless($review->status === 'needs_supplement', 409);
        $since = $review->supplement_requested_at;
        $newFiles = $review->files->filter(fn ($file) => ! $since || $file->uploaded_at >= $since);
        if ($review->requires_species_photo && ! $newFiles->contains('file_type', 'species_photo')) {
            return back()->withErrors(['supplement' => '請先上傳新的物種確認照片。']);
        }
        if ($review->requires_label_photo && ! $newFiles->contains('file_type', 'label_photo')) {
            return back()->withErrors(['supplement' => '請先上傳新的樣本標籤照片。']);
        }
        $review->update([
            'response' => null,
            'responded_by' => $this->actorAccount($request),
            'responded_at' => now(),
        ]);

        return back()->with('status', '補件已送出，等待管理員確認。');
    }

    public function confirmItem(Request $request, int $item): RedirectResponse
    {
        $this->admin($request);
        $review = FsSeedsReviewItem::query()->with('files')->findOrFail($item);
        // 樣本照片可由管理員確認免補（例如穩定的 UNK）；標籤照片仍為結案前必要條件。
        $skipSpeciesPhoto = $request->boolean('skip_species_photo') && ! $review->isPostChange();
        if ($review->requires_label_photo && ! $review->files->contains('file_type', 'label_photo')) {
            return back()->withErrors(['review' => '此項目尚未上傳必要的樣本標籤照片。']);
        }
        if (! $skipSpeciesPhoto && $review->requires_species_photo && ! $review->files->contains('file_type', 'species_photo')) {
            return back()->withErrors(['review' => '此項目尚未上傳樣本照片。']);
        }
        if (! $skipSpeciesPhoto && $review->status === 'needs_supplement' && ! $review->responded_at) {
            return back()->withErrors(['review' => '調查者尚未完成補件送出。']);
        }
        $review->update([
            'status' => 'confirmed',
            'confirmed_by' => $this->actorAccount($request),
            'confirmed_at' => now(),
        ]);

        return back()->with('status', '檢查事項已確認。');
    }

    /** 管理員修改標為「輸入錯誤，紙本無需更正」或復原；整期掃描檔要求隨之調整。 */
    public function markInputError(Request $request, int $item, SeedsReviewService $reviews): RedirectResponse
    {
        $this->admin($request);
        $review = FsSeedsReviewItem::query()->findOrFail($item);
        abort_unless($review->isAdminEvent(), 409, '只有管理員修改的項目可以標記輸入錯誤。');
        $this->openDateinfo((int) $review->census);
        $inputError = $request->boolean('input_error');
        $reviews->setInputError($review, $inputError, $this->actorAccount($request));

        return back()->with('status', $inputError ? '已標記為輸入錯誤，此筆不需更正紙本。' : '已復原為需更正紙本。');
    }

    public function upload(Request $request, int $census): RedirectResponse
    {
        $dateinfo = $this->dateinfo($census);
        abort_if(in_array($dateinfo->status, ['imported', 'not_surveyed'], true), 409);
        $data = $request->validate([
            'file_type' => ['required', Rule::in(['survey_scan', 'species_photo', 'label_photo'])],
            'review_item_id' => ['nullable', 'integer'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $type = $data['file_type'];
        $fileData = $request->validate([
            'file' => $type === 'survey_scan'
                ? ['required', 'file', 'mimes:pdf', 'max:20480']
                : ['required', 'file', 'mimes:jpg,jpeg,png', 'max:20480'],
        ]);
        $data['file'] = $fileData['file'];
        $review = null;
        if ($type !== 'survey_scan') {
            $review = FsSeedsReviewItem::query()->where('census', $census)->findOrFail($data['review_item_id'] ?? 0);
        }
        $replace = $type === 'survey_scan' || $type === 'label_photo';
        $query = FsSeedsCensusFile::query()->where('census', $census)->where('file_type', $type);
        $type === 'survey_scan' ? $query->whereNull('review_item_id') : $query->where('review_item_id', $review->id);
        $old = $replace ? $query->first() : null;

        $file = $data['file'];
        $path = $type === 'survey_scan'
            ? $file->storeAs('fushan/seeds/survey-scans', "{$census}.pdf", 'fdp_files')
            : $file->store("fushan/seeds/census/{$census}", 'fdp_files');
        $attributes = [
            'census' => $census,
            'review_item_id' => $review?->id,
            'file_type' => $type,
            'original_filename' => $file->getClientOriginalName(),
            'storage_path' => $path,
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'note' => $data['note'] ?? null,
            'uploaded_by' => $this->actorAccount($request),
            'uploaded_at' => now(),
        ];
        if ($old) {
            $oldPath = $old->storage_path;
            $old->update($attributes);
            if ($oldPath !== $path) {
                Storage::disk('fdp_files')->delete($oldPath);
            }
        } else {
            FsSeedsCensusFile::query()->create($attributes);
        }

        if ($type === 'survey_scan') {
            $dateinfo->update([
                'scan_status' => $dateinfo->scan_status === 'update_required' ? 'reuploaded' : 'uploaded',
                'scan_uploaded_at' => now(),
            ]);
        }

        return back()->with('status', '檔案已上傳。');
    }

    public function download(Request $request, int $file): BinaryFileResponse
    {
        $item = FsSeedsCensusFile::query()->findOrFail($file);
        abort_unless(Storage::disk('fdp_files')->exists($item->storage_path), 404);

        if ($item->file_type === 'survey_scan') {
            return response()->file(Storage::disk('fdp_files')->path($item->storage_path), [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="'.basename($item->storage_path).'"',
            ]);
        }

        return response()->download(Storage::disk('fdp_files')->path($item->storage_path), $item->original_filename);
    }

    public function preview(Request $request, int $file): BinaryFileResponse
    {
        $item = FsSeedsCensusFile::query()->findOrFail($file);
        abort_unless(in_array($item->file_type, ['species_photo', 'label_photo'], true), 404);
        abort_unless(Storage::disk('fdp_files')->exists($item->storage_path), 404);

        return response()->file(Storage::disk('fdp_files')->path($item->storage_path), [
            'Content-Type' => $item->mime_type,
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    public function destroyPhoto(Request $request, int $file): RedirectResponse
    {
        $item = FsSeedsCensusFile::query()->with('reviewItem')->findOrFail($file);
        abort_unless(in_array($item->file_type, ['species_photo', 'label_photo'], true), 404);
        abort_if($item->reviewItem?->status === 'confirmed', 409, '已確認項目的照片不可刪除。');

        $dateinfo = $this->dateinfo((int) $item->census);
        abort_if(in_array($dateinfo->status, ['imported', 'not_surveyed'], true), 409, '已結案期次的照片不可刪除。');

        Storage::disk('fdp_files')->delete($item->storage_path);
        $item->delete();

        return back()->with('status', '照片已刪除。');
    }

    public function confirmScan(Request $request, int $census): RedirectResponse
    {
        $this->admin($request);
        $dateinfo = $this->openDateinfo($census);
        abort_unless($dateinfo->scan_status === 'reuploaded', 409);
        $dateinfo->update(['scan_status' => 'confirmed', 'review_started' => true]);

        return back()->with('status', '新版掃描檔已確認。');
    }

    /** 資料確認完成後匯入大表；record1 唯讀保留至結案。 */
    public function importData(Request $request, int $census, SeedsReviewService $reviews): RedirectResponse
    {
        $this->admin($request);
        $actor = $this->actorAccount($request);

        DB::connection('mysql2')->transaction(function () use ($census, $reviews, $actor): void {
            $dateinfo = FsSeedsDateinfo::query()->where('census', $census)->lockForUpdate()->firstOrFail();
            abort_unless($dateinfo->status === 'pending_review', 409, '此期次不是審核中狀態。');
            abort_if(FsSeedsFulldata::query()->where('census', $census)->exists(), 409, '此期次已存在正式資料。');

            // 條件未滿足時回原頁顯示原因，不顯示錯誤頁。
            $blockers = [];
            if (! $reviews->validateCensus($census)['valid']) {
                $blockers[] = '基本資料驗證未通過。';
            }
            $blockers = array_merge($blockers, $this->importBlockers($dateinfo));
            if ($blockers !== []) {
                throw ValidationException::withMessages(['import' => $blockers]);
            }

            $rows = FsSeedsRecord1::query()->where('census', $census)->where('admin_deleted', false)->get();
            $spinfo = (new FushanSeedSpeciesService)->keyedByCsp();
            $insert = [];
            $traps = [];
            foreach ($rows as $row) {
                $traps[] = SeedTrap::normalize($row->trap);
                $data = collect($row->toArray())->only([
                    'row_uuid', 'census', 'trap', 'csp', 'code', 'count', 'seeds', 'viability', 'fragments', 'sex', 'identifier', 'note', 'checknote',
                ])->all();
                $data['sp'] = $spinfo[$data['csp']]['sp'] ?? '';
                $data['identified'] = $spinfo[$data['csp']]['identified'] ?? 'N';
                $data['updated_id'] = $actor;
                $data['updated_at'] = now();
                $insert[] = $data;
            }

            for ($number = 1; $number <= 107; $number++) {
                $trap = SeedTrap::normalize($number);
                if (! SeedTrap::isSurveyTrap($trap) || in_array($trap, $traps, true)) {
                    continue;
                }
                $insert[] = [
                    'row_uuid' => null, 'census' => $census, 'trap' => $trap, 'csp' => 'nothing', 'sp' => 'NOTHING',
                    'identified' => 'Y', 'code' => '0', 'count' => '0', 'seeds' => '0', 'viability' => '0',
                    'fragments' => '0', 'sex' => '', 'identifier' => SeedRecordDefaults::NOTHING_IDENTIFIER, 'note' => '', 'checknote' => '',
                    'updated_id' => $actor, 'updated_at' => now(),
                ];
            }

            FsSeedsFulldata::query()->insert($insert);
            $dateinfo->update(['status' => 'imported_pending']);
        });

        return redirect()->route('admin.fushan.seeds.reviews.items', $census)
            ->with('status', "第 {$census} 次已匯入正式資料；待掃描檔與標籤照片確認後結案。");
    }

    /** 修改後確認完成後結案，只刪除 record1。 */
    public function close(Request $request, int $census): RedirectResponse
    {
        $this->admin($request);

        DB::connection('mysql2')->transaction(function () use ($census): void {
            $dateinfo = FsSeedsDateinfo::query()->where('census', $census)->lockForUpdate()->firstOrFail();
            abort_unless($dateinfo->status === 'imported_pending', 409, '此期次尚未匯入大表或已結案。');

            $blockers = $this->closeBlockers($dateinfo);
            if ($blockers !== []) {
                throw ValidationException::withMessages(['close' => $blockers]);
            }

            $dateinfo->update(['status' => 'imported']);
            FsSeedsRecord1::query()->where('census', $census)->delete();
        });

        return redirect()->route('admin.fushan.seeds.reviews')->with('status', "第 {$census} 次已結案。");
    }

    private function pendingBatches()
    {
        $batches = FsSeedsDateinfo::query()->whereIn('status', FsSeedsDateinfo::OPEN_STATUSES)->orderByDesc('census')->get();
        $scans = FsSeedsCensusFile::query()
            ->whereIn('census', $batches->pluck('census'))
            ->where('file_type', 'survey_scan')
            ->whereNull('review_item_id')
            ->get()
            ->keyBy('census');

        return $batches->map(function ($dateinfo) use ($scans) {
            $items = FsSeedsReviewItem::query()->where('census', $dateinfo->census);
            $dateinfo->setRelation('surveyScanFile', $scans->get($dateinfo->census));
            $dateinfo->record_count = FsSeedsRecord1::query()->where('census', $dateinfo->census)->where('admin_deleted', false)->count();
            $dateinfo->modified_count = FsSeedsRecord1::query()->where('census', $dateinfo->census)->where('admin_modified', true)->count();
            $dateinfo->paper_update_count = (clone $items)->requiresPaperUpdate()->count();
            $dateinfo->pending_count = (clone $items)->where('status', 'pending')->count();
            $dateinfo->supplement_count = (clone $items)->where('status', 'needs_supplement')->whereNull('responded_at')->count();
            $dateinfo->responded_count = (clone $items)->where('status', 'needs_supplement')->whereNotNull('responded_at')->count();
            $dateinfo->confirmed_count = (clone $items)->where('status', 'confirmed')->count();
            $dateinfo->photo_missing_count = (clone $items)->missingRequiredPhoto()->count();
            $dateinfo->item_count = (clone $items)->count();
            $dateinfo->data_open_count = (clone $items)->dataConfirm()->where('status', '<>', 'confirmed')->count();
            $dateinfo->post_change_open_count = (clone $items)->postChange()->where('status', '<>', 'confirmed')->count();

            return $dateinfo;
        });
    }

    /** 標記刪除時的共用欄位；$flag 為表示要刪除的欄位名稱。 */
    private function deleteRules(string $flag): array
    {
        return [
            'reason' => ["required_if_accepted:{$flag}", 'nullable', 'string', 'max:200'],
            'input_error' => ['nullable', 'boolean'],
        ];
    }

    private function rowRules(): array
    {
        return [
            'trap' => ['required', 'integer', 'min:1', 'max:107', Rule::notIn([42])],
            'csp' => ['required', 'string', 'max:100'],
            'code' => ['required', Rule::in(['1', '2', '3', '4', '5', '6'])],
            'count' => ['required'], 'seeds' => ['nullable'], 'viability' => ['nullable'],
            'fragments' => ['nullable'], 'sex' => ['nullable', Rule::in(['', 'F', 'M', 'MF'])],
            'identifier' => ['nullable', 'string', 'max:100'], 'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    private function recordSigns(int $census): array
    {
        return array_count_values(FsSeedsRecord1::query()->where('census', $census)->where('admin_deleted', false)
            ->get()->map(fn ($row) => $this->recordSign($row->toArray()))->all());
    }

    private function recordSign(array $row): string
    {
        return (string) ($row['census'] ?? '').SeedTrap::normalize($row['trap'] ?? '')
            .(string) ($row['csp'] ?? '').(string) ($row['code'] ?? '');
    }

    private function surveyScan(int $census): ?FsSeedsCensusFile
    {
        return FsSeedsCensusFile::query()->where('census', $census)->where('file_type', 'survey_scan')->whereNull('review_item_id')->first();
    }

    private function dateinfo(int $census): FsSeedsDateinfo
    {
        return FsSeedsDateinfo::query()->where('census', $census)->firstOrFail();
    }

    /** 匯入大表的項目條件未滿足的原因（基本資料驗證於按下匯入時另行執行）；空陣列代表可以匯入。 */
    private function importBlockers(FsSeedsDateinfo $dateinfo): array
    {
        if ($dateinfo->status !== 'pending_review') {
            return ['已匯入大表。'];
        }

        $open = FsSeedsReviewItem::query()->where('census', $dateinfo->census)
            ->dataConfirm()->where('status', '<>', 'confirmed')->count();

        return $open > 0 ? ["仍有 {$open} 項資料檢查事項未確認。"] : [];
    }

    /** 結案條件未滿足的原因；空陣列代表可以結案。 */
    private function closeBlockers(FsSeedsDateinfo $dateinfo): array
    {
        $census = (int) $dateinfo->census;
        $imported = $dateinfo->status === 'imported_pending';
        $blockers = $imported ? [] : ['尚未匯入大表。'];
        // 匯入前資料確認項目由匯入檢查負責，這裡只列標籤照片項目；匯入後檢查全部項目。
        $items = FsSeedsReviewItem::query()->where('census', $census)->where('status', '<>', 'confirmed');
        if ($imported ? $items->exists() : $items->postChange()->exists()) {
            $blockers[] = '仍有未確認的標籤照片項目。';
        }
        if (! $this->surveyScan($census)) {
            $blockers[] = '尚未上傳調查資料掃描檔。';
        }
        // 標為輸入錯誤的管理員修改不需更正紙本，不要求新版掃描檔。
        $needsPaperUpdate = FsSeedsReviewItem::query()->where('census', $census)->requiresPaperUpdate()->exists();
        if ($needsPaperUpdate && $dateinfo->scan_status !== 'confirmed') {
            $blockers[] = '管理員修改資料後的新版掃描檔尚未確認。';
        }

        return $blockers;
    }

    /** 審核中或已匯入待結案的期次（送審端與管理員審核可進入）。 */
    private function openDateinfo(int $census): FsSeedsDateinfo
    {
        $dateinfo = $this->dateinfo($census);
        abort_unless(in_array($dateinfo->status, FsSeedsDateinfo::OPEN_STATUSES, true), 409);

        return $dateinfo;
    }

    private function pendingDateinfo(int $census): FsSeedsDateinfo
    {
        $dateinfo = $this->dateinfo($census);
        abort_unless($dateinfo->status === 'pending_review', 409);

        return $dateinfo;
    }

    private function admin(Request $request): void
    {
        abort_unless((bool) $request->user()?->is_admin, 403);
    }

    private function view(string $name, array $data = [])
    {
        return view($name, array_merge($data, [
            'site' => 'fushan', 'project' => '種子雨',
            'user' => auth()->user()?->account ?? auth()->user()?->name,
        ]));
    }
}
