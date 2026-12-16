<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FushanSeedlingCovCensus30MigrationTest extends TestCase
{
    private array $originalConnection;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalConnection = config('database.connections.mysql3');
        config(['database.connections.mysql3' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::purge('mysql3');
        DB::connection('mysql3')->getSchemaBuilder()->create('seedling_cov', function ($table) {
            $table->increments('id');
            foreach (['census', 'year', 'month', 'trap', 'plot'] as $column) $table->integer($column);
            $table->string('date');
            $table->float('cov');
            $table->float('ht');
            $table->string('canopy');
            $table->string('note');
        });
        $row = fn ($id, $trap, $plot, $date, $cov, $census = 30) => [
            'id' => $id, 'census' => $census, 'year' => 2010, 'month' => 11, 'date' => $date,
            'trap' => $trap, 'plot' => $plot, 'cov' => $cov, 'ht' => 0, 'canopy' => 'U', 'note' => '',
        ];
        DB::connection('mysql3')->table('seedling_cov')->insert([
            $row(1821, 7, 2, '2010-10-26', 85),
            $row(1823, 92, 0, '2010-10-29', 70),
            $row(1879, 1, 1, '2010-10-25', 90),
            $row(1880, 12, 1, '2010-10-29', 70),
            $row(1881, 1, 3, '2010-10-25', 70),
            $row(1898, 7, 2, '2010-10-26', 85),
            $row(1912, 12, 1, '2010-10-29', 65),
            $row(2000, 12, 1, '2010-10-29', 70, 31),
        ]);
    }

    protected function tearDown(): void
    {
        DB::purge('mysql3');
        config(['database.connections.mysql3' => $this->originalConnection]);
        parent::tearDown();
    }

    private function migration()
    {
        return require database_path('migrations/2026_12_16_000001_repair_fs_seedling_cov_census_30_plots.php');
    }

    private function snapshot(): string
    {
        return DB::connection('mysql3')->table('seedling_cov')->orderBy('id')->get()->toJson();
    }

    public function test_repairs_misplaced_plots_and_removes_identical_duplicate(): void
    {
        $db = DB::connection('mysql3');
        $this->migration()->up();

        $this->assertSame(2, (int) $db->table('seedling_cov')->find(1823)->plot);
        $fixed = $db->table('seedling_cov')->find(1880);
        $this->assertSame([1, 2, 70.0], [(int) $fixed->trap, (int) $fixed->plot, (float) $fixed->cov]);
        $this->assertNull($db->table('seedling_cov')->find(1821));
        $this->assertNotNull($db->table('seedling_cov')->find(1898));
        $this->assertSame(12, (int) $db->table('seedling_cov')->find(1912)->trap);
        $this->assertSame(12, (int) $db->table('seedling_cov')->find(2000)->trap);

        $snapshot = $this->snapshot();
        $this->migration()->up();
        $this->assertSame($snapshot, $this->snapshot());
    }

    public function test_stops_without_changes_when_duplicate_rows_differ(): void
    {
        DB::connection('mysql3')->table('seedling_cov')->where('id', 1898)->update(['cov' => 80]);
        $snapshot = $this->snapshot();
        try {
            $this->migration()->up();
            $this->fail('內容不同的 7-2 應停止修復。');
        } catch (\RuntimeException) {
            $this->assertSame($snapshot, $this->snapshot());
        }
    }

    public function test_stops_without_changes_when_target_plot_already_exists(): void
    {
        DB::connection('mysql3')->table('seedling_cov')->insert([
            'id' => 1900, 'census' => 30, 'year' => 2010, 'month' => 11, 'date' => '2010-10-25',
            'trap' => 1, 'plot' => 2, 'cov' => 50, 'ht' => 0, 'canopy' => 'U', 'note' => '',
        ]);
        $snapshot = $this->snapshot();
        try {
            $this->migration()->up();
            $this->fail('已有 1-2 時應停止修復。');
        } catch (\RuntimeException) {
            $this->assertSame($snapshot, $this->snapshot());
        }
    }
}
