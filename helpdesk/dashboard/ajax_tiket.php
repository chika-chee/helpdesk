<?php
// Endpoint AJAX: detail satu tiket + riwayat statusnya (format JSON).
require_once __DIR__ . '/../komponen/tiket.php';
header('Content-Type: application/json; charset=utf-8');

function kirim_json($data, $kode = 200)
{
    http_response_code($kode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!sudah_login()) {
    kirim_json(['error' => 'Silakan login terlebih dahulu.'], 401);
}

$id   = (int) ($_GET['id'] ?? 0);
$user = $_SESSION['user'];

$stmt = $pdo->prepare('SELECT t.id_tiket, t.judul, t.deskripsi, t.lokasi, t.foto_bukti, t.status,
                              t.tanggal_lapor, t.tanggal_selesai, t.id_pelapor, t.id_teknisi,
                              p.nama_lengkap AS pelapor, k.nama_kategori, tk.nama_lengkap AS teknisi
                       FROM tiket t
                       JOIN users p ON t.id_pelapor = p.id_user
                       JOIN kategori k ON t.id_kategori = k.id_kategori
                       LEFT JOIN users tk ON t.id_teknisi = tk.id_user
                       WHERE t.id_tiket = ?');
$stmt->execute([$id]);
$tiket = $stmt->fetch();

if (!$tiket) {
    kirim_json(['error' => 'Tiket tidak ditemukan.'], 404);
}
// Pelapor hanya boleh melihat tiketnya sendiri, teknisi hanya tiket yang ditugaskan kepadanya.
if ($user['role'] === 'pelapor' && (int) $tiket['id_pelapor'] !== (int) $user['id_user']) {
    kirim_json(['error' => 'Kamu tidak berhak melihat tiket ini.'], 403);
}
if ($user['role'] === 'teknisi' && (int) $tiket['id_teknisi'] !== (int) $user['id_user']) {
    kirim_json(['error' => 'Kamu tidak berhak melihat tiket ini.'], 403);
}

$stmt = $pdo->prepare('SELECT r.waktu, r.status, r.catatan, u.nama_lengkap AS oleh
                       FROM riwayat_status r
                       JOIN users u ON r.id_user = u.id_user
                       WHERE r.id_tiket = ?
                       ORDER BY r.waktu ASC, r.id_riwayat ASC');
$stmt->execute([$id]);

kirim_json(['tiket' => $tiket, 'riwayat' => $stmt->fetchAll()]);