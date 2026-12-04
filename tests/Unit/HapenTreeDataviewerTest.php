<?php

namespace Tests\Unit;

use App\Http\Livewire\Hapen\TreeDataviewer;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class HapenTreeDataviewerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('database.connections.hapen_tree', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        DB::purge('hapen_tree');
        foreach (['2026_12_02_000001_create_hapen_tree_import_tables.php', '2026_12_02_000002_add_subquadrant_coordinates_to_hapen_base.php'] as $file) {
            (require database_path('migrations/'.$file))->up();
        }
        $db = DB::connection('hapen_tree');
        $db->table('fs2ha_splist')->insert(['spcode' => 'TEST', 'common_name_c' => '台灣楊桐']);
        for ($i = 1; $i <= 52; $i++) {
            $tag = sprintf('%04d', $i);
            $db->table('fs2ha_base')->insert(['tag' => $tag, 'spcode' => $i === 52 ? 'UNKUNK' : 'TEST', 'qx' => $i === 52 ? 1 : 0, 'qy' => 3, 'subquad' => 'A', 'subqx' => 2, 'subqy' => 2]);
            $db->table('fs2ha_survey1999')->insert(['tag' => $tag, 'stemid' => "$tag.0", 'branch' => 0, 'dbh' => $i, 'H' => $i === 52 ? null : 3, 'note' => '保留備註']);
        }
    }

    protected function tearDown(): void
    {
        DB::purge('hapen_tree');
        parent::tearDown();
    }

    public function test_joined_viewer_paginates_and_keeps_unknown_and_unmatched_rows(): void
    {
        DB::connection('hapen_tree')->table('fs2ha_survey1999')->insert(['tag' => 'missing', 'stemid' => 'missing.0', 'branch' => 1, 'dbh' => 4]);
        $viewer = Livewire::test(TreeDataviewer::class)->assertSet('total', 53)->assertSet('totalPages', 2)
            ->assertSee('調查年度')->assertSee('1999')->assertSee('每頁 50 筆');
        $this->assertCount(50, $viewer->get('data'));
        $viewer->set('filters.tag', '0052')->call('search')->assertSet('total', 1)->assertSee('unknown');
        $this->assertNull($viewer->get('data')[0]['H']);
        $viewer->set('filters.tag', 'missing')->call('search')->assertSet('total', 1);
        $this->assertNull($viewer->get('data')[0]['qx']);
        $this->assertSame(53, DB::connection('hapen_tree')->table('fs2ha_survey1999')->count());
    }

    public function test_filters_use_combined_scope_and_reset_page(): void
    {
        $viewer = Livewire::test(TreeDataviewer::class)->call('nextPage')->assertSet('page', 2)
            ->set('filters.qx', '0')->set('filters.qy', '3')->set('filters.branch', '0')
            ->set('filters.subquad', 'A')->set('filters.subqx', '2')->set('filters.subqy', '2')
            ->set('filters.csp', '楊')->set('filters.tag', '00')
            ->set('numericOperators.dbh', '≧')->set('numericValues.dbh', '50')
            ->set('numericOperators.H', '=')->set('numericValues.H', '3')->call('search')
            ->assertSet('page', 1)->assertSet('total', 2);
        $this->assertSame(['0050', '0051'], array_column($viewer->get('data'), 'tag'));
        $viewer->set('filters.subquad', 'B')->call('search')->assertSet('total', 0)
            ->assertSee('目前沒有符合條件的資料。');
    }

    public function test_numeric_operators_sort_whitelist_and_page_bounds(): void
    {
        $viewer = Livewire::test(TreeDataviewer::class);
        foreach (['>' => 2, '≧' => 3, '=' => 1, '≦' => 50, '<' => 49] as $operator => $count) {
            $viewer->set('numericOperators.dbh', $operator)->set('numericValues.dbh', '50')->call('search')->assertSet('total', $count);
        }
        $viewer->set('numericValues.dbh', '')->call('search')->call('sortBy', 'dbh')->call('sortBy', 'dbh');
        $this->assertSame(52.0, (float) $viewer->get('data')[0]['dbh']);
        $viewer->call('sortBy', 'note')->assertSet('sortField', 'dbh')
            ->call('goToPage', 999)->assertSet('page', 2)->call('goToPage', -1)->assertSet('page', 1);
        $viewer->set('numericOperators.dbh', 'invalid')->set('numericValues.dbh', '50')->call('search')->assertSet('total', 52);
    }
}
