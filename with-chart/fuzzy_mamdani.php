<?php
/**
 * Fuzzy Mamdani untuk rekomendasi harga iPhone bekas
 * Modular + data grafik untuk Chart.js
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
                'label' => 'Kondisi Buruk',
                'range' => [0, 10],
                'membership' => function ($x) {
                    if ($x <= 0) return 1;
                    elseif ($x >= 5) return 0;
                    else return (5 - $x) / 5;
                }
            ],
            'baik' => [
                'label' => 'Kondisi Baik',
                'range' => [0, 10],
                'membership' => function ($x) {
                    if ($x <= 5) return 0;
                    elseif ($x >= 10) return 1;
                    else return ($x - 5) / 5;
                }
            ]
        ],
        'storage' => [
            'kecil' => [
                'label' => 'Storage Kecil',
                'range' => [32, 512],
                'membership' => function ($x) {
                    if ($x <= 32) return 1;
                    elseif ($x >= 128) return 0;
                    else return (128 - $x) / (128 - 32);
                }
            ],
            'besar' => [
                'label' => 'Storage Besar',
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

    $rules['tinggi'] = min($fuzzy['seri']['baru'], $fuzzy['kondisi']['baik'], $fuzzy['storage']['besar']);
    $rules['rendah'] = min($fuzzy['seri']['lama'], $fuzzy['kondisi']['buruk'], $fuzzy['storage']['kecil']);

    $rules['sedang1'] = min($fuzzy['seri']['baru'], $fuzzy['kondisi']['buruk']);
    $rules['sedang2'] = min($fuzzy['seri']['lama'], $fuzzy['kondisi']['baik']);

    $rules['sedang'] = max($rules['sedang1'], $rules['sedang2']); //gabungkan aturan sedang
    return $rules;
}

function defuzzifikasi($rules)
{
    $z = ['rendah' => 5, 'sedang' => 10, 'tinggi' => 20]; //5jt, 10jt, 20jt
    $μ_r = $rules['rendah'];
    $μ_s = $rules['sedang'];
    $μ_t = $rules['tinggi'];

    $num = ($μ_r * $z['rendah']) + ($μ_s * $z['sedang']) + ($μ_t * $z['tinggi']);
    $den = ($μ_r + $μ_s + $μ_t);
    return $den == 0 ? 0 : $num / $den;
}

function rekomendasiHarga($seri, $kondisi, $storage)
{
    $fuzzy = fuzzifikasi($seri, $kondisi, $storage);
    $rules = inferensi($fuzzy);
    $harga = defuzzifikasi($rules);
    return ['fuzzy' => $fuzzy, 'rules' => $rules, 'harga' => $harga];
}

// 🔹 Fungsi untuk membuat titik-titik data ke Chart.js
function generateFuzzyChartData($variable)
{
    $sets = getFuzzySets();
    $data = [];

    if (!isset($sets[$variable])) return [];

    foreach ($sets[$variable] as $label => $info) {
        $range = $info['range'];
        $points = [];
        for ($x = $range[0]; $x <= $range[1]; $x += ($range[1] - $range[0]) / 20) {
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
