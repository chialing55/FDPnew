@props([
    'ready' => false,
    'entry' => '1',
    'firstEntryUrl',
    'action' => null,
    'prepareMethod' => null,
    'tablesExist' => true,
    'title' => '建立本次輸入表單',
    'description' => '目前尚未建立本次輸入表單，建立後可分別進行第一次及第二次輸入。',
    'missingTablesMessage' => '請先由管理員執行輸入資料表 migration，再至第一次輸入建立名單。',
    'message' => '',
    'messageStatus' => 'info',
])

@if ($ready)
    {{ $slot }}
@else
    <section {{ $attributes->class(['text_box']) }}>
        <h2>{{ $title }}</h2><hr>
        {{ $feedback ?? '' }}
        @if (! $tablesExist)
            <p>{{ $missingTablesMessage }}</p>
        @elseif ((string) $entry !== '1')
            <p>請由管理員至 <a href="{{ $firstEntryUrl }}">第一次輸入</a> 建立本次輸入表單。</p>
        @elseif ((int) (auth()->user()?->is_admin ?? 0) !== 1)
            <p>尚未建立本次輸入表單，請通知管理員建立。</p>
        @else
            <p>{{ $description }}</p>
            @if ($action)
                <form method="POST" action="{{ $action }}" onsubmit="this.querySelector('button[type=submit]').disabled = true;">
                    @csrf
                    <button type="submit">{{ $title }}</button>
                </form>
            @elseif ($prepareMethod)
                <button type="button" wire:click="{{ $prepareMethod }}" wire:loading.attr="disabled" wire:target="{{ $prepareMethod }}">
                    <span wire:loading.remove wire:target="{{ $prepareMethod }}">{{ $title }}</span>
                    <span wire:loading wire:target="{{ $prepareMethod }}">建立中…</span>
                </button>
            @endif
        @endif
        @if ($message !== '')
            <p class="app-feedback-note app-feedback-note--{{ in_array($messageStatus, ['success', 'error', 'warning', 'info'], true) ? $messageStatus : 'info' }}" role="status">{{ $message }}</p>
        @endif
    </section>
@endif
