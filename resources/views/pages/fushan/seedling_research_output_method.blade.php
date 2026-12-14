@extends('layouts/seedling')

@section('workspace')
<div class="workspace-content-body workspace-content-body--standard">
    <x-workspace-page-header title="福山小苗圖表計算說明">
        <a href="{{ route('admin.fushan.seedling.research-output') }}">返回研究成果</a>
    </x-workspace-page-header>

    <div class="workspace-card-grid">
        <section class="text_box">
            <h2>資料範圍</h2>
            <hr>
            <p>所有成果均讀取正式小苗資料。植物組成及存活與生長皆使用最新 4 個相鄰調查間隔，另加一組所選範圍最舊至最新的前後比較。</p>
        </section>

        <section class="text_box">
            <h2>喬木小苗之植物組成</h2>
            <hr>
            <ul>
                <li>植物組成、存活率與生長統一排除萌蘗枝幹、空白物種、UNK／UNKNOWN 及 spcode=UNKUNK（含暫定種類）；判斷忽略大小寫及前後空白。</li>
                <li>存活小苗為 Recruit 屬於 O 或 R，且 Status 為 A。</li>
                <li>新增苗為 Recruit = R，且 Status 為 A。</li>
                <li>死亡小苗為 Recruit 屬於 O 或 R，且 Status 屬於 G、D 或 N。</li>
                <li>每個比較期間產生物種組成表及水平長條圖；圖中分別呈現存活舊苗、新增苗及死亡苗數量。</li>
            </ul>
        </section>

        <section class="text_box">
            <h2>喬木小苗之存活與生長</h2>
            <hr>
            <ul>
                <li>前後期存活條件皆為 Recruit=O／R、Status=A；T／S 是 Recruit 代碼。只計算前一期存活小苗數 N ≥ 10 的物種。</li>
                <li>年存活率為 <code>(S / N)^(1 / t)</code>；S 是這些小苗在後一期仍存活的數量，t 是兩次調查的年數。</li>
                <li>個體年生長量為 <code>(後一期苗高 − 前一期苗高) / t</code>，物種年生長率採有效個體年生長量的中位數。</li>
                <li>苗高必須大於 0 且小於 999；其他特殊值不納入生長量計算。</li>
                <li>每個物種至少有 10 筆有效生長量時才繪製頻度分布圖；每張圖最多排列 16 個物種。</li>
            </ul>
        </section>

        <section class="text_box">
            <h2>圖表輸出</h2>
            <hr>
            <p>圖表由 R 產生 PNG 供頁面顯示，並提供 PDF 下載；表格另提供 Word 檔。重新套用資料範圍後，系統會依新範圍重新整理成果與圖表。</p>
        </section>
    </div>
</div>
@endsection
