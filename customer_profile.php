<?php
require 'config.php';

// Cek login
if (!isset($_SESSION['customer_id'])) {
    header("Location: customer_login.php");
    exit;
}

$id = $_SESSION['customer_id'];
$success = '';
$errors = [];

// Ambil data customer saat ini
$stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->execute([$id]);
$customer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$customer) {
    die("Data customer tidak ditemukan.");
}

// PROSES FORM SUBMIT
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama     = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $no_hp    = trim($_POST['no_hp'] ?? '');
    $alamat   = trim($_POST['alamat'] ?? '');
    $password = $_POST['password'] ?? ''; // Opsional

    // Validasi sederhana
    if (!$nama || !$username || !$email) {
        $errors[] = "Nama, Username, dan Email wajib diisi.";
    }

    // --- LOGIC UPLOAD FOTO ---
    $fotoName = $customer['foto']; // Default pakai foto lama

    if (!empty($_FILES['foto']['name'])) {
        $file = $_FILES['foto'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = "Terjadi error saat upload foto.";
        } elseif (!in_array($ext, $allowed)) {
            $errors[] = "Format foto harus JPG, JPEG, PNG, atau GIF.";
        } else {
            // Buat nama file unik
            $newName = "profile_" . $id . "_" . time() . "." . $ext;
            $destination = __DIR__ . '/uploads/' . $newName;

            if (move_uploaded_file($file['tmp_name'], $destination)) {
                // Hapus foto lama jika ada (biar server gak penuh)
                if ($customer['foto'] && file_exists(__DIR__ . '/uploads/' . $customer['foto'])) {
                    unlink(__DIR__ . '/uploads/' . $customer['foto']);
                }
                $fotoName = $newName;
            } else {
                $errors[] = "Gagal memindahkan file foto.";
            }
        }
    }

    // --- UPDATE DATABASE ---
    if (empty($errors)) {
        try {
            // Cek apakah password diubah?
            if (!empty($password)) {
                if (strlen($password) < 6) {
                    $errors[] = "Password baru minimal 6 karakter.";
                } else {
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $sql = "UPDATE customers SET nama=?, username=?, email=?, no_hp=?, alamat=?, foto=?, password_hash=? WHERE id=?";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$nama, $username, $email, $no_hp, $alamat, $fotoName, $hash, $id]);
                }
            } else {
                // Update tanpa ubah password
                $sql = "UPDATE customers SET nama=?, username=?, email=?, no_hp=?, alamat=?, foto=? WHERE id=?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$nama, $username, $email, $no_hp, $alamat, $fotoName, $id]);
            }

            if (empty($errors)) {
                $success = "Profil berhasil diperbarui!";
                // Refresh data user
                $stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
                $stmt->execute([$id]);
                $customer = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Update session nama jika berubah
                $_SESSION['customer_name'] = $customer['nama'];
            }

        } catch (PDOException $e) {
            $errors[] = "Gagal update: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Profil Customer - Apotek</title>
    <link rel="stylesheet" href="assets/style.css?v=<?= time(); ?>">
</head>
<body>

<nav class="navbar">
    <div class="navbar-inner">
        <a href="index.php" class="nav-logo">
            <div class="nav-logo-icon">💊</div>
            <div class="nav-logo-text">
                <span class="nav-logo-title">Apotek Sederhana</span>
            </div>
        </a>
        <div class="nav-right">
            <a href="index.php" class="nav-link">Beranda</a>
        </div>
    </div>
</nav>

<div class="container">
    
    <div class="profile-container">
        
        <div class="profile-header-card">
            <h2>Profil Saya</h2>
            <p>Kelola informasi profil Anda untuk mengontrol, melindungi dan mengamankan akun.</p>
        </div>

        <?php if ($success): ?>
            <div class="alert success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <?php if ($errors): ?>
            <div class="alert error">
                <?php foreach ($errors as $e): ?>
                    <div><?= htmlspecialchars($e) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data">
            
            <div class="profile-avatar-section">
                <div class="avatar-preview">
                    <?php if (!empty($customer['foto'])): ?>
                        <img src="uploads/<?= htmlspecialchars($customer['foto']) ?>" alt="Foto Profil">
                    <?php else: ?>
                        <div class="avatar-placeholder">
                            <?= strtoupper(substr($customer['nama'], 0, 1)) ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="avatar-upload-btn">
                    <label for="foto-input" class="button secondary" style="width:fit-content; margin-bottom: 8px;">
                        Pilih Foto
                    </label>
                    <input type="file" name="foto" id="foto-input" accept="image/*" style="display: none;" onchange="previewImage(this)">
                    <small style="color: var(--text-grey); font-size: 12px;">Besar file: maks. 2MB. Format: JPG, JPEG, PNG.</small>
                </div>
            </div>

            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="nama" class="input-control" value="<?= htmlspecialchars($customer['nama']) ?>" required>
            </div>

            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" class="input-control" value="<?= htmlspecialchars($customer['username']) ?>" required>
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" class="input-control" value="<?= htmlspecialchars($customer['email']) ?>" required>
            </div>

            <div class="form-group">
                <label>No. Handphone</label>
                <input type="text" name="no_hp" class="input-control" value="<?= htmlspecialchars($customer['no_hp']) ?>">
            </div>

            <div class="form-group">
                <label>Alamat</label>
                <textarea name="alamat" class="input-control" rows="3"><?= htmlspecialchars($customer['alamat']) ?></textarea>
            </div>

            <div class="form-group">
                <label>Password Baru (Opsional)</label>
                <input type="password" name="password" class="input-control" placeholder="Kosongkan jika tidak ingin mengubah password">
            </div>

            <div style="margin-top: 30px; text-align: right;">
                <button type="submit" class="button">Simpan Perubahan</button>
            </div>

        </form>
    </div>
</div>

<script>
function previewImage(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function (e) {
            // Cari elemen img di dalam avatar-preview
            let img = document.querySelector('.avatar-preview img');
            let placeholder = document.querySelector('.avatar-preview .avatar-placeholder');
            
            // Jika sudah ada gambar, ganti src-nya
            if(img) {
                img.src = e.target.result;
            } 
            // Jika belum ada gambar (masih placeholder huruf), replace isinya
            else {
                let container = document.querySelector('.avatar-preview');
                // Kosongkan container (hapus div placeholder)
                container.innerHTML = '';
                // Buat elemen img baru
                let newImg = document.createElement('img');
                newImg.src = e.target.result;
                container.appendChild(newImg);
            }
        }
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

</body>
</html>