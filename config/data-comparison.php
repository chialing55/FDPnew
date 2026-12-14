<?php

return [
    'tree' => [
        'keyFields' => ['stemid'],
        'requiredFields' => ['date'],
        'sortFields' => ['qx' => 'number', 'qy' => 'number', 'sqx' => 'number', 'sqy' => 'number', 'stemid' => 'text'],
        'displayColumns' => [
            ['label' => '樣方', 'fields' => ['qx', 'qy'], 'format' => 'coordinates'],
            ['label' => '小樣區', 'fields' => ['sqx', 'sqy'], 'format' => 'coordinates'],
            ['label' => 'stemid', 'fields' => ['stemid']],
        ],
    ],
    'fushan_seedling' => [
        'environment' => [
            'label' => '環境資料', 'tables' => ['slcov1', 'slcov2'],
            'keyFields' => ['trap', 'plot'], 'requiredFields' => ['date'],
            'sortFields' => ['trap' => 'number', 'plot' => 'number'],
            'normalization' => 'legacy-loose',
            'compareColumns' => ['year' => '年', 'month' => '月', 'date' => '日期', 'cov' => '覆蓋度', 'canopy' => '樣區上方光度', 'note' => 'Note'],
        ],
        'record' => [
            'label' => '小苗調查資料（含新增苗）', 'tables' => ['record1', 'record2'],
            'keyFields' => ['tag'], 'requiredFields' => ['date'],
            'sortFields' => ['trap' => 'number', 'plot' => 'number', 'tag' => 'text'],
            'normalization' => 'legacy-loose',
            'compareColumns' => [
                'census' => '調查次數', 'year' => '年', 'month' => '月', 'date' => '日期',
                'trap' => '樣站', 'plot' => '小樣區', 'tag' => 'Tag', 'mtag' => '主幹號碼',
                'csp' => '種類', 'ht' => '長度', 'cotno' => '子葉數', 'leafno' => '真葉數',
                'ind' => '個體', 'note' => 'Note', 'recruit' => '新增', 'status' => '狀態',
                'sprout' => '萌櫱', 'x' => 'X', 'y' => 'Y', 'alternote' => '特殊修改',
            ],
        ],
        'ring' => [
            'label' => '撿到環', 'tables' => ['slroll1', 'slroll2'],
            'keyFields' => ['tag'], 'requiredFields' => ['date'],
            'sortFields' => ['trap' => 'number', 'plot' => 'number', 'tag' => 'text'],
            'normalization' => 'legacy-loose',
            // 保留既有研究範圍：撿到環的 Note 不列入比較。
            'compareColumns' => ['date' => '日期', 'trap' => '樣站', 'plot' => '小樣區', 'tag' => 'Tag'],
        ],
    ],
    'seedlingDisplayColumns' => [
        ['label' => '資料類型', 'fields' => ['type']],
        ['label' => '樣站', 'fields' => ['trap']],
        ['label' => '小樣區', 'fields' => ['plot']],
        ['label' => 'Tag', 'fields' => ['tag']],
    ],
];
