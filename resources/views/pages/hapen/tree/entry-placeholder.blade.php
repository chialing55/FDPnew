@php
    $entryPages = [
        'position' => ['植株位置輸入', '本頁將提供畫面點選植株位置；點圖功能尚未建立。'],
        'species' => ['物種清單', '本頁將提供樣區物種清單與編輯功能，目前保留占位內容，尚未開放查詢或編輯。'],
    ];
    [$heading, $description] = $entryPages[$entryPage];
@endphp

<div class="workspace-content-body workspace-content-body--standard workspace-content-body--single-card">
    <x-workspace-page-header :title="$heading" />
    <section class="text_box">
        <h2>功能建置狀態</h2>
        <hr>
        <p>{{ $description }}</p>
    </section>
</div>
