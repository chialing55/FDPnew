<?php

namespace Tests\Unit;

use App\Models\User;
use App\Support\ProjectFeatureAccess;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DataDownloadAccessTest extends TestCase
{
    public function test_data_download_routes_use_project_scope_without_admin_middleware(): void
    {
        $routes = [
            'admin.hapen.tree.download' => ['scope:hapen,tree', 'project-feature:hapen,tree,download'],
            'admin.nanjenshan.mortality.download' => ['scope:nanjenshan,mortality', 'project-feature:nanjenshan,mortality,download'],
            'admin.peitungyen.tree.download' => ['scope:peitungyen,tree', 'project-feature:peitungyen,tree,download'],
            'admin.fushan.geo-tree-survey.download' => ['scope:fushan,geo-tree-survey', 'project-feature:fushan,geo-tree-survey,download'],
            'admin.fushan.seedling.download' => ['scope:fushan,seedling', 'project-feature:fushan,seedling,download'],
            'admin.fushan.seedling.download.all-data' => ['scope:fushan,seedling', 'project-feature:fushan,seedling,download'],
            'admin.fushan.seedling-experiment.download' => ['scope:fushan,seedling-experiment', 'project-feature:fushan,seedling-experiment,download'],
            'admin.fushan.seedling-experiment.download.txt' => ['scope:fushan,seedling-experiment', 'project-feature:fushan,seedling-experiment,download'],
            'admin.fushan.mortality.download' => ['scope:fushan,mortality', 'project-feature:fushan,mortality,download'],
            'admin.fushan.mortality.download.census-records' => ['scope:fushan,mortality', 'project-feature:fushan,mortality,download'],
            'admin.fushan.mortality.download.tree-individuals' => ['scope:fushan,mortality', 'project-feature:fushan,mortality,download'],
            'admin.fushan.seeds.download' => ['scope:fushan,seeds', 'project-feature:fushan,seeds,download'],
            'admin.fushan.seeds.download.fulldata' => ['scope:fushan,seeds', 'project-feature:fushan,seeds,download'],
            'admin.fushan.seeds.download.fulldata-table' => ['scope:fushan,seeds', 'project-feature:fushan,seeds,download'],
            'admin.fushan.seeds.download.datainfo' => ['scope:fushan,seeds', 'project-feature:fushan,seeds,download'],
            'admin.nanjenshan.seedling.download' => ['scope:nanjenshan,seedling', 'project-feature:nanjenshan,seedling,download'],
            'admin.nanjenshan.seedling.download.all-data' => ['scope:nanjenshan,seedling', 'project-feature:nanjenshan,seedling,download'],
            'admin.nanjenshan.seedling.download.quadrats' => ['scope:nanjenshan,seedling', 'project-feature:nanjenshan,seedling,download'],
        ];

        foreach ($routes as $name => [$scopeMiddleware, $featureMiddleware]) {
            $route = Route::getRoutes()->getByName($name);

            $this->assertNotNull($route, "Missing download route: {$name}");
            $this->assertContains($scopeMiddleware, $route->gatherMiddleware(), "Missing project scope: {$name}");
            $this->assertContains($featureMiddleware, $route->gatherMiddleware(), "Missing centralized feature access: {$name}");
            $this->assertNotContains('admin', $route->gatherMiddleware(), "Download remains admin-only: {$name}");
        }
    }

    public function test_unused_seedling_full_table_download_route_is_removed(): void
    {
        $this->assertNull(Route::getRoutes()->getByName('admin.fushan.seedling.download.seedling'));
        $this->assertFalse(collect(Route::getRoutes()->getRoutes())
            ->contains(fn ($route) => $route->uri() === 'admin/fushan/seedling/download/seedling'));
        $this->assertNotNull(Route::getRoutes()->getByName('admin.fushan.seedling.download.all-data'));
    }

    public function test_download_access_mode_is_configurable_per_project(): void
    {
        config()->set('data-management.features.fushan.seeds.download', 'scope');
        $this->assertSame(ProjectFeatureAccess::SCOPE, ProjectFeatureAccess::mode('fushan', 'seeds', 'download'));

        config()->set('data-management.features.fushan.seeds.download', 'admin');
        $this->assertSame(ProjectFeatureAccess::ADMIN, ProjectFeatureAccess::mode('fushan', 'seeds', 'download'));
        $this->assertFalse(ProjectFeatureAccess::visibleTo(new User(['is_admin' => false]), 'fushan', 'seeds', 'download'));
        $this->assertTrue(ProjectFeatureAccess::visibleTo(new User(['is_admin' => true]), 'fushan', 'seeds', 'download'));

        config()->set('data-management.features.fushan.seeds.download', 'disabled');
        $this->assertSame(ProjectFeatureAccess::DISABLED, ProjectFeatureAccess::mode('fushan', 'seeds', 'download'));
        $this->assertFalse(ProjectFeatureAccess::visibleTo(new User(['is_admin' => true]), 'fushan', 'seeds', 'download'));
        $this->assertSame(ProjectFeatureAccess::DISABLED, ProjectFeatureAccess::mode('missing', 'project', 'download'));
    }

    public function test_download_navigation_is_not_marked_admin_only(): void
    {
        foreach ([
            'seeds.blade.php',
            'mortality.blade.php',
            'geo-tree-survey.blade.php',
            'nanjenshan-seedling.blade.php',
            'research-workspace.blade.php',
            'seedling.blade.php',
            'seedling-experiment.blade.php',
        ] as $layout) {
            $source = file_get_contents(resource_path("views/layouts/{$layout}"));
            $downloadItem = collect(preg_split('/\R/', $source))
                ->first(fn (string $line): bool => str_contains($line, "'key' => 'download'"));

            $this->assertNotNull($downloadItem, "Missing download navigation: {$layout}");
            $this->assertStringNotContainsString("'admin' => true", $downloadItem, "Download navigation remains admin-only: {$layout}");
            $this->assertStringContainsString("'featureAccess'", $source, "Download navigation does not use centralized access: {$layout}");
        }
    }
}
