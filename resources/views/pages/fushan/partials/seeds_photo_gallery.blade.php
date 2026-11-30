<div class="seeds-photo-gallery">
    @php($canDelete = $canDelete ?? true)
    @foreach($photos as $photo)
        @php($previewUrl = route('admin.fushan.seeds.files.preview', $photo).'?v='.($photo->uploaded_at?->timestamp ?? $photo->id))
        <div class="seeds-photo-item">
            <a class="seeds-photo-preview" href="{{ $previewUrl }}" target="_blank" rel="noopener" title="開啟{{ $photo->file_type === 'label_photo' ? '樣本標籤照片' : '物種確認照片' }}">
                <img src="{{ $previewUrl }}" alt="{{ $photo->file_type === 'label_photo' ? '樣本標籤照片' : '物種確認照片' }}">
            </a>
            @if($canDelete)
                <form method="POST" action="{{ route('admin.fushan.seeds.files.photos.destroy', $photo) }}" onsubmit="return confirm('確定刪除這張照片？');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="seeds-photo-delete">刪除</button>
                </form>
            @endif
        </div>
    @endforeach
</div>
