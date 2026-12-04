<?php

use App\Services\Fushan\SeedlingExperimentEntrySaveService;

function validateGreenhouseExperimentRow(array $row): array
{
    $method = new ReflectionMethod(SeedlingExperimentEntrySaveService::class, 'validateRow');

    return $method->invoke(
        new SeedlingExperimentEntrySaveService,
        $row,
        (object) ['species' => '香楠', 'previous_cotyledon_count' => null],
        0,
        '2026-11',
        'greenhouse',
    );
}

it('uses the greenhouse fields without density or cotyledons', function (): void {
    $config = require dirname(__DIR__, 2).'/config/greenhouse-experiment-entry.php';
    $fields = collect($config['columns'])->pluck('data');

    expect($fields)
        ->toContain('date', 'plot', 'individual_no', 'species', 'length', 'leaf_count', 'status', 'note')
        ->not->toContain('density', 'cotyledon_count');
});

it('accepts valid greenhouse alive measurements and stores no cotyledon value', function (): void {
    [$normalized, $errors] = validateGreenhouseExperimentRow([
        'batch_item_id' => 1,
        'date' => '2026-11-19',
        'length' => 8.5,
        'leaf_count' => 4,
        'status' => 'A',
        'note' => '',
    ]);

    expect($errors)->toBeEmpty()
        ->and($normalized['cotyledon_count'])->toBeNull();
});

it('requires both greenhouse measurements to be minus four for dead or gone plants', function (): void {
    [, $errors] = validateGreenhouseExperimentRow([
        'batch_item_id' => 1,
        'date' => '2026-11-19',
        'length' => -4,
        'leaf_count' => 2,
        'status' => 'D',
        'note' => '',
    ]);

    expect(collect($errors)->pluck('code'))->toContain('dead_measurement');
});

it('mounts the shared entry component for the greenhouse page', function (): void {
    $view = file_get_contents(dirname(__DIR__, 2).'/resources/views/pages/fushan/seedling-experiment/workspace.blade.php');
    $entryView = file_get_contents(dirname(__DIR__, 2).'/resources/views/livewire/fushan/seedling-experiment-entry.blade.php');
    $layout = file_get_contents(dirname(__DIR__, 2).'/resources/views/layouts/seedling-experiment.blade.php');
    $grid = file_get_contents(dirname(__DIR__, 2).'/public/js/data-entry-grid.js');
    $pagination = file_get_contents(dirname(__DIR__, 2).'/public/js/handsontable-entry-pagination.js');

    expect($view)->toContain("@livewire('fushan.seedling-experiment-entry', ['experimentCode' => 'greenhouse'])")
        ->and($layout)->toContain("in_array(\$page, ['groundcover-phase2', 'greenhouse'], true)")
        ->and($grid)->toContain('HandsontableEntrySession.create')
        ->and($grid)->toContain('session.editedCellClass')
        ->and($grid)->toContain('session.bind(hot)')
        ->toContain('HandsontablePaginationDraft.create')
        ->and($pagination)->toContain('HandsontableUnsavedGuard.allow')
        ->and($entryView)->toContain("'seedling-'.\$experimentCode.'-entry-grid'")
        ->not->toContain('entrytablediv')
        ->not->toContain('seedling-experiment-entry-hot');
});

it('replaces the seedling draft through the shared authoritative server-row flow after save', function (): void {
    $component = file_get_contents(dirname(__DIR__, 2).'/app/Http/Livewire/Fushan/SeedlingExperimentEntry.php');
    $grid = file_get_contents(dirname(__DIR__, 2).'/public/js/data-entry-grid.js');
    $session = file_get_contents(dirname(__DIR__, 2).'/public/js/handsontable-entry-session.js');
    $saveState = file_get_contents(dirname(__DIR__, 2).'/public/js/data-entry-save-state.js');

    expect($component)->toContain('rows: $ok ? $this->records : null')
        ->and($grid)->toContain('HandsontableEntrySession.applyServerRows')
        ->toContain("if (!options.force && !session.isDirty())")
        ->toContain("沒有資料異動。")
        ->toContain('DataEntrySaveState.begin')
        ->toContain('DataEntrySaveState.finish')
        ->and($session)
        ->toContain('applyServerRows(options = {})')
        ->toContain('pagination.replace(rows, { sync: false })')
        ->toContain('pagination.setPage(page, pageSize, { sync: false })')
        ->and($saveState)
        ->toContain('window.DataEntrySaveState = { begin, message, fail, finish, failureMessage }')
        ->not->toContain('applyServerRows');
});

it('keeps the upload and entry page headings in the standard form', function (): void {
    $view = file_get_contents(dirname(__DIR__, 2).'/resources/views/pages/fushan/seedling-experiment/workspace.blade.php');
    $layout = file_get_contents(dirname(__DIR__, 2).'/resources/views/layouts/seedling-experiment.blade.php');
    $entry = file_get_contents(dirname(__DIR__, 2).'/resources/views/livewire/fushan/seedling-experiment-entry.blade.php');
    $header = file_get_contents(dirname(__DIR__, 2).'/resources/views/components/workspace-page-header.blade.php');

    expect($view)
        ->toContain('<x-workspace-page-header title="資料上傳">')
        ->toContain('class="workspace-page-shell"')
        ->not->toContain('資料上傳（限管理員）')
        ->and($layout)
        ->toContain('workspace-content-page workspace-content-page--centered')
        ->not->toContain('<style>')
        ->not->toContain('.seedling-entry-header')
        ->and($entry)
        ->toContain('<x-workspace-page-header :title="$this->title">')
        ->toContain('class="workspace-page-meta"')
        ->toContain('class="text_box workspace-entry-start"')
        ->toContain('class="workspace-unit-navigation"')
        ->toContain('class="workspace-inline-action"')
        ->toContain('class="workspace-completion-actions"')
        ->not->toContain('seedling-entry-header')
        ->and($header)
        ->toContain("class(['workspace-page-header'])")
        ->toContain('<h2>{{ $title }}</h2>');
});

it('offers G revival for greenhouse treatments', function (): void {
    $component = file_get_contents(dirname(__DIR__, 2).'/app/Http/Livewire/Fushan/SeedlingExperimentEntry.php');
    $view = file_get_contents(dirname(__DIR__, 2).'/resources/views/livewire/fushan/seedling-experiment-entry.blade.php');

    expect($component)
        ->not->toContain("if (\$this->experimentCode === 'greenhouse') {\n            \$this->gRevivalCandidates = [];")
        ->and($view)->toContain('<strong>G 復活</strong>')
        ->and($view)->toContain('@if ($gRevivalCandidates !== [])')
        ->and($view)->not->toContain('本組目前沒有可恢復追蹤的 G 個體。')
        ->and($view)->not->toContain('@unless($isGreenhouse)\n                    <div class="seedling-entry-revival">');
});

it('loads one greenhouse work scope and paginates its complete draft by 49 rows', function (): void {
    $component = file_get_contents(dirname(__DIR__, 2).'/app/Http/Livewire/Fushan/SeedlingExperimentEntry.php');
    $view = file_get_contents(dirname(__DIR__, 2).'/resources/views/livewire/fushan/seedling-experiment-entry.blade.php');
    $grid = file_get_contents(dirname(__DIR__, 2).'/public/js/data-entry-grid.js');
    $pagination = file_get_contents(dirname(__DIR__, 2).'/public/js/handsontable-entry-pagination.js');
    $paginationView = file_get_contents(dirname(__DIR__, 2).'/resources/views/components/data-entry/pagination-navigation.blade.php');

    expect($component)
        ->toContain("if (\$this->experimentCode === 'greenhouse')")
        ->not->toContain('->chunk(49)')
        ->toContain("'group' => '全期調查'")
        ->toContain("'batch_item_ids'")
        ->toContain("'pageSize' => 49")
        ->and($view)
        ->toContain('<x-data-entry.pagination-navigation :id="$gridId" />')
        ->toContain('<select onchange="WorkUnitNavigator.navigate')
        ->and($grid)
        ->toContain('pagination.rows()')
        ->toContain('pagination.focusFirstError')
        ->toContain('pagination?.bindNavigation')
        ->and($pagination)
        ->toContain('HandsontableUnsavedGuard.allow')
        ->toContain('請先按儲存再換頁')
        ->and($paginationView)
        ->toContain('data-handsontable-pagination-previous')
        ->toContain('data-handsontable-pagination-next');
});

it('uses one shared unsaved guard for page and work-unit navigation', function (): void {
    $layout = file_get_contents(dirname(__DIR__, 2).'/resources/views/layouts/adminapp.blade.php');
    $guard = file_get_contents(dirname(__DIR__, 2).'/public/js/handsontable-unsaved-guard.js');
    $navigator = file_get_contents(dirname(__DIR__, 2).'/public/js/handsontable-work-unit-navigator.js');
    $seeds = file_get_contents(dirname(__DIR__, 2).'/public/js/create-handsontable.js');

    expect($layout)
        ->toContain('handsontable-unsaved-guard.js')
        ->toContain('handsontable-work-unit-navigator.js')
        ->and($guard)
        ->toContain('if (!session?.isDirty()) return true')
        ->not->toContain('window.confirm')
        ->and($navigator)->toContain('HandsontableUnsavedGuard.run')
        ->and($seeds)->toContain('SeedsDataGrid.allowNavigation');
});

it('keeps the entry guide aligned with record-paper pagination and the shared page layout', function (): void {
    $view = file_get_contents(dirname(__DIR__, 2).'/resources/views/pages/fushan/seedling-experiment/workspace.blade.php');

    expect($view)
        ->toContain('workspace-content-body workspace-content-body--standard')
        ->toContain('<div class="workspace-note">')
        ->toContain('<ul class="workspace-notice-list">')
        ->toContain('workspace-card-grid__item--full')
        ->toContain('依紀錄紙調查順序每 49 筆一頁')
        ->toContain('<h2>共同操作</h2>')
        ->not->toContain('資料依 Treatment 分頁')
        ->not->toContain('text_box_note_out');
});

it('uses the table-width shared card layout for the experiment data viewer', function (): void {
    $view = file_get_contents(dirname(__DIR__, 2).'/resources/views/livewire/fushan/seedling-experiment-dataviewer.blade.php');
    $summary = file_get_contents(dirname(__DIR__, 2).'/resources/views/livewire/partials/dataviewer-summary.blade.php');

    expect($view)
        ->toContain('workspace-content-body workspace-content-body--table-width')
        ->toContain('<section class="text_box workspace-grid-panel--table-width">')
        ->not->toContain('workspace-card-grid--fit-content')
        ->toContain('class="dataviewer-tabs"')
        ->toContain('class="dataviewer-tab {{ $experiment === $code ? \'is-active\' : \'\' }}"')
        ->toContain('<div class="data-table-wrap">')
        ->not->toContain('width: min(1600px')
        ->and($summary)
        ->toContain('class="dataviewer-summary"')
        ->toContain('class="dataviewer-summary__meta"');
});

it('loads workspace styles only from the data management layout', function (): void {
    $adminLayout = file_get_contents(dirname(__DIR__, 2).'/resources/views/layouts/adminapp.blade.php');
    $webLayout = file_get_contents(dirname(__DIR__, 2).'/resources/views/layouts/webapp.blade.php');

    expect($adminLayout)
        ->toContain("asset('/css/data-management/workspace.css')")
        ->toContain("asset('/css/data-management/components.css')")
        ->toContain("asset('/css/data-management/data-entry.css')")
        ->toContain("asset('/css/data-management/data-viewer.css')")
        ->toContain("asset('/css/data-management/data-transfer.css')")
        ->and($webLayout)
        ->not->toContain('/css/data-management/');
});
