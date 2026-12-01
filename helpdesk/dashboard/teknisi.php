<?php
require_once __DIR__ . '/../komponen/tiket.php';
require_once __DIR__ . '/../komponen/layout.php';
wajib_role(['teknisi']); // hanya Teknisi

$id = $_SESSION['user']['id_user'];

// Proses update status pengerjaan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'ubah_status') {
    csrf_cek();
    $err = ubah_status(
        $pdo,
        (int) ($_POST['id_tiket'] ?? 0),
        $id,
        $_POST['status_baru'] ?? '',
        trim($_POST['catatan'] ?? '')
    );
    if ($err === '') {
        set_flash('sukses', 'Status tiket berhasil diperbarui.');
    } else {
        set_flash('error', $err);
    }
    alihkan('dashboard/teknisi.php');
}

$hitung = hitung_status($pdo, 'id_teknisi', $id);
$tiket  = daftar_tiket($pdo, ['id_teknisi' => $id], 50);

tampil_header('Dashboard Teknisi');
?>
<h1>Tugas saya</h1>
<p class="sub">Tiket yang ditugaskan kepada kamu.</p>

<?php tampil_flash(); ?>

<div class="ringkasan">
    <div class="angka"><strong><?= $hitung['baru'] ?></strong><span>Belum dikerjakan</span></div>
    <div class="angka"><strong><?= $hitung['diproses'] ?></strong><span>Diproses</span></div>
    <div class="angka"><strong><?= $hitung['selesai'] ?></strong><span>Selesai</span></div>
</div>

<h2>Tugas yang ditugaskan</h2>
<div class="cari-bar">
    <input type="search" data-cari="tabel-tiket" placeholder="Cari tugas..." aria-label="Cari tugas">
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
        <tr><th>ID</th><th>Judul</th><th>Pelapor</th><th>Status</th><th>Aksi</th></tr>
    </thead>
    <tbody>
    <?php if (!$tiket): ?>
        <tr><td colspan="5" class="kosong">Belum ada tugas untuk kamu.</td></tr>
    <?php endif; ?>
    <?php foreach ($tiket as $t): ?>
        <tr class="baris" data-status="<?= e($t['status']) ?>">
            <td>#<?= (int) $t['id_tiket'] ?></td>
            <td>
                <?= e($t['judul']) ?><br>
                <small><?= e($t['nama_kategori']) ?> - <?= e($t['lokasi']) ?></small>
                <?php if ($t['deskripsi']): ?><br><small><?= e($t['deskripsi']) ?></small><?php endif; ?>
                <br><button type="button" class="tombol tombol-kecil tombol-abu btn-detail" data-id="<?= (int) $t['id_tiket'] ?>">Detail &amp; foto</button>
            </td>
            <td><?= e($t['pelapor']) ?></td>
            <td><?= badge_status($t['status']) ?></td>
            <td>
                <?php if ($t['status'] === 'baru'): ?>
                    <form method="post" action="" class="form-baris">
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="ubah_status">
                        <input type="hidden" name="id_tiket" value="<?= (int) $t['id_tiket'] ?>">
                        <input type="hidden" name="status_baru" value="diproses">
                        <button type="submit" class="tombol tombol-kecil">Mulai kerjakan</button>
                    </form>
                <?php elseif ($t['status'] === 'diproses'): ?>
                    <form method="post" action="" class="form-baris">
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="ubah_status">
                        <input type="hidden" name="id_tiket" value="<?= (int) $t['id_tiket'] ?>">
                        <input type="hidden" name="status_baru" value="selesai">
                        <input type="text" name="catatan" placeholder="Catatan pengerjaan" maxlength="255">
                        <button type="submit" class="tombol tombol-kecil">Tandai selesai</button>
                    </form>
                <?php else: ?>
                    -
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php require __DIR__ . '/../komponen/modal_tiket.php'; ?>
<?php tampil_footer();