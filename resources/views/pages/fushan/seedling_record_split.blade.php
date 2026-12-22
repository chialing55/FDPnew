@extends('layouts/seedling')

@section('workspace')
<div class="workspace-content-body workspace-content-body--narrow">
    <x-workspace-page-header :title="$title">
        <p>範圍 {{ $start }}-{{ $end }} 的紀錄紙預估負載較高，為避免 PDF 輸出失敗，系統已自動切成較小區段。</p>
        <p class="workspace-form-hint">
            原始範圍估計：
            {{ $metrics['record_count'] }} 筆資料，
            {{ $metrics['estimated_pages'] }} 頁，
            note 總字數 {{ $metrics['note_char_count'] }}，
            長 note {{ $metrics['long_note_count'] }} 筆。
        </p>
    </x-workspace-page-header>

    <div class="workspace-card-grid">
        <section class="text_box workspace-card-grid__item--full">
            <ul>
                @foreach ($chunks as $chunk)
                    <li>
                        <a href="{{ route('admin.fushan.seedling.pdf.record', ['start' => $chunk['start'], 'end' => $chunk['end']]) }}" target="_blank" rel="noopener">
                            {{ $chunk['start'] }}-{{ $chunk['end'] }}
                        </a>
                        <span class="workspace-form-hint">
                            ({{ $chunk['metrics']['record_count'] }} 筆 / {{ $chunk['metrics']['estimated_pages'] }} 頁)
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</div>
@endsection
