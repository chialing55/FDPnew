{{-- 一般表單送出後的處理中遮罩：放在 <form data-form-loading> 內，送出時由共用 layout 顯示。 --}}
<div class="loading-container loading-container--message" role="status">
    <div class="loading-spinner"></div>
    <p>{{ $slot }}</p>
</div>
