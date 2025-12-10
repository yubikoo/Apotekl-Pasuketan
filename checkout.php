<?php
require 'config.php';

// ====== CEK LOGIN CUSTOMER ======
if (!isset($_SESSION['customer_id'])) {
    header('Location: customer_login.php');
    exit;
}

$customerId   = $_SESSION['customer_id'];
$customerName = $_SESSION['customer_name'] ?? 'Customer';

// ====== CEK KERANJANG ======
if (empty($_SESSION['cart'])) {
    header('Location: index.php');
    exit;
}

// ====== AMBIL DATA OBAT DARI KERANJANG ======
$ids = array_keys($_SESSION['cart']);

$items  = [];
$total  = 0;
$errors = [];

if (!empty($ids)) {
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM obat WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $row) {
        $obatId = (int)$row['id'];
        $nama   = $row['nama_obat'];
        $harga  = (int)$row['harga'];
        $stok   = (int)$row['stok'];
        $qty    = (int)($_SESSION['cart'][$obatId] ?? 0);

        if ($qty <= 0) {
            continue;
        }

        // stok habis
        if ($stok <= 0) {
            $errors[] = "Stok <strong>" . htmlspecialchars($nama) . "</strong> sudah habis.";
            continue;
        }

        // stok kurang
        if ($qty > $stok) {
            $errors[] = "Stok <strong>" . htmlspecialchars($nama) . "</strong> hanya {$stok} pcs (di keranjang {$qty}).";
            $qty = $stok;
        }

        $subtotal = $harga * $qty;
        $total   += $subtotal;

        $items[] = [
            'id'       => $obatId,
            'nama'     => $nama,
            'harga'    => $harga,
            'qty'      => $qty,
            'subtotal' => $subtotal,
            'stok'     => $stok
        ];
    }
}

// kalau tidak ada item valid
if (empty($items)) {
    $_SESSION['cart'] = [];
    $errors[] = "Tidak ada item yang bisa diproses karena stok tidak mencukupi.";
}

// ====== PROSES SAAT TOMBOL KONFIRMASI DIKLIK ======
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($errors) && !empty($items)) {

    $catatan = trim($_POST['catatan'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');

    try {
        $pdo->beginTransaction();

        // INSERT ke tabel transaksi
        // pastikan struktur tabel transaksi:
        // id, customer_id, total, status, customer_phone, catatan, created_at (auto)
        $stmt = $pdo->prepare("
            INSERT INTO transaksi (customer_id, total, status, customer_phone, catatan)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$customerId, $total, 'Selesai', $phone, $catatan]);

        $transaksiId = $pdo->lastInsertId();

        // INSERT detail + update stok
        // pastikan nama tabel & kolom sesuai:
        // detail_transaksi: id, transaksi_id, obat_id, qty, harga, subtotal
        $detailStmt = $pdo->prepare("
            INSERT INTO detail_transaksi (transaksi_id, obat_id, qty, harga, subtotal)
            VALUES (?, ?, ?, ?, ?)
        ");

        $stokStmt = $pdo->prepare("
            UPDATE obat
            SET stok = stok - ?
            WHERE id = ? AND stok >= ?
        ");

        foreach ($items as $item) {
            // detail transaksi
            $detailStmt->execute([
                $transaksiId,
                $item['id'],
                $item['qty'],
                $item['harga'],
                $item['subtotal']
            ]);

            // kurangi stok
            $stokStmt->execute([
                $item['qty'],
                $item['id'],
                $item['qty']
            ]);
        }

        $pdo->commit();

        // kosongkan keranjang
        $_SESSION['cart'] = [];

        // simpan info transaksi terakhir (opsional)
        $_SESSION['last_checkout'] = [
            'transaksi_id' => $transaksiId,
            'total'        => $total,
            'items'        => $items,
            'catatan'      => $catatan
        ];

        header('Location: checkout_success.php');
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        $errors[] = "Terjadi kesalahan saat menyimpan transaksi: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Checkout - Apotek</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<div class="navbar">
    <span>Apotek Pasuketanerhana</span>
    <span style="float:right;">
        <a href="index.php">Katalog</a> |
        <a href="cart.php">Keranjang</a>
    </span>
</div>

<div class="container">
    <h2>Checkout</h2>

    <?php if (!empty($errors)): ?>
        <div class="alert error">
            <?php foreach ($errors as $e): ?>
                <div><?= $e ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (empty($items)): ?>
        <p>Tidak ada item yang bisa di-checkout.</p>
        <a href="index.php" class="button">← Kembali ke katalog</a>
    <?php else: ?>

        <table class="table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Obat</th>
                    <th>Harga</th>
                    <th>Qty</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($items as $i => $item): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= htmlspecialchars($item['nama']) ?></td>
                    <td>Rp <?= number_format($item['harga'], 0, ',', '.') ?></td>
                    <td><?= $item['qty'] ?></td>
                    <td>Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="4" style="text-align:right;">Total:</th>
                    <th>Rp <?= number_format($total, 0, ',', '.') ?></th>
                </tr>
            </tfoot>
        </table>

        <form method="post" style="margin-top: 10px; max-width: 480px;">
            <div class="form-group">
                <label>Catatan untuk pesanan (optional)</label>
                <textarea name="catatan" class="input-control" rows="2"
                    placeholder="Contoh: tolong antar sebelum jam 9 pagi, atau ganti obat merek lain jika kosong"></textarea>
            </div>

            <div class="form-group">
                <label>No. Telepon</label>
                <input type="text" name="phone" class="input-control" required>
            </div>

            <button type="submit" class="button button-primary">
                Konfirmasi Checkout
            </button>
            <a href="cart.php" class="button secondary">← Kembali ke keranjang</a>
        </form>

    <?php endif; ?>
</div>

</body>
</html>
