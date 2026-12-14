<?php

use App\Jobs\FsSeedlingDataCheck;
use App\Jobs\FsSeedlingRecruitCheck;
use App\Services\Fushan\SeedlingEntryValidator;

uses(Tests\TestCase::class);

function seedlingValidatorRecord(): array
{
    return ['id' => 1, 'date' => '2026-12-01', 'trap' => 3, 'plot' => 1, 'tag' => 'TEST',
        'csp' => '測試', 'ht' => 10, 'cotno' => 0, 'leafno' => 3, 'status' => 'A',
        'sprout' => 'FALSE', 'recruit' => 'O', 'x' => 0, 'y' => 100];
}

test('shared seedling validation rejects invalid dates numbers and choices before research queries', function () {
    $records = Mockery::mock(FsSeedlingDataCheck::class);
    $recruits = Mockery::mock(FsSeedlingRecruitCheck::class);
    $records->shouldNotReceive('check');
    $recruits->shouldNotReceive('check');
    $validator = new SeedlingEntryValidator($records, $recruits);
    foreach (['2026-02-29', '2026-13-01', '0000-00-00', '2026-2-01', ''] as $date) {
        expect($validator->environment(['date' => $date, 'cov' => 0, 'canopy' => 'U'])['pass'])->toBe('0');
        expect($validator->ring(['date' => $date, 'trap' => 3, 'plot' => 1, 'tag' => 'TEST'])['pass'])->toBe('0');
        expect($validator->record([...seedlingValidatorRecord(), 'date' => $date], 'unused')['pass'])->toBe('0');
    }
    expect($validator->environment(['date' => '2024-02-29', 'cov' => 0, 'canopy' => 'U'])['pass'])->toBe('1');
    foreach ([['cov' => 101], ['cov' => -1], ['cov' => 'abc'], ['canopy' => 'X']] as $change) {
        expect($validator->environment([...['date' => '2026-12-01', 'cov' => 0, 'canopy' => 'U'], ...$change])['pass'])->toBe('0');
    }
    expect($validator->record([...seedlingValidatorRecord(), 'ht' => 'abc'], 'unused')['pass'])->toBe('0');
    expect($validator->record([...seedlingValidatorRecord(), 'status' => 'X'], 'unused')['pass'])->toBe('0');
    expect($validator->recruit([...seedlingValidatorRecord(), 'sprout' => 'X'], '1', 0)['pass'])->toBe('0');
    expect($validator->ring([...seedlingValidatorRecord(), 'trap' => ''])['pass'])->toBe('0');
});

test('completion reuses record research rules and reports all table locations without normalizing input', function () {
    $records = Mockery::mock(FsSeedlingDataCheck::class);
    $recruits = Mockery::mock(FsSeedlingRecruitCheck::class);
    $row = seedlingValidatorRecord();
    $records->shouldReceive('check')->twice()->with($row, 'work-table')->andReturn([
        'pass' => '0', 'datasavenote' => '子葉數不得增加', 'data' => [...$row, 'cotno' => 999],
    ]);
    // 已儲存新增苗不再接受新增時的重號檢查。
    $recruits->shouldNotReceive('check');
    $validator = new SeedlingEntryValidator($records, $recruits);
    expect($validator->record($row, 'work-table')['pass'])->toBe('0');
    $cov = [['date' => '0000-00-00', 'trap' => 7, 'plot' => 2, 'cov' => 0, 'canopy' => 'U']];
    $rings = [['date' => '2026-12-01', 'trap' => 9, 'plot' => 3, 'tag' => '']];
    $errors = $validator->survey($cov, [$row], $rings, 'work-table');
    expect($errors)->toHaveCount(3)
        ->and(array_column($errors, 'type'))->toBe(['environment', 'record', 'ring'])
        ->and($errors[1]['message'])->toContain('樣站 3／小樣區 1／Tag TEST', '子葉數不得增加')
        ->and($row['cotno'])->toBe(0);
});

test('new seedling recruit choices exclude S', function () {
    $records = Mockery::mock(FsSeedlingDataCheck::class);
    $recruits = Mockery::mock(FsSeedlingRecruitCheck::class);
    $records->shouldNotReceive('check');
    $recruits->shouldNotReceive('check');
    $validator = new SeedlingEntryValidator($records, $recruits);
    expect($validator->recruit([...seedlingValidatorRecord(), 'recruit' => 'S'], '2', 0)['pass'])->toBe('0');
});

test('record validation retains actual length and status research rules', function () {
    $validator = new SeedlingEntryValidator(new FsSeedlingDataCheck, new FsSeedlingRecruitCheck);
    $row = [...seedlingValidatorRecord(), 'ht' => -4, 'cotno' => -4, 'leafno' => -4];
    $result = $validator->record($row, 'unused');
    expect($result['pass'])->toBe('0')->and($result['datasavenote'])->toContain('狀態欄需為 G or D');
    $result = $validator->record([...$row, 'leafno' => 3], 'unused');
    expect($result['pass'])->toBe('0')->and($result['datasavenote'])->toContain('子葉數、真葉數需與長度相同');
});

test('new seedling insertion keeps its additional duplicate and sprout checks', function () {
    $records = Mockery::mock(FsSeedlingDataCheck::class);
    $recruits = Mockery::mock(FsSeedlingRecruitCheck::class);
    $row = seedlingValidatorRecord();
    $recruits->shouldReceive('check')->once()->with($row, '2', 4)->andReturn([
        'pass' => '0', 'datasavenote' => '重號或已輸入', 'data' => $row,
    ]);
    $validator = new SeedlingEntryValidator($records, $recruits);
    expect($validator->recruit($row, '2', 4)['datasavenote'])->toBe('重號或已輸入');
});

test('completion runs real shared rules on both work tables without writing data', function (string $entry, string $scenario) {
    $original = config('database.connections.mysql3');
    config(['database.connections.mysql3' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
    Illuminate\Support\Facades\DB::purge('mysql3');
    try {
        $db = Illuminate\Support\Facades\DB::connection('mysql3');
        $tables = ['slcov'.$entry, 'record'.$entry, 'slroll'.$entry, 'seedling_records', 'seedling_stems', 'slrecord'];
        foreach ($tables as $name) {
            $db->getSchemaBuilder()->create($name, function ($table) {
                $table->increments('id');
                foreach (['date', 'trap', 'plot', 'tag', 'mtag', 'csp', 'ht', 'cotno', 'leafno', 'status', 'sprout', 'recruit', 'x', 'y', 'cov', 'canopy', 'census', 'source_id'] as $field) {
                    $table->string($field)->nullable();
                }
            });
        }
        $db->table('slcov'.$entry)->insert(['date' => '2026-12-01', 'trap' => 3, 'plot' => 1, 'cov' => 0, 'canopy' => 'U']);
        $old = [...seedlingValidatorRecord(), 'tag' => 'OLD', 'mtag' => 'OLD', 'source_id' => 1];
        $new = [...seedlingValidatorRecord(), 'id' => 2, 'tag' => 'NEW', 'mtag' => 'NEW', 'recruit' => 'R', 'source_id' => null];
        $db->table('seedling_records')->insert(['tag' => 'OLD', 'cotno' => 0, 'census' => 59]);
        if ($scenario === 'cotyledons increased') {
            $old['cotno'] = 1;
        }
        if ($scenario === 'missing main stem') {
            $new = [...$new, 'tag' => 'NEW.1', 'sprout' => 'TRUE'];
        }
        if ($scenario === 'existing transplanted seedling') {
            $old['recruit'] = 'T';
            $db->table('seedling_stems')->insert(['tag' => 'OLD']);
        }
        if ($scenario === 'grown seedling S') {
            $old = [...$old, 'recruit' => 'S', 'ht' => -2, 'cotno' => -2, 'leafno' => -2];
            $db->table('seedling_stems')->insert(['tag' => 'OLD']);
        }
        if ($scenario === 'grown status S') {
            $old = [...$old, 'status' => 'S', 'ht' => -2, 'cotno' => -2, 'leafno' => -2];
        }
        $db->table('slrecord')->insert($old);
        $db->table('record'.$entry)->insert([$old, $new]);
        if ($scenario === 'duplicate new tag') {
            $db->table('record'.$entry)->insert([...$new, 'id' => 3]);
        }
        $db->table('slroll'.$entry)->insert(['date' => '2026-12-01', 'trap' => 9, 'plot' => 2, 'tag' => 'RING']);
        $snapshot = fn () => array_map(fn ($name) => $db->table($name)->orderBy('id')->get()->toJson(), $tables);
        $before = $snapshot();
        $db->enableQueryLog();
        $db->flushQueryLog();
        $result = (new App\Http\Controllers\Fushan\SeedlingSaveController)->finishnote(
            Illuminate\Http\Request::create('/'), $entry,
        );
        $queries = $db->getQueryLog();
        $db->disableQueryLog();
        expect($result['pass'])->toBe(in_array($scenario, ['valid', 'existing transplanted seedling', 'grown seedling S'], true) ? '1' : '0')
            ->and($snapshot())->toBe($before);
        foreach ($queries as $query) {
            expect(strtolower(ltrim($query['query'])))->toStartWith('select');
        }
        if (!in_array($scenario, ['valid', 'existing transplanted seedling', 'grown seedling S'], true)) {
            $message = ['cotyledons increased' => '子葉數不得增加', 'missing main stem' => '未有主幹資料', 'duplicate new tag' => '重號或已輸入', 'grown status S' => 'status 資料有誤'][$scenario];
            expect(implode(' ', array_column($result['errors'], 'message')))->toContain($message);
        }
    } finally {
        Illuminate\Support\Facades\DB::purge('mysql3');
        config(['database.connections.mysql3' => $original]);
    }
})->with(['1', '2'])->with(['valid', 'existing transplanted seedling', 'grown seedling S', 'grown status S', 'cotyledons increased', 'missing main stem', 'duplicate new tag']);
