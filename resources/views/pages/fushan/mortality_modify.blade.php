@extends('layouts/mortality')

@section('rightbox')
    <div class="flex text_outbox" style="flex-direction:column; align-items:center;">
        <div class="text_box">
            <h2>資料修改</h2>
            <hr>
            <div class="app-feedback-note app-feedback-note--warning" style="margin:10px 0 16px;">
                此功能尚待建立，目前不提供正式死亡率資料的線上修改。
            </div>
            <p>後續需依資料修改規範補上查詢範圍、欄位驗證、異動原因、操作紀錄、影響筆數、備份與回復流程。</p>
            <p>若已匯入資料需要更正，請先停止後續處理並由資料管理員確認處理方式，不要直接執行未記錄的 SQL 修改。</p>
        </div>
    </div>
@endsection
