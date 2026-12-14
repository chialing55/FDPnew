<?php

use App\Services\Fushan\SeedlingRosterService;
use Illuminate\Support\Facades\DB;

uses(Tests\TestCase::class);

test('next seedling roster excludes deleted source rows and retains unknown species', function () {
    $original = config('database.connections.mysql3');
    config(['database.connections.mysql3' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
    DB::purge('mysql3');
    try {
        $db = DB::connection('mysql3');
        foreach (['seedling_individuals', 'seedling_stems', 'seedling_records'] as $table) {
            $db->getSchemaBuilder()->create($table, function ($table) {
                $table->increments('id');
                foreach (['tag', 'mtag', 'csp', 'x', 'y', 'trap', 'plot', 'ht', 'cotno', 'leafno', 'note',
                    'recruit', 'status', 'ind', 'sprout', 'deleted_at', 'census', 'year', 'month'] as $field) $table->string($field)->nullable();
            });
        }
        foreach (['KEEP', 'INDIVIDUAL', 'STEM', 'RECORD'] as $tag) {
            $db->table('seedling_individuals')->insert(['mtag' => $tag, 'csp' => 'unknown', 'trap' => 1, 'plot' => 1,
                'deleted_at' => $tag === 'INDIVIDUAL' ? '2026-01-01' : null]);
            $db->table('seedling_stems')->insert(['tag' => $tag, 'mtag' => $tag, 'sprout' => 'FALSE',
                'deleted_at' => $tag === 'STEM' ? '2026-01-01' : null]);
            $db->table('seedling_records')->insert(['tag' => $tag, 'census' => 60, 'year' => 2026, 'month' => 2,
                'status' => 'A', 'recruit' => 'O', 'ht' => 10, 'deleted_at' => $tag === 'RECORD' ? '2026-01-01' : null]);
        }
        $rows = app(SeedlingRosterService::class)->rows();
        expect($rows->pluck('tag')->all())->toBe(['KEEP'])
            ->and($rows->first()->csp)->toBe('unknown');
    } finally {
        DB::purge('mysql3');
        config(['database.connections.mysql3' => $original]);
    }
});
