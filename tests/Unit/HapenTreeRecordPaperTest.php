<?php

namespace Tests\Unit;

use App\Services\Hapen\TreeRecordPaperService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HapenTreeRecordPaperTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('database.connections.hapen_tree', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        DB::purge('hapen_tree');
        $migration = require database_path('migrations/2026_12_02_000001_create_hapen_tree_import_tables.php');
        $migration->up();
        $migration = require database_path('migrations/2026_12_02_000002_add_subquadrant_coordinates_to_hapen_base.php');
        $migration->up();
    }

    protected function tearDown(): void
    {
        DB::purge('hapen_tree');
        parent::tearDown();
    }

    private function seedRows(int $count, int $qy = 0): void
    {
        $db = DB::connection('hapen_tree');
        if (! $db->table('fs2ha_splist')->exists()) {
            $db->table('fs2ha_splist')->insert(['spcode' => 'TEST', 'common_name_c' => '測試物種']);
        }
        for ($i = 0; $i < $count; $i++) {
            $tag = "$qy-$i";
            $db->table('fs2ha_base')->insert(['tag' => $tag, 'spcode' => 'TEST', 'qx' => 0, 'qy' => $qy, 'subqx' => 1, 'subqy' => 1]);
            $db->table('fs2ha_survey1999')->insert(['tag' => $tag, 'stemid' => "$tag.0", 'branch' => 0, 'dbh' => 1.5, 'H' => 6, 'note' => '前次備註']);
        }
    }

    public function test_pages_restart_for_each_quadrat_and_include_heading_capacity(): void
    {
        $this->seedRows(61);
        $this->seedRows(2, 1);
        $db = DB::connection('hapen_tree');
        $db->table('fs2ha_survey1999')->insert(['tag' => '1-0', 'stemid' => '1-0.1', 'branch' => 1, 'dbh' => 1, 'note' => '分枝備註']);
        $data = (new TreeRecordPaperService)->build(0);
        $this->assertSame([30, 30, 1, 3], array_map(fn ($page) => count($page['rows']), $data['pages']));
        $this->assertSame([1, 2, 3, 1], array_column($data['pages'], 'number'));
        $this->assertSame([3, 3, 3, 1], array_column($data['pages'], 'total_pages'));
        $this->assertCount(1, (new TreeRecordPaperService)->build(0, 1)['pages']);
        $html = view('pages.hapen.tree.record', $data)->render();
        $this->assertStringContainsString('write-cell not-required', $html);
        $this->assertStringContainsString('前次備註', $html);
        $this->assertStringNotContainsString('樹蕨', $html);
        $this->assertStringContainsString("福山試驗林哈盆溪樣區(2公頃)<br />\n2027 第二次每木調查", $html);
        $this->assertStringContainsString('>dbh99</th>', $html);
        $this->assertStringContainsString('資料輸入1_____________________輸入日期1_____________________', $html);
        $this->assertStringContainsString('subquadrat-title', $html);
        $this->assertStringNotContainsString('前次 DBH', $html);
        $this->assertStringNotContainsString('本次 DBH', $html);
        $this->assertStringNotContainsString('沿用前次', $html);
        $this->assertStringContainsString('狀況', $html);
        $pdf = Pdf::loadView('pages.hapen.tree.record', $data)->setPaper('A4');
        $pdf->render();
        $this->assertSame(4, $pdf->getDomPDF()->getCanvas()->get_page_count());
    }

    public function test_subquadrat_headings_reduce_capacity_and_repeat_on_continuation_pages(): void
    {
        $this->seedRows(32);
        $db = DB::connection('hapen_tree');
        foreach ([[1, 1], [1, 2], [2, 2], [2, 1]] as $group => [$x, $y]) {
            for ($i = $group * 8; $i < ($group + 1) * 8; $i++) {
                $db->table('fs2ha_base')->where('tag', "0-$i")->update(['subqx' => $x, 'subqy' => $y]);
            }
        }
        $data = (new TreeRecordPaperService)->build(0);
        $this->assertSame([27, 5], array_map(fn ($page) => count($page['rows']), $data['pages']));
        $this->assertSame(5, substr_count(view('pages.hapen.tree.record', $data)->render(), '<tr class="subquadrat-title">'));
        $pdf = Pdf::loadView('pages.hapen.tree.record', $data)->setPaper('A4');
        $pdf->render();
        $this->assertSame(2, $pdf->getDomPDF()->getCanvas()->get_page_count());

        $db->table('fs2ha_base')->update(['subqx' => 1, 'subqy' => 1]);
        $db->table('fs2ha_base')->whereIn('tag', array_map(fn ($i) => "0-$i", range(15, 31)))->update(['subqy' => 2]);
        $data = (new TreeRecordPaperService)->build(0);
        $this->assertSame([29, 3], array_map(fn ($page) => count($page['rows']), $data['pages']));
        $this->assertSame([1, 2], array_column($data['pages'], 'number'));
        $this->assertSame([2, 2], array_column($data['pages'], 'total_pages'));
        $this->assertSame(2, $data['pages'][1]['rows'][0]['subqy']);
    }

    public function test_ambiguous_missing_and_unknown_source_rows_are_excluded_without_mutation(): void
    {
        $this->seedRows(1);
        $db = DB::connection('hapen_tree');
        $db->table('fs2ha_survey1999')->insert([
            ['tag' => null, 'stemid' => 'NA.0', 'branch' => 0, 'dbh' => 1],
            ['tag' => 'missing', 'stemid' => 'missing.0', 'branch' => 0, 'dbh' => 1],
            ['tag' => 'duplicate', 'stemid' => 'duplicate.0', 'branch' => 0, 'dbh' => 1],
            ['tag' => 'duplicate', 'stemid' => 'duplicate.0', 'branch' => 0, 'dbh' => 2],
        ]);
        $data = (new TreeRecordPaperService)->source();
        $this->assertSame(5, $data['source_count']);
        $this->assertCount(1, $data['rows']);
        $this->assertCount(4, $data['excluded']);
        $this->assertSame(5, $db->table('fs2ha_survey1999')->count());
        $this->assertSame(1.3, $data['rows'][0]['pom']);
    }

    public function test_unknown_species_prints_without_a_catalog_entry(): void
    {
        $this->seedRows(1);
        DB::connection('hapen_tree')->table('fs2ha_base')->update(['spcode' => 'UNKUNK']);
        $source = (new TreeRecordPaperService)->source();
        $this->assertCount(0, $source['excluded']);
        $this->assertSame('unknown', $source['rows'][0]['csp']);
        $data = (new TreeRecordPaperService)->build(0);
        $this->assertStringContainsString('unknown', view('pages.hapen.tree.record', $data)->render());
        DB::connection('hapen_tree')->table('fs2ha_base')->update(['spcode' => 'MISSING']);
        $this->assertCount(1, (new TreeRecordPaperService)->source()['excluded']);
    }

    public function test_record_paper_routes_have_project_scope(): void
    {
        foreach (['admin.hapen.tree.documents', 'admin.hapen.tree.record-paper'] as $name) {
            $route = app('router')->getRoutes()->getByName($name);
            $this->assertContains('scope:hapen,tree', $route->gatherMiddleware());
            $this->assertContains('auth', $route->gatherMiddleware());
        }
    }

    public function test_documents_page_displays_download_controls_and_validation_counts(): void
    {
        $this->seedRows(1);
        view()->share('errors', new \Illuminate\Support\ViewErrorBag);
        $view = app(\App\Http\Controllers\Hapen\TreeRecordPaperController::class)->index(new TreeRecordPaperService);
        $html = $view->render();
        $this->assertStringNotContainsString('來源資料驗證', $html);
        $this->assertStringNotContainsString('查看問題資料', $html);
        $this->assertStringContainsString('整條輸出', $html);
        $this->assertStringContainsString('name="qx"', $html);
        $this->assertStringContainsString('name="qy"', $html);
        DB::connection('hapen_tree')->table('fs2ha_survey1999')->insert(['tag' => 'missing', 'stemid' => 'missing.0', 'branch' => 0, 'dbh' => 1]);
        $html = app(\App\Http\Controllers\Hapen\TreeRecordPaperController::class)->index(new TreeRecordPaperService)->render();
        $this->assertStringContainsString('有 1 筆來源資料無法用於紀錄紙', $html);
        $this->assertStringContainsString('查看問題資料', $html);
        $this->assertStringContainsString('missing.0', $html);
    }

    public function test_large_selection_splits_at_quadrat_boundaries(): void
    {
        $this->seedRows(301);
        $this->seedRows(301, 1);
        $request = \Illuminate\Http\Request::create('/admin/hapen/tree/record-paper', 'GET', ['qx' => 0, 'qy' => 0, 'qy_end' => 1]);
        $result = app(\App\Http\Controllers\Hapen\TreeRecordPaperController::class)->download($request, new TreeRecordPaperService);
        $this->assertSame('pages.hapen.tree.record-split', $result->name());
        $this->assertSame([
            ['start' => 0, 'end' => 0, 'pages' => 11],
            ['start' => 1, 'end' => 1, 'pages' => 11],
        ], $result->getData()['chunks']);
        $this->assertCount(22, (new TreeRecordPaperService)->build(0, 0, 1)['pages']);
    }

    public function test_whole_line_download_is_zip_with_one_pdf_per_quadrat(): void
    {
        $this->seedRows(2);
        $this->seedRows(3, 1);
        $request = \Illuminate\Http\Request::create('/admin/hapen/tree/record-paper', 'GET', ['qx' => 0]);
        $response = app(\App\Http\Controllers\Hapen\TreeRecordPaperController::class)->download($request, new TreeRecordPaperService);
        $path = $response->getFile()->getPathname();
        try {
            $this->assertSame('application/zip', $response->headers->get('Content-Type'));
            $zip = new \ZipArchive;
            $this->assertTrue($zip->open($path));
            $this->assertSame(2, $zip->numFiles);
            foreach ([0, 1] as $qy) {
                $pdf = $zip->getFromName(sprintf('hapen-plot-%02d_%02d.pdf', 0, $qy));
                $this->assertIsString($pdf);
                $this->assertStringStartsWith('%PDF-', $pdf);
            }
            $zip->close();
        } finally {
            @unlink($path);
        }
    }

    public function test_whole_qx_download_is_zip_with_one_pdf_per_quadrat_for_selected_qy(): void
    {
        $this->seedRows(2, 3);
        DB::connection('hapen_tree')->table('fs2ha_base')->insert(['tag' => 'x1', 'spcode' => 'TEST', 'qx' => 1, 'qy' => 3, 'subqx' => 1, 'subqy' => 1]);
        DB::connection('hapen_tree')->table('fs2ha_survey1999')->insert(['tag' => 'x1', 'stemid' => 'x1.0', 'branch' => 0, 'dbh' => 1.5]);
        $this->seedRows(1, 4);
        $request = \Illuminate\Http\Request::create('/admin/hapen/tree/record-paper', 'GET', ['qy' => 3]);
        $response = app(\App\Http\Controllers\Hapen\TreeRecordPaperController::class)->download($request, new TreeRecordPaperService);
        $path = $response->getFile()->getPathname();
        try {
            $this->assertStringContainsString('hapen-tree-record-qy03.zip', $response->headers->get('Content-Disposition'));
            $zip = new \ZipArchive;
            $this->assertTrue($zip->open($path));
            $this->assertSame(2, $zip->numFiles);
            foreach ([0, 1] as $qx) {
                $this->assertStringStartsWith('%PDF-', $zip->getFromName(sprintf('hapen-plot-%02d_%02d.pdf', $qx, 3)));
            }
            $zip->close();
        } finally {
            @unlink($path);
        }
    }

    public function test_whole_qx_and_whole_qy_together_is_rejected(): void
    {
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $request = \Illuminate\Http\Request::create('/admin/hapen/tree/record-paper', 'GET', []);
        app(\App\Http\Controllers\Hapen\TreeRecordPaperController::class)->download($request, new TreeRecordPaperService);
    }
}
