<?php
require 'config.php';

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama     = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';

    // Validasi
    if ($nama === '' || $username === '' || $email === '' || $password === '' || $password2 === '') {
        $errors[] = "Semua field wajib diisi.";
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

    // Cek username sudah dipakai?
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $errors[] = "Username sudah digunakan.";
        }
    }

    // Simpan user
    if (empty($errors)) {
        $hash = password_hash(password: $password, algo: PASSWORD_BCRYPT);
        $stmt = $pdo->prepare(query: "INSERT INTO users (nama, username, email, password_hash) VALUES (?, ?, ?, ?)");
        $stmt->execute(params: [$nama, $username, $email, $hash]);
        $success = "Registrasi berhasil! Silakan login.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Register - Apotek</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="container">
    <h2>Register Akun</h2>
    <?php if ($errors): ?>
        <div class="alert error">
            <?php foreach ($errors as $e): ?>
                <div><?= htmlspecialchars(string: $e) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert success"><?= htmlspecialchars(string: $success) ?></div>
    <?php endif; ?>

    <form method="post">
        <label>Nama Lengkap</label>
        <input type="text" name="nama" value="<?= htmlspecialchars(string: $_POST['nama'] ?? '') ?>">

        <label>Username</label>
        <input type="text" name="username" value="<?= htmlspecialchars(string: $_POST['username'] ?? '') ?>">

        <label>Email</label>
        <input type="email" name="email" value="<?= htmlspecialchars(string: $_POST['email'] ?? '') ?>">

        <label>Password</label>
        <input type="password" name="password">

        <label>Konfirmasi Password</label>
        <input type="password" name="password2">

        <button type="submit" class="button">Daftar</button>
        <a href="login.php" class="button secondary">Sudah punya akun? Login</a>
    </form>
</div>
</body>
</html>
