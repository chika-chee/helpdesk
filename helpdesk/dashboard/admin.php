<?php
require_once __DIR__ . '/../komponen/tiket.php';
require_once __DIR__ . '/../komponen/layout.php';
wajib_role(['admin']); // hanya Admin

$jumlah_user     = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$jumlah_kategori = (int) $pdo->query('SELECT COUNT(*) FROM kategori')->fetchColumn();
$hitung          = hitung_status($pdo);

tampil_header('Dashboard Admin');
?>
<h1>Dashboard Admin</h1>
<p class="sub">Kelola pengguna, data, dan laporan.</p>

<?php tampil_flash(); ?>

<div class="ringkasan">
    <div class="angka"><strong><?= $jumlah_user ?></strong><span>Pengguna</span></div>
    <div class="angka"><strong><?= $jumlah_kategori ?></strong><span>Kategori</span></div>
    <div class="angka"><strong><?= array_sum($hitung) ?></strong><span>Total tiket</span></div>
</div>

<h2>Tiket per status</h2>
<div class="ringkasan">
    <div class="angka"><strong><?= $hitung['baru'] ?></strong><span>Baru</span></div>
    <div class="angka"><strong><?= $hitung['diproses'] ?></strong><span>Diproses</span></div>
    <div class="angka"><strong><?= $hitung['selesai'] ?></strong><span>Selesai</span></div>
</div>

<h2>Menu kelola</h2>
<div class="ringkasan">
    <a class="angka tautan-kartu" href="<?= BASE_URL ?>dashboard/pengguna.php"><strong>Pengguna</strong><span>Tambah, ubah, hapus akun</span></a>
    <a class="angka tautan-kartu" href="<?= BASE_URL ?>dashboard/kategori.php"><strong>Kategori</strong><span>Jenis fasilitas yang dilaporkan</span></a>
    <a class="angka tautan-kartu" href="<?= BASE_URL ?>dashboard/laporan.php"><strong>Laporan</strong><span>Rekap dan cetak laporan</span></a>
</div>
<?php tampil_footer();