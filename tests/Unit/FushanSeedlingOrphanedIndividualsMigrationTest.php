<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FushanSeedlingOrphanedIndividualsMigrationTest extends TestCase
{
    private array $originalConnection;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalConnection = config('database.connections.mysql3');
        config(['database.connections.mysql3' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::purge('mysql3');
        $schema = DB::connection('mysql3')->getSchemaBuilder();
        $schema->create('seedling_individuals', function ($table) {
            $table->increments('id');
            $table->string('mtag');
            $table->string('csp')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->integer('merge_to')->nullable();
        });
        foreach (['seedling_stems', 'seedling_records', 'record1', 'record2', 'slrecord1', 'slrecord2'] as $name) {
            $schema->create($name, function ($table) {
                $table->increments('id');
                $table->string('mtag')->nullable();
                $table->string('tag')->nullable();
                $table->timestamp('deleted_at')->nullable();
            });
        }
    }

    protected function tearDown(): void
    {
        DB::purge('mysql3');
        config(['database.connections.mysql3' => $this->originalConnection]);
        parent::tearDown();
    }

    public function test_only_unnamed_unlinked_active_individuals_are_soft_deleted(): void
    {
        $db = DB::connection('mysql3');
        foreach (['NULL', 'EMPTY', 'SPACE', 'NAMED', 'DELETED', 'MERGED', 'STEM', 'HISTORY', 'R1', 'R2', 'OLD1', 'OLD2'] as $tag) {
            $db->table('seedling_individuals')->insert(['mtag' => $tag, 'csp' => match ($tag) {
                'EMPTY' => '', 'SPACE' => '  ', 'NAMED' => 'unknown', default => null,
            }, 'deleted_at' => $tag === 'DELETED' ? '2020-01-01 00:00:00' : null,
                'merge_to' => $tag === 'MERGED' ? 99 : null]);
        }
        $db->table('seedling_stems')->insert(['mtag' => 'STEM', 'tag' => 'STEM.1', 'deleted_at' => '2020-01-01 00:00:00']);
        $db->table('seedling_records')->insert(['tag' => 'HISTORY', 'deleted_at' => '2020-01-01 00:00:00']);
        foreach (['record1' => 'R1', 'record2' => 'R2', 'slrecord1' => 'OLD1', 'slrecord2' => 'OLD2'] as $table => $tag) {
            $db->table($table)->insert(['mtag' => $tag, 'tag' => $tag.'.1']);
        }
        $migration = require database_path('migrations/2026_12_14_000001_soft_delete_orphaned_unnamed_fs_seedling_individuals.php');
        $migration->up();
        $this->assertSame(['NULL', 'EMPTY', 'SPACE', 'DELETED'], $db->table('seedling_individuals')->whereNotNull('deleted_at')->orderBy('id')->pluck('mtag')->all());
        $this->assertSame('2020-01-01 00:00:00', $db->table('seedling_individuals')->where('mtag', 'DELETED')->value('deleted_at'));
        $snapshot = $db->table('seedling_individuals')->orderBy('id')->get()->toJson();
        $migration->up();
        $this->assertSame($snapshot, $db->table('seedling_individuals')->orderBy('id')->get()->toJson());
        foreach (['record1', 'record2', 'slrecord1', 'slrecord2'] as $table) $db->getSchemaBuilder()->drop($table);
        $migration->up();
        $this->assertNull($db->table('seedling_individuals')->where('mtag', 'HISTORY')->value('deleted_at'));
    }

    public function test_rollback_requires_backup_instead_of_reviving_deleted_rows(): void
    {
        $this->expectException(\RuntimeException::class);
        (require database_path('migrations/2026_12_14_000001_soft_delete_orphaned_unnamed_fs_seedling_individuals.php'))->down();
    }
}
