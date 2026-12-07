<?php

namespace Tests\Unit;

use App\Http\Controllers\ResearchWorkspaceController;
use App\Models\User;
use App\Support\ProjectFeatureAccess;
use Tests\TestCase;

class PeitungyenWorkspaceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $user = \Mockery::mock(User::class)->makePartial();
        $user->name = '測試者';
        $user->is_admin = false;
        $user->shouldReceive('canScope')->with('peitungyen', 'tree')->andReturn(true);
        $this->be($user);
    }

    public function test_workspace_routes_use_expected_scope_and_permissions(): void
    {
        foreach (['documents', 'upload', 'entry', 'process', 'viewer', 'download'] as $page) {
            $route = app('router')->getRoutes()->getByName('admin.peitungyen.tree.'.$page);

            $this->assertNotNull($route);
            $this->assertContains('scope:peitungyen,tree', $route->gatherMiddleware());
        }

        foreach (['upload', 'process'] as $page) {
            $route = app('router')->getRoutes()->getByName('admin.peitungyen.tree.'.$page);
            $this->assertContains('admin', $route->gatherMiddleware());
        }

        $download = app('router')->getRoutes()->getByName('admin.peitungyen.tree.download');
        $this->assertContains('project-feature:peitungyen,tree,download', $download->gatherMiddleware());
        $this->assertSame(ProjectFeatureAccess::DISABLED, ProjectFeatureAccess::mode('peitungyen', 'tree', 'download'));
    }

    public function test_workspace_uses_placeholder_pages_and_opens_at_documents(): void
    {
        $index = app('router')->getRoutes()->getByName('admin.peitungyen.tree.index');
        $this->assertSame('/admin/peitungyen/tree/documents', $index->defaults['destination']);

        $view = app(ResearchWorkspaceController::class)->peitungyenTree();
        $this->assertSame('北東眼山', $view->getData()['siteName']);
        $this->assertSame('每木', $view->getData()['project']);
        $this->assertSame('documents', $view->getData()['page']);

        $html = $view->render();
        $this->assertStringContainsString('文件建置狀態', $html);
        $this->assertStringNotContainsString('>資料下載</a>', $html);
    }

    public function test_database_connection_uses_pty_tree_environment_variables(): void
    {
        $connection = config('database.connections.pty_tree');

        $this->assertSame('pty_tree', $connection['database']);
        $this->assertSame('utf8mb4', $connection['charset']);
        $this->assertSame('utf8mb4_unicode_ci', $connection['collation']);
    }
}
