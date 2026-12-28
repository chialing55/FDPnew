<div class="workspace-content-body--table-width">
    @php
        $isGreenhouse = $experimentCode === 'greenhouse';
        $gridId = 'seedling-'.$experimentCode.'-entry-grid';
        $groupLabel = '樣區組';
        $previousLabel = '上一個';
        $nextLabel = '下一個';
    @endphp
    <x-workspace-page-header :title="$this->title">
        <p>
            請先詳閱
            <a href="{{ route('admin.fushan.seedling-experiment.entry-guide') }}"><strong>資料輸入注意事項</strong></a>
        </p>

        <div class="workspace-page-meta">
            <span>輸入者：{{ $userName }}</span>
            <span>輸入日期：{{ $inputDate }}</span>
        </div>

        @if ($message !== '')
            <div class="app-feedback-note {{ $messageIsError ? 'app-feedback-note--error' : 'app-feedback-note--success' }}">
                {{ $message }}
            </div>
        @endif
    </x-workspace-page-header>

    @if ($surveyId === null)
        <div class="text_box">
            <p>目前沒有可輸入的調查批次。</p>
            @if ($isGreenhouse)
                <button type="button" class="button1" wire:click="prepareSurvey" wire:loading.attr="disabled">
                    建立下一期輸入名單
                </button>
            @else
                <p>請先至相關文件確認記錄紙批次。</p>
            @endif
        </div>
    @elseif ($surveyStatus === 'prepared')
        <section class="text_box workspace-entry-start">
            <h2>開始輸入</h2>
            <hr>
            <p>本次調查期：{{ $surveyPeriod }}，固定名單共 {{ number_format($totalCount) }} 株。</p>
            <form wire:submit="startInput">
                <label for="seedling-default-survey-date">調查日期</label>
                <input id="seedling-default-survey-date" type="date" wire:model="defaultSurveyDate">
                @error('defaultSurveyDate')
                    <div class="app-feedback-note app-feedback-note--error">{{ $message }}</div>
                @enderror
                <button type="submit" class="button1">開始輸入</button>
            </form>
            <p class="workspace-form-hint">日期會先帶入所有資料列；若部分 {{ $isGreenhouse ? 'Treatment' : 'Plot' }} 在其他日期調查，可在表格內個別修改。</p>
        </section>
    @elseif ($surveyStatus === 'in_progress')
        @if ($this->currentPlot)
            @unless($isGreenhouse)
            <div class="workspace-unit-selector">
                <p>
                    <strong>選擇要輸入的{{ $groupLabel }}</strong>
                    <select onchange="WorkUnitNavigator.navigate('{{ $gridId }}', Number(this.value)); this.value='{{ $currentPlotIndex }}';">
                        @foreach ($plots as $index => $plot)
                            <option value="{{ $index }}" @selected($index === $currentPlotIndex)>
                                {{ $plot['group'] }}{{ $plot['is_complete'] ? '（已完成）' : '' }}
                            </option>
                        @endforeach
                    </select>

                    <span class="workspace-unit-navigation">
                        @if ($currentPlotIndex > 0)
                            <a class="workspace-unit-navigation-item workspace-unit-navigation-control workspace-unit-navigation-previous"
                                onclick="WorkUnitNavigator.navigate('{{ $gridId }}', {{ $currentPlotIndex - 1 }})">{{ $previousLabel }}</a>
                        @else
                            <span class="workspace-unit-navigation-item workspace-unit-navigation-placeholder workspace-unit-navigation-previous">{{ $previousLabel }}</span>
                        @endif

                        @if ($currentPlotIndex < count($plots) - 1)
                            <a class="workspace-unit-navigation-item workspace-unit-navigation-control workspace-unit-navigation-next"
                                onclick="WorkUnitNavigator.navigate('{{ $gridId }}', {{ $currentPlotIndex + 1 }})">{{ $nextLabel }}</a>
                        @else
                            <span class="workspace-unit-navigation-item workspace-unit-navigation-placeholder workspace-unit-navigation-next">{{ $nextLabel }}</span>
                        @endif
                    </span>
                </p>
            </div>
            @endunless

            <section class="text_box workspace-content-panel workspace-entry-table-panel workspace-grid-panel--table-width">
                <h2>小苗調查資料｜@if($isGreenhouse)溫室實驗@else{{ $this->currentPlot['group'] }}（{{ implode('、', $this->currentPlot['plots']) }}）@endif</h2>
                <hr>

                <x-data-entry.note>
                    <ul>
                        <li><b>輸入資料後需按 <button class="datasavebutton button--auto-width" disabled>儲存</button>，才能確實將資料儲存。</b></li>
                        <li>每筆資料分別儲存；長度留白的資料視為尚未輸入並跳過，其他資料不會因此退回。</li>
                        <li>新一期預設 Status 為 <b>A</b>@unless($isGreenhouse)、子葉數為 <b>0</b>@endunless；前一期為 <b>D</b> 者保留量測值 -4 與 D。</li>
                        <li>Status 為 <b>D</b> 或 <b>G</b> 時，{{ $isGreenhouse ? '長度與葉片數' : '長度、子葉數與葉片數' }}會自動填入 -4。</li>
                        <li>Status 為 <b>A</b> 時，請輸入本次實際量測值。</li>
                        @unless($isGreenhouse)
                            <li>香楠子葉數必須為 <b>0</b>；黃杞最多為 <b>2</b>，且不可比上次增加。</li>
                        @endunless
                    </ul>
                </x-data-entry.note>

                @if ($gRevivalCandidates !== [])
                    <div class="workspace-inline-action">
                        <strong>G 復活</strong>
                        <select wire:model="gRevivalIndividualId">
                            <option value="">請選擇本組已 G 的小苗</option>
                            @foreach ($gRevivalCandidates as $candidate)
                                <option value="{{ $candidate['id'] }}">{{ $candidate['label'] }}</option>
                            @endforeach
                        </select>
                        <button type="button" class="button1" wire:click="reviveG">加入本期輸入</button>
                    </div>
                @endif

                    <x-data-entry.handsontable :id="$gridId" :record-count="count($records)" save-label="儲存">
                        <x-slot:toolbar>
                            @if($isGreenhouse)
                                <x-data-entry.pagination-navigation :id="$gridId" />
                            @endif
                        </x-slot:toolbar>
                    </x-data-entry.handsontable>
            </section>
        @endif

        @if ($this->isLastPlotGroup)
            <section class="workspace-completion-actions">
                @if ($this->canComplete)
                    <button type="button" class="button1"
                        wire:click="completeSurvey"
                        wire:loading.attr="disabled"
                        wire:confirm="確認本月所有資料皆已輸入完成？完成後會自動建立下一個月份的調查批次。">
                        確認本月輸入完成
                    </button>
                @else
                    <button type="button" class="button1" disabled>確認本月輸入完成</button>
                    <p>所有 {{ number_format($totalCount) }} 株完成儲存後才能確認完成。</p>
                @endif
            </section>
        @endif
    @endif
</div>
