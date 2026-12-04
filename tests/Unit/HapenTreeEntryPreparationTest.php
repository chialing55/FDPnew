<?php

namespace Tests\Unit;

use App\Services\Hapen\TreeEntryPreparationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class HapenTreeEntryPreparationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('database.connections.hapen_tree', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        DB::purge('hapen_tree');
        foreach (['2026_12_02_000001_create_hapen_tree_import_tables.php', '2026_12_02_000002_add_subquadrant_coordinates_to_hapen_base.php', '2026_12_03_000001_create_hapen_tree_record_tables.php'] as $file) {
            (require database_path('migrations/'.$file))->up();
        }
        $db = DB::connection('hapen_tree');
        $db->table('fs2ha_base')->insert(['tag' => 'NA2', 'spcode' => 'UNKUNK', 'qx' => 0, 'qy' => 1, 'subquad' => 'A', 'subqx' => 2, 'subqy' => 2]);
        $db->table('fs2ha_survey1999')->insert(['tag' => 'NA2', 'stemid' => 'NA2.0', 'branch' => 0, 'dbh' => 13.6, 'note' => '不確定在哪個小區']);
    }

    protected function tearDown(): void
    {
        DB::purge('hapen_tree');
        parent::tearDown();
    }

    public function test_preparation_copies_background_without_treating_old_dbh_as_new_measurement(): void
    {
        $service = new TreeEntryPreparationService;
        $this->assertFalse($service->ready());
        $this->assertSame(1, $service->prepare('tester'));
        $this->assertTrue($service->ready());
        $row = DB::connection('hapen_tree')->table('record1')->first();
        $this->assertSame('NA2.0', $row->stemid);
        $this->assertSame('unknown', $row->csp);
        $this->assertSame(13.6, (float) $row->dbh99);
        $this->assertNull($row->dbh);
        $this->assertNull($row->date);
        $this->assertSame(1.3, (float) $row->pom);
        $this->assertSame('不確定在哪個小區', $row->note);
        $this->assertSame('tester', $row->created_by);
        $this->assertSame((array) $row, (array) DB::connection('hapen_tree')->table('record2')->first());
        $this->expectException(ValidationException::class);
        $service->prepare('other');
    }

    public function test_source_issues_abort_without_inserting_a_partial_working_list(): void
    {
        DB::connection('hapen_tree')->table('fs2ha_survey1999')->insert(['tag' => 'missing', 'stemid' => 'missing.0', 'branch' => 0, 'dbh' => 1]);
        try {
            (new TreeEntryPreparationService)->prepare('tester');
            $this->fail('Expected source validation failure.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('prepare', $exception->errors());
        }
        $this->assertSame(0, DB::connection('hapen_tree')->table('record1')->count());
        $this->assertSame(2, DB::connection('hapen_tree')->table('fs2ha_survey1999')->count());
    }

    public function test_failure_in_second_table_rolls_back_both_initial_lists(): void
    {
        $db = DB::connection('hapen_tree');
        $db->unprepared("CREATE TRIGGER reject_second BEFORE INSERT ON record2 BEGIN SELECT RAISE(ABORT, 'test failure'); END");
        try {
            (new TreeEntryPreparationService)->prepare('tester');
            $this->fail('Expected initialization failure.');
        } catch (\Illuminate\Database\QueryException $exception) {
            $this->assertStringContainsString('test failure', $exception->getMessage());
        }
        $this->assertSame(0, $db->table('record1')->count());
        $this->assertSame(0, $db->table('record2')->count());
    }
}
