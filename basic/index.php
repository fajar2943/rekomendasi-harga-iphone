<?php include 'fuzzy_mamdani.php'; ?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekomendasi Harga iPhone - Fuzzy Mamdani</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h2>💡 Rekomendasi Harga iPhone (Fuzzy Mamdani)</h2>

        <form method="POST">
            <label>Seri iPhone (0 = lama, 10 = terbaru):</label>
            <input type="number" name="seri" min="0" max="10" step="1" required>

            <label>Kondisi iPhone (0 = buruk, 10 = sangat baik):</label>
            <input type="number" name="kondisi" min="0" max="10" step="1" required>

            <label>Storage (GB):</label>
            <input type="number" name="storage" min="32" max="512" step="32" required>

            <button type="submit">Hitung Rekomendasi</button>
        </form>

        <?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
            <?php
                $seri = $_POST['seri'];
                $kondisi = $_POST['kondisi'];
                $storage = $_POST['storage'];
                $hasil = rekomendasiHarga($seri, $kondisi, $storage);
            ?>

            <div class="result">
                <h3>Hasil Rekomendasi</h3>
                <p><strong>Perkiraan Harga:</strong> Rp <?= number_format($hasil['harga'] * 1_000_000, 0, ',', '.') ?></p>

                <table border="1" cellpadding="5">
                    <tr>
                        <th>Variabel</th>
                        <th>Fuzzy Value</th>
                    </tr>
                    <tr>
                        <td>Seri</td>
                        <td><?= json_encode($hasil['fuzzy']['seri']) ?></td>
                    </tr>
                    <tr>
                        <td>Kondisi</td>
                        <td><?= json_encode($hasil['fuzzy']['kondisi']) ?></td>
                    </tr>
                    <tr>
                        <td>Storage</td>
                        <td><?= json_encode($hasil['fuzzy']['storage']) ?></td>
                    </tr>
                </table>

                <h4>Rule Activation</h4>
                <pre><?php print_r($hasil['rules']); ?></pre>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
