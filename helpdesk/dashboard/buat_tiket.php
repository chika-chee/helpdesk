<?php
require_once __DIR__ . '/../komponen/tiket.php';
require_once __DIR__ . '/../komponen/layout.php';
wajib_role(['pelapor']); // hanya Pelapor

$errors   = [];
$input    = ['judul' => '', 'lokasi' => '', 'deskripsi' => '', 'id_kategori' => ''];
$kategori = daftar_kategori($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $input  = array_merge($input, $_POST);
    $errors = buat_tiket($pdo, $_SESSION['user']['id_user'], $_POST, $_FILES['foto_bukti'] ?? null);
    if (!$errors) {
        set_flash('sukses', 'Tiket berhasil dikirim dengan status Baru.');
        alihkan('dashboard/pelapor.php');
    }
}

tampil_header('Buat Tiket');
?>
<h1>Buat Tiket Pengaduan</h1>
<p class="sub">Laporkan kerusakan fasilitas sekolah.</p>

<section class="kartu kartu-form">
    <?php foreach ($errors as $err): ?>
        <div class="pesan pesan-error"><?= e($err) ?></div>
    <?php endforeach; ?>

    <form method="post" action="" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <label for="judul">Judul laporan</label>
        <input type="text" id="judul" name="judul" value="<?= e($input['judul']) ?>" maxlength="150" placeholder="mis. Proyektor kelas XI tidak menyala" required>

        <div class="dua-kolom">
            <div>
                <label for="id_kategori">Kategori</label>
                <select id="id_kategori" name="id_kategori" required>
                    <option value="">Pilih kategori</option>
                    <?php foreach ($kategori as $k): ?>
                        <option value="<?= (int) $k['id_kategori'] ?>" <?= (string) $input['id_kategori'] === (string) $k['id_kategori'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="lokasi">Lokasi</label>
                <input type="text" id="lokasi" name="lokasi" value="<?= e($input['lokasi']) ?>" maxlength="100" placeholder="mis. Lab Komputer 2" required>
            </div>
        </div>

        <label for="deskripsi">Deskripsi kerusakan</label>
        <textarea id="deskripsi" name="deskripsi" rows="4" placeholder="Jelaskan masalahnya..." required><?= e($input['deskripsi']) ?></textarea>

        <label for="foto_bukti">Foto bukti (opsional)</label>
        <input type="file" id="foto_bukti" name="foto_bukti" accept="image/jpeg,image/png" data-maks="2097152">
        <small class="petunjuk">Format JPG atau PNG, maksimal 2 MB.</small>

        <div class="baris-tombol">
            <a class="tombol tombol-abu" href="<?= BASE_URL ?>dashboard/pelapor.php">Batal</a>
            <button type="submit" class="tombol">Kirim Tiket</button>
        </div>
    </form>
</section>
<?php tampil_footer();