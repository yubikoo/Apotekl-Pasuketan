<?php
require 'config.php';

$error = '';
$success_msg = '';

// Cek apakah ada pesan sukses dari halaman register
if (isset($_GET['registered'])) {
    $success_msg = "Registrasi berhasil! Silakan login.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = "Username dan password wajib diisi.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM customers WHERE username = ? OR email = ?");
        $stmt->execute([$username, $username]); // Bisa login pakai username atau email
        $cust = $stmt->fetch();

        if ($cust && password_verify($password, $cust['password_hash'])) {
            // Set session customer
            $_SESSION['customer_id']   = $cust['id'];
            $_SESSION['customer_name'] = $cust['nama'];

            // --- [BARU] LOGIC SINKRONISASI KERANJANG (DB -> SESSION) ---
            // 1. Ambil data keranjang dari Database milik user ini
            $stmtCart = $pdo->prepare("SELECT obat_id, qty FROM keranjang WHERE customer_id = ?");
            $stmtCart->execute([$cust['id']]);
            $dbCart = $stmtCart->fetchAll(PDO::FETCH_ASSOC);

            // 2. Masukkan ke Session
            if (!isset($_SESSION['cart'])) {
                $_SESSION['cart'] = [];
            }

            foreach ($dbCart as $item) {
                $oid = $item['obat_id'];
                $qty = $item['qty'];
                // Data Database menimpa/menambah session
                $_SESSION['cart'][$oid] = $qty; 
            }
            // -----------------------------------------------------------

            // REDIRECT KE HOME (INDEX) SETELAH LOGIN
            header("Location: index.php");
            exit;
        } else {
            $error = "Username/email atau password salah.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login Customer - Apotek</title>
    <link rel="stylesheet" href="assets/style.css?v=9">
</head>
<body class="auth-body">

<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-brand">
            <div class="auth-logo">🛒</div>
            <div>
                <h1 class="auth-title">Login Customer</h1>
                <p class="auth-subtitle">Masuk untuk melanjutkan belanja</p>
            </div>
        </div>

        <?php if ($success_msg): ?>
            <div class="alert success"><?= htmlspecialchars($success_msg) ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="post" class="auth-form">
            <div class="form-group">
                <label>Username / Email</label>
                <input type="text" name="username" class="input-control" required
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" class="input-control" required>
            </div>

            <button type="submit" class="button button-full">
                Login
            </button>

            <button type="button" class="button button-ghost button-full"
                    onclick="window.location.href='customer_register.php'">
                Belum punya akun? Daftar
            </button>
        </form>

        <p class="auth-footer-text">
            © <?= date('Y') ?> Sistem Informasi Apotek
        </p>
    </div>
</div>

</body>
</html>