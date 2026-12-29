{{-- 內容直接取自資料管理員文件；修改說明請改該文件，不在此重複撰寫。 --}}
@php($document = \App\Support\MarkdownDocument::read('docs/data-management/research/nanjenshan/mortality/data-manager-guide.md'))
<div class="workspace-content-body workspace-content-body--standard">
    <x-workspace-page-header title="南仁山樹木健康資料修改注意事項">
        <section class="workspace-note workspace-document">
            {!! $document['intro'] !!}
            <nav aria-label="本頁內容">
                <ul>
                    @foreach ($document['sections'] as $section)
                        <li><a href="#{{ $section['id'] }}">{{ $section['title'] }}</a></li>
                    @endforeach
                </ul>
            </nav>
        </section>
    </x-workspace-page-header>

    <div class="workspace-card-grid workspace-card-grid--spaced">
        @foreach ($document['sections'] as $section)
            <section class="text_box workspace-card-grid__item--full workspace-document">
                <h2 id="{{ $section['id'] }}">{{ $section['title'] }}</h2>
                <hr>
                {!! $section['html'] !!}
            </section>
        @endforeach
    </div>
</div>
