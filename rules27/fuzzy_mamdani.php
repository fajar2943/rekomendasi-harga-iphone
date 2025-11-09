<?php
/**
 * Fuzzy Mamdani iPhone Recommendation - Full Rule Base (27 rules)
 * By Fajar Lintang x GPT-5
 */

function getFuzzySets()
{
    return [
        'seri' => [
            'lama' => [
                'label' => 'Seri Lama',
                'range' => [0, 10],
                'membership' => fn($x) => $x <= 3 ? 1 : ($x >= 5 ? 0 : (5 - $x) / 2)
            ],
            'sedang' => [
                'label' => 'Seri Sedang',
                'range' => [0, 10],
                'membership' => fn($x) => ($x <= 3 || $x >= 8) ? 0 : ($x <= 5 ? ($x - 3) / 2 : (8 - $x) / 3)
            ],
            'baru' => [
                'label' => 'Seri Baru',
                'range' => [0, 10],
                'membership' => fn($x) => $x <= 6 ? 0 : ($x >= 10 ? 1 : ($x - 6) / 4)
            ]
        ],
        'kondisi' => [
            'buruk' => [
                'label' => 'Buruk',
                'range' => [0, 10],
                'membership' => fn($x) => $x <= 3 ? 1 : ($x >= 5 ? 0 : (5 - $x) / 2)
            ],
            'cukup' => [
                'label' => 'Cukup',
                'range' => [0, 10],
                'membership' => fn($x) => ($x <= 3 || $x >= 8) ? 0 : ($x <= 5 ? ($x - 3) / 2 : (8 - $x) / 3)
            ],
            'baik' => [
                'label' => 'Baik',
                'range' => [0, 10],
                'membership' => fn($x) => $x <= 6 ? 0 : ($x >= 10 ? 1 : ($x - 6) / 4)
            ]
        ],
        'storage' => [
            'kecil' => [
                'label' => 'Kecil',
                'range' => [32, 512],
                'membership' => fn($x) => $x <= 64 ? 1 : ($x >= 128 ? 0 : (128 - $x) / 64)
            ],
            'sedang' => [
                'label' => 'Sedang',
                'range' => [32, 512],
                'membership' => fn($x) => ($x <= 64 || $x >= 256) ? 0 : ($x <= 128 ? ($x - 64) / 64 : (256 - $x) / 128)
            ],
            'besar' => [
                'label' => 'Besar',
                'range' => [32, 512],
                'membership' => fn($x) => $x <= 128 ? 0 : ($x >= 512 ? 1 : ($x - 128) / (512 - 128))
            ]
        ]
    ];
}

function fuzzifikasi($seri, $kondisi, $storage)
{
    $sets = getFuzzySets();
    $fuzzy = [];

    foreach ($sets as $varName => $groups) {
        foreach ($groups as $label => $info) {
            $μ = $info['membership'](
                $varName === 'seri' ? $seri :
                ($varName === 'kondisi' ? $kondisi : $storage)
            );
            $fuzzy[$varName][$label] = round($μ, 3);
        }
    }

    return $fuzzy;
}

function inferensi($fuzzy)
{
    $ruleMap = [
        // SERI LAMA
        ['lama','buruk','kecil','sangat_rendah'],
        ['lama','buruk','sedang','rendah'],
        ['lama','buruk','besar','rendah'],
        ['lama','cukup','kecil','rendah'],
        ['lama','cukup','sedang','sedang'],
        ['lama','cukup','besar','sedang'],
        ['lama','baik','kecil','sedang'],
        ['lama','baik','sedang','sedang'],
        ['lama','baik','besar','tinggi'],

        // SERI SEDANG
        ['sedang','buruk','kecil','rendah'],
        ['sedang','buruk','sedang','rendah'],
        ['sedang','buruk','besar','sedang'],
        ['sedang','cukup','kecil','sedang'],
        ['sedang','cukup','sedang','sedang'],
        ['sedang','cukup','besar','tinggi'],
        ['sedang','baik','kecil','sedang'],
        ['sedang','baik','sedang','tinggi'],
        ['sedang','baik','besar','tinggi'],

        // SERI BARU
        ['baru','buruk','kecil','sedang'],
        ['baru','buruk','sedang','sedang'],
        ['baru','buruk','besar','tinggi'],
        ['baru','cukup','kecil','sedang'],
        ['baru','cukup','sedang','tinggi'],
        ['baru','cukup','besar','tinggi'],
        ['baru','baik','kecil','tinggi'],
        ['baru','baik','sedang','sangat_tinggi'],
        ['baru','baik','besar','sangat_tinggi']
    ];

    $output = [
        'sangat_rendah' => 0,
        'rendah' => 0,
        'sedang' => 0,
        'tinggi' => 0,
        'sangat_tinggi' => 0
    ];

    foreach ($ruleMap as $rule) {
        [$s, $k, $st, $out] = $rule;
        $μ = min($fuzzy['seri'][$s], $fuzzy['kondisi'][$k], $fuzzy['storage'][$st]);
        $output[$out] = max($output[$out], $μ);
    }

    return $output;
}

function defuzzifikasi($rules)
{
    $z = [
        'sangat_rendah' => 3,
        'rendah' => 7,
        'sedang' => 10,
        'tinggi' => 15,
        'sangat_tinggi' => 20
    ];

    $num = 0; $den = 0;
    foreach ($rules as $key => $μ) {
        $num += $μ * $z[$key];
        $den += $μ;
    }

    return $den == 0 ? 0 : $num / $den;
}

function rekomendasiHarga($seri, $kondisi, $storage)
{
    $fuzzy = fuzzifikasi($seri, $kondisi, $storage);
    $rules = inferensi($fuzzy);
    $harga = defuzzifikasi($rules);
    return [
        'fuzzy' => $fuzzy,
        'rules' => $rules,
        'harga' => $harga
    ];
}

function generateFuzzyChartData($variable)
{
    $sets = getFuzzySets();
    $data = [];

    if (!isset($sets[$variable])) return [];

    foreach ($sets[$variable] as $label => $info) {
        $range = $info['range'];
        $points = [];
        for ($x = $range[0]; $x <= $range[1]; $x += ($range[1] - $range[0]) / 25) {
            $μ = $info['membership']($x);
            $points[] = ['x' => round($x, 2), 'y' => round($μ, 2)];
        }
        $data[] = [
            'label' => $info['label'],
            'data' => $points
        ];
    }

    return $data;
}
?>
