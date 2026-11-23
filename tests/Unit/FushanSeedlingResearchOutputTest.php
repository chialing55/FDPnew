<?php

use App\Http\Controllers\Fushan\SeedlingController;
use Illuminate\Support\Collection;

function seedlingResearchOutputComparisons(array $censuses): array
{
    $controller = new SeedlingController;
    $method = new ReflectionMethod($controller, 'seedlingSurvivalGrowthComparisons');

    return $method->invoke($controller, new Collection(array_map(
        fn (int $census) => (object) ['census' => $census, 'year' => 2000 + $census, 'month' => 2],
        $censuses
    )));
}

it('uses four latest adjacent intervals plus the selected range comparison', function (): void {
    $comparisons = seedlingResearchOutputComparisons([1, 2, 3, 4, 5, 6, 7]);

    expect(array_map(fn ($comparison) => [
        $comparison['previous']->census,
        $comparison['current']->census,
        $comparison['type'],
    ], $comparisons))->toBe([
        [6, 7, 'recent'],
        [5, 6, 'recent'],
        [4, 5, 'recent'],
        [3, 4, 'recent'],
        [1, 7, 'range'],
    ]);
});

it('does not duplicate the range comparison when only one interval exists', function (): void {
    $comparisons = seedlingResearchOutputComparisons([10, 11]);

    expect($comparisons)->toHaveCount(1)
        ->and($comparisons[0]['previous']->census)->toBe(10)
        ->and($comparisons[0]['current']->census)->toBe(11);
});

it('provides a separate backend method page and link', function (): void {
    $routes = file_get_contents(dirname(__DIR__, 2).'/routes/web_admin_legacy.php');
    $controller = file_get_contents(dirname(__DIR__, 2).'/app/Http/Controllers/Fushan/SeedlingController.php');
    $page = file_get_contents(dirname(__DIR__, 2).'/resources/views/pages/fushan/seedling_research_output.blade.php');
    $item = file_get_contents(dirname(__DIR__, 2).'/resources/views/pages/fushan/partials/seedling_research_output_item.blade.php');
    $methodPage = file_get_contents(dirname(__DIR__, 2).'/resources/views/pages/fushan/seedling_research_output_method.blade.php');

    expect($routes)->toContain("'/research-output/method'")
        ->and($controller)->toContain('foreach ($this->seedlingSurvivalGrowthComparisons($censusRows) as $index => $comparison)')
        ->and($page)->toContain("research-output.method")
        ->and($page)->toContain('圖表計算說明')
        ->and($item)->toContain('前後比較｜')
        ->and($item)->toContain(') 至第')
        ->and($methodPage)->toContain('福山小苗圖表計算說明');
});
