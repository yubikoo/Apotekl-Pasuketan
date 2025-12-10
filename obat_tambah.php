<?php
// HAPUS session_start() disini karena sudah ada di config.php
require 'config.php'; 

// Cek apakah admin sudah login (Opsional)
// if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

// LOGIC PHP: MENYIMPAN DATA OBAT BARU
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_obat = $_POST['nama_obat'];
    $kategori  = $_POST['kategori'];
    $harga     = $_POST['harga'];
    $stok      = $_POST['stok'];
    $kegunaan  = $_POST['kegunaan']; 

    // Upload Foto
    $foto = '';
    if (!empty($_FILES['foto']['name'])) {
        $foto = time() . '_' . $_FILES['foto']['name'];
        move_uploaded_file($_FILES['foto']['tmp_name'], 'uploads/' . $foto);
    }

    // Query Insert
    $stmt = $pdo->prepare("INSERT INTO obat (nama_obat, kategori, harga, stok, kegunaan, foto) VALUES (?, ?, ?, ?, ?, ?)");
    $saved = $stmt->execute([$nama_obat, $kategori, $harga, $stok, $kegunaan, $foto]);

    if ($saved) {
        echo "<script>alert('Obat berhasil ditambahkan!'); window.location='admin_dashboard.php';</script>";
    } else {
        echo "<script>alert('Gagal menyimpan data.');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Obat - Admin</title>
    <link rel="stylesheet" href="assets/style.css">
    
    <style>
        /* RESET & UMUM */
        body {
            background-color: #f3f4f6;
            margin: 0;
            font-family: sans-serif;
        }

        /* NAVBAR HIJAU */
        .navbar-admin {
            background-color: #10b981; /* Warna Hijau Utama */
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .nav-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: white;
        }
        
        .nav-icon { font-size: 28px; }
        
        .nav-text { display: flex; flex-direction: column; }
        .nav-title { font-weight: bold; font-size: 18px; }
        .nav-subtitle { font-size: 12px; opacity: 0.9; font-weight: normal; }

        /* NAV MENU KANAN (KHUSUS TOMBOL KEMBALI) */
        .nav-menu {
            display: flex;
            align-items: center;
        }

        .btn-back-dashboard {
            background-color: rgba(255,255,255,0.2);
            padding: 8px 16px;
            border-radius: 6px;
            color: white;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: 0.3s;
            border: 1px solid rgba(255,255,255,0.3);
        }
        .btn-back-dashboard:hover { 
            background-color: rgba(255,255,255,0.4); 
        }

        /* CARD FORM STYLE */
        .admin-container {
            max-width: 800px;
            margin: 40px auto;
            padding: 0 20px;
        }
        .card-form {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        .card-title { margin-top: 0; margin-bottom: 5px; color: #1f2937; }
        .card-subtitle { color: #6b7280; font-size: 14px; margin-bottom: 25px; }

        /* INPUT STYLES */
        .form-group { margin-bottom: 20px; }
        .form-label { display: block; margin-bottom: 8px; font-weight: 600; font-size: 14px; color: #374151; }
        .form-control {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
            box-sizing: border-box;
        }
        .form-control:focus {
            border-color: #10b981;
            outline: none;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
        }

        .row-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }

        .file-upload-box {
            border: 2px dashed #d1d5db;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            background: #f9fafb;
        }

        .btn-group { display: flex; gap: 10px; margin-top: 30px; }
        .btn { padding: 10px 20px; border-radius: 6px; font-weight: 600; cursor: pointer; border: none; font-size: 14px; }
        .btn-save { background-color: #10b981; color: white; }
        .btn-save:hover { background-color: #059669; }
        .btn-cancel { background-color: white; border: 1px solid #d1d5db; color: #374151; text-decoration: none; display: inline-block; text-align: center;}
        .btn-cancel:hover { background-color: #f3f4f6; }
    </style>
</head>
<body>

    <nav class="navbar-admin">
        <a href="admin_dashboard.php" class="nav-brand">
            <div class="nav-icon">💊</div>
            <div class="nav-text">
                <span class="nav-title">Apotek Pasuketan</span>
                <span class="nav-subtitle">Admin Panel</span>
            </div>
        </a>

        <div class="nav-menu">
            <a href="admin_dashboard.php" class="btn-back-dashboard">
                ← Kembali ke Beranda
            </a>
        </div>
    </nav>

    <div class="admin-container">
        <div class="card-form">
            <h2 class="card-title">Tambah Obat Baru</h2>
            <p class="card-subtitle">Masukkan informasi lengkap produk obat yang ingin dijual.</p>

            <form action="" method="post" enctype="multipart/form-data">
                
                <div class="form-group">
                    <label class="form-label">Nama Obat</label>
                    <input type="text" name="nama_obat" class="form-control" placeholder="Contoh: Paracetamol 500mg" required>
                </div>

                <div class="row-grid">
                    <div class="form-group">
                        <label class="form-label">Kategori</label>
                        <select name="kategori" class="form-control" required>
                            <option value="">Pilih Kategori...</option>
                            <option value="obat bebas">Obat Bebas</option>
                            <option value="obat keras">Obat Keras</option>
                            <option value="vitamin">Vitamin & Suplemen</option>
                            <option value="herbal">Herbal</option>
                            <option value="alat kesehatan">Alat Kesehatan</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Kegunaan / Indikasi</label>
                        <input type="text" name="kegunaan" class="form-control" placeholder="Contoh: Pereda demam">
                    </div>
                </div>

                <div class="row-grid">
                    <div class="form-group">
                        <label class="form-label">Harga (Rp)</label>
                        <input type="number" name="harga" class="form-control" placeholder="0" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Stok Awal</label>
                        <input type="number" name="stok" class="form-control" placeholder="0" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Foto Produk (Opsional)</label>
                    <div class="file-upload-box">
                        <input type="file" name="foto" accept="image/*">
                        <p style="font-size:12px; color:#6b7280; margin-top:5px;">Format: JPG, PNG, WEBP. Maks 2MB.</p>
                    </div>
                </div>

                <div class="btn-group">
                    <button type="submit" class="btn btn-save">Simpan Produk</button>
                    <a href="admin_dashboard.php" class="btn btn-cancel">Batal</a>
                </div>

            </form>
        </div>
    </div>

</body>
</html>