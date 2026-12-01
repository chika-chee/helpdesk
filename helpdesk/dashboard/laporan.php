<?php
require_once __DIR__ . '/../komponen/tiket.php';
require_once __DIR__ . '/../komponen/layout.php';
wajib_role(['admin', 'kepala_sarpras']); // Admin dan Kepala Sarpras

// Filter rentang tanggal (default: awal bulan ini sampai hari ini)
$dari   = $_GET['dari'] ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');
$error  = '';
if (!tanggal_valid($dari) || !tanggal_valid($sampai)) {
    $error  = 'Format tanggal tidak valid.';
    $dari   = date('Y-m-01');
    $sampai = date('Y-m-d');
} elseif ($dari > $sampai) {
    $error  = 'Tanggal awal tidak boleh lebih besar dari tanggal akhir.';
    $dari   = date('Y-m-01');
    $sampai = date('Y-m-d');
}
$awal  = $dari . ' 00:00:00';
$akhir = $sampai . ' 23:59:59';

// 1) Ringkasan per status (WHERE + GROUP BY)
$stmt = $pdo->prepare('SELECT status, COUNT(*) AS jml FROM tiket WHERE tanggal_lapor BETWEEN ? AND ? GROUP BY status');
$stmt->execute([$awal, $akhir]);
$status = ['baru' => 0, 'diproses' => 0, 'selesai' => 0];
foreach ($stmt as $r) {
    $status[$r['status']] = (int) $r['jml'];
}

// 2) Per kategori (LEFT JOIN + GROUP BY)
$stmt = $pdo->prepare('SELECT k.nama_kategori, COUNT(t.id_tiket) AS jumlah
                       FROM kategori k
                       LEFT JOIN tiket t ON t.id_kategori = k.id_kategori AND t.tanggal_lapor BETWEEN ? AND ?
                       GROUP BY k.id_kategori, k.nama_kategori
                       ORDER BY jumlah DESC, k.nama_kategori');
$stmt->execute([$awal, $akhir]);
$per_kategori = $stmt->fetchAll();

// 3) Performa teknisi (LEFT JOIN + GROUP BY + rata-rata waktu penanganan)
$stmt = $pdo->prepare("SELECT u.nama_lengkap AS teknisi,
                              COUNT(t.id_tiket) AS total,
                              COALESCE(SUM(t.status = 'selesai'), 0) AS selesai,
                              AVG(TIMESTAMPDIFF(HOUR, t.tanggal_lapor, t.tanggal_selesai)) AS rata_jam
                       FROM users u
                       LEFT JOIN tiket t ON t.id_teknisi = u.id_user AND t.tanggal_lapor BETWEEN ? AND ?
                       WHERE u.role = 'teknisi'
                       GROUP BY u.id_user, u.nama_lengkap
                       ORDER BY selesai DESC, u.nama_lengkap");
$stmt->execute([$awal, $akhir]);
$per_teknisi = $stmt->fetchAll();

// 4) Daftar tiket pada rentang tanggal (INNER JOIN + LEFT JOIN)
$stmt = $pdo->prepare('SELECT t.id_tiket, t.judul, t.lokasi, t.status, t.tanggal_lapor, t.tanggal_selesai,
                              p.nama_lengkap AS pelapor, k.nama_kategori, tk.nama_lengkap AS teknisi
                       FROM tiket t
                       JOIN users p ON t.id_pelapor = p.id_user
                       JOIN kategori k ON t.id_kategori = k.id_kategori
                       LEFT JOIN users tk ON t.id_teknisi = tk.id_user
                       WHERE t.tanggal_lapor BETWEEN ? AND ?
                       ORDER BY t.tanggal_lapor DESC, t.id_tiket DESC');
$stmt->execute([$awal, $akhir]);
$daftar = $stmt->fetchAll();

tampil_header('Laporan');
?>
<style media="print">
    .topbar, .menu, .tidak-cetak, .tombol-keluar { display: none !important; }
    body { background: #fff; color: #000; }
    .isi { max-width: none; padding: 0; }
    .tabel th { background: #ddd !important; color: #000 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .kop-cetak { display: block !important; }
</style>

<div class="kop-cetak" style="display:none">
    <h2>Laporan Tiket Helpdesk Sarpras - SMK Negeri 1 Depok</h2>
    <p>Periode <?= e(date('d/m/Y', strtotime($dari))) ?> s.d. <?= e(date('d/m/Y', strtotime($sampai))) ?> &middot; Dicetak <?= e(date('d/m/Y H:i')) ?></p>
</div>

<h1>Laporan Tiket</h1>
<p class="sub">Rekap tiket pada rentang tanggal tertentu.</p>

<?php if ($error): ?><div class="pesan pesan-error"><?= e($error) ?></div><?php endif; ?>

<form method="get" action="" class="cari-bar tidak-cetak">
    <label for="dari">Dari</label>
    <input type="date" id="dari" name="dari" value="<?= e($dari) ?>" required>
    <label for="sampai">Sampai</label>
    <input type="date" id="sampai" name="sampai" value="<?= e($sampai) ?>" required>
    <button type="submit" class="tombol tombol-kecil">Tampilkan</button>
    <button type="button" class="tombol tombol-kecil tombol-abu" id="btn-cetak">Cetak</button>
</form>

<div class="ringkasan">
    <div class="angka"><strong><?= array_sum($status) ?></strong><span>Total tiket</span></div>
    <div class="angka"><strong><?= $status['baru'] ?></strong><span>Baru</span></div>
    <div class="angka"><strong><?= $status['diproses'] ?></strong><span>Diproses</span></div>
    <div class="angka"><strong><?= $status['selesai'] ?></strong><span>Selesai</span></div>
</div>

<h2>Tiket per kategori</h2>
<div class="gulir">
<table class="tabel">
    <thead><tr><th>Kategori</th><th>Jumlah tiket</th></tr></thead>
    <tbody>
    <?php foreach ($per_kategori as $r): ?>
        <tr><td><?= e($r['nama_kategori']) ?></td><td><?= (int) $r['jumlah'] ?></td></tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<h2>Performa teknisi</h2>
<div class="gulir">
<table class="tabel">
    <thead><tr><th>Teknisi</th><th>Total tiket</th><th>Selesai</th><th>Rata-rata waktu penanganan</th></tr></thead>
    <tbody>
    <?php if (!$per_teknisi): ?>
        <tr><td colspan="4" class="kosong">Belum ada teknisi.</td></tr>
    <?php endif; ?>
    <?php foreach ($per_teknisi as $r): ?>
        <tr>
            <td><?= e($r['teknisi']) ?></td>
            <td><?= (int) $r['total'] ?></td>
            <td><?= (int) $r['selesai'] ?></td>
            <td><?= $r['rata_jam'] !== null ? e(round($r['rata_jam'], 1)) . ' jam' : '-' ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<h2>Daftar tiket</h2>
<div class="gulir">
<table class="tabel">
    <thead><tr><th>ID</th><th>Judul</th><th>Kategori</th><th>Pelapor</th><th>Teknisi</th><th>Status</th><th>Dilaporkan</th><th>Selesai</th></tr></thead>
    <tbody>
    <?php if (!$daftar): ?>
        <tr><td colspan="8" class="kosong">Tidak ada tiket pada rentang tanggal ini.</td></tr>
    <?php endif; ?>
    <?php foreach ($daftar as $t): ?>
        <tr>
            <td>#<?= (int) $t['id_tiket'] ?></td>
            <td><?= e($t['judul']) ?><br><small><?= e($t['lokasi']) ?></small></td>
            <td><?= e($t['nama_kategori']) ?></td>
            <td><?= e($t['pelapor']) ?></td>
            <td><?= $t['teknisi'] ? e($t['teknisi']) : '-' ?></td>
            <td><?= badge_status($t['status']) ?></td>
            <td><?= e(format_tanggal($t['tanggal_lapor'])) ?></td>
            <td><?= e(format_tanggal($t['tanggal_selesai'])) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php tampil_footer();