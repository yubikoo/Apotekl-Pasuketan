<?php
require 'config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = "Username dan password wajib diisi.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            header("Location: index.php");
            exit;
        } else {
            $error = "Username atau password salah.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login - Apotek</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="auth-body">

<div class="auth-wrapper">
    <div class="auth-card">

        <div class="auth-brand">
            <div class="auth-logo">💊</div>
            <div>
                <h1 class="auth-title">ApotekKu</h1>
                <p class="auth-subtitle">Panel admin untuk mengelola data obat</p>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="alert error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="post" class="auth-form">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" class="input-control"
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" class="input-control">
            </div>

            <button type="submit" class="button button-primary button-full">
                Login
            </button>

            <button type="button" class="button button-ghost button-full"
                    onclick="window.location.href='register.php'">
                Daftar
            </button>
        </form>

        <p class="auth-footer-text">
            © <?= date('Y') ?> Sistem Informasi Apotek
        </p>

    </div>
</div>

</body>

</html>
