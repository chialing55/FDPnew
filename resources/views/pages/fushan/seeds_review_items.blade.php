@extends('layouts/seeds')

@section('workspace')
<div class="workspace-content-body workspace-content-body--table-width">
    <x-workspace-page-header title="資料審核｜管理員審核">
        <div class="workspace-action-row">
            <span class="workspace-page-meta">第 {{ $dateinfo->census }} 次（{{ $dateinfo->date }}）</span>
            <span class="workspace-unit-navigation">
                @if ($previousCensus)
                    <a class="workspace-unit-navigation-item workspace-unit-navigation-control workspace-unit-navigation-previous" href="{{ route('admin.fushan.seeds.reviews.items', $previousCensus) }}">上一週（第 {{ $previousCensus }} 次）</a>
                @else
                    <span class="workspace-unit-navigation-item workspace-unit-navigation-placeholder workspace-unit-navigation-previous">上一週</span>
                @endif
                @if ($nextCensus)
                    <a class="workspace-unit-navigation-item workspace-unit-navigation-control workspace-unit-navigation-next" href="{{ route('admin.fushan.seeds.reviews.items', $nextCensus) }}">下一週（第 {{ $nextCensus }} 次）</a>
                @else
                    <span class="workspace-unit-navigation-item workspace-unit-navigation-placeholder workspace-unit-navigation-next">下一週</span>
                @endif
            </span>
        </div>
        <div class="workspace-action-row">
            <a class="line" href="{{ route('admin.fushan.seeds.reviews') }}">返回資料審核列表</a>
            <a class="line" href="{{ route('admin.fushan.seeds.reviews.edit', $dateinfo->census) }}">完整資料檢查</a>
            @if ($scan)
                <a class="line" href="{{ route('admin.fushan.seeds.files.download', $scan) }}" target="_blank" rel="noopener">調查資料掃描檔：{{ $dateinfo->census }}.pdf</a>
            @else
                <span class="workspace-text--danger">調查資料掃描檔：尚未上傳</span>
            @endif
            @if ($dateinfo->scan_status === 'reuploaded')
                <form method="POST" action="{{ route('admin.fushan.seeds.scans.confirm', $dateinfo->census) }}">
                    @csrf
                    <button type="submit">確認新版掃描檔</button>
                </form>
            @endif
        </div>
        <div class="workspace-page-meta"><span>狀態：{{ $dateinfo->statusLabel() }}</span></div>
        <div class="workspace-note">
            <ul class="workspace-notice-list">
                <li><strong>匯入大表：</strong>所有資料檢查項目確認完成（未補樣本照片的項目，管理員可確認免補）且基本資料驗證通過，即可按「資料確認完成，匯入大表」。匯入後不可再透過資料審核修改此期資料，需修正時請使用資料修改。</li>
                <li><strong>結案：</strong>匯入大表後，須已上傳調查資料掃描檔；管理員曾修改資料時，新版掃描檔須確認，修改種類或 Code 產生的標籤照片項目也須確認。條件都完成後才能按「修改後確認完成，結案」。</li>
            </ul>
        </div>
        <x-app-feedback />
    </x-workspace-page-header>

    <section class="text_box workspace-grid-panel--table-width">
        <x-fushan.seeds-review-items-table :items="$items" :census="$dateinfo->census" mode="admin" :record-rows="$recordRows" :census-status="$dateinfo->status" allow-edit />

        @php($imported = $dateinfo->status !== 'pending_review')
        @php($canImport = $importBlockers === [])
        @php($canClose = $closeBlockers === [])
        <div class="workspace-action-row workspace-action-row--spaced">
            <form method="POST" action="{{ route('admin.fushan.seeds.reviews.import', $dateinfo->census) }}" onsubmit="return confirm('確定匯入大表？匯入後不可再透過資料審核修改此期資料。');">
                @csrf
                <button @class(['workspace-button--primary' => $canImport]) type="submit" @disabled(!$canImport)>{{ $imported ? '已匯入大表' : '資料確認完成，匯入大表' }}</button>
            </form>
            @if (!$canImport && !$imported)
                <span class="workspace-form-hint">{{ implode(' ', $importBlockers) }}</span>
            @endif
        </div>
        <div class="workspace-action-row">
            <form method="POST" action="{{ route('admin.fushan.seeds.reviews.close', $dateinfo->census) }}" onsubmit="return confirm('確定結案？結案後將刪除此期工作資料。');">
                @csrf
                <button @class(['workspace-button--primary' => $canClose]) type="submit" @disabled(!$canClose)>修改後確認完成，結案</button>
            </form>
            @unless ($canClose)
                <span class="workspace-form-hint">{{ implode(' ', $closeBlockers) }}</span>
            @endunless
        </div>
    </section>
    @if ($dateinfo->status === 'pending_review')
        <x-fushan.seeds-review-edit-dialog :species="$species" />
        <x-fushan.seeds-review-delete-dialog />
    @endif
</div>
<script>
// 審核表內按鈕送出後回到原捲動位置，避免審核項目多時每次跳回頁首。
(function () {
    const key = 'seeds-review-items-scroll:' + window.location.pathname;
    const saved = sessionStorage.getItem(key);
    if (saved !== null) {
        sessionStorage.removeItem(key);
        window.addEventListener('load', () => window.scrollTo({ top: Number(saved) || 0, behavior: 'auto' }), { once: true });
    }
    document.addEventListener('submit', (event) => {
        if (event.target.closest('.seeds-review-photo-table, [data-seeds-delete-form]') && !event.defaultPrevented) {
            sessionStorage.setItem(key, String(window.scrollY));
        }
    });
})();
</script>
@endsection
