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
@endphp

<div class="flex text_outbox" style="flex-direction: column; align-items: center;">
    <div class="text_box">
        <h2>{{ $siteName }}{{ $project }}－{{ $heading }}</h2>
        <hr>
        <p>{{ $description }}</p>
    </div>
</div>
