@extends('layouts/seeds')

@section('workspace')
<div class="workspace-content-body workspace-content-body--standard">
    <x-workspace-page-header title="福山種子雨圖表計算說明">
        <a href="{{ route('admin.fushan.seeds.research-output') }}">返回研究成果</a>
    </x-workspace-page-header>

    <div class="workspace-card-grid">
        <section class="text_box">
            <h2>資料範圍與物種識別</h2>
            <hr>
            <ul>
                <li>所有成果只讀取正式資料 fulldata；所選起訖 census 取較小值至較大值，包含兩個端點，不使用輸入中或待審核的 record1。</li>
                <li>所有成果統一排除空白 csp、nothing、UNK／UNKNOWN，以及正式資料 identified=N；判斷忽略大小寫及前後空白。僅排除 identified=N，不把空白或 NULL 當作 N。</li>
                <li>科、屬由植物分類資料的 apgfamily、genus 去重計數，空白不計；總物種數、各日期物種數及各網物種數優先以 sp 識別，sp 空白時改用 csp。物種組成長條圖與各物種分布網數則依 csp 分組。</li>
                <li>調查次數取所選範圍的 dateinfo 筆數，排除 status 為 not_surveyed 的期次；略過次數另列於研究成果的資料範圍。</li>
            </ul>
        </section>

        <section class="text_box">
            <h2>調查日期與歸屬月份</h2>
            <hr>
            <ul>
                <li>以相鄰兩次實際收集日期的間隔 D 天及本次日數 d 判斷：d 小於 D/2 歸前月，大於或等於 D/2 歸本月；序列第一筆沒有前次日期可比較，使用實際年月。</li>
                <li>先統計上述初步歸屬的各年／月次數；新月份第一筆若前月恰有 3 次，優先改歸前月。剛好一半且前月已有 4 次則歸本月。</li>
                <li>例如 5/27 至 6/4，間隔 8 天，剛好一半：前月已有 4 次歸 6 月；只有 3 次則歸 5 月。</li>
                <li>date1 為歸屬年月第一日。period 以 9 月為切點：9–12 月為歸屬年減 2001；1–8 月為歸屬年減 2002。</li>
                <li>實際收集日期 date 不變，時間變化圖仍以 date 畫圖；按歸屬月份彙整的結果會隨 month、date1 調整。</li>
            </ul>
        </section>

        <section class="text_box">
            <h2>Code 與數量欄位</h2>
            <hr>
            <ul>
                <li>Code 1：成熟果實；Code 2：種子；Code 3：果實附屬物或指定碎片；Code 4：其他果實碎片；Code 5：未成熟果實；Code 6：花（花苞不計）。</li>
                <li>落花使用 Code 6 的紀錄筆數，不是花朵顆數；成熟果實使用 Code 1 的 count 加總；成熟種子使用 Code 2 的 seeds 加總。</li>
                <li>包含成熟果實內種子的總數＝Code 2 的 seeds 總和＋Code 1 且 splist.size 不為 S（含未設定）的 seeds 總和。size = S 的成熟果實另以 count 加總，不加入果實內種子數。</li>
                <li>數量加總時空字串與 NULL 按 0 處理，再轉為數值；沒有額外排除 NA 的條件。成果不以 viability 或 fragments 作為這三項數量的加總欄位。</li>
            </ul>
        </section>

        <section class="text_box">
            <h2>種子雨之植物組成</h2>
            <hr>
            <ul>
                <li>三個水平長條圖分別呈現：(a) 落花紀錄筆數、(b) 成熟果實數量、(c) 種子數量。依 csp 加總後僅保留總量大於 0 的種類，各圖取前 10 名，其餘合併為「其他物種」。</li>
                <li>花與種子橫軸為線性刻度；成熟果實橫軸為以 10 為底的對數刻度，自 1 起。縱軸是種類名稱；花軸上限至少 100 並向上取整百，果實軸上限至少 1500。</li>
                <li>文字摘要列出各類前三名；前兩名占比＝前兩名總量 ÷ 該類總量 × 100%，四捨五入至小數 1 位，總量為 0 時回傳 0。</li>
                <li>「僅收到種子」表示有 Code 2 且沒有 Code 1；「僅收到碎片」表示有 Code 3／4 且沒有 Code 1／2。這些條件不排除同時有花或未成熟果實。</li>
            </ul>
        </section>

        <section class="text_box">
            <h2>開花與結果物種數隨時間變化</h2>
            <hr>
            <ul>
                <li>依 dateinfo.date 分組，分別計算 Code 6 的不重複物種數及 Code 數值小於 6 的不重複物種數；正常 Code 1–5 均納入結果，包含未成熟果實、種子與碎片。</li>
                <li>圖表須能以 census 對到 dateinfo，且日期不是 NULL 或空字串；相同日期的多個 census 合併去重。沒有符合正式資料的日期不另補零。</li>
                <li>橫軸為實際收集日期，每月月初標示刻度，兩端各延伸 10 天；縱軸為物種數，依資料最小／最大值設定，不固定從 0 開始。實線實心點為花，虛線空心點為果。</li>
                <li>高峰月份取單次日期物種數最高的一筆所屬月份，不是每月加總或月平均；同值時採日期排序後的第一筆。</li>
            </ul>
        </section>

        <section class="text_box">
            <h2>花、果實之空間分布</h2>
            <hr>
            <ul>
                <li>花採 Code 6；成熟果實及種子採 Code 1、2。整個所選 census 範圍合併計算，不是各週平均，也不是種子顆數分布。</li>
                <li>圖 1：每個 Trap 的物種數為不重複 sp（空白時用 csp）的數量。橫軸為物種數，縱軸為該物種數對應的收集網數量，均為線性刻度；(a) 花、(b) 成熟果實及種子。</li>
                <li>百分比＝符合條件的收集網數 ÷ 106 × 100%，四捨五入至小數 1 位。分母固定為 106；頻度圖以 max(106 − 查得網數, 0) 補入物種數為 0 的網，不逐一列舉有效網號。</li>
                <li>圖 2：依 csp 計算 COUNT(DISTINCT trap)，同一物種同一網跨週重複出現仍只算 1 網；只要有符合 Code 的紀錄即計入，未另要求數量欄位大於 0。橫軸為收集網數量，縱軸為種類，黑色為花、灰色為成熟果實及種子，皆為線性刻度。</li>
                <li>物種依花網數、果實／種子網數、csp 遞增排序；兩類均為 0 不顯示。摘要計算至少收到 3 種的網數，以及分布於至少 10 網的物種數，後者包含分布最廣的物種。</li>
            </ul>
        </section>

        <section class="text_box">
            <h2>判讀限制與待確認事項</h2>
            <hr>
            <ul>
                <li>Trap 42 不使用，輸入與自動補 nothing 均排除；既有正式資料的 Trap 042 須備份後清除。成果查詢直接使用清理後的正式資料，空間分布分母維持 106。</li>
            </ul>
        </section>

        <section class="text_box">
            <h2>圖表輸出</h2>
            <hr>
            <ul>
                <li>四張圖均由 R 產生 PNG 預覽與 PDF 下載，使用 jsonlite、showtext、sysfonts 套件及中文字型；輸出裝置須支援 Cairo PNG。</li>
                <li>圖檔依成果類型、census 範圍、資料內容、R 程式及共用樣式識別快取；重新套用範圍後整理成果。此說明頁不執行查詢或產圖。</li>
            </ul>
        </section>

    </div>
</div>
@endsection
