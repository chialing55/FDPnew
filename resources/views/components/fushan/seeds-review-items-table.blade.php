@props([
    'items',
    'census',
    'mode' => 'check',
    'recordRows' => null,
])

@php($showStatus = in_array($mode, ['supplement', 'admin'], true))
@php($showUpload = in_array($mode, ['check', 'supplement'], true))
@php($recordRows = $recordRows ?? collect())
@php($latestDeleteIds = $items->where('event_type', 'admin_delete')->groupBy('row_uuid')->map->max('id'))

@if($items->isEmpty())
    <p>本期沒有需要人工確認的資料。</p>
@else
    <div class="data-table-wrap">
        <table class="tablesorter data-table--min-wide seeds-review-photo-table">
            <thead><tr>
                <th>Trap</th><th>種類</th><th>Code</th><th>原因</th><th>審核結果／修改明細</th><th>照片</th>
                @if($showStatus)<th>狀態／補件</th>@endif
                @if($showUpload)<th>上傳</th>@endif
                @if($mode === 'admin')<th>審核操作</th>@endif
            </tr></thead>
            <tbody>
            @foreach($items as $item)
                @php($photos = $mode === 'check' ? $item->files->where('file_type', 'species_photo') : $item->files)
                @php($recordRow = $item->row_uuid ? $recordRows->get($item->row_uuid) : null)
                @php($requiresPhoto = $item->requires_species_photo || $item->requires_label_photo)
                @php($missingRequiredPhoto = ($item->requires_species_photo && !$item->files->contains('file_type', 'species_photo')) || ($item->requires_label_photo && !$item->files->contains('file_type', 'label_photo')))
                @php($canConfirm = !$missingRequiredPhoto && ($item->status !== 'needs_supplement' || $item->responded_at))
                <tr>
                    <td>{{ $item->trap ?: '—' }}</td>
                    <td>{{ $item->csp ?: '—' }}</td>
                    <td>{{ $item->code ?: '—' }}</td>
                    <td><ul class="seeds-review-reasons">@foreach($item->reasonList() as $reason)<li>{{ $reason }}</li>@endforeach</ul></td>
                    <td>
                        @if($item->changeList())
                            <p><b>{{ $item->event_type === 'admin_delete' ? '管理員已刪除' : ($item->event_type === 'admin_add' ? '管理員已新增' : '管理員已修改') }}</b></p>
                            <ul class="seeds-review-reasons">@foreach($item->changeList() as $change)<li>{{ $change['label'] }}：{{ $change['before'] }} → {{ $change['after'] }}</li>@endforeach</ul>
                            <p>請依修改結果更正調查紙本並重新上傳掃描檔。@if($item->requires_label_photo) 另請更新樣本標籤並上傳標籤照片。@endif</p>
                        @else
                            {{ $item->status === 'confirmed' ? '確認完成' : '等待確認' }}
                        @endif
                    </td>
                    <td>@if($photos->isNotEmpty()) @include('pages.fushan.partials.seeds_photo_gallery', ['photos' => $photos, 'canDelete' => $item->status !== 'confirmed']) @elseif($requiresPhoto) 尚未上傳 @else － @endif</td>
                    @if($showStatus)
                        <td>
                            <p>{{ $item->status === 'confirmed' ? '已確認' : ($item->status === 'needs_supplement' ? ($item->responded_at ? '已補件，待確認' : '待補件') : '待確認') }}</p>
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
                            @if ($recordRow?->admin_deleted && $item->event_type === 'admin_delete' && $latestDeleteIds->get($item->row_uuid) === $item->id)
                                <form method="POST" action="{{ route('admin.fushan.seeds.reviews.rows.delete', [$census, $recordRow->id]) }}" onsubmit="return confirm('確定復原這筆資料？');">
                                    @csrf @method('PATCH')
                                    <button type="submit">復原資料</button>
                                </form>
                            @endif
                            @if ($item->status !== 'confirmed')
                                @if($canConfirm)
                                    <form method="POST" action="{{ route('admin.fushan.seeds.reviews.items.confirm', $item) }}">@csrf<button>確認完成</button></form>
                                @elseif($missingRequiredPhoto)
                                    <p>請先補齊必要照片</p>
                                @else
                                    <p>等待調查者完成補件</p>
                                @endif
                                <details class="seeds-review-request-details">
                                    <summary>要求補件</summary>
                                    <form method="POST" action="{{ route('admin.fushan.seeds.reviews.items.request', $item) }}" class="seeds-review-request-form">
                                        @csrf
                                        <label><input type="checkbox" name="requires_species_photo" value="1" @checked($item->requires_species_photo)>補樣本照片</label>
                                        <label><input type="checkbox" name="requires_label_photo" value="1" @checked($item->requires_label_photo)>補標籤照片</label>
                                        <button>送出補件要求</button>
                                    </form>
                                </details>
                            @else － @endif
                        </td>
                    @endif
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
