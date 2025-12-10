<?php
require 'config.php';

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama     = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $no_hp    = trim($_POST['no_hp'] ?? '');
    $alamat   = trim($_POST['alamat'] ?? '');
    $password = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';

    // Validasi
    if ($nama === '' || $username === '' || $email === '' || $password === '' || $password2 === '') {
        $errors[] = "Nama, username, email, dan password wajib diisi.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Email tidak valid.";
    }
    if ($password !== $password2) {
        $errors[] = "Konfirmasi password tidak sama.";
    }
    if (strlen($password) < 6) {
        $errors[] = "Password minimal 6 karakter.";
    }

    // Cek username/email
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM customers WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            $errors[] = "Username atau email sudah terdaftar.";
        }
    }

    // Simpan customer
    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("
            INSERT INTO customers (nama, username, email, password_hash, alamat, no_hp)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        if ($stmt->execute([$nama, $username, $email, $hash, $alamat, $no_hp])) {
            header("Location: customer_login.php?registered=1");
            exit;
        } else {
            $errors[] = "Gagal menyimpan data.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Register Customer - Apotek</title>
    <link rel="stylesheet" href="assets/style.css?v=10">
</head>
<body class="auth-body">

<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-brand">
            <div class="auth-logo">🧑‍⚕️</div>
            <div>
                <h1 class="auth-title">Daftar Customer</h1>
                <p class="auth-subtitle">Buat akun untuk belanja di ApotekKu</p>
            </div>
        </div>

        <?php if ($errors): ?>
            <div class="alert error">
                <?php foreach ($errors as $e): ?>
                    <div><?= htmlspecialchars($e) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" class="auth-form">
            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="nama" class="input-control" required
                       value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" class="input-control" required
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" class="input-control" required
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label>No. HP</label>
                <input type="text" name="no_hp" class="input-control"
                       value="<?= htmlspecialchars($_POST['no_hp'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label>Alamat</label>
                <textarea name="alamat" class="input-control" rows="2"><?= htmlspecialchars($_POST['alamat'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label>Password</label>
                <div class="password-wrapper">
                    <input type="password" name="password" id="pass1" class="input-control" required>
                    <button type="button" class="toggle-password-btn" onclick="togglePassword('pass1', 'icon1')">
                        <svg id="icon1" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                    </button>
                </div>
            </div>

            <div class="form-group">
                <label>Konfirmasi Password</label>
                <div class="password-wrapper">
                    <input type="password" name="password2" id="pass2" class="input-control" required>
                    <button type="button" class="toggle-password-btn" onclick="togglePassword('pass2', 'icon2')">
                        <svg id="icon2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                    </button>
                </div>
            </div>

            <button type="submit" class="button button-full">
                Daftar Customer
            </button>

            <button type="button" class="button button-ghost button-full"
                    onclick="window.location.href='customer_login.php'">
                Sudah punya akun? Login
            </button>
        </form>

        <p class="auth-footer-text">
            © <?= date('Y') ?> Sistem Informasi Apotek
        </p>
    </div>
</div>

<script>
    // ICON DATA (SVG PATHS)
    const eyeOpen = '<path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />';
    
    const eyeSlash = '<path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />';

    function togglePassword(inputId, iconId) {
        const input = document.getElementById(inputId);
        const iconSvg = document.getElementById(iconId);

        if (input.type === "password") {
            // Ubah jadi teks (Kelihatan)
            input.type = "text";
            iconSvg.innerHTML = eyeSlash; // Ganti ikon jadi mata dicoret
        } else {
            // Ubah jadi password (Titik-titik)
            input.type = "password";
            iconSvg.innerHTML = eyeOpen; // Ganti ikon jadi mata biasa
        }
    }
</script>

</body>
</html>