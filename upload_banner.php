<?php
// upload_banner.php
require 'config.php'; // pastikan $pdo tersedia and session/admin check jika perlu

// hanya admin (opsional)
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin_dashboard.php');
    exit;
}

// validasi slot (harus ada dan 1..3)
$slot = isset($_POST['slot']) ? intval($_POST['slot']) : 0;
if ($slot < 1 || $slot > 3) {
    $_SESSION['flash_error'] = 'Slot banner tidak valid!';
    header('Location: admin_dashboard.php');
    exit;
}

// validasi file
if (!isset($_FILES['banner']) || $_FILES['banner']['error'] !== UPLOAD_ERR_OK) {
    $_SESSION['flash_error'] = 'File upload gagal atau tidak ada.';
    header('Location: admin_dashboard.php');
    exit;
}

$file = $_FILES['banner'];
$maxBytes = 3 * 1024 * 1024; // 3MB
if ($file['size'] > $maxBytes) {
    $_SESSION['flash_error'] = 'File terlalu besar (maks 3MB).';
    header('Location: admin_dashboard.php');
    exit;
}

// cek mime type aman
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file['tmp_name']);
$allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
if (!isset($allowed[$mime])) {
    $_SESSION['flash_error'] = 'Tipe file tidak didukung. Gunakan JPG / PNG / WEBP.';
    header('Location: admin_dashboard.php');
    exit;
}

// siapkan nama file aman
$ext = $allowed[$mime];
$filename = sprintf('banner_%d_%s.%s', $slot, bin2hex(random_bytes(6)), $ext);
$uploadDir = __DIR__ . '/uploads';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
$dest = $uploadDir . '/' . $filename;

// pindah file
if (!move_uploaded_file($file['tmp_name'], $dest)) {
    $_SESSION['flash_error'] = 'Gagal menyimpan file ke server.';
    header('Location: admin_dashboard.php');
    exit;
}

// ambil nama file lama supaya bisa dihapus
$stmt = $pdo->prepare("SELECT file_name FROM banners WHERE slot = ?");
$stmt->execute([$slot]);
$old = $stmt->fetchColumn();

// update DB (gunakan prepared statement)
$update = $pdo->prepare("UPDATE banners SET file_name = ?, uploaded_at = NOW() WHERE slot = ?");
$ok = $update->execute([$filename, $slot]);

if (!$ok) {
    // rollback: hapus file baru jika gagal update
    @unlink($dest);
    $_SESSION['flash_error'] = 'Gagal menyimpan info banner ke database.';
    header('Location: admin_dashboard.php');
    exit;
}

// hapus file lama jika ada dan berbeda
if ($old && $old !== $filename) {
    $oldPath = $uploadDir . '/' . $old;
    if (is_file($oldPath)) @unlink($oldPath);
}

$_SESSION['flash_success'] = 'Banner slot ' . $slot . ' berhasil diupload.';
header('Location: admin_dashboard.php');
exit;
