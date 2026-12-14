<?php

namespace Tests\Unit;

use App\Http\Controllers\ResearchWorkspaceController;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HapenTreeEntryPagesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('database.connections.hapen_tree', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        DB::purge('hapen_tree');
        $user = \Mockery::mock(User::class)->makePartial();
        $user->id = 1;
        $user->name = '測試者';
        $user->shouldReceive('canScope')->with('hapen', 'tree')->andReturn(true);
        $this->be($user);
    }

    protected function tearDown(): void
    {
        DB::purge('hapen_tree');
        parent::tearDown();
    }

    public function test_entry_subpages_have_scoped_routes_and_active_navigation(): void
    {
        $pages = ['note' => 'note', 'entry1' => 'entry.1', 'entry2' => 'entry.2', 'compare' => 'compare', 'position' => 'position', 'species' => 'species'];
        foreach ($pages as $page => $suffix) {
            $route = app('router')->getRoutes()->getByName('admin.hapen.tree.'.$suffix);
            $this->assertContains('auth', $route->gatherMiddleware());
            $this->assertContains('scope:hapen,tree', $route->gatherMiddleware());
            $this->assertSame('entry', $route->defaults['page']);
            $this->assertSame($page, $route->defaults['entryPage']);
            $html = app(ResearchWorkspaceController::class)->hapenTree('entry', $page)->render();
            $dom = new \DOMDocument;
            @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);
            $xpath = new \DOMXPath($dom);
            $this->assertSame(6, $xpath->query('//div[contains(@class,"list3inner")]/li')->length);
            $active = $xpath->query('//div[contains(@class,"list3inner")]/li[contains(concat(" ",normalize-space(@class)," ")," now ")]/a');
            $this->assertSame(1, $active->length);
            $this->assertSame(route('admin.hapen.tree.'.$suffix), $active->item(0)->getAttribute('href'));
            $expected = match ($page) {
                'entry1', 'entry2' => '建立輸入名單',
                'note' => '福山哈盆溪每木資料輸入注意事項',
                'compare' => '開始比對',
                default => '功能建置狀態',
            };
            $this->assertStringContainsString($expected, $html);
            if ($page === 'species') {
                $this->assertStringContainsString('尚未開放查詢或編輯', $html);
            }
            $this->assertStringNotContainsString('>資料下載</a>', $html);
        }
        $this->assertSame('note', app(ResearchWorkspaceController::class)->hapenTree('entry')->getData()['entryPage']);
    }

    public function test_download_is_hidden_and_disabled_but_record_papers_remain_available(): void
    {
        $this->assertSame('disabled', \App\Support\ProjectFeatureAccess::mode('hapen', 'tree', 'download'));
        $this->assertFalse(\App\Support\ProjectFeatureAccess::allows(auth()->user(), 'hapen', 'tree', 'download'));
        $route = app('router')->getRoutes()->getByName('admin.hapen.tree.download');
        $this->assertContains('project-feature:hapen,tree,download', $route->gatherMiddleware());
        $this->assertNotNull(app('router')->getRoutes()->getByName('admin.hapen.tree.documents'));
    }

    public function test_geo_comparison_reuses_the_shared_page_and_escapes_difference_content(): void
    {
        $html = view('livewire.fushan.geo-tree-survey-compare', [
            'statusNote' => '測試比對', 'comparisonError' => '', 'hasCompared' => true, 'eligible' => 10, 'locked' => 2,
            'differenceCount' => 1, 'page' => 1, 'lastPage' => 2,
            'rows' => [['qx' => 0, 'qy' => 1, 'sqx' => 1, 'sqy' => 2, 'stemid' => '0001.0',
                'field' => '特殊修改', 'first' => '<script>bad()</script>', 'second' => '{"other":"修改"}', 'message' => '特殊修改 資料不合']],
        ])->render();
        $this->assertStringContainsString('workspace-content-body--standard', $html);
        $this->assertStringContainsString('M 與 -- 共 2 筆已排除', $html);
        $this->assertStringContainsString('第 1 / 2 頁', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>bad()', $html);
        $this->assertStringContainsString('不會修改任一次輸入', $html);
    }
    public function test_comparison_expands_the_entire_shared_shell_only_when_a_table_is_visible(): void
    {
        foreach ([
            [false, '', 0, 'narrow'],
            [false, '輸入未完成，請檢查。', 0, 'narrow'],
            [true, '', 0, 'narrow'],
            [true, '', 1, 'standard'],
        ] as [$compared, $error, $count, $width]) {
            $html = view('components.data-entry.comparison', [
                'title' => '資料比對', 'statusNote' => '測試', 'hasCompared' => $compared,
                'comparisonError' => $error, 'differenceCount' => $count, 'eligible' => 1,
            ])->render();
            $this->assertStringContainsString('workspace-content-body--'.$width, $html);
            $this->assertSame($count > 0, str_contains($html, '<table'));
        }
    }

}
