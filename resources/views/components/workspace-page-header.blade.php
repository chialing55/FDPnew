@props(['title'])

<header {{ $attributes->class(['workspace-page-header']) }}>
    <h2>{{ $title }}</h2>
    {{ $slot }}
</header>
