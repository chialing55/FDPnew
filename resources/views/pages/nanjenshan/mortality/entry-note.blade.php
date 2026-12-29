<div class="workspace-content-body workspace-content-body--standard">
    <x-workspace-page-header title="南仁山樹木健康資料輸入注意事項" />
    <div class="workspace-note">
        <ul class="workspace-notice-list">
            <li>輸入表單尚未開放，本頁先說明各欄位的填寫規則。</li>
            <li>資料須輸入兩次，<strong>各自依紙本獨立完成</strong>，不參考另一次結果。</li>
            <li><strong>0 是調查結果，空白是沒有調查或不適用</strong>，不要用 0 代替空白。</li>
        </ul>
    </div>

    <div class="workspace-card-grid workspace-card-grid--spaced">
        <section class="text_box">
            <h2>存活狀態代碼</h2>
            <hr>
            <ul>
                <li><b>A</b>－存活。整株有任何存活部分即為 A；分枝看測量點（POM）以上是否存活。</li>
                <li><b>D</b>－確定死亡。</li>
                <li><b>M</b>－消失。分枝找不到測量點與分枝牌；整株找不到任何存活或死亡的部分。</li>
            </ul>
            <p>季節性落葉的植物（例如九芎、無患子）沒有葉子時仍可能存活，不要直接記 D。</p>
        </section>

        <section class="text_box">
            <h2>D、M 的次數</h2>
            <hr>
            <ul>
                <li>D、M 後的數字是連續第幾次記錄到死亡或消失，<b>以系統計算為準</b>；可以只填 A、D、M，也可以連數字一起填。</li>
                <li>D 與 M 共用計數：D1 之後找不到為 <b>M2</b>；M1 之後確認死亡為 <b>D2</b>。</li>
                <li>整株與分枝各自計數，數字可以不同，例：整株 D1、分枝 D4。</li>
                <li>復活時記 A，次數歸零，並在備註寫明是復活，還是前次記錄有誤。</li>
            </ul>
        </section>

        <section class="text_box workspace-card-grid__item--full">
            <h2>整株與分枝的對應</h2>
            <hr>
            <p>整株是同一編號的所有分枝，同一年度各分枝所記的整株狀態必須相同。先填分枝，再填整株：</p>
            <div class="data-table-wrap">
                <table class="tablesorter">
                    <thead>
                        <tr><th>各分枝狀態</th><th>整株可以是</th><th>填寫方式</th></tr>
                    </thead>
                    <tbody>
                        <tr><td>有任一分枝為 A</td><td>只能是 A</td><td>系統自動為 A</td></tr>
                        <tr><td>沒有 A（全為 D 或 M）</td><td>D 或 M；仍有存活部分時為 A</td><td>自行填寫</td></tr>
                    </tbody>
                </table>
            </div>
            <p><b>D 與 M 在分析時視為相同，整株與分枝的 D、M 不必一致。</b>確認死亡後，隔年連殘骸都找不到時，可以繼續記 D，也可以改記 M，次數都接續，例：去年 D1，今年記 D2 或 M2。</p>
            <p><b>分枝都沒有存活，整株仍記 A：</b>已編號的分枝全為 D 或 M，但仍有萌蘗、基部長葉或其他存活部分時，整株記 A，並在主幹當年度備註寫「<b>A&lt;1</b>」，表示存活部分的 DBH 未達 1 cm。主幹為分枝 0；沒有 0 的植株，以編號最小的分枝代替。</p>
            <div class="data-table-wrap">
                <table class="tablesorter">
                    <thead>
                        <tr><th>例子</th><th>整株</th><th>分枝 0</th><th>分枝 1</th><th>主幹備註</th></tr>
                    </thead>
                    <tbody>
                        <tr><td>一個分枝存活</td><td>A</td><td>D1</td><td>A</td><td></td></tr>
                        <tr><td>分枝都死亡，基部有萌蘗</td><td>A</td><td>D1</td><td>D2</td><td>A&lt;1</td></tr>
                        <tr><td>分枝都死亡，沒有存活部分</td><td>D1</td><td>D1</td><td>D2</td><td></td></tr>
                        <tr><td>一個死亡、一個找不到</td><td>D1</td><td>D1</td><td>M1</td><td></td></tr>
                        <tr><td>全部找不到</td><td>M1</td><td>M1</td><td>M1</td><td></td></tr>
                        <tr><td>去年整株 D1，今年全部找不到</td><td>D2 或 M2</td><td>M2</td><td>M2</td><td></td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="text_box workspace-card-grid__item--full">
            <h2>觀察欄位</h2>
            <hr>
            <p>分枝為 A 時逐欄填寫；<b>分枝為 D 或 M 時，觀察欄全部不填</b>。</p>
            <div class="data-table-wrap">
                <table class="tablesorter">
                    <thead>
                        <tr><th>欄位</th><th>填法</th><th>必須符合</th></tr>
                    </thead>
                    <tbody>
                        <tr><td>分枝存活長度</td><td>沿分枝量到最長存活點，單位 m，最多兩位小數</td><td>0–25；通常不小於前一年，形態為 B、U 時可變短</td></tr>
                        <tr><td>主軸形態</td><td>S 直立、B 斷折、U 根拔、P 倒伏（偏斜 50° 以上且根露出）；複合形態只有 U/B、P/B</td><td>只能填這六種；從舊斷折中復原的記 S</td></tr>
                        <tr><td>主軸斷點離樹基距離</td><td>斷折處到樹基的距離，單位 m，最多兩位小數；有兩個斷點時只填主要斷點，另一個寫在備註</td><td>0–25；B、U/B、P/B 必填，<b>0 表示斷在 0 m</b>；S、U、P 沒有斷點，留空白</td></tr>
                        <tr><td>主軸偏斜</td><td>角度，整數</td><td>0–180；P、P/B 須為 50 以上</td></tr>
                        <tr><td>異常增生度</td><td>百分比，整數；不含斷折面</td><td>0–100</td></tr>
                        <tr><td>枝冠完整度</td><td>百分比，整數</td><td>0–100</td></tr>
                        <tr><td>葉冠完整度</td><td>百分比，整數；季節性落葉也算不完整</td><td>0–100，不大於枝冠完整度</td></tr>
                        <tr><td>葉冠直射光照度</td><td>百分比，整數；不含漫射光</td><td>0–100</td></tr>
                        <tr><td>纏繞植物類別</td><td>L（liana）、V（vine）、S（strangler fig）、N 無；兩種以上以 / 分隔，比例高的在前，例：L/V</td><td>只能填這些代碼</td></tr>
                        <tr><td>纏繞植物覆蓋度</td><td>莖部被覆蓋的百分比，整數</td><td>類別為 N 時填 0；有 L、V、S 時須大於 0</td></tr>
                        <tr><td>樹冠被藤覆蓋度</td><td>葉冠被藤或沙勒竹直接覆蓋的百分比，整數</td><td>0–100</td></tr>
                        <tr><td>真菌、昆蟲感染有無</td><td>有填 1，沒有填 0；真菌不含表面附生地衣</td><td>只能填 0 或 1</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="text_box">
            <h2>備註</h2>
            <hr>
            <ul>
                <li>只寫當年度的內容；同一格有多項內容時，以「；」分隔。</li>
                <li>分枝全為 D 或 M，但仍有存活部分：在<b>主幹</b>備註寫「A&lt;1」。</li>
                <li>紙本的前次備註有「請調查者確認是否為A&lt;1」時，依現場結果填寫：仍有存活部分，整株記 A，備註寫「A&lt;1」；沒有存活部分，整株記 D 或 M。<b>這句提醒不要抄進當年度備註</b>，系統看到「A&lt;1」會當作仍有存活部分。</li>
            </ul>
        </section>

        <section class="text_box">
            <h2>與工作手冊不同的地方</h2>
            <hr>
            <p>以 2026-12-22 版手冊比對，不同處以本頁為準：</p>
            <ul>
                <li><b>仍有存活部分的備註</b>－寫「A&lt;1」，不寫「仍有DBH不足1 cm之活分枝」。</li>
                <li><b>從舊斷折中復原</b>－主軸形態記 S，不使用 R。</li>
                <li><b>倒伏 P</b>－指偏斜 50° 以上且根露出。</li>
                <li><b>斷點距離</b>－最多可填兩位小數。</li>
            </ul>
        </section>
    </div>
</div>
