<?php

test('fushan mortality data viewer follows the shared data viewer layout', function () {
    $root = dirname(__DIR__, 2);
    $view = file_get_contents($root.'/resources/views/livewire/fushan/mortality-dataviewer.blade.php');

    expect($view)
        ->toContain('workspace-content-body workspace-content-body--table-width')
        ->toContain('text_box workspace-grid-panel--table-width')
        ->toContain('livewire.partials.dataviewer-summary')
        ->toContain('<x-data-table.livewire-pagination')
        ->toContain('class="data-table-wrap"')
        ->toContain('data-table-empty')
        ->not->toContain('<style>');
});

test('fushan mortality data viewer only sorts by whitelisted columns', function () {
    $source = file_get_contents(dirname(__DIR__, 2).'/app/Http/Livewire/Fushan/MortalityDataviewer.php');

    expect($source)
        ->toContain('if (!array_key_exists($field, self::SORT_COLUMNS))')
        ->toContain("self::SORT_COLUMNS[\$this->sortField] ?? 'cr.map'");
});
