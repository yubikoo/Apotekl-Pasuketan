<?php
// 1. Matikan error reporting yang tampil di layar (supaya tidak merusak JSON)
error_reporting(0);
ini_set('display_errors', 0);

// 2. Mulai buffering (menahan output agar tidak bocor)
ob_start();

require 'config.php';

// Pastikan session aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set header agar browser tahu ini data JSON
header('Content-Type: application/json; charset=utf-8');

// Ambil input JSON
$inputJSON = file_get_contents('php://input');
$input = json_decode($inputJSON, true);
$pesanRaw = $input['pesan'] ?? '';

// Bersihkan input
$pesan = strtolower(trim(preg_replace('/[^a-z0-9 ]/i', '', $pesanRaw)));

// Cek Login
$isLoggedIn = isset($_SESSION['customer_id']);
$namaUser   = $isLoggedIn ? htmlspecialchars($_SESSION['customer_name']) : "Kak";

// --- KAMUS KATA ---
// Kita ubah jadi mengecek apakah kalimat MENGANDUNG kata ini (bukan persis sama)
$salamWords  = ['halo', 'hi', 'hai', 'pagi', 'siang', 'malam', 'assalamualaikum', 'permisi', 'hello'];
$kabarWords  = ['apa kabar', 'gimana kabar', 'sehat'];
$thanksWords = ['makasih', 'terima kasih', 'thanks', 'thank', 'tq'];
$botWords    = ['siapa kamu', 'robot', 'bot', 'kamu siapa'];
$byeWords    = ['dadah', 'bye', 'duluan', 'sampai jumpa'];

$response = "";

// Fungsi bantu cek kata dalam kalimat
function containsWord($kalimat, $kataArray) {
    foreach ($kataArray as $kata) {
        // Cek jika kata ada di dalam kalimat
        if (strpos($kalimat, $kata) !== false) {
            return true;
        }
    }
    return false;
}

// --- LOGIKA RESPON ---

if (!$pesan) {
    $response = "Halo! Saya Asisten Apoteker. Ada yang bisa saya bantu?";
}
// Cek Sapaan (Flexible: "Halo min" akan terdeteksi)
elseif (containsWord($pesan, $salamWords)) {
    $replies = [
        "Halo $namaUser! Selamat datang di Apotek Sederhana. Mau cari obat apa?",
        "Hai $namaUser! Ada keluhan kesehatan yang bisa saya bantu?",
        "Halo! Saya siap bantu carikan obat. Silakan ketik keluhannya."
    ];
    $response = $replies[array_rand($replies)];
}
elseif (containsWord($pesan, $kabarWords)) {
    $response = "Saya robot jadi selalu sehat! Semoga $namaUser juga sehat ya.";
}
elseif (containsWord($pesan, $thanksWords)) {
    $response = "Sama-sama $namaUser! Semoga lekas sembuh.";
}
elseif (containsWord($pesan, $byeWords)) {
    $response = "Sampai jumpa! Jaga kesehatan ya.";
}
elseif (containsWord($pesan, $botWords)) {
    $response = "Saya Bot Pintar Apotek Sederhana. Tugas saya mencarikan obat untuk kakak.";
}

// --- PENCARIAN OBAT ---
else {
    $ignoreWords = ['saya', 'aku', 'mau', 'ingin', 'cari', 'beli', 'obat', 'ada', 'ga', 'gak', 'dong', 'yang', 'untuk', 'buat', 'sakit', 'kena', 'lagi', 'tolong', 'di', 'ke', 'apa', 'kalo', 'obatnya', 'hallo', 'min', 'apakah', 'bisa'];
    
    $words = explode(' ', $pesan);
    $keywords = [];
    foreach ($words as $w) {
        if (!in_array($w, $ignoreWords) && strlen($w) > 2) {
            $keywords[] = $w;
        }
    }

    if (empty($keywords)) {
        $response = "Maaf, saya kurang paham. Bisa sebutkan keluhannya? (Contoh: pusing, flu, batuk)";
    } else {
        $sqlParts = [];
        $params = [];
        foreach ($keywords as $k) {
            $sqlParts[] = "(nama_obat LIKE ? OR kegunaan LIKE ?)";
            $params[] = "%$k%";
            $params[] = "%$k%";
        }
        
        $sql = "SELECT * FROM obat WHERE " . implode(' OR ', $sqlParts) . " LIMIT 3";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $obatList = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($obatList) {
            $response = "Ini rekomendasi obat untuk keluhan tersebut:<br><br>";

            foreach ($obatList as $o) {
                if ($o['stok'] > 0) {
                    $btn = "<a href='cart.php?action=add&id={$o['id']}' style='text-decoration:none; background:#10b981; color:white; padding:4px 10px; border-radius:15px; font-size:11px; font-weight:bold;'>+ Beli</a>";
                    $stokStatus = "<span style='color:#10b981; font-size:11px;'>Ready</span>";
                } else {
                    $btn = "";
                    $stokStatus = "<span style='color:#ef4444; font-size:11px;'>Habis</span>";
                }
                
                $desc = !empty($o['kegunaan']) ? $o['kegunaan'] : $o['kategori'];
                if (strlen($desc) > 50) $desc = substr($desc, 0, 50) . "...";

                $response .= "
                <div style='background:white; padding:10px; border-radius:8px; border:1px solid #e2e8f0; margin-bottom:8px;'>
                    <div style='display:flex; justify-content:space-between;'>
                        <strong style='color:#1e293b;'>{$o['nama_obat']}</strong>
                        $stokStatus
                    </div>
                    <div style='font-size:12px; color:#64748b; margin:4px 0 8px;'>{$desc}</div>
                    <div style='display:flex; justify-content:space-between; align-items:center;'>
                        <span style='color:#059669; font-weight:bold;'>Rp " . number_format($o['harga'],0,',','.') . "</span>
                        $btn
                    </div>
                </div>";
            }

            if (!$isLoggedIn) {
                $response .= "
                <div style='margin-top:10px; padding:8px; background:#f0fdf4; border:1px dashed #10b981; border-radius:6px; font-size:11px; text-align:center;'>
                    🔒 Belum login? <a href='customer_login.php' style='color:#10b981; font-weight:bold;'>Masuk disini</a> agar lebih mudah belanja!
                </div>";
            }
        } else {
            $response = "Maaf, saya tidak menemukan obat untuk <b>'" . implode(" ", $keywords) . "'</b>. Coba kata kunci lain ya (misal: demam, nyeri).";
        }
    }
}

// 3. Encode JSON
$jsonOutput = json_encode(['reply' => $response]);

// 4. Bersihkan buffer output (Hapus spasi/error PHP yang tidak sengaja muncul)
ob_end_clean();

// 5. Tampilkan JSON bersih
echo $jsonOutput;