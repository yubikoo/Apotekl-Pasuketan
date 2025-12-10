<?php
require 'config.php';

// Hanya ADMIN yang boleh akses
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// ambil filter dari form
$from    = trim($_GET['dari'] ?? '');
$to      = trim($_GET['sampai'] ?? '');
$keyword = trim($_GET['q'] ?? '');

$where  = "1=1";
$params = [];

// filter tanggal mulai
if ($from !== '') {
    $where   .= " AND DATE(t.created_at) >= ?";
    $params[] = $from;
}

// filter tanggal sampai
if ($to !== '') {
    $where   .= " AND DATE(t.created_at) <= ?";
    $params[] = $to;
}

// filter keyword customer (nama / username / email)
if ($keyword !== '') {
    $where   .= " AND (c.nama LIKE ? OR c.username LIKE ? OR c.email LIKE ?)";
    $like     = "%$keyword%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

// ambil data transaksi + customer
$sql = "
    SELECT t.*, 
           c.nama     AS customer_nama,
           c.username AS customer_username,
           c.email    AS customer_email
    FROM transaksi t
    JOIN customers c ON t.customer_id = c.id
    WHERE $where
    ORDER BY t.created_at DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$transaksiList = $stmt->fetchAll(PDO::FETCH_ASSOC);

// hitung ringkasan
$totalTransaksi = count($transaksiList);
$totalOmzet     = 0;
foreach ($transaksiList as $t) {
    $totalOmzet += (int)$t['total'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Transaksi - Admin Apotek</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        /* Override lokal untuk halaman laporan */
        .filter-label { font-size: 12px; font-weight: 600; color: var(--text-grey); margin-bottom: 4px; display: block; }
    </style>

</head>
<body>

<div class="navbar">
    <div class="navbar-inner">
        <a href="index.php" class="nav-logo">
            <div class="nav-logo-icon">💊</div>
            <div class="nav-logo-text">
                <span class="nav-logo-title">Apotek Pasuketan</span>
                <span class="nav-logo-subtitle">Sehat untuk keluarga</span>
            </div>
        </a>
        <div class="nav-right">
            <a href="admin_dashboard.php" class="nav-link" style="color:white !important; opacity:0.8;">&larr; Dashboard</a>
            <span style="color:white; opacity:0.3; margin:0 10px;">|</span>
            <span style="color:white;">Halo, <?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?></span>
            <a href="logout.php" class="nav-link" style="color:#ffadad !important; margin-left:15px;">Logout</a>
        </div>
    </div>
</div>

<div class="container" style="max-width:1000px; margin:30px auto 60px;">

    <div style="margin-bottom: 24px;">
        <h2 style="margin:0; font-size:28px;">Laporan Transaksi</h2>
        <p style="margin:5px 0 0; color:var(--text-grey);">
            Ringkasan pendapatan dan riwayat pesanan pelanggan.
        </p>
    </div>

    <div class="dash-grid" style="grid-template-columns: repeat(2, 1fr); margin-bottom: 24px;">
        <div class="dash-card">
            <div class="dash-label">Total Transaksi</div>
            <div class="dash-value"><?= $totalTransaksi ?></div>
            <div class="dash-note">Sesuai filter tanggal</div>
        </div>
        <div class="dash-card dash-card-primary">
            <div class="dash-label">Total Omzet</div>
            <div class="dash-value">Rp <?= number_format($totalOmzet, 0, ',', '.') ?></div>
            <div class="dash-note">Pendapatan kotor</div>
        </div>
    </div>

    <div class="dash-panel" style="margin-bottom: 24px;">
        <form method="get" style="display:flex; flex-wrap:wrap; gap:16px; align-items:end;">
            <div>
                <label class="filter-label">Dari Tanggal</label>
                <input type="date" name="dari" value="<?= htmlspecialchars($from) ?>" class="input-control" style="padding:8px;">
            </div>
            <div>
                <label class="filter-label">Sampai Tanggal</label>
                <input type="date" name="sampai" value="<?= htmlspecialchars($to) ?>" class="input-control" style="padding:8px;">
            </div>
            <div style="flex:1; min-width:200px;">
                <label class="filter-label">Cari Customer / Email</label>
                <input type="text" name="q" placeholder="Ketik nama customer..." value="<?= htmlspecialchars($keyword) ?>" class="input-control" style="padding:8px;">
            </div>
            <div style="display:flex; gap:8px;">
                <button type="submit" class="button">Filter Data</button>
                <a href="admin_transaksi.php" class="button secondary">Reset</a>
            </div>
        </form>
    </div>

    <?php if (!$transaksiList): ?>
        <div style="padding:30px; text-align:center; background:#fef9c3; border:1px dashed #facc15; border-radius:12px; color:#854d0e;">
            <strong>Tidak ada data transaksi.</strong><br>
            Coba ubah filter tanggal atau kata kunci pencarian.
        </div>
    <?php else: ?>

        <?php
        $detailStmt = $pdo->prepare("
            SELECT d.*, o.nama_obat
            FROM detail_transaksi d
            JOIN obat o ON d.obat_id = o.id
            WHERE d.transaksi_id = ?
        ");
        ?>

        <div style="display:flex; flex-direction:column; gap:20px;">
            <?php foreach ($transaksiList as $t): ?>
                <?php
                $detailStmt->execute([$t['id']]);
                $detail = $detailStmt->fetchAll(PDO::FETCH_ASSOC);
                
                // --- PERBAIKAN DI SINI (Menambahkan Fallback '??') ---
                $status = $t['status'] ?? 'Selesai'; 
                ?>

                <div class="dash-panel" style="padding:0; overflow:hidden;">
                    
                    <div style="background:#f8fafc; padding:12px 20px; border-bottom:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center;">
                        <div>
                            <span style="font-weight:700; color:var(--text-dark);">#<?= $t['id'] ?></span>
                            <span style="margin:0 8px; color:#cbd5e1;">|</span>
                            <span style="font-size:13px; color:var(--text-grey);"><?= date('d M Y, H:i', strtotime($t['created_at'])) ?></span>
                        </div>
                        
                        <span style="background:#dcfce7; color:#166534; font-size:11px; font-weight:700; padding:4px 10px; border-radius:50px;">
                            <?= htmlspecialchars($status) ?>
                        </span>
                    </div>

                    <div style="padding:20px;">
                        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px; margin-bottom:15px;">
                            <div>
                                <div style="font-size:11px; text-transform:uppercase; color:var(--text-grey); font-weight:700; margin-bottom:4px;">Customer</div>
                                <div style="font-weight:600;"><?= htmlspecialchars($t['customer_nama']) ?></div>
                                <div style="font-size:13px; color:var(--text-grey);"><?= htmlspecialchars($t['customer_email']) ?></div>
                                <div style="font-size:13px; color:var(--text-grey);"><?= htmlspecialchars($t['customer_phone'] ?? '-') ?></div>
                            </div>
                            <div style="text-align:right;">
                                <div style="font-size:11px; text-transform:uppercase; color:var(--text-grey); font-weight:700; margin-bottom:4px;">Total Belanja</div>
                                <div style="font-size:20px; font-weight:800; color:var(--primary);">
                                    Rp <?= number_format($t['total'], 0, ',', '.') ?>
                                </div>
                            </div>
                        </div>

                        <?php if (!empty($t['catatan'])): ?>
                            <div style="background:#fff7ed; border:1px solid #ffedd5; padding:10px; border-radius:8px; font-size:13px; margin-bottom:15px; color:#9a3412;">
                                <strong>Catatan:</strong> <?= htmlspecialchars($t['catatan']) ?>
                            </div>
                        <?php endif; ?>

                        <table class="table" style="margin-top:0; border:1px solid #f1f5f9;">
                            <thead>
                                <tr style="background:#fff;">
                                    <th style="padding:8px 12px; font-size:12px;">Barang</th>
                                    <th style="padding:8px 12px; font-size:12px;">Harga</th>
                                    <th style="padding:8px 12px; font-size:12px; text-align:center;">Qty</th>
                                    <th style="padding:8px 12px; font-size:12px; text-align:right;">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($detail as $item): ?>
                                <tr>
                                    <td style="padding:8px 12px;"><?= htmlspecialchars($item['nama_obat']) ?></td>
                                    <td style="padding:8px 12px;">Rp <?= number_format($item['harga'],0,',','.') ?></td>
                                    <td style="padding:8px 12px; text-align:center;"><?= $item['qty'] ?></td>
                                    <td style="padding:8px 12px; text-align:right; font-weight:600;">Rp <?= number_format($item['subtotal'],0,',','.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    <?php endif; ?>

</div>

</body>
</html>