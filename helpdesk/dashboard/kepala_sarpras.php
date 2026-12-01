<?php
require_once __DIR__ . '/../komponen/tiket.php';
require_once __DIR__ . '/../komponen/layout.php';
wajib_role(['kepala_sarpras']); // hanya Kepala Sarpras

// Proses penunjukan teknisi (assignment)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'tunjuk') {
    csrf_cek();
    $err = tunjuk_teknisi($pdo, (int) ($_POST['id_tiket'] ?? 0), (int) ($_POST['id_teknisi'] ?? 0), $_SESSION['user']['id_user']);
    if ($err === '') {
        set_flash('sukses', 'Teknisi berhasil ditugaskan.');
    } else {
        set_flash('error', $err);
    }
    alihkan('dashboard/kepala_sarpras.php');
}

$hitung  = hitung_status($pdo);
$tiket   = daftar_tiket($pdo, [], 50);
$teknisi = daftar_teknisi($pdo);
$rekap   = rekap_teknisi($pdo);

tampil_header('Dashboard Kepala Sarpras');
?>
<h1>Dashboard Kepala Sarpras</h1>
<p class="sub">Pantau semua tiket, tunjuk teknisi, dan lihat performa teknisi.</p>

<?php tampil_flash(); ?>

<div class="ringkasan">
    <div class="angka"><strong><?= $hitung['baru'] ?></strong><span>Baru</span></div>
    <div class="angka"><strong><?= $hitung['diproses'] ?></strong><span>Diproses</span></div>
    <div class="angka"><strong><?= $hitung['selesai'] ?></strong><span>Selesai</span></div>
</div>

<h2>Tiket masuk</h2>
<div class="cari-bar">
    <input type="search" data-cari="tabel-tiket" placeholder="Cari judul, pelapor, kategori..." aria-label="Cari tiket">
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
        <tr><th>ID</th><th>Judul</th><th>Pelapor</th><th>Status</th><th>Teknisi</th><th>Detail</th></tr>
    </thead>
    <tbody>
    <?php if (!$tiket): ?>
        <tr><td colspan="6" class="kosong">Belum ada tiket masuk.</td></tr>
    <?php endif; ?>
    <?php foreach ($tiket as $t): ?>
        <tr class="baris" data-status="<?= e($t['status']) ?>">
            <td>#<?= (int) $t['id_tiket'] ?></td>
            <td><?= e($t['judul']) ?><br><small><?= e($t['nama_kategori']) ?> - <?= e($t['lokasi']) ?></small></td>
            <td><?= e($t['pelapor']) ?></td>
            <td><?= badge_status($t['status']) ?></td>
            <td>
                <?php if ($t['status'] === 'selesai'): ?>
                    <?= e($t['teknisi'] ?? '-') ?>
                <?php else: ?>
                    <form method="post" action="" class="form-baris">
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="tunjuk">
                        <input type="hidden" name="id_tiket" value="<?= (int) $t['id_tiket'] ?>">
                        <select name="id_teknisi" required>
                            <option value="">Pilih teknisi</option>
                            <?php foreach ($teknisi as $tk): ?>
                                <option value="<?= (int) $tk['id_user'] ?>" <?= (int) $t['id_teknisi'] === (int) $tk['id_user'] ? 'selected' : '' ?>><?= e($tk['nama_lengkap']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="tombol tombol-kecil"><?= $t['id_teknisi'] ? 'Ganti' : 'Tunjuk' ?></button>
                    </form>
                <?php endif; ?>
            </td>
            <td><button type="button" class="tombol tombol-kecil tombol-abu btn-detail" data-id="<?= (int) $t['id_tiket'] ?>">Detail</button></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<h2>Performa teknisi</h2>
<div class="gulir">
<table class="tabel">
    <thead><tr><th>Teknisi</th><th>Total tiket</th><th>Selesai</th></tr></thead>
    <tbody>
    <?php if (!$rekap): ?>
        <tr><td colspan="3" class="kosong">Belum ada teknisi.</td></tr>
    <?php endif; ?>
    <?php foreach ($rekap as $r): ?>
        <tr>
            <td><?= e($r['teknisi']) ?></td>
            <td><?= (int) $r['total'] ?></td>
            <td><?= (int) $r['selesai'] ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php require __DIR__ . '/../komponen/modal_tiket.php'; ?>
<?php tampil_footer();