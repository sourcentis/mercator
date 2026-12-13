<?php

use App\Services\Cairn\CairnSelection;

describe('fromArray', function () {
    test('keeps only known types and positive integer ids, drops duplicates, keeps order', function () {
        $selection = CairnSelection::fromArray([
            ['type' => 'flux', 'id' => 40],
            ['type' => 'unknown', 'id' => 1],
            ['type' => 'application', 'id' => 12, 'text' => 'Leak', 'typeLabel' => 'Application'],
            ['type' => 'application', 'id' => '12'],
            ['type' => 'entity', 'id' => 0],
            ['type' => 'entity', 'id' => -3],
            ['type' => 'database', 'id' => 'abc'],
            ['type' => 'module'],
            'garbage',
            ['type' => 'entity', 'id' => '7'],
        ]);

        expect($selection->items())->toBe([
            ['type' => 'flux', 'id' => 40],
            ['type' => 'application', 'id' => 12],
            ['type' => 'entity', 'id' => 7],
        ]);
    });

    test('an empty array gives an empty selection', function () {
        expect(CairnSelection::fromArray([])->isEmpty())->toBeTrue();
    });
});

describe('fromContent', function () {
    test('returns an empty selection for invalid or foreign content', function (?string $content) {
        expect(CairnSelection::fromContent($content)->isEmpty())->toBeTrue();
    })->with([
        'null' => [null],
        'empty string' => [''],
        'invalid JSON' => ['{not json'],
        'mxGraph XML' => ['<GraphDataModel></GraphDataModel>'],
        'other version' => ['{"version":2,"view":"application","selection":[{"type":"application","id":1}]}'],
        'other view' => ['{"version":1,"view":"network","selection":[{"type":"application","id":1}]}'],
        'selection not an array' => ['{"version":1,"view":"application","selection":"x"}'],
        'JSON scalar' => ['42'],
    ]);

    test('round-trips through toContent()', function () {
        $selection = CairnSelection::fromArray([
            ['type' => 'application', 'id' => 12],
            ['type' => 'flux', 'id' => 40],
        ]);

        expect($selection->toContent())
            ->toBe('{"version":1,"view":"application","selection":[{"type":"application","id":12},{"type":"flux","id":40}]}')
            ->and(CairnSelection::fromContent($selection->toContent())->items())->toBe($selection->items());
    });

    test('normalizes the stored selection as well', function () {
        $selection = CairnSelection::fromContent(
            '{"version":1,"view":"application","selection":[{"type":"application","id":1,"text":"x"},{"type":"application","id":1},{"type":"bad","id":2}]}'
        );

        expect($selection->items())->toBe([['type' => 'application', 'id' => 1]]);
    });
});
