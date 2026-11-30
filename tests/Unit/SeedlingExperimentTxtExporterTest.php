<?php

use App\Services\Fushan\SeedlingExperimentTxtExporter;

function seedlingTxtExporterMethod(string $method, array $arguments): mixed
{
    $reflection = new ReflectionMethod(SeedlingExperimentTxtExporter::class, $method);

    return $reflection->invoke(new SeedlingExperimentTxtExporter, ...$arguments);
}

it('exports the expected columns for each experiment', function (): void {
    expect(seedlingTxtExporterMethod('headers', ['groundcover_phase1']))
        ->toBe(['Date', 'Plot', 'No.', 'Species', '長度', '葉片數', 'Status', '備註'])
        ->and(seedlingTxtExporterMethod('headers', ['groundcover_phase2']))
        ->toBe(['Date', 'Plot', 'Density', 'No.', 'Species', '長度', '子葉數', '葉片數', 'Status', '備註'])
        ->and(seedlingTxtExporterMethod('headers', ['greenhouse']))
        ->toBe(['Date', 'Sp.', 'Treatment', 'No.', '長度', '葉片數', 'Status', '備註']);
});

it('exports greenhouse values without internal survey or shade sorting columns', function (): void {
    $values = seedlingTxtExporterMethod('values', [(object) [
        'survey_order' => 1,
        'survey_date' => '2026-10-01',
        'plot_code' => 'ECSL',
        'individual_no' => 'M10',
        'species_name' => '香楠',
        'length' => '7.50',
        'leaf_count' => 4,
        'status' => 'A',
        'note' => null,
    ], 'greenhouse']);

    expect($values)->toBe(['2026-10-01', '香楠', 'ECSL', 'M10', 7.5, 4, 'A', null]);
});

it('exports minus one and minus four measurements as NA', function (int $value): void {
    expect(seedlingTxtExporterMethod('formatNumber', [$value]))->toBe('NA');
})->with([-1, -4]);

it('filters records after the first D or G while retaining the terminal record', function (): void {
    $source = file_get_contents(dirname(__DIR__, 2).'/app/Services/Fushan/SeedlingExperimentTxtExporter.php');

    expect($source)
        ->toContain('->whereNotExists(function (Builder $terminal)')
        ->toContain("->whereIn('terminal.status', ['D', 'G'])")
        ->toContain("'terminal.survey_date', '<', 'r.survey_date'")
        ->toContain("'terminal.id', '<', 'r.id'");
});

it('shows three direct downloads without metadata input forms', function (): void {
    $view = file_get_contents(dirname(__DIR__, 2).'/resources/views/pages/fushan/seedling-experiment/workspace.blade.php');
    $note = file_get_contents(dirname(__DIR__, 2).'/resources/views/components/seedling-experiment/download-note.blade.php');

    expect($view)
        ->toContain("'groundcover_phase1' => [")
        ->toContain("'groundcover_phase2' => [")
        ->toContain("'greenhouse' => [")
        ->toContain('workspace-content-body workspace-content-body--standard')
        ->not->toContain('<x-workspace-page-header title="小苗實驗資料下載" />')
        ->toContain('<h2>可下載資料</h2>')
        ->toContain('<div class="data-table-wrap">')
        ->toContain('workspace-download-field-list')
        ->toContain("<h2>{{ \$download['title'] }} 資料欄位說明</h2>")
        ->toContain('<th>資料表</th>')
        ->toContain('<th>資料範圍</th>')
        ->toContain('<th>說明</th>')
        ->toContain('<th>下載</th>')
        ->toContain('<th>資料意義</th>')
        ->toContain('<th>限制與判讀</th>')
        ->toContain('<x-seedling-experiment.download-note />')
        ->and($note)
        ->toContain('workspace-note workspace-download-note')
        ->toContain('<h6 id="download-note-title">資料下載說明</h6>')
        ->not->toContain('text_box2')
        ->toContain('檔案為 UTF-8、Tab 分隔的 TXT。');
});

it('lets project-scoped users access both the download page and txt endpoint', function (): void {
    $routes = file_get_contents(dirname(__DIR__, 2).'/routes/web_admin_legacy.php');
    $layout = file_get_contents(dirname(__DIR__, 2).'/resources/views/layouts/seedling-experiment.blade.php');

    expect($routes)
        ->toMatch("/Route::get\('\/download', 'download'\)\s*->middleware\('project-feature:fushan,seedling-experiment,download'\)/")
        ->toMatch("/Route::get\('\/download\/\{experiment\}', 'downloadExperimentTxt'\)\s*->middleware\('project-feature:fushan,seedling-experiment,download'\)/")
        ->and($layout)->toContain('x-workspace-navigation')
        ->toContain("'featureAccess' => ['site' => 'fushan', 'module' => 'seedling-experiment', 'feature' => 'download']");
});
