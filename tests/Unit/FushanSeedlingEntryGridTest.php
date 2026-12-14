<?php

use App\Http\Controllers\Fushan\SeedlingSaveController;

uses(Tests\TestCase::class);

test('seedling entry errors identify the failing row and field without losing numeric zero', function () {
    $method = new ReflectionMethod(SeedlingSaveController::class, 'entryGridError');
    $controller = new SeedlingSaveController;

    $error = $method->invoke($controller, 21, ['date' => '2026-12-01', 'cov' => 0, 'canopy' => ''], '資料有空白值');
    expect($error)->toMatchArray(['row' => 21, 'field' => 'canopy', 'code' => 'validation']);

    $error = $method->invoke($controller, 3, ['ht' => ''], '<b>長度資料有誤</b>', 'date');
    expect($error)->toMatchArray(['row' => 3, 'field' => 'ht', 'message' => '長度資料有誤']);
});

test('both seedling entries render four separate standard grids and the special dialog', function (string $entry) {
    $html = view('livewire.fushan.seedling-showentry', [
        'entry' => $entry, 'year' => 2026, 'month' => 8, 'census' => 50,
        'user' => '測試者', 'trapOptions' => ['001', '002'], 'selectTrap' => '001',
        'previousTrap' => null, 'nextTrap' => '002', 'entrynote' => '',
        'record' => [['tag' => 'TEST.0']],
    ])->render();

    foreach (['cov', 'data', 'recruit', 'roll'] as $type) {
        expect($html)->toContain('id="fushan-seedling-entry'.$entry.'-'.$type.'-001-grid"');
    }
    expect(substr_count($html, 'data-data-entry-save='))->toBe(7);
    expect($html)->not->toContain('id="fushan-seedling-entry'.$entry.'-cov-001-grid-save-top"');
    expect($html)->toContain('id="seedling-entry-special"')
        ->toContain('id="seedling-entry-recruit" hidden')
        ->toContain('由 O 自動改為 <b>S</b>')
        ->toContain('workspace-content-body--table-width');
})->with(['1', '2']);

test('seedling entry handles a work list without a selected trap', function () {
    $html = view('livewire.fushan.seedling-showentry', [
        'entry' => '1', 'year' => 2026, 'month' => 8, 'census' => 50,
        'user' => '測試者', 'trapOptions' => [], 'selectTrap' => null,
        'previousTrap' => null, 'nextTrap' => null, 'entrynote' => '尚未建立資料', 'record' => null,
    ])->render();

    expect($html)->toContain('尚未建立資料')->not->toContain('data-data-entry-save=');
});

// 僅使用假的工作表，不讀寫研究資料庫。
class SeedlingEntryValidationRows
{
    public static array $rows = [];
    public static function query(): self { return new self; }
    public function orderBy(...$columns): self { return $this; }
    public function get() { return collect(self::$rows); }
}

test('seedling completion reports the shared survey validation result for either entry', function (string $entry, array $errors) {
    SeedlingEntryValidationRows::$rows = [];
    $validator = Mockery::mock(App\Services\Fushan\SeedlingEntryValidator::class);
    $validator->shouldReceive('survey')->once()->withArgs(fn ($cov, $records, $rings, $table) =>
        $cov->isEmpty() && $records->isEmpty() && $rings->isEmpty() && $table === SeedlingEntryValidationRows::class
    )->andReturn($errors);
    app()->instance(App\Services\Fushan\SeedlingEntryValidator::class, $validator);
    $controller = Mockery::mock(SeedlingSaveController::class)->makePartial();
    foreach (['getTableInstanceCov', 'getTableInstance', 'getTableInstanceRoll'] as $method) {
        $controller->shouldReceive($method)->with($entry)->andReturn(SeedlingEntryValidationRows::class);
    }
    $result = $controller->finishnote(Illuminate\Http\Request::create('/'), $entry);
    expect($result['pass'])->toBe($errors === [] ? '1' : '0')
        ->and($result['errors'])->toBe($errors)
        ->and($result['finishnote_type'])->toBe($errors === [] ? 'success' : 'error');
})->with(['1', '2'])->with([[[]], [[['message' => '樣站 3：長度有誤']]]]);
