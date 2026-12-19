<div class="workspace-content-body workspace-content-body--standard">
    <x-workspace-page-header title="UNKNOWN">
        <p>共 {{ number_format(count($unkdes)) }} 筆</p>
    </x-workspace-page-header>

    <div class="workspace-note">
        <ul class="workspace-notice-list">
            <li>可由「種類」篩選 UNKNOWN；點選照片可放大查看，並瀏覽同一 UNKNOWN 的全部照片。</li>
            @if((int) (auth()->user()?->is_admin ?? 0) === 1)
                <li>管理員可新增 UNKNOWN、編輯說明／照片，或進入「檢視資料」<strong>修改相關正式資料</strong>。</li>
            @endif
        </ul>
    </div>

    <section class="text_box unknown-list-panel">
        <div class="loading-container" wire:loading.class="visible">
            <div class="loading-spinner"></div>
        </div>

        <div class="unknown-toolbar">
            <label class="unknown-filter">
                <span>種類</span>
                <select name="unk" class="fs100" wire:model="unk" wire:change="search">
                    <option value="%">全部種類</option>
                    @foreach ($unklist as $unkOption)
                        <option value="{{ $unkOption }}">{{ $unkOption }}</option>
                    @endforeach
                </select>
            </label>

            @if((int) (auth()->user()?->is_admin ?? 0) === 1)
                <button type="button" class="datasavebutton unknown-action-button" wire:click="openCreateUnknown">
                    新增 UNKNOWN
                </button>
            @endif
        </div>

        @include('livewire.fushan.partials.unknown-editor-panel')

        <div class="unknown-list-section">
            <div class="unknown-list-heading" aria-hidden="true">
                <span>名稱</span>
                <span>描述</span>
                <span>照片</span>
                <span>操作</span>
            </div>

            <ul class="unknown-record-list">
                @forelse($unkdes as $unk)
                    @php
                        $photos = $unkphoto[$unk['unkname']] ?? [];
                    @endphp
                    <li
                        class="unknown-record-row {{ $editingUnkName === $unk['unkname'] ? 'is-active' : '' }}"
                        wire:key="unknown-row-{{ $unk['unkname'] }}"
                    >
                        <div class="unknown-record-identity">
                            <strong class="unknown-record-name">{{ $unk['unkname'] }}</strong>
                            <span class="unknown-photo-count">{{ count($photos) }} 張照片</span>
                        </div>

                        @php
                            $description = trim((string) ($unk['des'] ?? ''));
                        @endphp
                        <div class="unknown-description">{{ $description }}</div>

                        <div class="unknown-thumbnail-list">
                            @forelse($photos as $photo)
                                @php
                                    $photoUrl = asset("FDPfiles/splist/photo/unknown/{$photo['unkname']}/{$photo['filename']}");
                                    $thumbnailUrl = asset("FDPfiles/splist/photo/unknown/{$photo['unkname']}/s_{$photo['filename']}");
                                @endphp
                                <a
                                    href="{{ $photoUrl }}"
                                    target="_blank"
                                    rel="noopener"
                                    data-fancybox="unknown-{{ $unk['unkname'] }}"
                                    data-caption="{{ $unk['unkname'] }}<br>類型: {{ $codelist[$photo['code']] ?? '' }}@if(!empty($photo['des']))<br>{{ $photo['des'] }}@endif"
                                    @class(['unknown-thumbnail' => $loop->index < 3, 'unknown-hidden-photo' => $loop->index >= 3])
                                >
                                    @if($loop->index < 3)
                                        <img src="{{ $thumbnailUrl }}" alt="{{ $unk['unkname'] }} {{ $photo['filename'] }}">
                                        <span>{{ $codelist[$photo['code']] ?? '未分類' }}</span>
                                    @endif
                                </a>
                            @empty
                                <span class="unknown-empty-note">尚無照片</span>
                            @endforelse
                        </div>

                        <div class="unknown-record-actions">
                            @if((int) (auth()->user()?->is_admin ?? 0) === 1)
                                <a class="unknown-card-button workspace-button-link admin-only-body-link" href="{{ route('admin.fushan.seeds.unknown.data', ['unk' => $unk['unkname']]) }}">檢視資料</a>
                                <button type="button" class="unknown-card-button" wire:click="openEditor('{{ $unk['unkname'] }}')">編輯說明／照片</button>
                            @else
                                <span class="unknown-view-only">僅供檢視</span>
                            @endif
                        </div>
                    </li>
                @empty
                    <li class="unknown-empty-result">目前沒有符合條件的 UNKNOWN。</li>
                @endforelse
            </ul>
        </div>
    </section>
</div>

@script
<script>
    $wire.on('unknown-editor-opened', () => {
        setTimeout(() => {
            document.getElementById('unknown-editor-panel')?.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }, 80);
    });
</script>
@endscript
