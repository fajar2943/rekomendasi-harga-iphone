<?php
include 'fuzzy_mamdani.php';

$hasil = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hasil = rekomendasiHarga($_POST['seri'], $_POST['kondisi'], $_POST['storage']);
}

$seriChart = generateFuzzyChartData('seri');
$kondisiChart = generateFuzzyChartData('kondisi');
$storageChart = generateFuzzyChartData('storage');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Fuzzy Mamdani iPhone</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<div class="container">
    <h2>📱 Rekomendasi Harga iPhone (Fuzzy Mamdani)</h2>

    <form method="POST">
        <label>Seri iPhone (0 = lama, 10 = terbaru):</label>
        <input type="number" name="seri" min="0" max="10" required>

        <label>Kondisi iPhone (0 = buruk, 10 = sangat baik):</label>
        <input type="number" name="kondisi" min="0" max="10" required>

        <label>Storage (GB):</label>
        <input type="number" name="storage" min="32" max="512" step="32" required>

        <button type="submit">Hitung</button>
    </form>

    <?php if ($hasil): ?>
        <div class="result">
            <h3>Hasil Rekomendasi</h3>
            <p><strong>Perkiraan Harga:</strong> Rp <?= number_format($hasil['harga'] * 1_000_000, 0, ',', '.') ?></p>
            <pre><?= json_encode($hasil['rules'], JSON_PRETTY_PRINT); ?></pre>
        </div>
    <?php endif; ?>

    <hr>
    <h3>Visualisasi Himpunan Fuzzy</h3>
    <canvas id="seriChart"></canvas>
    <canvas id="kondisiChart"></canvas>
    <canvas id="storageChart"></canvas>
</div>

<script>
const seriData = <?= json_encode($seriChart); ?>;
const kondisiData = <?= json_encode($kondisiChart); ?>;
const storageData = <?= json_encode($storageChart); ?>;

function createChart(canvasId, datasets, title) {
    const ctx = document.getElementById(canvasId).getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            datasets: datasets.map(ds => ({
                label: ds.label,
                data: ds.data,
                borderWidth: 2,
                tension: 0.3
            }))
        },
        options: {
            responsive: true,
            plugins: {
                title: {
                    display: true,
                    text: title
                }
            },
            scales: {
                x: { type: 'linear', title: { display: true, text: 'Nilai (x)' } },
                y: { min: 0, max: 1, title: { display: true, text: 'μ(x)' } }
            }
        }
    });
}

createChart('seriChart', seriData, 'Fungsi Keanggotaan - Seri iPhone');
createChart('kondisiChart', kondisiData, 'Fungsi Keanggotaan - Kondisi iPhone');
createChart('storageChart', storageData, 'Fungsi Keanggotaan - Storage iPhone');
</script>
</body>
</html>
