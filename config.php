<?php
session_start();

date_default_timezone_set('Asia/Jakarta');


$host = 'db_apotek';   // NAMA SERVICE MySQL di docker-compose
$db   = 'apotek_db';
$user = 'userphp';
$pass = 'userphp123';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$db;charset=utf8mb4",
        $user,
        $pass
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Koneksi gagal: " . $e->getMessage());
}
?>
