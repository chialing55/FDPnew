@php($gridId = 'seeds-unknown-grid')
<div wire:init="loadUnknownData">
    <div class="loading-container" wire:loading.class="visible">
        <div class="loading-spinner"></div>
    </div>

    <div class="workspace-content-body workspace-content-body--table-width">
        <x-workspace-page-header :title="$unk.' 資料檢視／更新'">
            <p>
                <a class="unknown-card-button workspace-button-link" href="{{ route('admin.fushan.seeds.unknown') }}">回 UNKNOWN</a>
            </p>
        </x-workspace-page-header>

        <section class="text_box workspace-content-panel workspace-grid-panel--table-width" data-entry-section="grid" hidden>
            <h2>{{ $unk }} 正式資料</h2>
            <hr>

            <x-data-entry.note>
                <ul>
                    <li><b>修改資料後需按 <button type="button" class="datasavebutton button--auto-width">儲存</button>，資料才會寫入正式資料表。</b></li>
                    <li>這一頁只列出 {{ $unk }} 的全部資料。</li>
                    <li>此處會直接更新正式資料，請確認內容後再儲存。</li>
                </ul>
            </x-data-entry.note>

                    <x-data-entry.handsontable :id="$gridId" save-label="儲存" :record-count="count($censusdata)">
                        <x-slot:toolbar>
                            <x-data-entry.pagination-navigation :id="$gridId" />
                        </x-slot:toolbar>
                    </x-data-entry.handsontable>
        </section>
    </div>
</div>
