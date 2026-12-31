@props([
    'items',
    'census',
    'mode' => 'check',
    'recordRows' => null,
    'censusStatus' => null,
    'allowEdit' => false,
])

@php($showStatus = in_array($mode, ['supplement', 'admin'], true))
@php($showUpload = in_array($mode, ['check', 'supplement'], true))
@php($showRecord = $recordRows !== null)
@php($recordRows = $recordRows ?? collect())
@php($recordFields = ['count' => '數量', 'seeds' => '種子數', 'viability' => '活性', 'fragments' => '碎片', 'sex' => '性別', 'note' => '備註'])
{{-- 刪除與復原以整筆資料為單位，匯入大表後不可再操作。 --}}
@php($showRowAction = $mode === 'admin' && $censusStatus === 'pending_review')
{{-- 同一筆資料（row_uuid）的檢查與修改紀錄併為一組：先列系統檢查，再依時間列出管理員紀錄。 --}}
@php($groups = $items
    ->groupBy(fn ($item) => $item->row_uuid ?: 'item-'.$item->id)
    ->map(fn ($group) => $group->sortBy([fn ($a, $b) => [$a->source === 'admin', $a->id] <=> [$b->source === 'admin', $b->id]])->values())
    ->sortBy(fn ($group, $key) => (string) ($recordRows->get($key)?->trap ?? $group->last()->trap)))

@if($items->isEmpty())
    <p>本期沒有需要確認的檢查事項。</p>
@else
    <div class="data-table-wrap">
        <table class="tablesorter data-table--min-wide seeds-review-photo-table">
            <thead><tr>
                <th @class(['seeds-review-record-cell' => $showRecord])>Trap</th><th @class(['seeds-review-record-cell' => $showRecord])>種類</th><th @class(['seeds-review-record-cell' => $showRecord])>Code</th>
                @if($showRecord)@foreach($recordFields as $label)<th class="seeds-review-record-cell">{{ $label }}</th>@endforeach @endif
                <th @class(['seeds-review-reason-cell' => $showRecord])>原因</th><th>審核結果／修改明細</th><th>照片</th>
                @if($showStatus)<th>狀態／補件</th>@endif
                @if($showUpload)<th>上傳</th>@endif
                @if($mode === 'admin')<th>審核操作</th>@endif
                @if($showRowAction)<th>整筆資料</th>@endif
            </tr></thead>
            @foreach($groups as $rowKey => $group)
            @php($recordRow = $recordRows->get($rowKey))
            {{-- 資料欄位顯示目前的值；修改前的值見修改明細。 --}}
            @php($current = $recordRow ?? $group->last())
            @php($recordClass = ['seeds-review-record-cell' => $showRecord, 'seeds-review-record-cell--deleted' => (bool) $recordRow?->admin_deleted])
            <tbody class="seeds-review-row-group">
            @foreach($group as $item)
                @php($photos = $mode === 'check' ? $item->files->where('file_type', 'species_photo') : $item->files)
                @php($requiresPhoto = $item->requires_species_photo || $item->requires_label_photo)
                @php($missingSpeciesPhoto = $item->requires_species_photo && !$item->files->contains('file_type', 'species_photo'))
                @php($missingLabelPhoto = $item->requires_label_photo && !$item->files->contains('file_type', 'label_photo'))
                @php($missingRequiredPhoto = $missingSpeciesPhoto || $missingLabelPhoto)
                @php($awaitingSupplement = $item->status === 'needs_supplement' && !$item->responded_at)
                @php($canConfirm = !$missingRequiredPhoto && !$awaitingSupplement)
                {{-- 資料確認項目可確認免補樣本照片；標籤照片不可免補。 --}}
                @php($canSkipSpeciesPhoto = !$canConfirm && !$item->isPostChange() && !$missingLabelPhoto)
                @php($skipPhotoMessage = $missingSpeciesPhoto ? '尚未上傳樣本照片，確定確認完成？' : '調查者尚未完成補件，確定確認完成？')
                <tr>
                    @if($loop->first)
                        <td @class($recordClass) rowspan="{{ $group->count() }}">{{ $current->trap ?: '—' }}</td>
                        <td @class($recordClass) rowspan="{{ $group->count() }}">{{ $current->csp ?: '—' }}</td>
                        <td @class($recordClass) rowspan="{{ $group->count() }}">{{ $current->code ?: '—' }}</td>
                        @if($showRecord)
                            @foreach($recordFields as $field => $label)
                                <td @class($recordClass) rowspan="{{ $group->count() }}">{{ $recordRow && (string) $recordRow->{$field} !== '' ? $recordRow->{$field} : '—' }}</td>
                            @endforeach
                        @endif
                    @endif
                    <td @class(['seeds-review-reason-cell' => $showRecord])><ul class="seeds-review-reasons">@foreach($item->reasonList() as $reason)<li>{{ $reason }}</li>@endforeach</ul></td>
                    <td>
                        @if($item->changeList())
                            <p><b>{{ $item->event_type === 'admin_delete' ? '管理員已刪除' : ($item->event_type === 'admin_add' ? '管理員已新增' : '管理員已修改') }}</b></p>
                            <ul class="seeds-review-reasons">@foreach($item->changeList() as $change)<li>{{ $change['label'] }}：{{ $change['before'] }} → {{ $change['after'] }}</li>@endforeach</ul>
                            @if($item->isAdminEvent() && !$item->requires_paper_update)
                                <p>輸入錯誤已修正，紙本無需更正。</p>
                            @else
                                <p>請依修改結果更正調查紙本並重新上傳掃描檔。@if($item->requires_label_photo && !$item->isAutoConfirmed()) 另請更新樣本標籤並上傳標籤照片。@endif</p>
                            @endif
                            @if($item->isAutoConfirmed())
                                <p>{{ $recordRow?->admin_deleted ? '此筆資料已刪除' : '種類或 Code 之後又有修改' }}，此項標籤照片不需再補（系統自動確認）。</p>
                            @endif
                            @if($mode === 'admin' && $item->isAdminEvent() && in_array($censusStatus, \App\Models\FsSeedsDateinfo::OPEN_STATUSES, true))
                                {{-- 輸入錯誤（紙本本身無誤）不需重新上傳掃描檔，也不需標籤照片。 --}}
                                <form method="POST" action="{{ route('admin.fushan.seeds.reviews.items.input-error', $item) }}"
                                    onsubmit="return confirm(@js($item->requires_paper_update ? '確定此筆為輸入錯誤、紙本無需更正？'.($item->requires_label_photo ? '將一併取消標籤照片要求。' : '') : '確定復原為需更正紙本？'))">
                                    @csrf<input type="hidden" name="input_error" value="{{ $item->requires_paper_update ? 1 : 0 }}">
                                    <button type="submit">{{ $item->requires_paper_update ? '輸入錯誤，紙本無需更正' : '復原為需更正紙本' }}</button>
                                </form>
                            @endif
                        @else
                            @if($item->isAutoConfirmed() && $item->source === 'admin')
                                此筆資料已刪除，不需再處理（系統自動確認）
                            @elseif($item->isAutoConfirmed())
                                {{ $recordRow?->admin_deleted ? '管理員已刪除此筆' : '管理員已修改此筆' }}，原檢查條件不再成立（系統自動確認）
                            @elseif($item->status === 'confirmed')
                                確認完成
                            @elseif($item->status === 'needs_supplement')
                                {{-- 管理員按「補樣本照片」後，向調查者說明需提供照片。 --}}
                                {{ $item->responded_at ? '已補件，待管理員確認' : '管理員要求提供樣本照片' }}
                            @else
                                等待確認
                            @endif
                        @endif
                    </td>
                    <td>@if($photos->isNotEmpty()) @include('pages.fushan.partials.seeds_photo_gallery', ['photos' => $photos, 'canDelete' => $item->status !== 'confirmed']) @elseif($requiresPhoto)<span @class(['workspace-text--danger' => $item->status !== 'confirmed'])>尚未上傳</span>@else － @endif</td>
                    @if($showStatus)
                        <td>
                            <p @class(['workspace-text--danger' => $awaitingSupplement])>{{ $item->status === 'confirmed' ? ($item->isAutoConfirmed() ? '系統自動確認' : '已確認') : ($item->status === 'needs_supplement' ? ($item->responded_at ? '已補件，待確認' : '待補件') : '待確認') }}</p>
                            @if ($mode === 'supplement' && $item->status === 'needs_supplement' && !$item->responded_at)
                                <form method="POST" action="{{ route('admin.fushan.seeds.reviews.items.respond', $item) }}">
                                    @csrf<button type="submit">完成補件</button>
                                </form>
                            @endif
                        </td>
                    @endif
                    @if($showUpload)
                        <td class="seeds-photo-upload-cell">
                            @if ($item->status !== 'confirmed' && ($mode !== 'check' || $item->requires_species_photo))
                                <form class="seeds-scan-upload seeds-photo-upload-form" method="POST" enctype="multipart/form-data" action="{{ route('admin.fushan.seeds.files.upload', $census) }}">
                                    @csrf<input type="hidden" name="review_item_id" value="{{ $item->id }}">
                                    @if($mode === 'supplement')
                                        @if($item->requires_species_photo && $item->requires_label_photo)
                                            <select name="file_type">
                                                <option value="species_photo">樣本照片</option>
                                                <option value="label_photo">樣本標籤照片</option>
                                            </select>
                                        @elseif($item->requires_label_photo)
                                            <input type="hidden" name="file_type" value="label_photo">
                                            <span class="seeds-upload-type-label">樣本標籤照片</span>
                                        @else
                                            <input type="hidden" name="file_type" value="species_photo">
                                            <span class="seeds-upload-type-label">樣本照片</span>
                                        @endif
                                    @else
                                        <input type="hidden" name="file_type" value="species_photo">
                                    @endif
                                    <input type="file" name="file" accept="image/jpeg,image/png" required>
                                    <button type="submit">上傳照片</button>
                                </form>
                            @else － @endif
                        </td>
                    @endif
                    @if($mode === 'admin')
                        <td>
                            @if ($item->status !== 'confirmed')
                                @if($canConfirm)
                                    <form method="POST" action="{{ route('admin.fushan.seeds.reviews.items.confirm', $item) }}">@csrf<button>確認完成</button></form>
                                @elseif($canSkipSpeciesPhoto)
                                    <form method="POST" action="{{ route('admin.fushan.seeds.reviews.items.confirm', $item) }}" onsubmit="return confirm(@js($skipPhotoMessage));">
                                        @csrf<input type="hidden" name="skip_species_photo" value="1">
                                        <button>確認完成</button>
                                    </form>
                                @elseif($missingRequiredPhoto)
                                    <p>請先補齊必要照片</p>
                                @else
                                    <p>等待調查者完成補件</p>
                                @endif
                                @if ($item->isPostChange() || $censusStatus === 'pending_review')
                                    <form method="POST" action="{{ route('admin.fushan.seeds.reviews.items.request', $item) }}" class="seeds-review-request-form">
                                        @csrf
                                        <button>{{ $item->isPostChange() ? '補標籤照片' : '補樣本照片' }}</button>
                                    </form>
                                @endif
                            @else － @endif
                        </td>
                    @endif
                    @if($showRowAction && $loop->first)
                        <td rowspan="{{ $group->count() }}">
                            @if(!$recordRow)
                                －
                            @elseif($recordRow->admin_deleted)
                                <form method="POST" action="{{ route('admin.fushan.seeds.reviews.rows.delete', [$census, $recordRow->id]) }}" onsubmit="return confirm('確定復原這筆資料？刪除原因將一併移除。');">
                                    @csrf @method('PATCH')<input type="hidden" name="deleted" value="0">
                                    <button type="submit">復原資料</button>
                                </form>
                            @else
                                @if($allowEdit)
                                    <button type="button" data-seeds-edit-row
                                        data-action="{{ route('admin.fushan.seeds.reviews.rows.update', [$census, $recordRow->id]) }}"
                                        data-record="{{ json_encode($recordRow->only(\App\Services\Fushan\SeedsReviewService::RECORD_FIELDS), JSON_UNESCAPED_UNICODE) }}">修改資料</button>
                                @endif
                                <button type="button" data-seeds-delete-row
                                    data-action="{{ route('admin.fushan.seeds.reviews.rows.delete', [$census, $recordRow->id]) }}"
                                    data-label="Trap {{ $recordRow->trap }}｜{{ $recordRow->csp }}｜Code {{ $recordRow->code }}">刪除資料</button>
                            @endif
                        </td>
                    @endif
                </tr>
            @endforeach
            </tbody>
            @endforeach
        </table>
    </div>
@endif
