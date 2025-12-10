<?php
require 'config.php';

// HANYA ADMIN
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// --- LOGIC: HAPUS BANNER (Jika tombol hapus ditekan) ---
if (isset($_GET['hapus_banner'])) {
    $slot = intval($_GET['hapus_banner']);
    $stmt = $pdo->prepare("SELECT file_name FROM banners WHERE slot = ?");
    $stmt->execute([$slot]);
    $row = $stmt->fetch();
    
    if ($row && $row['file_name']) {
        $path = __DIR__ . '/uploads/' . $row['file_name'];
        if (file_exists($path)) unlink($path);
        $pdo->prepare("UPDATE banners SET file_name = NULL WHERE slot = ?")->execute([$slot]);
    }
    header("Location: admin_dashboard.php");
    exit;
}

// --- 1. CARD STATISTIK ---
$totalObat      = (int)$pdo->query("SELECT COUNT(*) FROM obat")->fetchColumn();
$totalCustomer  = (int)$pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$totalTransaksi = (int)$pdo->query("SELECT COUNT(*) FROM transaksi")->fetchColumn();
$banners        = $pdo->query("SELECT * FROM banners ORDER BY slot")->fetchAll(PDO::FETCH_ASSOC);

// Omzet hari ini
$omzetHariIni = (int)$pdo->query("
    SELECT COALESCE(SUM(total),0)
    FROM transaksi
    WHERE DATE(created_at) = CURDATE()
")->fetchColumn();

// --- 2. AMBIL SEMUA DATA OBAT (Untuk Tabel Manajemen) ---
// INI BAGIAN PENTING YANG BARU
$stmtObat = $pdo->query("SELECT * FROM obat ORDER BY id DESC");
$daftarObat = $stmtObat->fetchAll(PDO::FETCH_ASSOC);

// --- 3. TRANSAKSI TERBARU ---
$transaksiTerbaru = $pdo->query("
    SELECT t.id, t.created_at, t.total, t.status, c.nama AS customer_name
    FROM transaksi t
    JOIN customers c ON t.customer_id = c.id
    ORDER BY t.created_at DESC LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Admin - Apotek</title>
    <link rel="stylesheet" href="assets/style.css">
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
            <span style="color:white;">Halo, <?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?></span> |
            <a href="index.php" class="nav-admin">Branda</a>
            <a href="logout.php" class="nav-link" style="color:#ffadad !important;">Logout</a>
        </div>
    </div>
</div>

<div class="container" style="margin-top:30px; margin-bottom:50px;">

    <div style="margin-bottom:24px;">
        <h2 style="margin:0; font-size:28px;">Dashboard Overview</h2>
        <p style="color:var(--text-grey);">Ringkasan aktivitas dan manajemen apotek.</p>
    </div>

    <div class="dash-grid">
        <div class="dash-card">
            <div class="dash-label">Total Obat</div>
            <div class="dash-value"><?= $totalObat ?></div>
            <div class="dash-note">Item terdaftar</div>
        </div>
        <div class="dash-card">
            <div class="dash-label">Pelanggan</div>
            <div class="dash-value"><?= $totalCustomer ?></div>
            <div class="dash-note">User terdaftar</div>
        </div>
        <div class="dash-card">
            <div class="dash-label">Transaksi</div>
            <div class="dash-value"><?= $totalTransaksi ?></div>
            <div class="dash-note">Total pesanan</div>
        </div>
        <div class="dash-card dash-card-primary">
            <div class="dash-label">Omzet Hari Ini</div>
            <div class="dash-value">Rp <?= number_format($omzetHariIni, 0, ',', '.') ?></div>
            <div class="dash-note"><?= date('d M Y') ?></div>
        </div>
    </div>

    <br>

    <div class="dash-panel">
        <div class="dash-panel-header" style="display:flex; justify-content:space-between; align-items:center;">
            <h3>📦 Manajemen Katalog Obat</h3>
            <a href="obat_tambah.php" class="button">
                + Tambah Obat Baru
            </a>
        </div>

        <div class="table-wrapper" style="max-height: 400px; overflow-y:auto;">
            <table class="table">
                <thead>
                    <tr>
                        <th width="50">No</th>
                        <th width="80">Foto</th>
                        <th>Nama Obat</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th width="150">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($daftarObat): ?>
                    <?php foreach ($daftarObat as $i => $obat): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td>
                            <?php if ($obat['foto']): ?>
                                <img src="uploads/<?= htmlspecialchars($obat['foto']) ?>" style="width:40px; height:40px; object-fit:cover; border-radius:6px;">
                            <?php else: ?>
                                <span style="font-size:20px;">💊</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?= htmlspecialchars($obat['nama_obat']) ?></strong>
                        </td>
                        <td>
                            <span style="font-size:12px; padding:4px 8px; background:#f1f5f9; border-radius:4px;">
                                <?= htmlspecialchars($obat['kategori']) ?>
                            </span>
                        </td>
                        <td>Rp <?= number_format($obat['harga'], 0, ',', '.') ?></td>
                        <td>
                            <?php if($obat['stok'] <= 5): ?>
                                <span style="color:red; font-weight:bold;"><?= $obat['stok'] ?> (Tipis)</span>
                            <?php else: ?>
                                <?= $obat['stok'] ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="display:flex; gap:6px;">
                                <a href="obat_edit.php?id=<?= $obat['id'] ?>" class="button secondary" style="padding:6px 12px; font-size:12px;">
                                    Edit
                                </a>
                                <a href="obat_hapus.php?id=<?= $obat['id'] ?>" class="button danger" style="padding:6px 12px; font-size:12px;" onclick="return confirm('Yakin ingin menghapus obat ini?')">
                                    Hapus
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7" style="text-align:center; padding:20px;">Belum ada data obat.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <br>

    <div class="dash-row">
        <div class="dash-panel">
            <div class="dash-panel-header">
                <h3>Transaksi Terbaru</h3>
            </div>
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($transaksiTerbaru as $t): ?>
                    <tr>
                        <td>#<?= $t['id'] ?></td>
                        <td><?= htmlspecialchars($t['customer_name']) ?></td>
                        <td>Rp <?= number_format($t['total'], 0, ',', '.') ?></td>
                        <td>
                            <span style="padding:2px 8px; background:#dcfce7; color:#166534; border-radius:99px; font-size:11px;">
                                <?= htmlspecialchars($t['status']) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div style="margin-top:10px; text-align:right;">
                <a href="admin_transaksi.php" style="font-size:13px; color:var(--primary); font-weight:600;">Lihat Semua Laporan &rarr;</a>
            </div>
        </div>

        <div class="dash-panel">
            <div class="dash-panel-header">
                <h3>Banner Promo</h3>
            </div>
            <?php foreach ($banners as $b): ?>
                <div style="margin-bottom:15px; border-bottom:1px solid #eee; padding-bottom:10px;">
                    <div style="display:flex; justify-content:space-between; margin-bottom:6px;">
                        <span style="font-size:12px; font-weight:bold;">Slot <?= $b['slot'] ?></span>
                        <?php if (!empty($b['file_name'])): ?>
                            <a href="?hapus_banner=<?= $b['slot'] ?>" style="font-size:11px; color:red;" onclick="return confirm('Hapus banner ini?')">[Hapus]</a>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (!empty($b['file_name'])): ?>
                        <img src="uploads/<?= $b['file_name'] ?>" style="width:100%; height:80px; object-fit:cover; border-radius:6px; border:1px solid #ddd;">
                    <?php else: ?>
                        <div style="width:100%; height:80px; background:#f9fafb; border:1px dashed #ccc; border-radius:6px; display:flex; align-items:center; justify-content:center; color:#999; font-size:11px;">
                            Kosong
                        </div>
                    <?php endif; ?>

                    <form action="upload_banner.php" method="POST" enctype="multipart/form-data" style="margin-top:8px; display:flex; gap:4px;">
                        <input type="hidden" name="slot" value="<?= $b['slot'] ?>">
                        <input type="file" name="banner" accept="image/*" style="font-size:11px; width:100%;">
                        <button type="submit" style="padding:4px 8px; font-size:11px; background:var(--primary); color:white; border:none; border-radius:4px; cursor:pointer;">Up</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

</div>

</body>
</html>