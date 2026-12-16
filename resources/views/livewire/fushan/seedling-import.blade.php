<div class="workspace-content-body workspace-content-body--standard">
    <x-workspace-page-header title="資料整理並匯入大表" />
    <section class="text_box">
        <h2>處理流程</h2><hr>
        <ol>
            <li>先確認有待匯入資料、調查日期全部填齊及特殊修改已完成，才可開始檢查；請先完成兩次輸入比對。</li>
            <li>系統檢查調查期次、資料內容、新增編號及舊苗的有效個體／枝幹關聯；工作列問題自動記入特殊修改，依下方列表自行前往處理後重新檢查。</li>
            <li>備份本次 record2、slcov1、slroll1，再匯入正式小苗三表、seedling_cov 及 seedling_roll；既有個體 X／Y 依 record1 的主幹資料同步。</li>
            <li>重建 seedling 整併表、核對並備份，全部成功後才清空工作表。</li>
            <li>record_YYYYMM（含既有 slrecord_YYYYMM）、slcov_YYYYMM、slroll_YYYYMM、seedling_YYYYMM 保留最近四次調查，以表內 census 識別期次。無法判定時保留並提示，不自動刪除。</li>
        </ol>
        <p>執行期間請勿編輯調查資料。失敗時停止後續步驟，再次執行會核對處理進度，避免重複匯入。</p>
        <div class="workspace-action-row workspace-action-row--spaced">
            <a href="{{ route('admin.fushan.seedling.compare') }}">資料比對</a>
            <a href="{{ route('admin.fushan.seedling.update') }}">前往特殊修改</a>
        </div>
    </section>
    <section class="text_box">
        <h2>匯入前檢查</h2><hr>
        @if (isset($checkResult['counts']))
            <p>正式資料最新 census：{{ $checkResult['official_census'] ?? '—' }}；本次 census：{{ $checkResult['census'] }}；備份年月：{{ $checkResult['suffix'] }}</p>
            <p>調查資料 {{ $checkResult['counts']['records'] }} 筆，略過軟刪除 {{ $checkResult['counts']['deleted'] }} 筆；預計新增個體 {{ $checkResult['counts']['individuals'] }} 筆、枝幹 {{ $checkResult['counts']['stems'] }} 筆，覆蓋度 {{ $checkResult['counts']['cov'] }} 筆，撿到環 {{ $checkResult['counts']['roll'] ?? 0 }} 筆。</p>
            @if ($checkResult['resuming'] ?? false)
                <p role="status">有未完成的處理進度，將核對已匯入資料後繼續。</p>
            @endif
        @endif
        @if (!empty($checkResult['issues']))
            <div class="data-table-wrap">
                <table class="seedling-update-work-table">
                    <thead><tr><th>編號</th><th>檢查問題</th></tr></thead>
                    <tbody>
                    @foreach (collect($checkResult['issues'])->groupBy(fn ($issue) => $issue['work_id'] ? 'work-'.$issue['work_id'] : 'general-'.hash('sha256', $issue['message'])) as $issueKey => $issues)
                        @php($issue = $issues->first())
                        <tr wire:key="import-issue-{{ $issueKey }}">
                            <td>{{ $issue['tag'] }}</td>
                            <td>{{ $issue['message'] }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        <p role="status" class="app-feedback-note {{ $importNoteType === 'success' ? 'app-feedback-note--success' : ($importNoteType === 'error' ? 'app-feedback-note--error' : '') }}">{{ $importnote }}</p>
        <div class="workspace-action-row workspace-action-row--spaced">
            <button type="button" wire:click="check" wire:loading.attr="disabled" @disabled(!$canCheck || $completed)>{{ $checkResult === [] ? '開始檢查' : '重新檢查' }}</button>
            <button type="button" class="workspace-button--primary" wire:click="import" wire:loading.attr="disabled" @disabled(!$canCheck || $completed || !empty($checkResult['issues']) || $checkResult === [])>資料整理並匯入大表</button>
        </div>
        <p wire:loading role="status">處理中，請稍候，勿重複操作。</p>
    </section>
</div>
