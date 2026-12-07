<?php

it('uses the shared navigation component for every research workspace layout', function (): void {
    $root = dirname(__DIR__, 2);
    $layouts = [
        'tree.blade.php',
        'seedling.blade.php',
        'seedling-experiment.blade.php',
        'mortality.blade.php',
        'geo-tree-survey.blade.php',
        'seeds.blade.php',
        'nanjenshan-seedling.blade.php',
        'ssplot.blade.php',
        'research-workspace.blade.php',
    ];

    foreach ($layouts as $layout) {
        expect(file_get_contents($root.'/resources/views/layouts/'.$layout))
            ->toContain('x-workspace-navigation');
    }
});

it('does not set workspace active tabs from individual page scripts', function (): void {
    $root = dirname(__DIR__, 2);
    $directories = [
        $root.'/resources/views/pages/fushan',
        $root.'/resources/views/pages/nanjenshan',
        $root.'/resources/views/pages/peitungyen',
        $root.'/resources/views/pages/shoushan',
    ];

    $pages = [];
    foreach ($directories as $directory) {
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));
        foreach ($iterator as $page) {
            if ($page->isFile()) {
                $pages[] = $page;
            }
        }
    }

    foreach ($pages as $page) {
        if ($page->getExtension() !== 'php') {
            continue;
        }

        expect(file_get_contents($page->getPathname()))
            ->not->toMatch('/addClass\([\'\"]now[\'\"]\)/');
    }
});

it('uses the standard workspace structure for shared placeholder pages', function (): void {
    $root = dirname(__DIR__, 2);
    $layout = file_get_contents($root.'/resources/views/layouts/research-workspace.blade.php');
    $placeholder = file_get_contents($root.'/resources/views/pages/partials/research-workspace-placeholder.blade.php');

    expect($layout)
        ->toContain('workspace-content-page workspace-content-page--centered')
        ->toContain("@yield('workspace')")
        ->not->toContain("@yield('rightbox')")
        ->not->toContain('class="right"');

    expect($placeholder)
        ->toContain('workspace-content-body workspace-content-body--standard workspace-content-body--single-card')
        ->toContain('<x-workspace-page-header')
        ->toContain('<section class="text_box">')
        ->not->toContain('text_outbox')
        ->not->toContain('style=');

    foreach ([
        'pages/hapen/tree/workspace.blade.php',
        'pages/nanjenshan/mortality/workspace.blade.php',
        'pages/peitungyen/tree/workspace.blade.php',
    ] as $view) {
        expect(file_get_contents($root.'/resources/views/'.$view))
            ->toContain("@section('workspace')")
            ->not->toContain("@section('rightbox')");
    }
});
