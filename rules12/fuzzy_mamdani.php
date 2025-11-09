<?php
/**
 * Fuzzy Mamdani iPhone Recommendation - Extended Rule Base
 */

function getFuzzySets()
{
    return [
        'seri' => [
            'lama' => [
                'label' => 'Seri Lama',
                'range' => [0, 10],
                'membership' => function ($x) {
                    if ($x <= 0) return 1;
                    elseif ($x >= 5) return 0;
                    else return (5 - $x) / 5;
                }
            ],
            'baru' => [
                'label' => 'Seri Baru',
                'range' => [0, 10],
                'membership' => function ($x) {
                    if ($x <= 5) return 0;
                    elseif ($x >= 10) return 1;
                    else return ($x - 5) / 5;
                }
            ]
        ],
        'kondisi' => [
            'buruk' => [
                'label' => 'Buruk',
                'range' => [0, 10],
                'membership' => function ($x) {
                    if ($x <= 0) return 1;
                    elseif ($x >= 4) return 0;
                    else return (4 - $x) / 4;
                }
            ],
            'cukup' => [
                'label' => 'Cukup',
                'range' => [0, 10],
                'membership' => function ($x) {
                    if ($x <= 3 || $x >= 8) return 0;
                    elseif ($x == 5) return 1;
                    elseif ($x < 5) return ($x - 3) / (5 - 3);
                    else return (8 - $x) / (8 - 5);
                }
            ],
            'baik' => [
                'label' => 'Baik',
                'range' => [0, 10],
                'membership' => function ($x) {
                    if ($x <= 6) return 0;
                    elseif ($x >= 10) return 1;
                    else return ($x - 6) / (10 - 6);
                }
            ]
        ],
        'storage' => [
            'kecil' => [
                'label' => 'Kecil',
                'range' => [32, 512],
                'membership' => function ($x) {
                    if ($x <= 32) return 1;
                    elseif ($x >= 128) return 0;
                    else return (128 - $x) / (128 - 32);
                }
            ],
            'sedang' => [
                'label' => 'Sedang',
                'range' => [32, 512],
                'membership' => function ($x) {
                    if ($x <= 64 || $x >= 256) return 0;
                    elseif ($x == 128) return 1;
                    elseif ($x < 128) return ($x - 64) / (128 - 64);
                    else return (256 - $x) / (256 - 128);
                }
            ],
            'besar' => [
                'label' => 'Besar',
                'range' => [32, 512],
                'membership' => function ($x) {
                    if ($x <= 128) return 0;
                    elseif ($x >= 512) return 1;
                    else return ($x - 128) / (512 - 128);
                }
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
    $rules = [];

    // Kombinasi logis fuzzy rules
    $rules['sangat_tinggi'] = min($fuzzy['seri']['baru'], $fuzzy['kondisi']['baik'], $fuzzy['storage']['besar']);
    $rules['tinggi1'] = min($fuzzy['seri']['baru'], $fuzzy['kondisi']['baik'], $fuzzy['storage']['sedang']);
    $rules['tinggi2'] = min($fuzzy['seri']['baru'], $fuzzy['kondisi']['cukup'], $fuzzy['storage']['besar']);
    $rules['sedang1'] = min($fuzzy['seri']['lama'], $fuzzy['kondisi']['baik'], $fuzzy['storage']['besar']);
    $rules['sedang2'] = min($fuzzy['seri']['baru'], $fuzzy['kondisi']['buruk'], $fuzzy['storage']['besar']);
    $rules['sedang3'] = min($fuzzy['seri']['lama'], $fuzzy['kondisi']['cukup'], $fuzzy['storage']['besar']);
    $rules['rendah1'] = min($fuzzy['seri']['lama'], $fuzzy['kondisi']['buruk'], $fuzzy['storage']['kecil']);
    $rules['rendah2'] = min($fuzzy['seri']['lama'], $fuzzy['kondisi']['buruk'], $fuzzy['storage']['sedang']);
    $rules['rendah3'] = min($fuzzy['seri']['lama'], $fuzzy['kondisi']['baik'], $fuzzy['storage']['kecil']);
    $rules['rendah4'] = min($fuzzy['seri']['baru'], $fuzzy['kondisi']['buruk'], $fuzzy['storage']['kecil']);
    $rules['sangat_rendah'] = min($fuzzy['seri']['lama'], $fuzzy['kondisi']['buruk'], $fuzzy['storage']['kecil']);

    // Gabungkan output berdasarkan label (max untuk agregasi)
    return [
        'sangat_rendah' => $rules['sangat_rendah'],
        'rendah' => max($rules['rendah1'], $rules['rendah2'], $rules['rendah3'], $rules['rendah4']),
        'sedang' => max($rules['sedang1'], $rules['sedang2'], $rules['sedang3']),
        'tinggi' => max($rules['tinggi1'], $rules['tinggi2']),
        'sangat_tinggi' => $rules['sangat_tinggi']
    ];
}

function defuzzifikasi($rules)
{
    // Representasi crisp output (dalam juta rupiah)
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
