<?php
require 'config.php';

// Hanya customer yang boleh akses
if (!isset($_SESSION['customer_id'])) {
    header('Location: customer_login.php');
    exit;
}

$customerId   = $_SESSION['customer_id'];
$customerName = $_SESSION['customer_name'] ?? 'Customer';

// --- CARD STATISTIK ---
// total transaksi customer ini
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM transaksi
    WHERE customer_id = ?
");
$stmt->execute([$customerId]);
$totalTransaksi = (int)$stmt->fetchColumn();

// total belanja (hanya yang status Selesai)
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(total), 0)
    FROM transaksi
    WHERE customer_id = ?
      AND status = 'Selesai'
");
$stmt->execute([$customerId]);
$totalBelanja = (int)$stmt->fetchColumn();

// total item obat yang pernah dibeli
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(d.qty), 0)
    FROM detail_transaksi d
    JOIN transaksi t ON d.transaksi_id = t.id
    WHERE t.customer_id = ?
");
$stmt->execute([$customerId]);
$totalItem = (int)$stmt->fetchColumn();

// transaksi terakhir
$stmt = $pdo->prepare("
    SELECT created_at
    FROM transaksi
    WHERE customer_id = ?
    ORDER BY created_at DESC
    LIMIT 1
");
$stmt->execute([$customerId]);
$lastTrx = $stmt->fetch(PDO::FETCH_ASSOC);
$lastTrxDate = $lastTrx['created_at'] ?? null;

// --- LIST 5 TRANSAKSI TERAKHIR ---
$stmt = $pdo->prepare("
    SELECT id, created_at, total, status
    FROM transaksi
    WHERE customer_id = ?
    ORDER BY created_at DESC
    LIMIT 5
");
$stmt->execute([$customerId]);
$transaksiList = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Customer - Apotek</title>
    <link rel="stylesheet" href="assets/style.css">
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
        </div>
    </div>
</nav>

<div class="container">
    <div class="data-card customer-dashboard-card" style="margin-top: 24px;">

        <!-- HEADER ATAS -->
        <div class="dashboard-header"
             style="display:flex; flex-direction:column; align-items:center; text-align:center; margin-bottom:28px; width:100%;">
    
             <div class="hero-pill-badge" style="margin-bottom:8px;">
               Ringkasan Akun
     </div>

            <h2 class="page-title" style="margin:0;">
                Halo, <?= htmlspecialchars($customerName) ?> 👋
            </h2>

            <p class="page-subtitle" style="margin-top:6px;">
                Berikut statistik belanja kamu di Apotek Pasuketanerhana.
            </p>
        </div>

        <!-- CARD STAT -->
        <div class="dash-grid">
            <div class="dash-card">
                <div class="dash-label">Total Transaksi</div>
                <div class="dash-value"><?= $totalTransaksi ?></div>
                <div class="dash-note">Pesanan yang pernah kamu buat</div>
            </div>

            <div class="dash-card dash-card-primary">
                <div class="dash-label">Total Belanja</div>
                <div class="dash-value">
                    Rp <?= number_format($totalBelanja, 0, ',', '.') ?>
                </div>
                <div class="dash-note">Akumulasi transaksi dengan status Selesai</div>
            </div>

            <div class="dash-card">
                <div class="dash-label">Total Item Obat</div>
                <div class="dash-value"><?= $totalItem ?></div>
                <div class="dash-note">Jumlah semua item yang pernah dibeli</div>
            </div>

            <div class="dash-card">
                <div class="dash-label">Transaksi Terakhir</div>
                <div class="dash-value" style="font-size:16px;">
                    <?= $lastTrxDate ? htmlspecialchars($lastTrxDate) : 'Belum ada' ?>
                </div>
                <div class="dash-note">Tanggal pesanan terbaru kamu</div>
            </div>
        </div>

        <!-- RIWAYAT TERAKHIR -->
        <div class="dash-row" style="margin-top:24px; grid-template-columns: 1fr;">
            <div class="dash-panel">
                <div class="dash-panel-header">
                    <h3>Riwayat Transaksi Terakhir</h3>
                </div>

                <div class="table-wrapper">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($transaksiList): ?>
                            <?php foreach ($transaksiList as $t): ?>
                                <tr>
                                    <td>#<?= $t['id'] ?></td>
                                    <td><?= htmlspecialchars($t['created_at']) ?></td>
                                    <td><?= htmlspecialchars($t['status']) ?></td>
                                    <td>Rp <?= number_format($t['total'], 0, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="text-align:center;">
                                    Belum ada transaksi. Yuk mulai belanja di toko 😊
                                </td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div style="margin-top:12px; font-size:13px; text-align:right;">
                    <a href="history.php" class="button button-ghost">
                        Lihat semua riwayat →
                    </a>
                </div>
            </div>
        </div>

    </div>
</div>

</body>
</html>
