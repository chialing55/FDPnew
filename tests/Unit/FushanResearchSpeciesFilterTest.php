<?php

namespace Tests\Unit;

use App\Http\Controllers\Fushan\SeedlingController;
use App\Http\Controllers\Fushan\SeedsController;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FushanResearchSpeciesFilterTest extends TestCase
{
    private array $connections;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['mysql2', 'mysql3'] as $name) {
            $this->connections[$name] = config('database.connections.'.$name);
            config(['database.connections.'.$name => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
            DB::purge($name);
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->connections as $name => $config) {
            DB::purge($name);
            config(['database.connections.'.$name => $config]);
        }
        parent::tearDown();
    }

    private function invoke(object $controller, string $method, mixed ...$args): mixed
    {
        return (new \ReflectionMethod($controller, $method))->invoke($controller, ...$args);
    }

    public function test_seed_species_exclusions_apply_to_composition_phenology_and_spatial_results(): void
    {
        $db = DB::connection('mysql2');
        $schema = $db->getSchemaBuilder();
        $schema->create('fulldata', function ($table) {
            $table->increments('id');
            $table->integer('census');
            foreach (['csp', 'sp', 'identified', 'code', 'trap'] as $column) $table->string($column)->nullable();
        });
        $schema->create('dateinfo', function ($table) {
            $table->integer('census');
            $table->string('date');
        });
        $db->table('dateinfo')->insert(['census' => 1, 'date' => '2026-01-01']);
        foreach ([['已鑑定', 'Y'], ['空白鑑定標記', ''], ['NULL鑑定標記', null], ['knownUNKNOWN', 'Y'],
            ['排除未鑑定', ' n '], [' unknown ', 'Y'], ['UnK', 'Y'], [' nothing ', 'Y'], ['  ', 'Y'], [null, 'Y']] as $index => [$csp, $identified]) {
            foreach (['1', '6'] as $code) $db->table('fulldata')->insert([
                'census' => 1, 'csp' => $csp, 'sp' => 'SP'.$index, 'identified' => $identified, 'code' => $code, 'trap' => '1',
            ]);
        }
        $controller = app(SeedsController::class);
        $expected = ['NULL鑑定標記', 'knownUNKNOWN', '已鑑定', '空白鑑定標記'];
        $methods = [
            ['seedCompositionRows', [1, 1, "f.code = '6'", 'COUNT(*)'], 'label'],
            ['seedCompositionTopSpecies', [1, 1, "f.code = '6'", 'COUNT(*)'], 'csp'],
            ['seedSpeciesTrapCounts', [1, 1, "f.code = '6'"], 'csp'],
        ];
        foreach ($methods as [$method, $args, $column]) {
            $actual = array_column($this->invoke($controller, $method, ...$args), $column);
            // Top-species output is intentionally capped at three.
            foreach ($actual as $name) $this->assertContains($name, $expected);
            $this->assertCount($method === 'seedCompositionTopSpecies' ? 3 : 4, $actual);
        }
        $species = $this->invoke($controller, 'seedCompositionSpeciesByCodes', 1, 1, ['1'], ['2']);
        $this->assertEqualsCanonicalizing($expected, $species);
        $phenology = $this->invoke($controller, 'seedPhenologyRows', 1, 1);
        $this->assertSame(4, $phenology[0]['flower']);
        $this->assertSame(4, $phenology[0]['fruit']);
        $traps = $this->invoke($controller, 'seedTrapSpeciesCounts', 1, 1, "f.code = '6'");
        $this->assertSame(4, $traps[0]['species_count']);
        $this->assertSame(20, $db->table('fulldata')->count());
    }

    public function test_seedling_composition_and_growth_exclude_unknown_codes_and_names(): void
    {
        $db = DB::connection('mysql3');
        foreach (['seedling_individuals', 'seedling_stems', 'seedling_records'] as $name) {
            $db->getSchemaBuilder()->create($name, function ($table) {
                $table->increments('id');
                foreach (['mtag', 'tag', 'csp', 'spcode', 'sprout', 'deleted_at', 'recruit', 'status'] as $column) $table->string($column)->nullable();
                $table->integer('census')->nullable();
                $table->float('ht')->nullable();
            });
        }
        foreach ([['已鑑定', 'VALID'], ['?茶科', ' unkunk '], ['UNKA', 'UNKUNK'], [' unknown ', 'VALID'], [' uNk ', 'VALID'], ['  ', 'VALID']] as $index => [$csp, $spcode]) {
            for ($i = 0; $i < 10; $i++) {
                $tag = 'P'.$index.'_'.$i;
                $db->table('seedling_individuals')->insert(['mtag' => $tag, 'csp' => $csp, 'spcode' => $spcode]);
                $db->table('seedling_stems')->insert(['tag' => $tag, 'mtag' => $tag, 'sprout' => 'FALSE']);
                foreach ([1, 2] as $census) $db->table('seedling_records')->insert(['tag' => $tag, 'census' => $census, 'ht' => 10 + $census, 'recruit' => 'O', 'status' => 'A']);
            }
        }
        foreach (['T', 'S'] as $status) {
            for ($i = 0; $i < 10; $i++) {
                $tag = $status.$i;
                $db->table('seedling_individuals')->insert(['mtag' => $tag, 'csp' => '舊狀態'.$status, 'spcode' => 'VALID']);
                $db->table('seedling_stems')->insert(['tag' => $tag, 'mtag' => $tag, 'sprout' => 'FALSE']);
                foreach ([1, 2] as $census) $db->table('seedling_records')->insert(['tag' => $tag, 'census' => $census, 'ht' => 12, 'recruit' => 'O', 'status' => $status]);
            }
        }
        $controller = app(SeedlingController::class);
        $counts = $this->invoke($controller, 'seedlingSpeciesCounts', 1, "r.status = 'A'");
        $this->assertCount(1, $counts);
        $this->assertSame('已鑑定', $counts[0]['csp']);
        $this->assertSame(10, $counts[0]['count']);
        $growth = $this->invoke($controller, 'seedlingSurvivalGrowthRows', 1, 2, 1.0);
        $this->assertCount(1, $growth);
        $this->assertSame('已鑑定', $growth[0]['csp']);
        $this->assertSame(10, $growth[0]['survived_total']);
        $this->assertSame(160, $db->table('seedling_records')->count());
    }
}
