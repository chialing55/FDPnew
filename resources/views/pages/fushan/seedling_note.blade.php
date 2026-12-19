@extends('layouts/seedling') 
@section('workspace')
<div class="workspace-content-body workspace-content-body--standard">
    <x-workspace-page-header title="福山小苗資料輸入注意事項" />
    <div class="workspace-note">
        <ul class="workspace-notice-list">
    <li><strong>輸入資料後需按<button type="button" class="datasavebutton button--auto-width">儲存</button>才能確實將資料儲存。</strong></li>
    <li>可利用「Tab」鍵和「上下左右」鍵在各輸入欄位間移動。</li>
    <li>全樣區輸入完成後，請按<button type="button" class="finishbutton">輸入完成</button>來<strong>檢查資料是否輸入正確及完整</strong>。</li>
    <li>兩次資料輸入皆完成後，請選擇<a href="{{asset('/fushan/seedling/compare')}}" target="_blank">資料比對</a>來檢查資料，<strong>若有不相符的資料請一一改正</strong>。最後確定沒問題後，<strong>請通知資料管理員</strong>。</li>
        </ul>
    </div>
    <div class="workspace-card-grid workspace-card-grid--spaced">
    <section class="text_box">
        <h2>樣站環境資料輸入</h2>
        <hr>
            <ol>
                <li><b>Date</b> - 每一筆皆需填入調查日期。未輸入日期(0000-00-00)則視同未輸入，不予儲存。</li>
                <li><b>覆蓋度</b> - 輸入調查值。</li>
                <li><b>樣區上方光度</b> - <b>U</b>: 多層樹冠，<b>I</b>: 一層樹冠，<b>G</b>: 沒有樹冠。 </li>
                
            </ol>
    </section>
    <section class="text_box">
    <h2>撿到環輸入</h2>
    <hr>
        <ol>
        <li>不同樣區的資料亦可在同一表格內輸入。所有資料將一起呈現。可修改或是刪除。</li>
        <li><span class='line'>若有任一欄位為空白 (Note除外)，系統將不予儲存，請重新輸入。</span></li>
        </ol>
    </section>
    <section class="text_box workspace-card-grid__item--full">
    <h2>小苗調查資料輸入</h2>
    <hr>
        <ol>
            <li><b>Date</b> - 每一筆皆需填入調查日期。</li>
            <li><b>長度</b> - 填入測量值至小數點第一位。長度大於 200 公分者填入 999。<br>
                <span >若無測量則填入代碼: <br>
                <b>-1</b>: 沒有測量。<br>
                <b>-2</b>: DBH >= 1。<br>
                <b>-4</b>: 見環不見苗或死亡。<br>
                <b>-6</b>: 消失。<br>
                <b>-7</b>: 主幹或分枝死亡但個體存活</span>。<br>
                <span class='line'>長度欄位<b>不可為 0</b></span>。</li>
            <li><b>子葉數</b> - 填入子葉數。子葉數最多兩片，若無子葉者填 0。<span class='line'>若無測量，需填入代碼，且代碼需與長度欄的代碼相同</span>。</li>
            <li><b>真葉數</b> - 填入真葉數。真葉數大於 50 片者填入 99。<span class='line'>若無測量，需填入代碼，且代碼需與長度欄的代碼相同</span>。</li>
            <li><b>Note</b> - 依記錄修改或新增。<span class='line'>句子內用中文逗號「，」，句子間的聯結為中文句號「。」，<b>不留任何空格</b>。<br><b>部分暫記在Note欄的內容不需輸入</b>，如：</span>
                <ul>
                    <li>需填寫在「特殊修改<i class='fa-regular fa-note-sticky'></i>」內。如: 改物種、改為xxxx的分枝、修正座標、修正樣方、改舊資料。</li>
                    <li>主幹死亡分枝換位置，請直接修改主幹的座標。</li>
                    {{-- <li>跟植株狀態及下次調查無關者，例如：確認/confirm/con、復活、舊苗/漏做/漏資料(新舊選O)、和xxxx同物種、查舊資料(如果兩次輸入的人都沒辦法查詢要另外記錄確認)。</li> --}}
                    <li>撿到環/撿到牌/回收，另填寫在撿到環表單中。</li>
                </ul>
            </li>
            <li><b>狀態</b> - 記錄存活狀態，以<b>個體</b>為單位，分枝狀態需與主幹狀態相同。<span class='line'>預設為 <b>A</b> (存活)</span>。其他代碼: <b>G</b>: 見環不見苗，<b>D</b>: 死亡，<b>N</b>: 消失。
                <ul>
                    <li>同一個體(萌糵與主幹)需為同一狀態。即當萌糵或主幹死亡，長度等單位記為 -7，狀態欄仍為 A。</li>
                    <li>當找不到萌糵苗時，若該個體還存活，則在萌糵苗的長度等欄位記錄 -7，不記 -6。且狀態欄仍為 A。</li>
                   {{-- 取消狀態欄的L代碼，因主幹需與分支同狀態，改以-2為DBH>1的標準(2023/10/16) --}}
                </ul>
            </li>
            <li><b>新增</b> - 記錄小苗的來源與調查身分（Recruit），與存活狀態（Status）分開填寫。
                <ul>
                    <li><b>R</b>：本次新增苗。</li>
                    <li><b>O</b>：舊苗。</li>
                    <li><b>T</b>：原本已為 DBH ≥ 1 cm、因萌櫱納入調查的樹。</li>
                    <li><b>S</b>：原本為小苗、後來長大至 DBH &gt; 1 cm；長度、子葉數及真葉數記 -2，若存活則 Status 為 A。</li>
                    <li><b>N</b>：先前已消失的工作名單標記。</li>
                </ul>
                既有工作名單的 Recruit 不直接編輯：原為 O 的主幹或分支，長度、子葉數及真葉數皆填 -2 並儲存後，系統自動改為 S；原為 T／S 者保留原值。新增苗表單維持 R／O／T。
                <ul>
                    <li>本次由 O 自動轉為 S 後，若修正量測值，系統會依原始工作名單恢復 O；原本就是 S 的資料不自動改回 O。</li>
                    <li>Note 提及 DBH&gt;1、DBH &gt; 1 或胸徑超過1公分，但三個量測欄未全填 -2 時，儲存後會提醒核對；空格、全形及大小寫不影響辨識，系統不依備註直接修改量測值。</li>
                </ul>
            </li>
            <li><b>萌櫱</b> - 記錄小苗為種子苗或是萌糵分支。輸入表單鎖定不得修改。
                <ul>
                    <li>若為萌櫱苗，編號為: <span class='line'>主幹小苗編號.分枝編號</span>。</li>

                </ul>
            </li>
        <li><b>特殊修改</b> - 需更新原始資料的修改。包含: <span class='line'>更改樣站，更改種類，換號碼，重新找到原本消失的小苗，舊記錄輸入錯誤</span>。:
            <ol>
            <li>將欲修改的欄位，分別填入格子內。</li>
            <li><span class='line'>當原本消失的小苗被重新找到時，狀態欄可直接更改為 A 或是 D、G，程式會自動在特殊修改中註記「狀態:N→A」「狀態:N→G」「狀態:N→D」，以提醒管理者更改之前調查的原始資料。</span>若小苗並非還活著，通常會是 G (見環不見苗) 的情形居多，請注意。</li>
            
            </ol>
         
        </li>
        <li><b>特殊情況處理</b> :<br>
            <ol>
                <li><b>該小苗更改植物種類，但有新增萌糵苗，造成種類名稱不同</b>：新增萌糵苗的種類先輸入原有種類，並在主幹的特殊修改欄位備注「有新增萌糵苗需改種類名稱」。
                </li>
                <li><b>原本的子葉數為0 (0+5)，但此次調查判斷應有子葉 (2+4)</b>：在特殊修改中的原葉片數欄位填入 2+3，這次的子葉數寫在 note「子葉數應為2」(原子葉數為0，無法輸入大於原子葉數的資料)。因這種情形不多見，故不另開設欄位。</li>
            </ol>
        
        </li>
          <li><span class='line'>若有輸入的資料不符驗證規定，系統將拒絕儲存，請重新輸入。</span></li>   
         
        </ol>
    </section>
    <section class="text_box workspace-card-grid__item--full">
    <h2>新增小苗輸入</h2>
    <hr>
        <ol>
            <li><b>Date</b> - 每一筆皆需填入調查日期。</li>
            <li><b>Plot</b> - 每一筆皆需填入小苗所在的小苗區。</li>
            <li><b>Tag</b> - 需注意小苗編號不得重複。若號碼重複，系統將會拒絕儲存資料。
                <ul>
                    <li>若為新增萌櫱苗，編號為: <span class='line'>主幹小苗編號.分枝編號</span>。如 1201.2。</li>
                    {{-- <li>如有多棵小苗 (以 3棵為例) 需用同一個號碼，小苗編號方式為 A001，A001<b>.1</b>，A001<b>.2</b>(以此類推)。<span class='line'>並在 A001 的 Note欄位加註「3棵」，以提供下次調查時辨識。</span></li> --}}
                </ul>
            </li>
            <li><b>種類</b> - 有選單可選擇植物中文名，排序依據為小苗數量。輸第一個字後會出現同樣字首的種類供選擇。可以輸入選單以外的種類。</li>
            <li><b>長度</b> - 填入測量值至小數點第一位。</li>
            <li><b>子葉數</b> - 填入子葉數。子葉數最多兩片，若無子葉者填 0。</li>
            <li><b>真葉數</b> - 填入真葉數。真葉數大於 50 片者填入 99。</li>
            <li><b>Note</b> - 依記錄修改或新增。<span class='line'>句子內用中文逗號「，」，句子間的聯結為中文句號「。」，<b>不留任何空格</b>。</span></li>
            <li><b>新增</b> - 新舊類型（Recruit）預設為 <b>R</b>（本次新增苗），選項為 R／O／T；新增資料的 Status 由系統設為 A。
                <ul>
                    <li>若判定為<span class='line'>漏作的小苗，新舊類型（Recruit）請選擇 <b>O</b> (Old seedling 舊苗)</span>，並在 <span class='line'>Note欄註記「漏作」</span>。</li>
                    <li>若為因<span class='line'>有新增萌櫱苗而加入調查範圍的樹(DBH >= 1)，則新舊類型（Recruit）為 <b>T</b> (Tree 樹)，長度、子葉數及真葉數欄位記為 <b>-2</b></span>。</li>
                    <li>原本小苗後來長大至 DBH &gt; 1 cm，屬於舊苗的 Recruit=S，不是新增苗的 T；不需為此重新新增一筆苗資料。</li>
                    <li>DBH &gt; 1 cm 的舊苗若有新增萌櫱，系統會自動查找並補入主幹資料；若查無主幹，將無法儲存該分支，請一併新增該苗的主幹。主幹與分支可同批儲存，不受填寫順序影響；若提示主幹已軟刪除或改號，請先交由資料管理員確認。</li>

                </ul>
                
            </li>
            <li><b>萌櫱</b> - 預設為 <b>False</b>，若為新增的萌櫱苗，請選為 <b>True</b>。</li>
            <li><span class='line'>若有任一欄位為空白 (Note除外) 或輸入的資料不符驗證規定，系統將拒絕儲存，請重新輸入。</span></li>
            <li>儲存後的資料將會進入小苗調查資料內，依 Plot 和 Tag 排序，可更改輸入資料或刪除資料。</li>
            <li><b>舊苗新增萌櫱時，系統會查找並補入主幹；若提示主幹已軟刪除或改號，請通知資料管理員確認。</b></li>
        </ol>

    </section>
    </div>
</div>
@endsection