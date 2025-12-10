<?php
require 'config.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Ambil id dari GET
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    die("ID tidak valid.");
}

// Ambil data obat dulu untuk cek foto
$stmt = $pdo->prepare("SELECT * FROM obat WHERE id = ?");
$stmt->execute([$id]);
$obat = $stmt->fetch();

if (!$obat) {
    die("Data obat tidak ditemukan.");
}

// Hapus record di database
$stmt = $pdo->prepare("DELETE FROM obat WHERE id = ?");
$stmt->execute([$id]);

// Hapus foto kalau ada
if ($obat['foto']) {
    $path = __DIR__ . '/uploads/' . $obat['foto'];
    if (file_exists($path)) {
        unlink($path);
    }
}

// Setelah hapus, balik ke halaman utama
header("Location: index.php");
exit;
