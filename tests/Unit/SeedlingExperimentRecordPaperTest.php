<?php

use App\Services\Fushan\SeedlingExperimentRecordPaperExporter;

function seedlingExperimentRecordPaperForeignKey(string $status): string
{
    $exporter = (new ReflectionClass(SeedlingExperimentRecordPaperExporter::class))
        ->newInstanceWithoutConstructor();
    $method = new ReflectionMethod($exporter, 'recordForeignKey');

    return $method->invoke($exporter, $status);
}

it('uses the previous record while the survey is not completed', function (string $status): void {
    expect(seedlingExperimentRecordPaperForeignKey($status))
        ->toBe('batch_items.previous_record_id');
})->with(['prepared', 'in_progress']);

it('uses the current record after the survey is completed', function (): void {
    expect(seedlingExperimentRecordPaperForeignKey('completed'))
        ->toBe('batch_items.record_id');
});

it('carries previous A and D into the record paper Status column', function (string $status, string $expected): void {
    $exporter = (new ReflectionClass(SeedlingExperimentRecordPaperExporter::class))
        ->newInstanceWithoutConstructor();
    $method = new ReflectionMethod($exporter, 'displayedStatus');

    expect($method->invoke($exporter, $status))->toBe($expected);
})->with([
    'alive is retained' => ['A', 'A'],
    'dead is retained' => ['D', 'D'],
    'gone is blank' => ['G', ''],
]);

it('uses Treatment and the greenhouse title in greenhouse record paper', function (): void {
    $exporter = (new ReflectionClass(SeedlingExperimentRecordPaperExporter::class))
        ->newInstanceWithoutConstructor();
    $method = new ReflectionMethod($exporter, 'worksheetXml');
    $xml = $method->invoke($exporter, [(object) [
        'plot_code' => 'ECSL',
        'individual_no' => 'M10',
        'species_name' => '香楠',
        'length' => 7.5,
        'leaf_count' => 4,
        'status' => 'A',
        'note' => null,
    ]], '2026-11', 'greenhouse');

    expect($xml)
        ->toContain('Treatment')
        ->toContain('溫室實驗 2026-11')
        ->toContain('ECSL')
        ->not->toContain('地被小苗試驗 2026-11');
});

it('numbers each printed page from 1 to 49 and inserts manual page breaks', function (string $experimentCode): void {
    $exporter = (new ReflectionClass(SeedlingExperimentRecordPaperExporter::class))
        ->newInstanceWithoutConstructor();
    $method = new ReflectionMethod($exporter, 'worksheetXml');
    $records = collect(range(1, 50))->map(fn (int $number): object => (object) [
        'plot_code' => $experimentCode === 'greenhouse' ? 'ECSL' : 'GM001-DR',
        'individual_no' => (string) $number,
        'species_name' => '香楠',
        'length' => null,
        'leaf_count' => null,
        'status' => 'A',
        'note' => null,
    ])->all();

    $xml = $method->invoke($exporter, $records, '2026-11', $experimentCode);

    expect($xml)
        ->toContain('<t xml:space="preserve">行</t>')
        ->toContain('<c r="A50" s="2" t="n"><v>49</v></c>')
        ->toContain('<c r="A51" s="2" t="n"><v>1</v></c>')
        ->toContain('<rowBreaks count="1" manualBreakCount="1"><brk id="50"');
})->with(['groundcover_phase2', 'greenhouse']);

it('writes worksheet elements in the order required by Excel', function (): void {
    $exporter = (new ReflectionClass(SeedlingExperimentRecordPaperExporter::class))
        ->newInstanceWithoutConstructor();
    $method = new ReflectionMethod($exporter, 'worksheetXml');
    $records = collect(range(1, 50))->map(fn (int $number): object => (object) [
        'plot_code' => 'GM001-DR',
        'individual_no' => (string) $number,
        'species_name' => '香楠',
        'length' => null,
        'leaf_count' => null,
        'status' => 'A',
        'note' => null,
    ])->all();

    $xml = $method->invoke($exporter, $records, '2026-11', 'groundcover_phase2');
    $document = new DOMDocument;

    expect($document->loadXML($xml))->toBeTrue();

    $elements = [];
    foreach ($document->documentElement->childNodes as $node) {
        if ($node instanceof DOMElement) {
            $elements[] = $node->localName;
        }
    }

    expect($elements)->toBe([
        'sheetPr',
        'dimension',
        'sheetViews',
        'sheetFormatPr',
        'cols',
        'sheetData',
        'autoFilter',
        'pageMargins',
        'pageSetup',
        'headerFooter',
        'rowBreaks',
    ]);
});
