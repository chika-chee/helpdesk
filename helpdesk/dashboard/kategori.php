<?php
require_once __DIR__ . '/../komponen/tiket.php';
require_once __DIR__ . '/../komponen/layout.php';
wajib_role(['admin']); // hanya Admin

const PER_HALAMAN = 10;
$errors = [];
$form   = ['id_kategori' => 0, 'nama_kategori' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'simpan') {
        $id   = (int) ($_POST['id_kategori'] ?? 0);
        $nama = trim($_POST['nama_kategori'] ?? '');

        if ($nama === '' || mb_strlen($nama) > 50) {
            $errors[] = 'Nama kategori wajib diisi (maksimal 50 karakter).';
        }
        if (!$errors) {
            $cek = $pdo->prepare('SELECT 1 FROM kategori WHERE nama_kategori = ? AND id_kategori <> ? LIMIT 1');
            $cek->execute([$nama, $id]);
            if ($cek->fetchColumn()) {
                $errors[] = 'Nama kategori sudah ada.';
            }
        }
        if (!$errors) {
            if ($id === 0) {
                $pdo->prepare('INSERT INTO kategori (nama_kategori) VALUES (?)')->execute([$nama]);
                set_flash('sukses', 'Kategori berhasil ditambahkan.');
            } else {
                $pdo->prepare('UPDATE kategori SET nama_kategori = ? WHERE id_kategori = ?')->execute([$nama, $id]);
                set_flash('sukses', 'Kategori berhasil diperbarui.');
            }
            alihkan('dashboard/kategori.php');
        }
        $form = ['id_kategori' => $id, 'nama_kategori' => $nama];
    } elseif ($aksi === 'hapus') {
        $id_hapus = (int) ($_POST['id_kategori'] ?? 0);
        $pakai = $pdo->prepare('SELECT COUNT(*) FROM tiket WHERE id_kategori = ?');
        $pakai->execute([$id_hapus]);
        if ((int) $pakai->fetchColumn() > 0) {
            set_flash('error', 'Kategori ini dipakai oleh tiket, jadi tidak bisa dihapus.');
        } else {
            $pdo->prepare('DELETE FROM kategori WHERE id_kategori = ?')->execute([$id_hapus]);
            set_flash('sukses', 'Kategori berhasil dihapus.');
        }
        alihkan('dashboard/kategori.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT id_kategori, nama_kategori FROM kategori WHERE id_kategori = ?');
    $stmt->execute([(int) $_GET['edit']]);
    if ($baris = $stmt->fetch()) {
        $form = $baris;
    }
}

// Daftar kategori + jumlah tiket (JOIN + GROUP BY) + pagination
$total         = (int) $pdo->query('SELECT COUNT(*) FROM kategori')->fetchColumn();
$total_halaman = max(1, (int) ceil($total / PER_HALAMAN));
$hal           = min(halaman_sekarang(), $total_halaman);
$offset        = ($hal - 1) * PER_HALAMAN;

$daftar = $pdo->query('SELECT k.id_kategori, k.nama_kategori, COUNT(t.id_tiket) AS jumlah_tiket
                       FROM kategori k
                       LEFT JOIN tiket t ON t.id_kategori = k.id_kategori
                       GROUP BY k.id_kategori, k.nama_kategori
                       ORDER BY k.nama_kategori
                       LIMIT ' . PER_HALAMAN . ' OFFSET ' . $offset)->fetchAll();

tampil_header('Kelola Kategori');
?>
<h1>Kelola Kategori</h1>
<p class="sub">Jenis fasilitas yang bisa dilaporkan.</p>

<?php tampil_flash(); ?>

<div class="gulir">
<table class="tabel">
    <thead><tr><th>Nama kategori</th><th>Jumlah tiket</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php if (!$daftar): ?>
        <tr><td colspan="3" class="kosong">Belum ada kategori.</td></tr>
    <?php endif; ?>
    <?php foreach ($daftar as $k): ?>
        <tr>
            <td><?= e($k['nama_kategori']) ?></td>
            <td><?= (int) $k['jumlah_tiket'] ?></td>
            <td>
                <div class="form-baris">
                    <a class="tombol tombol-kecil" href="?<?= e(http_build_query(['edit' => $k['id_kategori'], 'hal' => $hal])) ?>">Ubah</a>
                    <form method="post" action="" data-konfirmasi="Hapus kategori ini?" data-tanpa-validasi>
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="hapus">
                        <input type="hidden" name="id_kategori" value="<?= (int) $k['id_kategori'] ?>">
                        <button type="submit" class="tombol tombol-kecil tombol-abu">Hapus</button>
                    </form>
                </div>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php tampil_paginasi($hal, $total_halaman); ?>

<h2><?= $form['id_kategori'] ? 'Ubah kategori' : 'Tambah kategori' ?></h2>
<section class="kartu kartu-form">
    <?php foreach ($errors as $err): ?>
        <div class="pesan pesan-error"><?= e($err) ?></div>
    <?php endforeach; ?>
    <form method="post" action="">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="simpan">
        <input type="hidden" name="id_kategori" value="<?= (int) $form['id_kategori'] ?>">

        <label for="nama_kategori">Nama kategori</label>
        <input type="text" id="nama_kategori" name="nama_kategori" value="<?= e($form['nama_kategori']) ?>" maxlength="50" placeholder="mis. Listrik" required>

        <div class="baris-tombol">
            <?php if ($form['id_kategori']): ?>
                <a class="tombol tombol-abu" href="<?= BASE_URL ?>dashboard/kategori.php">Batal</a>
            <?php else: ?>
                <span></span>
            <?php endif; ?>
            <button type="submit" class="tombol"><?= $form['id_kategori'] ? 'Simpan perubahan' : 'Tambah kategori' ?></button>
        </div>
    </form>
</section>
<?php tampil_footer();