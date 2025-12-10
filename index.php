<?php
require 'config.php';

$loggedIn = isset($_SESSION['user_id']); // Admin
$customerLogged = isset($_SESSION['customer_id']); // Customer

// --- LOGIC BARU: AMBIL FOTO PROFILE TERBARU ---
$customerPhoto = ''; // Default kosong
if ($customerLogged) {
    // Ambil data foto langsung dari database agar selalu update
    $stmtProfile = $pdo->prepare("SELECT foto FROM customers WHERE id = ?");
    $stmtProfile->execute([$_SESSION['customer_id']]);
    $dataProfile = $stmtProfile->fetch();
    
    // Simpan nama file foto jika ada
    if ($dataProfile && !empty($dataProfile['foto'])) {
        $customerPhoto = $dataProfile['foto'];
    }
}

// Logic Search & Pagination
$keyword = trim($_GET['q'] ?? '');
$filterKategori = trim($_GET['kategori'] ?? '');
$perPage = 8; 
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $perPage;

$whereParts = []; $params = [];
if ($keyword !== '') { $whereParts[] = "nama_obat LIKE ?"; $params[] = "%$keyword%"; }
if ($filterKategori !== '') { $whereParts[] = "kategori = ?"; $params[] = $filterKategori; }
$where = $whereParts ? 'WHERE ' . implode(' AND ', $whereParts) : '';

$stmt = $pdo->prepare("SELECT COUNT(*) AS total FROM obat $where");
$stmt->execute($params);
$total = $stmt->fetch()['total'] ?? 0;
$totalPages = $total > 0 ? ceil($total / $perPage) : 1;

$stmt = $pdo->prepare("SELECT * FROM obat $where ORDER BY id DESC LIMIT $offset, $perPage");
$stmt->execute($params);
$obatList = $stmt->fetchAll();

$katStmt = $pdo->query("SELECT DISTINCT kategori FROM obat ORDER BY kategori");
$kategoriList = $katStmt->fetchAll(PDO::FETCH_COLUMN);
?>

<?php
// sesuaikan alamat & nomor WA di sini (letakkan di atas file, sebelum HTML output)
$apotek_address = 'Jl. Perjuangan No. 45, Cirebon, Jawa Barat';
$maps_url = 'https://www.google.com/maps/place/Apotik+Pasuketan+Perum/@-6.7482064,108.5613175,20z/data=!4m6!3m5!1s0x2e6f1da2864d4803:0xd07f70a22e88d4c2!8m2!3d-6.7482715!4d108.5616481!16s%2Fg%2F1pzt108jv!5m1!1e4?authuser=0&entry=ttu&g_ep=EgoyMDI1MTIwMi4wIKXMDSoASAFQAw%3D%3D' . rawurlencode($apotek_address);

// WA: gunakan format international tanpa + (contoh untuk ID: 62812xxxx)
$wa_number = '6281234567890'; // <-- ganti dengan nomor WA kamu (kode negara tanpa +)
$wa_text = rawurlencode('Halo Apotek Pasuketan, saya mau tanya tentang produk dan layanan.');
$wa_url = "https://wa.me/{$wa_number}?text={$wa_text}";
?>


<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Apotek Pasuketan</title>
    <link rel="stylesheet" href="assets/style.css?v=<?= time() ?>">
</head>
<body>

<nav class="navbar">
    <div class="navbar-inner">
        <a href="index.php" class="nav-logo">
            <div class="nav-logo-icon">💊</div>
            <div class="nav-logo-text">
                <span class="nav-logo-title">Apotek Pasuketan</span>
                <span class="nav-logo-subtitle">Sehat untuk keluarga</span>
            </div>
        </a>

        <div class="nav-right">
            <?php if ($customerLogged): ?>
                <a href="index.php" class="nav-link">Beranda</a>
                <a href="cart.php" class="nav-link">Keranjang</a>

                <div class="dropdown nav-profile">
                    <button class="dropdown-btn" onclick="toggleDropdown(event)">
                        
                        <?php if (!empty($customerPhoto) && file_exists('uploads/' . $customerPhoto)): ?>
                            <img src="uploads/<?= htmlspecialchars($customerPhoto) ?>" alt="Profil" class="nav-avatar-img">
                        <?php else: ?>
                            <span class="avatar-circle">
                                <?= strtoupper(substr($_SESSION['customer_name'], 0, 1)) ?>
                            </span>
                        <?php endif; ?>

                        <span class="nav-hello">Halo, <?= htmlspecialchars($_SESSION['customer_name']) ?></span>
                        <span class="nav-caret">▼</span>
                    </button>
                    
                    <div id="myDropdown" class="dropdown-content">
                        <a href="customer_dashboard.php">Riwayat Belanja</a>
                        <a href="customer_profile.php">Edit Profil</a>
                        <a href="customer_logout.php" style="color:red;">Logout</a>
                    </div>
                </div>

            <?php else: ?>
                <a href="customer_login.php" class="nav-login">Masuk</a>
                <a href="customer_register.php" class="button nav-cta">Daftar</a>
            <?php endif; ?>

            <?php if ($loggedIn): ?>
                <a href="admin_dashboard.php" class="nav-link nav-admin">Admin</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<div class="container">

<?php
// Ambil banner dari database (maksimal slot 1–3)
$stmtBanner = $pdo->query("SELECT slot, file_name FROM banners WHERE slot IN (1,2,3) ORDER BY slot ASC");
$bannerRows = $stmtBanner->fetchAll(PDO::FETCH_ASSOC);

$bannerData = [
    1 => [
        'title' => 'Promo Akhir Tahun',
        'desc'  => 'Diskon hingga 40% untuk vitamin dan suplemen pilihan!',
    ],
    2 => [
        'title' => 'Gratis Ongkir',
        'desc'  => 'Pembelian obat minimal Rp 50.000 bebas ongkir area Cirebon!',
    ],
    3 => [
        'title' => 'Obat Original & Terpercaya',
        'desc'  => 'Semua produk 100% asli dengan izin BPOM dan harga terjangkau.',
    ]
];

$bannerUrls = [];
foreach ($bannerRows as $b) {
    if (!empty($b['file_name']) && file_exists("uploads/" . $b['file_name'])) {
        $bannerUrls[$b['slot']] = "uploads/" . $b['file_name'];
    }
}
?>
<div class="hero-top">
  <div class="hero-banner-slider">
    <?php foreach ($bannerUrls as $slot => $burl): ?>
        <?php
        $bg = "linear-gradient(to right,
            rgba(16,185,129,0.90) 0%,
            rgba(16,185,129,0.90) 45%,
            rgba(16,185,129,0.45) 65%,
            rgba(16,185,129,0.10) 85%,
            rgba(16,185,129,0.00) 100%
        ), url('{$burl}')";
        ?>

        <div class="hero-banner-slide <?= $slot == 1 ? 'active' : '' ?>" 
             style="background-image: <?= htmlspecialchars($bg) ?>;">

          <div class="hero-label">Promo</div>
          <h2><?= $bannerData[$slot]['title'] ?></h2>
          <p><?= $bannerData[$slot]['desc'] ?></p>

        </div>
    <?php endforeach; ?>
  </div>
</div>

        <?php
// sesuaikan alamat & nomor WA di sini
$apotek_address = 'Jl. Perjuangan No. 45, Cirebon, Jawa Barat';
$maps_url = 'https://www.google.com/maps/place/Apotik+Pasuketan+Perum/@-6.7482064,108.5613175,20z/data=!4m6!3m5!1s0x2e6f1da2864d4803:0xd07f70a22e88d4c2!8m2!3d-6.7482715!4d108.5616481!16s%2Fg%2F1pzt108jv!5m1!1e4?authuser=0&entry=ttu&g_ep=EgoyMDI1MTIwMi4wIKXMDSoASAFQAw%3D%3D' . rawurlencode($apotek_address);

// WA: gunakan format international tanpa + (contoh untuk ID: 62812xxxx)
$wa_number = '6285771032124'; // <-- ganti dengan nomor WA kamu (dengan kode negara)
$wa_text = rawurlencode('Halo Apotek Pasuketan, saya mau tanya tentang produk dan layanan.');
$wa_url = "https://wa.me/{$wa_number}?text={$wa_text}";
?>


    <div class="home-hero">
        <div class="home-hero-left">
            <div class="hero-pill-badge">Apotek Terpercaya</div>
            <h1>Halo, <?= $customerLogged ? htmlspecialchars($_SESSION['customer_name']) : 'Sobat Sehat' ?> 👋</h1>
            <p>
                Selamat datang. Kami menyediakan obat-obatan lengkap, vitamin original, dan alat kesehatan dengan standar pelayanan kefarmasian terbaik.
            </p>
            <div style="display:flex; gap:12px;">
                <a href="#katalog" class="button">Mulai Belanja</a>
                <a href="history.php" class="button secondary">Cek Riwayat</a>
            </div>
        </div>

        <div class="home-hero-right">
            <div class="hero-info-card">
                <h3>🕒 Jam Operasional</h3>
                <p>Senin – Sabtu <br> 08.00 – 21.00 WIB</p>
            </div>
            <div class="hero-info-card">
                <h3>📍 Lokasi Apotek</h3>
                <p>Jl. Ciremai Raya No.59 <br> Kecapi, Kec. Harjamukti, Kota Cirebon, Jawa Barat 45142 </p>
                <!-- tombol buka maps -->
        <div style="margin-top:10px;">
            <a href="<?= htmlspecialchars($maps_url) ?>" target="_blank" rel="noopener noreferrer" class="button small">
                Lihat di Maps
            </a>
            </div>
        </div>                
            <div class="hero-info-card">
                <h3>📞 Layanan Pelanggan</h3>
                <p>WA: 0812-3456-7890</p>
                <!-- tombol WA -->
                <div>
                <a href="<?= htmlspecialchars($wa_url) ?>" target="_blank" rel="noopener noreferrer" class="button small">
                Chat via WhatsApp
                </a>
                <!-- optional: tombol telepon -->
                <a href="tel:081234567890" class="button small secondary" style="margin-left:8px;">
                Telepon
                </a>
            </div>
            </div>
        </div>
    </div>

    <div id="katalog" class="filter-container">
        <h3>Cari Obat:</h3>
        <form style="display:flex; flex:1; gap:10px;" method="get">
            <input type="text" name="q" placeholder="Contoh: Paracetamol, Vitamin..." value="<?= htmlspecialchars($keyword) ?>">
            <select name="kategori">
                <option value="">Semua Kategori</option>
                <?php foreach ($kategoriList as $kat): ?>
                    <option value="<?= htmlspecialchars($kat) ?>" <?= $filterKategori === $kat ? 'selected' : '' ?>>
                        <?= htmlspecialchars(ucfirst($kat)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="button">Cari</button>
            <?php if($keyword || $filterKategori): ?>
                <a href="index.php" class="button secondary">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if ($obatList): ?>
        <div class="obat-grid">
            <?php foreach ($obatList as $o): ?>
                <div class="obat-card">
                    <div class="obat-card-image">
                        <?php if (!empty($o['foto'])): ?>
                            <img src="uploads/<?= htmlspecialchars($o['foto']) ?>" alt="<?= htmlspecialchars($o['nama_obat']) ?>">
                        <?php else: ?>
                            <div style="width:60px; height:60px; background:#e5e7eb; border-radius:50%; display:flex; align-items:center; justify-content:center; color:#9ca3af; font-size:24px;">💊</div>
                        <?php endif; ?>
                    </div>
                    <div class="obat-card-body">
                        <div class="obat-kategori"><?= htmlspecialchars($o['kategori']) ?></div>
                        <div class="obat-nama"><?= htmlspecialchars($o['nama_obat']) ?></div>
                        <div class="obat-stok" style="font-size:12px; color:var(--text-grey);">Stok tersedia: <?= $o['stok'] ?></div>
                        <div class="obat-harga">Rp <?= number_format($o['harga'], 0, ',', '.') ?></div>
                    </div>
                    <div class="obat-card-footer">
                        <?php if ($customerLogged): ?>
                            <a href="cart.php?action=add&id=<?= $o['id'] ?>" class="button full">
                                + Keranjang
                            </a>
                        <?php else: ?>
                            <a href="customer_login.php" class="button full">Login untuk Beli</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div style="text-align: center; margin-bottom: 40px;">
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <a href="?page=<?= $p ?>&q=<?= urlencode($keyword) ?>&kategori=<?= urlencode($filterKategori) ?>" 
                   class="button <?= $p == $page ? '' : 'secondary' ?>" style="margin: 0 2px;">
                   <?= $p ?>
                </a>
            <?php endfor; ?>
        </div>
    <?php else: ?>
        <div style="text-align:center; padding:60px; background:white; border-radius:16px;">
            <div style="font-size:40px;">🔍</div>
            <h3>Obat tidak ditemukan</h3>
            <p style="color:var(--text-grey);">Silakan cari dengan kata kunci lain.</p>
        </div>
    <?php endif; ?>

</div>

<footer class="site-footer">
    <div class="container">
        <div class="footer-content">
            <div class="footer-col">
                <h4>Apotek Pasuketan</h4>
                <p>Melayani dengan sepenuh hati untuk kesehatan keluarga Anda. Produk asli, harga terjangkau, dan pelayanan profesional.</p>
            </div>
            <div class="footer-col">
                <h4>Menu Pelanggan</h4>
                <a href="index.php">Beranda</a>
                <a href="customer_login.php">Login Member</a>
                <a href="cart.php">Keranjang Belanja</a>
            </div>
            <div class="footer-col">
                <h4>Informasi</h4>
                <a href="#">Tentang Kami</a>
                <a href="#">Kebijakan Privasi</a>
                <a href="#">Syarat & Ketentuan</a>
             </div>
        </div>
        <div class="footer-bottom">
            &copy; <?= date('Y') ?> Apotek Pasuketan. All rights reserved.
            <br><br>
            <a href="login.php" class="admin-link">Administrator Login</a>
        </div>
    </div>
</footer>

<div class="chat-widget-btn" onclick="toggleChat()">💬</div>

<div class="chat-box" id="chatBox">
    <div class="chat-header">
        <span>Asisten Apoteker 🤖</span>
        <span style="cursor:pointer;" onclick="toggleChat()">✖</span>
    </div>
    <div class="chat-messages" id="chatMessages">
        <div class="msg bot">
            Halo! 👋 Saya bot pintar Apotek Pasuketan.<br>
            Ketik keluhan Anda (contoh: <b>pusing, flu, demam</b>), saya akan carikan obatnya!
        </div>
    </div>
    <div class="chat-input-area">
        <input type="text" id="chatInput" placeholder="Ketik keluhan..." onkeypress="handleEnter(event)">
        <button onclick="sendMessage()">Kirim</button>
    </div>
</div>

<script>
function toggleDropdown(event) {
    event.stopPropagation();
    document.getElementById("myDropdown").classList.toggle("show");
}

window.onclick = function(event) {
  if (!event.target.matches('.dropdown-btn') && !event.target.closest('.dropdown-btn')) {
    var dropdowns = document.getElementsByClassName("dropdown-content");
    var i;
    for (i = 0; i < dropdowns.length; i++) {
      var openDropdown = dropdowns[i];
      if (openDropdown.classList.contains('show')) {
        openDropdown.classList.remove('show');
      }
    }
  }
}

function toggleChat() {
    const box = document.getElementById('chatBox');
    if (box.style.display === 'none' || box.style.display === '') {
        box.style.display = 'flex';
        document.getElementById('chatInput').focus();
    } else {
        box.style.display = 'none';
    }
}

function handleEnter(e) { if (e.key === 'Enter') sendMessage(); }

function sendMessage() {
    const input = document.getElementById('chatInput');
    const msg = input.value.trim();
    if (!msg) return;

    addBubble(msg, 'user');
    input.value = '';
    const loadingId = addBubble('Sedang mencari obat...', 'bot');

    fetch('chatbot.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ pesan: msg })
    })
    .then(response => response.json())
    .then(data => {
        document.getElementById(loadingId).remove();
        addBubble(data.reply, 'bot');
    })
    .catch(error => {
        document.getElementById(loadingId).remove();
        addBubble('Maaf, terjadi kesalahan koneksi.', 'bot');
    });
}

function addBubble(text, type) {
    const container = document.getElementById('chatMessages');
    const div = document.createElement('div');
    div.className = `msg ${type}`;
    div.id = 'msg-' + Date.now();
    div.innerHTML = text;
    container.appendChild(div);
    container.scrollTop = container.scrollHeight;
    return div.id;
}

document.addEventListener('DOMContentLoaded', function () {
    const slides = document.querySelectorAll('.hero-banner-slide');
    if (!slides.length) return;
    let current = 0;
    setInterval(() => {
        slides[current].classList.remove('active');
        current = (current + 1) % slides.length;
        slides[current].classList.add('active');
    }, 5000);
});
</script>

</body>
</html>