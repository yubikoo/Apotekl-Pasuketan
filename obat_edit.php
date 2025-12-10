<?php
require 'config.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Pastikan ada id
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    die("ID tidak valid.");
}

// Ambil data obat
$stmt = $pdo->prepare("SELECT * FROM obat WHERE id = ?");
$stmt->execute([$id]);
$obat = $stmt->fetch();

if (!$obat) {
    die("Data obat tidak ditemukan.");
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_obat = trim($_POST['nama_obat'] ?? '');
    $kategori  = trim($_POST['kategori'] ?? '');
    $harga     = $_POST['harga'] ?? '';
    $stok      = $_POST['stok'] ?? '';

    // Validasi
    if ($nama_obat === '' || $kategori === '' || $harga === '' || $stok === '') {
        $errors[] = "Semua field wajib diisi.";
    }
    if (!ctype_digit($harga) || intval($harga) <= 0) {
        $errors[] = "Harga harus angka positif.";
    }
    if (!ctype_digit($stok) || intval($stok) < 0) {
        $errors[] = "Stok harus angka (>= 0).";
    }

    // Default: pakai foto lama
    $fotoName = $obat['foto'];

    // --- LOGIC UPLOAD FOTO BARU (AMAN) ---
    if (!empty($_FILES['foto']['name'])) {
        $file = $_FILES['foto'];
        if ($file['error'] === UPLOAD_ERR_OK) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->file($file['tmp_name']);
            $allowedMime = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

            if (!in_array($mimeType, $allowedMime)) {
                $errors[] = "File bukan gambar valid! Mohon upload JPG/PNG/GIF.";
            } else {
                $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
                $newName = time() . '_' . rand(1000,9999) . '.' . $ext;
                $dest = __DIR__ . '/uploads/' . $newName;

                if (!move_uploaded_file($file['tmp_name'], $dest)) {
                    $errors[] = "Gagal upload foto baru.";
                } else {
                    if ($obat['foto']) {
                        $oldPath = __DIR__ . '/uploads/' . $obat['foto'];
                        if (file_exists($oldPath)) unlink($oldPath);
                    }
                    $fotoName = $newName;
                }
            }
        }
    }

    // Update Database
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("UPDATE obat SET nama_obat = ?, kategori = ?, harga = ?, stok = ?, foto = ? WHERE id = ?");
            $stmt->execute([$nama_obat, $kategori, intval($harga), intval($stok), $fotoName, $id]);
            $success = "Data obat berhasil diperbarui!";
            // Refresh data
            $stmt = $pdo->prepare("SELECT * FROM obat WHERE id = ?");
            $stmt->execute([$id]);
            $obat = $stmt->fetch();
        } catch (PDOException $e) {
            $errors[] = "Gagal update database: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Obat - Admin</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<div class="navbar">
    <div class="navbar-inner">
        <div class="nav-logo">
            <span style="font-weight:800; font-size:18px; color:white;">Admin Panel</span>
        </div>
        <div class="nav-right">
            <a href="admin_dashboard.php" class="nav-link" style="color:white;">&larr; Kembali ke Dashboard</a>
        </div>
    </div>
</div>

<div class="container" style="margin-top: 40px; max-width: 700px;">
    
    <div class="dash-panel">
        <div class="dash-panel-header" style="border-bottom:1px solid #eee; padding-bottom:15px; margin-bottom:20px;">
            <h2 style="margin:0; font-size:24px;">Edit Data Obat</h2>
            <p style="margin:5px 0 0; color:#64748b; font-size:14px;">Perbarui informasi produk di bawah ini.</p>
        </div>

        <?php if ($errors): ?>
            <div class="alert error">
                <?php foreach ($errors as $e): ?>
                    <div><?= htmlspecialchars($e) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data">
            
            <div class="form-group">
                <label>Nama Obat</label>
                <input type="text" name="nama_obat" class="input-control" value="<?= htmlspecialchars($obat['nama_obat']) ?>" required>
            </div>

            <div class="form-group">
                <label>Kategori</label>
                <input type="text" name="kategori" class="input-control" value="<?= htmlspecialchars($obat['kategori']) ?>" required>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <div class="form-group">
                    <label>Harga (Rp)</label>
                    <input type="number" name="harga" class="input-control" min="1" value="<?= htmlspecialchars($obat['harga']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Stok</label>
                    <input type="number" name="stok" class="input-control" min="0" value="<?= htmlspecialchars($obat['stok']) ?>" required>
                </div>
            </div>

            <div class="form-group" style="background: #f8fafc; padding: 20px; border-radius: 10px; border: 1px dashed #cbd5e1; margin-top:10px;">
                <label style="margin-bottom:10px; display:block;">Foto Produk</label>
                
                <div style="display: flex; align-items: center; gap: 20px;">
                    <div style="text-align: center;">
                        <?php if ($obat['foto']): ?>
                            <img src="uploads/<?= htmlspecialchars($obat['foto']) ?>" alt="Foto Obat" style="width: 80px; height: 80px; object-fit: cover; border-radius: 8px; border: 1px solid #ddd;">
                            <div style="font-size: 11px; color: #64748b; margin-top: 5px;">Saat ini</div>
                        <?php else: ?>
                            <div style="width: 80px; height: 80px; background: #e2e8f0; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 30px;">💊</div>
                            <div style="font-size: 11px; color: #64748b; margin-top: 5px;">Kosong</div>
                        <?php endif; ?>
                    </div>

                    <div style="flex: 1;">
                        <label style="font-size: 13px; margin-bottom: 5px; color: #475569;">Ganti Foto (Opsional)</label>
                        <input type="file" name="foto" accept="image/*" class="input-control" style="padding: 8px; font-size: 13px;">
                        <small style="color: #94a3b8; font-size: 11px;">Format: JPG, PNG, WEBP. Maks 2MB.</small>
                    </div>
                </div>
            </div>

            <div style="margin-top: 30px; display: flex; gap: 10px;">
                <button type="submit" class="button">Simpan Perubahan</button>
                <a href="admin_dashboard.php" class="button secondary">Batal</a>
            </div>

        </form>
    </div>
</div>

</body>
</html>