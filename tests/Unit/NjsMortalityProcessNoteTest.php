<?php

use App\Support\MarkdownDocument;
use Tests\TestCase;

uses(TestCase::class);

it('renders the data manager guide as the process note page', function (): void {
    $document = MarkdownDocument::read('docs/data-management/research/nanjenshan/mortality/data-manager-guide.md');
    $html = implode('', array_column($document['sections'], 'html'));

    expect(count($document['sections']))->toBeGreaterThan(3)
        ->and($document['intro'])->not->toContain('<h1')->not->toContain('文件維護日期')
        ->and($html)->toContain('<table class="tablesorter">')->toContain('A&lt;1')
        ->toContain('href="'.route('admin.nanjenshan.mortality.cleaning', absolute: false).'"')->not->toContain('**');

    // 文件內的錨點連結都有對應的標題。
    preg_match_all('/href="#([^"]+)"/', $html, $links);
    preg_match_all('/<h[34] id="([^"]+)"/', $html, $ids);
    expect($links[1])->not->toBeEmpty()
        ->and(array_diff(array_map('urldecode', $links[1]), $ids[1], array_column($document['sections'], 'id')))->toBe([]);
});

it('limits the process note page to administrators', function (): void {
    expect(app('router')->getRoutes()->getByName('admin.nanjenshan.mortality.process.note')->gatherMiddleware())->toContain('admin');
});
