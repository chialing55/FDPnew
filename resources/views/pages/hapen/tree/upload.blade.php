@extends('layouts.hapen-tree')

@section('workspace')
<div class="workspace-content-body workspace-content-body--standard">
    <x-workspace-page-header title="資料上傳">
        <p>上傳哈盆溪每木調查 UTF-8 CSV，單檔上限 10 MB。</p>
        <x-app-feedback />
    </x-workspace-page-header>
    <section class="workspace-note workspace-upload-flow">
        <h6>匯入說明</h6>
        <p><a href="{{ route('admin.hapen.tree.upload.guide') }}">查看各資料表用途與上傳處理說明</a></p>
        <ol>
            <li>選擇對應的 CSV，首列欄位名稱與順序須與下方說明一致。</li>
            <li>base 與 1999 調查先保留原值於 _raw，再產生主要資料；空白與 NA 只在主要資料中轉為空值。</li>
            <li>各表獨立匯入；已有資料時拒絕再次匯入，避免重複寫入。</li>
        </ol>
    </section>
    <div class="workspace-upload-grid">
        @foreach ($datasets as $name => $dataset)
            <form class="text_box" method="POST" enctype="multipart/form-data" action="{{ route('admin.hapen.tree.upload.store', ['dataset' => $name]) }}">
                @csrf
                <h2>{{ $name }}</h2>
                <hr>
                <p>目前資料筆數：{{ number_format($dataset['count']) }}</p>
                @if ($dataset['raw_table'])
                    <p>原始資料 {{ $dataset['raw_table'] }}：{{ number_format($dataset['raw_count']) }} 筆；主要資料使用 {{ $name }}。</p>
                @endif
                <p>CSV 欄位：{{ implode(', ', $dataset['headers']) }}</p>
                @if ($name === 'fs2ha_base')
                    <p>上傳時自動產生 subqx、subqy：A → (2,2)、B → (2,1)、C → (1,1)、D → (1,2)；subquad 空值時兩欄皆留空，CSV 不需新增欄位。</p>
                @endif
                @if (!$dataset['ready'])
                    <p>資料表尚未建立，請先執行 migration。</p>
                @endif
                <label for="{{ $name }}-file">{{ $name }} CSV</label>
                <input id="{{ $name }}-file" name="file" type="file" accept=".csv,text/csv,text/plain" required @disabled(!$dataset['ready'] || $dataset['count'] > 0 || $dataset['raw_count'] > 0)>
                <button type="submit" @disabled(!$dataset['ready'] || $dataset['count'] > 0 || $dataset['raw_count'] > 0)>上傳並匯入</button>
            </form>
        @endforeach
    </div>
</div>
@endsection
