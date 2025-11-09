<?php
/**
 * Fuzzy Mamdani untuk rekomendasi harga iPhone bekas
 * Input: seri (0–10), kondisi (0–10), storage (GB)
 * Output: harga (dalam juta)
 */

function fuzzifikasi($seri, $kondisi, $storage)
{
    // Fuzzy membership function sederhana (contoh)
    return [
        'seri' => [
            'lama' => max(0, min(1, (5 - $seri) / 5)),
            'baru' => max(0, min(1, ($seri - 5) / 5))
        ],
        'kondisi' => [
            'buruk' => max(0, min(1, (5 - $kondisi) / 5)),
            'baik' => max(0, min(1, ($kondisi - 5) / 5))
        ],
        'storage' => [
            'kecil' => max(0, min(1, (128 - $storage) / 128)),
            'besar' => max(0, min(1, ($storage - 128) / 128))
        ]
    ];
}

function inferensi($fuzzy)
{
    $rules = [];

    // Contoh rule base:
    // Jika seri baru DAN kondisi baik DAN storage besar → harga tinggi
    $rules['tinggi'] = min($fuzzy['seri']['baru'], $fuzzy['kondisi']['baik'], $fuzzy['storage']['besar']);

    // Jika seri lama DAN kondisi buruk DAN storage kecil → harga rendah
    $rules['rendah'] = min($fuzzy['seri']['lama'], $fuzzy['kondisi']['buruk'], $fuzzy['storage']['kecil']);

    // Jika seri baru DAN kondisi buruk → harga sedang
    $rules['sedang1'] = min($fuzzy['seri']['baru'], $fuzzy['kondisi']['buruk']);

    // Jika seri lama DAN kondisi baik → harga sedang
    $rules['sedang2'] = min($fuzzy['seri']['lama'], $fuzzy['kondisi']['baik']);

    // Gabungkan aturan sedang
    $rules['sedang'] = max($rules['sedang1'], $rules['sedang2']);

    return $rules;
}

function defuzzifikasi($rules)
{
    // Representasi output crisp
    $z_rendah = 5;  // juta
    $z_sedang = 10; // juta
    $z_tinggi = 20; // juta

    $μ_rendah = $rules['rendah'];
    $μ_sedang = $rules['sedang'];
    $μ_tinggi = $rules['tinggi'];

    $numerator = ($μ_rendah * $z_rendah) + ($μ_sedang * $z_sedang) + ($μ_tinggi * $z_tinggi);
    $denominator = ($μ_rendah + $μ_sedang + $μ_tinggi);

    return $denominator == 0 ? 0 : $numerator / $denominator;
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
?>
