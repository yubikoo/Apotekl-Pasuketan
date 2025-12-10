<?php
require 'config.php';

// Pastikan session sudah start
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$customerLogged = isset($_SESSION['customer_id']);

// --- [FUNGSI BARU] UPDATE DATABASE KERANJANG ---
function syncCartToDB($pdo, $customerId, $cartSession) {
    // 1. Hapus dulu semua isi keranjang user ini di DB (biar bersih & gampang)
    $stmt = $pdo->prepare("DELETE FROM keranjang WHERE customer_id = ?");
    $stmt->execute([$customerId]);

    // 2. Masukkan ulang data terbaru dari Session
    if (!empty($cartSession)) {
        $stmtInsert = $pdo->prepare("INSERT INTO keranjang (customer_id, obat_id, qty) VALUES (?, ?, ?)");
        foreach ($cartSession as $obatId => $qty) {
            $stmtInsert->execute([$customerId, $obatId, $qty]);
        }
    }
}
// ------------------------------------------------

// --- LOGIC HANDLE CART ACTIONS ---
// 1. Tambah ke keranjang (dari katalog)
if (isset($_GET['action']) && $_GET['action'] == 'add' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    // Jika sudah ada, tambah qty, jika belum set 1
    if (isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id]++;
    } else {
        $_SESSION['cart'][$id] = 1;
    }

    // [BARU] Simpan ke DB jika login
    if ($customerLogged) {
        syncCartToDB($pdo, $_SESSION['customer_id'], $_SESSION['cart']);
    }

    header("Location: cart.php");
    exit;
}

// 2. Hapus item
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    unset($_SESSION['cart'][$id]);

    // [BARU] Simpan ke DB jika login
    if ($customerLogged) {
        syncCartToDB($pdo, $_SESSION['customer_id'], $_SESSION['cart']);
    }

    header("Location: cart.php");
    exit;
}

// 3. Kosongkan keranjang
if (isset($_POST['empty_cart'])) {
    unset($_SESSION['cart']);

    // [BARU] Hapus di DB jika login
    if ($customerLogged) {
        syncCartToDB($pdo, $_SESSION['customer_id'], []); 
    }

    header("Location: cart.php");
    exit;
}

// 4. Update quantity
if (isset($_POST['update_cart'])) {
    if (isset($_POST['qty']) && is_array($_POST['qty'])) {
        foreach ($_POST['qty'] as $id => $qty) {
            $qty = intval($qty);
            if ($qty <= 0) {
                unset($_SESSION['cart'][$id]);
            } else {
                $_SESSION['cart'][$id] = $qty;
            }
        }
    }

    // [BARU] Simpan ke DB jika login
    if ($customerLogged) {
        syncCartToDB($pdo, $_SESSION['customer_id'], $_SESSION['cart']);
    }

    header("Location: cart.php");
    exit;
}

// --- AMBIL DATA PRODUK UNTUK KERANJANG ---
$cartItems = [];
$totalBelanja = 0;

if (!empty($_SESSION['cart'])) {
    // Ambil semua ID produk di keranjang
    $ids = array_keys($_SESSION['cart']);
    if (!empty($ids)) {
        // Query ke database menggunakan IN clause
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT * FROM obat WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Gabungkan data produk dengan quantity dari session
        foreach ($products as $product) {
            $id = $product['id'];
            $qty = $_SESSION['cart'][$id];
            $subtotal = $product['harga'] * $qty;
            
            $product['qty'] = $qty;
            $product['subtotal'] = $subtotal;
            $cartItems[] = $product;
            
            $totalBelanja += $subtotal;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Keranjang Belanja - Apotek Pasuketan</title>
    <link rel="stylesheet" href="assets/style.css?v=<?= time() ?>">
</head>
<body>

<nav class="navbar">
    <div class="navbar-inner">
        <a href="index.php" class="nav-logo">
            <div class="nav-logo-icon">💊</div>
            <div class="nav-logo-text">
                <span class="nav-logo-title">Apotek Pasuketan </span>
            </div>
        </a>
        <div class="nav-right">
            <a href="index.php" class="nav-link">Katalog</a>
            <?php if ($customerLogged): ?>
                <div class="nav-cta" style="background:var(--primary-light); color:var(--primary-dark)!important;">
                    Halo, <?= htmlspecialchars($_SESSION['customer_name']) ?>
                </div>
            <?php else: ?>
                <a href="customer_login.php" class="nav-link">Login</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<div class="container">
    
    <div style="margin: 40px 0 30px;">
        <h1 style="font-size: 28px; font-weight: 800; margin: 0;">Keranjang Belanja</h1>
        <p style="color: var(--text-grey);">Periksa kembali daftar obat sebelum checkout.</p>
    </div>

    <?php if (empty($cartItems)): ?>
        
        <div class="empty-cart-container">
            <span class="empty-icon">🛒</span>
            <h2 class="empty-title">Keranjang masih kosong</h2>
            <p class="empty-text">Sepertinya Anda belum menambahkan obat atau vitamin apa pun ke keranjang.</p>
            <a href="index.php" class="button">
                Mulai Belanja Sekarang
            </a>
        </div>

    <?php else: ?>

        <form method="post" action="">
            <div class="cart-page-grid">
                
                <div class="cart-items-card">
                    <table class="cart-table">
                        <thead>
                            <tr>
                                <th width="50%">Produk</th>
                                <th>Harga</th>
                                <th>Qty</th>
                                <th>Total</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cartItems as $item): ?>
                            <tr>
                                <td>
                                    <div class="cart-product-info">
                                        <?php if(!empty($item['foto'])): ?>
                                            <img src="uploads/<?= htmlspecialchars($item['foto']) ?>" class="cart-thumb" alt="Obat">
                                        <?php else: ?>
                                            <div class="cart-thumb" style="display:flex;align-items:center;justify-content:center;font-size:20px;">💊</div>
                                        <?php endif; ?>
                                        
                                        <div class="cart-product-details">
                                            <h4><?= htmlspecialchars($item['nama_obat']) ?></h4>
                                            <span><?= htmlspecialchars($item['kategori'] ?? 'Umum') ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td>Rp <?= number_format($item['harga'], 0, ',', '.') ?></td>
                                <td>
                                    <input type="number" name="qty[<?= $item['id'] ?>]" value="<?= $item['qty'] ?>" min="1" class="qty-input">
                                </td>
                                <td style="font-weight:700; color:var(--text-dark);">
                                    Rp <?= number_format($item['subtotal'], 0, ',', '.') ?>
                                </td>
                                <td>
                                    <a href="cart.php?action=delete&id=<?= $item['id'] ?>" class="button danger" style="padding: 8px 12px; font-size:12px;" onclick="return confirm('Hapus item ini?')">
                                        Hapus
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <div style="padding: 20px; background: #f9fafb; display:flex; justify-content:space-between; border-top:1px solid var(--border);">
                        <button type="submit" name="empty_cart" class="button secondary danger" style="color: #dc2626; border-color:#fecaca;" onclick="return confirm('Kosongkan semua keranjang?')">
                            Kosongkan Keranjang
                        </button>
                        <button type="submit" name="update_cart" class="button secondary">
                            Update Jumlah (Qty)
                        </button>
                    </div>
                </div>

                <div class="cart-summary-card">
                    <div class="summary-title">Ringkasan Pesanan</div>
                    
                    <div class="summary-row">
                        <span>Total Harga Barang</span>
                        <span>Rp <?= number_format($totalBelanja, 0, ',', '.') ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Biaya Admin</span>
                        <span style="color:#10b981;">Gratis</span>
                    </div>
                    
                    <div class="summary-row total">
                        <span>Total Belanja</span>
                        <span class="summary-total-val">Rp <?= number_format($totalBelanja, 0, ',', '.') ?></span>
                    </div>

                    <div style="margin-top: 24px;">
                        <?php if ($customerLogged): ?>
                            <a href="checkout.php" class="button full" style="height: 50px; font-size: 16px;">
                                Checkout Sekarang
                            </a>
                        <?php else: ?>
                            <a href="customer_login.php" class="button full secondary">
                                Login untuk Checkout
                            </a>
                        <?php endif; ?>
                        
                        <a href="index.php" style="display:block; text-align:center; margin-top:12px; font-size:13px; color:var(--text-grey);">
                            ← Lanjut Belanja
                        </a>
                    </div>
                </div>

            </div>
        </form>

    <?php endif; ?>

</div>

</body>
</html>