@php
    $pages = [
        'documents' => ['相關文件', '相關文件與記錄紙將在規格確認後加入。'],
        'upload' => ['資料上傳', '資料格式與上傳流程將在研究規格確認後加入。'],
        'entry' => ['資料輸入', '輸入欄位與調查流程將在研究規格確認後加入。'],
        'process' => ['資料處理', '資料修改與資料匯入大表流程將在研究規格確認後加入。'],
        'viewer' => ['資料檢視', '資料查詢與篩選功能將在研究規格確認後加入。'],
        'download' => ['資料下載', '下載格式與範圍將在研究規格確認後加入。'],
    ];
    [$heading, $description] = $pages[$page];
    $showPageHeader = in_array($page, ['upload', 'entry', 'process'], true);
    $cardHeading = match ($page) {
        'documents' => '文件建置狀態',
        'viewer' => '資料檢視建置狀態',
        'download' => '下載功能建置狀態',
        default => '功能建置狀態',
    };
@endphp

<div class="workspace-content-body workspace-content-body--standard workspace-content-body--single-card">
    @if ($showPageHeader)
        <x-workspace-page-header :title="$heading" />
    @endif

    <section class="text_box">
        <h2>{{ $cardHeading }}</h2>
        <hr>
        <p>{{ $description }}</p>
    </section>
</div>
