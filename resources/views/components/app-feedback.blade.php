@props([
    'statusKey' => 'status',
])

@if (session($statusKey))
    <div {{ $attributes->class(['app-feedback-note', 'app-feedback-note--success']) }}>{{ session($statusKey) }}</div>
@endif

@if ($errors->any())
    <div {{ $attributes->class(['app-feedback-note', 'app-feedback-note--error']) }}>
        <ul class="app-feedback-list">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
