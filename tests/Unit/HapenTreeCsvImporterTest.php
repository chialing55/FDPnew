<?php

namespace Tests\Unit;

use App\Services\Hapen\TreeCsvImporter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class HapenTreeCsvImporterTest extends TestCase
{
    private function prepareRawImportDatabase(): void
    {
        config()->set('database.connections.hapen_tree', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        DB::purge('hapen_tree');
        foreach (['2026_12_02_000001_create_hapen_tree_import_tables.php', '2026_12_02_000002_add_subquadrant_coordinates_to_hapen_base.php', '2026_12_02_000003_create_hapen_tree_raw_tables.php'] as $file) {
            (require database_path('migrations/'.$file))->up();
        }
        $pdo = DB::connection('hapen_tree')->getPdo();
        $pdo->sqliteCreateFunction('GET_LOCK', fn () => 1);
        $pdo->sqliteCreateFunction('RELEASE_LOCK', fn () => 1);
    }

    public function test_upload_preserves_raw_values_and_writes_corrected_main_rows_atomically(): void
    {
        $this->prepareRawImportDatabase();
        $base = tmpfile();
        $survey = tmpfile();
        try {
            fwrite($base, "tag,spcode,qx,qy,subquad,quadx,quady,plotx,ploty\n NA ,NA,0,1,,NA,,NA,\n");
            fwrite($survey, "tag,stemid,branch,dbh,H,note\nNA,NA.0,0,13.6,NA,\" 原備註 \"\n");
            $importer = new TreeCsvImporter;
            $this->assertSame(1, $importer->import('fs2ha_base', stream_get_meta_data($base)['uri'], 'base.csv'));
            $this->assertSame(1, $importer->import('fs2ha_survey1999', stream_get_meta_data($survey)['uri'], 'survey.csv'));
            $db = DB::connection('hapen_tree');
            $raw = $db->table('fs2ha_base_raw')->first();
            $this->assertSame(' NA ', $raw->tag);
            $this->assertSame('NA', $raw->spcode);
            $this->assertSame('', $raw->subquad);
            $this->assertSame('base.csv', $raw->source_file);
            $this->assertSame(2, $raw->source_row);
            $main = $db->table('fs2ha_base')->first();
            $this->assertSame('NA2', $main->tag);
            $this->assertSame('UNKUNK', $main->spcode);
            $this->assertSame('A', $main->subquad);
            $this->assertSame(2, $main->subqx);
            $this->assertSame(2, $main->subqy);
            $this->assertSame('原備註；不確定在哪個小區', $db->table('fs2ha_survey1999')->first()->note);
            $rawSurvey = $db->table('fs2ha_survey1999_raw')->first();
            $this->assertSame('NA.0', $rawSurvey->stemid);
            $this->assertSame('NA', $rawSurvey->H);
            $this->assertSame(' 原備註 ', $rawSurvey->note);
            $this->assertSame('NA2.0', $db->table('fs2ha_survey1999')->first()->stemid);
            $db->table('fs2ha_base')->delete();
            $this->expectException(ValidationException::class);
            $importer->import('fs2ha_base', stream_get_meta_data($base)['uri'], 'base.csv');
        } finally {
            fclose($base);
            fclose($survey);
            DB::purge('hapen_tree');
        }
    }

    public function test_failed_main_insert_rolls_back_raw_insert(): void
    {
        $this->prepareRawImportDatabase();
        $file = tmpfile();
        try {
            fwrite($file, "tag,stemid,branch,dbh,H,note\n1,1.0,0,1.2,NA,NA\n");
            DB::connection('hapen_tree')->unprepared("CREATE TRIGGER reject_main BEFORE INSERT ON fs2ha_survey1999 BEGIN SELECT RAISE(ABORT, 'test failure'); END");
            try {
                (new TreeCsvImporter)->import('fs2ha_survey1999', stream_get_meta_data($file)['uri']);
                $this->fail('Expected insert failure');
            } catch (\Illuminate\Database\QueryException $exception) {
                $this->assertStringContainsString('test failure', $exception->getMessage());
            }
            $this->assertSame(0, DB::connection('hapen_tree')->table('fs2ha_survey1999_raw')->count());
            $this->assertSame(0, DB::connection('hapen_tree')->table('fs2ha_survey1999')->count());
        } finally {
            fclose($file);
            DB::purge('hapen_tree');
        }
    }

    public function test_duplicate_tag_correction_changes_only_the_confirmed_tree(): void
    {
        $base = tmpfile();
        $survey = tmpfile();
        try {
            fwrite($base, "tag,spcode,qx,qy,subquad,quadx,quady,plotx,ploty\n10963,PYRESH,8,0,B,7.1,5,87.1,5\n10963,RANDCO,8,0,A,7,10,87,10\n10964,PYRESH,8,0,B,7.1,5,87.1,5\n");
            fwrite($survey, "tag,stemid,branch,dbh,H,note\n10963,10963.0,0,12,3,原備註\n10963,10963.0,0,3.5,2,NA\n10963,10963.1,1,12,3,NA\n10964,10964.0,0,12,3,NA\n");
            $importer = new TreeCsvImporter;
            $bases = $importer->parse('fs2ha_base', stream_get_meta_data($base)['uri']);
            $rows = $importer->parse('fs2ha_survey1999', stream_get_meta_data($survey)['uri']);
            $this->assertSame(['10963(10964)', '10963', '10964'], array_column($bases, 'tag'));
            $this->assertSame(['10963(10964).0', '10963.0', '10963.1', '10964.0'], array_column($rows, 'stemid'));
            $this->assertSame('0', $rows[0]['branch']);
            $this->assertSame('12', $rows[0]['dbh']);
            $this->assertSame('原備註', $rows[0]['note']);
        } finally {
            fclose($base);
            fclose($survey);
        }
    }

    public function test_confirmed_missing_tags_are_corrected_in_both_source_datasets(): void
    {
        $base = tmpfile();
        $survey = tmpfile();
        try {
            fwrite($base, "tag,spcode,qx,qy,subquad,quadx,quady,plotx,ploty\nNA,BLASCO,0,8,B,6.2,4.9,6.2,84.9\nNA,NA,0,1,NA,NA,NA,NA,NA\nNA,ENGERO,5,18,B,NA,NA,NA,NA\nNA,OTHER,0,8,B,1,1,1,1\nEXISTING,BLASCO,0,8,B,1,1,1,1\n");
            fwrite($survey, "tag,stemid,branch,dbh,H,note\nNA,NA.0,0,2.2,1,NA\nNA,NA.0,0,13.6,1,NA\nNA,NA.0,0,4.0,1,風倒，頂斷2.8米\nNA,NA.0,0,5,1,NA\nEXISTING,EXISTING.0,0,2.2,1,NA\nNA,NA.1,1,2.2,1,NA\n");
            $importer = new TreeCsvImporter;
            $bases = $importer->parse('fs2ha_base', stream_get_meta_data($base)['uri']);
            $rows = $importer->parse('fs2ha_survey1999', stream_get_meta_data($survey)['uri']);
            $this->assertSame(['NA1', 'NA2', 'NA3', null, 'EXISTING'], array_column($bases, 'tag'));
            $this->assertSame(['NA1', 'NA2', 'NA3', null, 'EXISTING', null], array_column($rows, 'tag'));
            $this->assertSame(['NA1.0', 'NA2.0', 'NA3.0', 'NA.0', 'EXISTING.0', 'NA.1'], array_column($rows, 'stemid'));
            $this->assertSame('UNKUNK', $bases[1]['spcode']);
            $this->assertSame('A', $bases[1]['subquad']);
            $this->assertSame(2, $bases[1]['subqx']);
            $this->assertSame(2, $bases[1]['subqy']);
            $this->assertSame('不確定在哪個小區', $rows[1]['note']);
            $this->assertSame('4.0', $rows[2]['dbh']);
            $this->assertSame('風倒，頂斷2.8米', $rows[2]['note']);
            $this->assertSame('0', $rows[2]['branch']);
        } finally {
            fclose($base);
            fclose($survey);
        }
    }

    public function test_base_subquadrant_coordinates_are_preprocessed(): void
    {
        $file = tmpfile();
        try {
            fwrite($file, "tag,spcode,qx,qy,subquad,quadx,quady,plotx,ploty\n");
            foreach (['A', 'B', 'C', 'D', 'NA'] as $subquad) {
                fwrite($file, "1,TEST,0,0,$subquad,1,1,1,1\n");
            }
            $rows = (new TreeCsvImporter)->parse('fs2ha_base', stream_get_meta_data($file)['uri']);
            $this->assertSame([[2, 2], [2, 1], [1, 1], [1, 2], [null, null]], array_map(fn ($row) => [$row['subqx'], $row['subqy']], $rows));
        } finally {
            fclose($file);
        }
    }

    public function test_base_coordinate_migration_clears_only_base_table(): void
    {
        config()->set('database.connections.hapen_tree', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        DB::purge('hapen_tree');
        try {
            $initial = require database_path('migrations/2026_12_02_000001_create_hapen_tree_import_tables.php');
            $initial->up();
            DB::connection('hapen_tree')->table('fs2ha_base')->insert(['qx' => 0, 'qy' => 0]);
            DB::connection('hapen_tree')->table('fs2ha_splist')->insert(['spcode' => 'TEST']);
            $migration = require database_path('migrations/2026_12_02_000002_add_subquadrant_coordinates_to_hapen_base.php');
            $migration->up();
            $this->assertTrue(Schema::connection('hapen_tree')->hasColumns('fs2ha_base', ['subqx', 'subqy']));
            $this->assertSame(0, DB::connection('hapen_tree')->table('fs2ha_base')->count());
            $this->assertSame(1, DB::connection('hapen_tree')->table('fs2ha_splist')->count());
            $migration->down();
            $this->assertFalse(Schema::connection('hapen_tree')->hasColumn('fs2ha_base', 'subqx'));
        } finally {
            DB::purge('hapen_tree');
        }
    }

    public function test_source_identifiers_and_missing_values_are_preserved(): void
    {
        $file = tmpfile();
        try {
            fwrite($file, "\xEF\xBB\xBFtag,stemid,branch,dbh,H,note\n8391A,8391A.0,0,1.4,NA,\"根萌1,為1.2\"\nNA,NA.0,0,2,1,NA\n");
            $rows = (new TreeCsvImporter)->parse('fs2ha_survey1999', stream_get_meta_data($file)['uri']);
            $this->assertSame('8391A.0', $rows[0]['stemid']);
            $this->assertNull($rows[0]['H']);
            $this->assertSame('根萌1,為1.2', $rows[0]['note']);
            $this->assertNull($rows[1]['tag']);
            $this->assertSame('NA.0', $rows[1]['stemid']);
        } finally {
            fclose($file);
        }
    }

    public function test_invalid_numeric_value_reports_source_line(): void
    {
        $file = tmpfile();
        try {
            fwrite($file, "tag,stemid,branch,dbh,H,note\n1,1.0,0,invalid,1,NA\n");
            $this->expectException(ValidationException::class);
            $this->expectExceptionMessage('CSV 第 2 列');
            (new TreeCsvImporter)->parse('fs2ha_survey1999', stream_get_meta_data($file)['uri']);
        } finally {
            fclose($file);
        }
    }

    public function test_migration_keeps_duplicate_and_missing_source_identifiers(): void
    {
        config()->set('database.connections.hapen_tree', ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        DB::purge('hapen_tree');
        $migration = require database_path('migrations/2026_12_02_000001_create_hapen_tree_import_tables.php');
        try {
            $migration->up();
            $row = ['tag' => null, 'stemid' => 'NA.0', 'branch' => 0, 'dbh' => 1.4, 'H' => null, 'note' => '原始資料'];
            DB::connection('hapen_tree')->table('fs2ha_survey1999')->insert([$row, $row]);
            $this->assertSame(2, DB::connection('hapen_tree')->table('fs2ha_survey1999')->count());
            $this->assertTrue(Schema::connection('hapen_tree')->hasColumns('fs2ha_base', ['id', 'tag', 'plotx']));
            $this->assertTrue(Schema::connection('hapen_tree')->hasColumns('fs2ha_splist', ['id', 'spcode', 'taxon_id']));
            $migration->down();
            $this->assertFalse(Schema::connection('hapen_tree')->hasTable('fs2ha_base'));
        } finally {
            DB::purge('hapen_tree');
        }
    }
}
