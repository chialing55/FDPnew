@php
    date_default_timezone_set('Asia/Taipei');
@endphp
<!DOCTYPE html>
<html lang="tw">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="language" content="zh-TW" />
    <link rel="alternate" href="" hreflang="en" />
    @livewireStyles
    <title>@yield('title')</title>
    @yield('meta')

    <link rel="stylesheet" href="{{ asset('/js/handsontable/dist/handsontable.full.css') }}">
    <link rel="stylesheet" href="{{ asset('/css/index.css') }}">
    <link rel="stylesheet" href="{{ asset('/css/style.css') }}?v={{ filemtime(public_path('css/style.css')) }}">
    <link rel="stylesheet" href="{{ asset('/css/data-management/workspace.css') }}?v={{ filemtime(public_path('css/data-management/workspace.css')) }}">
    <link rel="stylesheet" href="{{ asset('/css/data-management/components.css') }}?v={{ filemtime(public_path('css/data-management/components.css')) }}">
    <link rel="stylesheet" href="{{ asset('/css/data-management/data-entry.css') }}?v={{ filemtime(public_path('css/data-management/data-entry.css')) }}">
    <link rel="stylesheet" href="{{ asset('/css/data-management/data-viewer.css') }}?v={{ filemtime(public_path('css/data-management/data-viewer.css')) }}">
    <link rel="stylesheet" href="{{ asset('/css/data-management/data-transfer.css') }}?v={{ filemtime(public_path('css/data-management/data-transfer.css')) }}">
    <link rel="stylesheet" href="{{ asset('/css/data-management/research-output.css') }}?v={{ filemtime(public_path('css/data-management/research-output.css')) }}">
    <link rel="stylesheet" href="{{ asset('/css/theme.green.min.css') }}">
    <link href="{{ asset('/css/all.min.css') }}" rel="stylesheet"> {{-- Font Awesome --}}
    @yield('css')


    @yield('header_js')

</head>

<body>


    <div class='main'>



        @yield('content')

        @yield('footer')

    </div>


</body>

{{-- <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script> --}}
<script src="{{ asset('/js/jquery-3.6.0.min.js') }}"></script>
<script src="{{ asset('/js/handsontable/dist/handsontable.full.js') }}"></script>
<script src="{{ asset('/js/handsontable-entry-layout.js') }}?v={{ filemtime(public_path('js/handsontable-entry-layout.js')) }}"></script>
<script src="{{ asset('/js/handsontable-entry-session.js') }}?v={{ filemtime(public_path('js/handsontable-entry-session.js')) }}"></script>
<script src="{{ asset('/js/data-entry-save-state.js') }}?v={{ filemtime(public_path('js/data-entry-save-state.js')) }}"></script>
<script src="{{ asset('/js/handsontable-unsaved-guard.js') }}?v={{ filemtime(public_path('js/handsontable-unsaved-guard.js')) }}"></script>
<script src="{{ asset('/js/handsontable-entry-pagination.js') }}?v={{ filemtime(public_path('js/handsontable-entry-pagination.js')) }}"></script>
<script src="{{ asset('/js/handsontable-work-unit-navigator.js') }}?v={{ filemtime(public_path('js/handsontable-work-unit-navigator.js')) }}"></script>
<script src="{{ asset('/js/handsontable-special-modification.js') }}?v={{ filemtime(public_path('js/handsontable-special-modification.js')) }}"></script>
<script src="{{ asset('/js/jquery.tablesorter.min.js') }}"></script>
<script src="{{ asset('/js/jquery.tablesorter.widgets.min.js') }}"></script>
<script>
    $('.back').on('click', function() {
        location.href = `/admin/choice`;
    })


    function handleHoverEvents(selector, innerSelector) {
        $(innerSelector).hide();
        $(selector + ', ' + innerSelector)
            .off('mouseenter.navHover mouseleave.navHover')
            .on('mouseenter.navHover', function() {
                $(innerSelector).css('display', 'inline-flex');
                $(selector).css({
                    'color': '#fff',
                    'background-color': '#91A21C'
                });
                $('.now hr').css('color', 'transparent');
            }).on('mouseleave.navHover', function() {
                $(innerSelector).hide();
                $(selector).css({
                    'color': '',
                    'background-color': ''
                });
                $('.now hr').css('color', '#91A21C');
            });
    }

    // 一般表單送出（通過瀏覽器檢查）後顯示處理中遮罩並停用送出鈕；由上一頁返回時還原。
    $(document).on('submit', 'form[data-form-loading]', function() {
        $(this).find('[type="submit"]').prop('disabled', true);
        $(this).find('.loading-container').addClass('visible');
    });
    $(window).on('pageshow', function(event) {
        if (!event.originalEvent.persisted) return;
        $('form[data-form-loading]').find('[type="submit"]').prop('disabled', false)
            .end().find('.loading-container').removeClass('visible');
    });

    $(document).ajaxStart(function() {
        $('.loading-container').addClass('visible');
    });
    $(document).ajaxStop(function() {
        $('.loading-container').removeClass('visible');
    });
</script>
@livewireScripts



@yield('js')

@php

@endphp

</html>
