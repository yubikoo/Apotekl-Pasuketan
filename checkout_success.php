<?php
require 'config.php';

$data = $_SESSION['last_checkout'] ?? null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Checkout Berhasil - Apotek</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<div class="navbar">
    <span>Apotek Pasuketanerhana</span>
    <span style="float:right;">
        <a href="index.php">Katalog</a>
    </span>
</div>

<div class="container">
    <h2>Checkout Berhasil</h2>

    <?php if (!$data): ?>
        <p>Tidak ada data transaksi.</p>
        <a href="index.php" class="button">Kembali ke katalog</a>
    <?php else: ?>
        <p>Terima kasih, pesanan kamu sudah tercatat.</p>
        <p><strong>ID Transaksi:</strong> <?= $data['transaksi_id'] ?></p>
        <p><strong>Total:</strong> Rp <?= number_format($data['total'], 0, ',', '.') ?></p>
    <?php if (!empty($data['catatan'])): ?>
        <p><strong>Catatan:</strong> <?= htmlspecialchars($data['catatan']) ?></p>
    <?php endif; ?>

        <h3>Detail Pesanan</h3>
        <table class="table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Obat</th>
                    <th>Harga</th>
                    <th>Qty</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($data['items'] as $i => $item): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= htmlspecialchars($item['nama']) ?></td>
                    <td>Rp <?= number_format($item['harga'], 0, ',', '.') ?></td>
                    <td><?= $item['qty'] ?></td>
                    <td>Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <a href="index.php" class="button">Kembali ke katalog</a>
    <?php endif; ?>
</div>

</body>
</html>
