<?php
require_once __DIR__ . '/../komponen/tiket.php';
require_once __DIR__ . '/../komponen/layout.php';
wajib_role(['pelapor']); // hanya Pelapor

$id     = $_SESSION['user']['id_user'];
$hitung = hitung_status($pdo, 'id_pelapor', $id);
$tiket  = daftar_tiket($pdo, ['id_pelapor' => $id], 20);

tampil_header('Dashboard Pelapor');
?>
<div class="judul-baris">
    <div>
        <h1>Halo, <?= e($_SESSION['user']['nama_lengkap']) ?></h1>
        <p class="sub">Laporkan kerusakan fasilitas dan pantau statusnya di sini.</p>
    </div>
    <a class="tombol" href="<?= BASE_URL ?>dashboard/buat_tiket.php">+ Buat Tiket</a>
</div>

<?php tampil_flash(); ?>

<div class="ringkasan">
    <div class="angka"><strong><?= $hitung['baru'] ?></strong><span>Baru</span></div>
    <div class="angka"><strong><?= $hitung['diproses'] ?></strong><span>Diproses</span></div>
    <div class="angka"><strong><?= $hitung['selesai'] ?></strong><span>Selesai</span></div>
</div>

<h2>Tiket terbaru saya</h2>
<div class="cari-bar">
    <input type="search" data-cari="tabel-tiket" placeholder="Cari judul, lokasi, kategori..." aria-label="Cari tiket">
    <select data-status="tabel-tiket" aria-label="Filter status">
        <option value="">Semua status</option>
        <option value="baru">Baru</option>
        <option value="diproses">Diproses</option>
        <option value="selesai">Selesai</option>
    </select>
</div>
<div class="gulir">
<table class="tabel" id="tabel-tiket">
    <thead>
        <tr><th>ID</th><th>Judul</th><th>Kategori</th><th>Teknisi</th><th>Status</th><th>Tanggal</th><th>Detail</th></tr>
    </thead>
    <tbody>
    <?php if (!$tiket): ?>
        <tr><td colspan="7" class="kosong">Belum ada tiket. Klik "Buat Tiket" untuk melapor.</td></tr>
    <?php endif; ?>
    <?php foreach ($tiket as $t): ?>
        <tr class="baris" data-status="<?= e($t['status']) ?>">
            <td>#<?= (int) $t['id_tiket'] ?></td>
            <td><?= e($t['judul']) ?><br><small><?= e($t['lokasi']) ?></small></td>
            <td><?= e($t['nama_kategori']) ?></td>
            <td><?= $t['teknisi'] ? e($t['teknisi']) : '<em>Belum ditugaskan</em>' ?></td>
            <td><?= badge_status($t['status']) ?></td>
            <td><?= e(format_tanggal($t['tanggal_lapor'])) ?></td>
            <td><button type="button" class="tombol tombol-kecil tombol-abu btn-detail" data-id="<?= (int) $t['id_tiket'] ?>">Detail</button></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php require __DIR__ . '/../komponen/modal_tiket.php'; ?>
<?php tampil_footer();