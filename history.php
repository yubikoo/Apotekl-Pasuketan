<?php
require 'config.php';

// Hanya customer yang boleh lihat histori
if (!isset($_SESSION['customer_id'])) {
    header('Location: customer_login.php');
    exit;
}

$customerId   = $_SESSION['customer_id'];
$customerName = $_SESSION['customer_name'] ?? 'Customer';

// ambil data customer untuk alamat & no hp
$custStmt = $pdo->prepare("SELECT alamat, no_hp FROM customers WHERE id = ?");
$custStmt->execute([$customerId]);
$custData = $custStmt->fetch(PDO::FETCH_ASSOC);

$customerAlamat = $custData['alamat'] ?? '-';
$customerPhone  = $custData['no_hp'] ?? '-';

// ambil semua transaksi milik customer ini
$stmt = $pdo->prepare("
    SELECT *
    FROM transaksi
    WHERE customer_id = ?
    ORDER BY created_at DESC
");
$stmt->execute([$customerId]);
$transaksiList = $stmt->fetchAll(PDO::FETCH_ASSOC);

// siapkan statement detail sekali saja
$detailStmt = $pdo->prepare("
    SELECT d.*, o.nama_obat
    FROM detail_transaksi d
    JOIN obat o ON d.obat_id = o.id
    WHERE d.transaksi_id = ?
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Riwayat Belanja - Apotek</title>
    <link rel="stylesheet" href="assets/style.css?v=9">
</head>
<body>

<nav class="navbar">
    <div class="navbar-inner">
        <a href="index.php" class="nav-logo">
            <div class="nav-logo-icon">💊</div>
            <div class="nav-logo-text">
                <span class="nav-logo-title">Apotek Pasuketan</span>
                <span class="nav-logo-subtitle">Sehat untuk keluarga</span>
            </div>
        </a>

        <div class="nav-links">
            <a href="index.php" class="nav-link">Katalog</a>
            <a href="cart.php" class="nav-link">Keranjang</a>
            <a href="customer_dashboard.php" class="nav-link">Kembali</a>
        </div>
    </div>
</nav>

<div class="container history-page">

    <!-- HEADER -->
    <div class="history-header">
        <div>
            <span class="history-badge">Riwayat Transaksi</span>
            <h1 class="history-title">Riwayat Belanja</h1>
            <p class="history-subtitle">
                Semua transaksi yang pernah kamu lakukan di Apotek Pasuketanerhana.
                Kamu bisa melihat detail pesanan, status, dan catatan pengiriman.
            </p>
        </div>

        <div class="history-customer-card">
            <div class="hc-label">Customer</div>
            <div class="hc-name"><?= htmlspecialchars($customerName) ?></div>
            <div class="hc-info">
                <div><strong>Alamat:</strong> <?= htmlspecialchars($customerAlamat) ?></div>
                <div><strong>No. Telepon:</strong> <?= htmlspecialchars($customerPhone) ?></div>
            </div>
        </div>
    </div>

    <?php if (!$transaksiList): ?>

        <div class="history-empty-card">
            <div class="empty-icon">🛒</div>
            <h2>Belum ada riwayat transaksi</h2>
            <p>Yuk mulai belanja obat dan kebutuhan kesehatanmu di Apotek Pasuketanerhana.</p>
            <a href="index.php" class="button">Mulai Belanja</a>
        </div>

    <?php else: ?>

        <?php foreach ($transaksiList as $t): ?>
            <?php
            $detailStmt->execute([$t['id']]);
            $detail = $detailStmt->fetchAll(PDO::FETCH_ASSOC);

            $status = $t['status'] ?? 'Selesai';
            $statusClass = 'done';
            if (strcasecmp($status, 'pending') === 0) {
                $statusClass = 'pending';
            } elseif (strcasecmp($status, 'batal') === 0 || strcasecmp($status, 'cancel') === 0) {
                $statusClass = 'cancel';
            }
            ?>
            <section class="history-card">

                <!-- Baris atas: ID / tanggal / total / status -->
                <div class="history-card-top">
                    <div>
                        <div class="trx-id">
                            ID Transaksi #<?= htmlspecialchars($t['id']) ?>
                        </div>
                        <div class="trx-meta">
                            <span><strong>Tanggal:</strong> <?= htmlspecialchars($t['created_at'] ?? '-') ?></span>
                            <span class="meta-dot">•</span>
                            <span><strong>Total:</strong>
                                Rp <?= number_format($t['total'] ?? 0, 0, ',', '.') ?>
                            </span>
                        </div>
                    </div>
                    <div class="trx-status-pill trx-status-<?= $statusClass ?>">
                        <?= htmlspecialchars($status) ?>
                    </div>
                </div>

                <!-- Baris tengah: alamat & kontak -->
                <div class="history-card-middle">
                    <div class="history-block">
                        <div class="hb-label">Alamat Tujuan</div>
                        <div class="hb-text">
                            <?= nl2br(htmlspecialchars($customerAlamat)) ?>
                        </div>
                    </div>
                    <div class="history-block">
                        <div class="hb-label">Kontak</div>
                        <div class="hb-text">
                            No. Telepon: <?= htmlspecialchars($customerPhone) ?><br>
                            <?php if (!empty($t['catatan'])): ?>
                                Catatan: <?= nl2br(htmlspecialchars($t['catatan'])) ?>
                            <?php else: ?>
                                <span style="color:var(--text-grey); font-size:13px;">
                                    Tidak ada catatan khusus.
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Tabel detail obat -->
                <?php if ($detail): ?>
                    <div class="trx-table-wrapper">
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
                            <?php foreach ($detail as $i => $item): ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td><?= htmlspecialchars($item['nama_obat']) ?></td>
                                    <td>Rp <?= number_format($item['harga'] ?? 0, 0, ',', '.') ?></td>
                                    <td><?= (int)($item['qty'] ?? 0) ?></td>
                                    <td>Rp <?= number_format($item['subtotal'] ?? 0, 0, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="history-no-detail">
                        Tidak ada detail item untuk transaksi ini.
                    </p>
                <?php endif; ?>

            </section>
        <?php endforeach; ?>

    <?php endif; ?>

</div>

</body>
</html>
