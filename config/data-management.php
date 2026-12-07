<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Project feature access
    |--------------------------------------------------------------------------
    |
    | Supported values:
    | - scope: users with the project site + module scope
    | - admin: project-scoped administrators only
    | - disabled: hidden from navigation and unavailable by URL
    |
    */
    'features' => [
        'fushan' => [
            'geo-tree-survey' => ['download' => 'scope'],
            'mortality' => ['download' => 'scope'],
            'seedling' => ['download' => 'scope'],
            'seedling-experiment' => ['download' => 'scope'],
            'seeds' => ['download' => 'scope'],
        ],
        'hapen' => [
            'tree' => ['download' => 'disabled'],
        ],
        'nanjenshan' => [
            'mortality' => ['download' => 'scope'],
            'seedling' => ['download' => 'scope'],
        ],
        'peitungyen' => [
            'tree' => ['download' => 'disabled'],
        ],
    ],
];
