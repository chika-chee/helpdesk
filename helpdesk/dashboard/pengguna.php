<?php
require_once __DIR__ . '/../komponen/tiket.php';
require_once __DIR__ . '/../komponen/layout.php';
wajib_role(['admin']); // hanya Admin

const PER_HALAMAN = 10;
$saya   = (int) $_SESSION['user']['id_user'];
$errors = [];
$form   = ['id_user' => 0, 'nama_lengkap' => '', 'username' => '', 'role' => 'pelapor'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'simpan') {
        $id       = (int) ($_POST['id_user'] ?? 0);
        $nama     = trim($_POST['nama_lengkap'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $role     = $_POST['role'] ?? '';
        if ($id === $saya) {
            $role = $_SESSION['user']['role']; // role akun sendiri tidak boleh diubah
        }

        if ($nama === '' || mb_strlen($nama) > 100) {
            $errors[] = 'Nama lengkap wajib diisi (maksimal 100 karakter).';
        }
        if (!preg_match('/^[A-Za-z0-9_]{4,50}$/', $username)) {
            $errors[] = 'Username 4-50 karakter, hanya huruf, angka, dan underscore (_).';
        }
        if ($id === 0 && strlen($password) < 6) {
            $errors[] = 'Password minimal 6 karakter.';
        }
        if ($id > 0 && $password !== '' && strlen($password) < 6) {
            $errors[] = 'Password baru minimal 6 karakter (kosongkan jika tidak diganti).';
        }
        if (!isset(NAMA_ROLE[$role])) {
            $errors[] = 'Role tidak valid.';
        }
        if (!$errors) {
            $cek = $pdo->prepare('SELECT 1 FROM users WHERE username = ? AND id_user <> ? LIMIT 1');
            $cek->execute([$username, $id]);
            if ($cek->fetchColumn()) {
                $errors[] = 'Username sudah dipakai.';
            }
        }

        if (!$errors) {
            if ($id === 0) {
                $pdo->prepare('INSERT INTO users (nama_lengkap, username, password, role) VALUES (?, ?, ?, ?)')
                    ->execute([$nama, $username, password_hash($password, PASSWORD_DEFAULT), $role]);
                set_flash('sukses', 'Pengguna berhasil ditambahkan.');
            } else {
                if ($password !== '') {
                    $pdo->prepare('UPDATE users SET nama_lengkap = ?, username = ?, role = ?, password = ? WHERE id_user = ?')
                        ->execute([$nama, $username, $role, password_hash($password, PASSWORD_DEFAULT), $id]);
                } else {
                    $pdo->prepare('UPDATE users SET nama_lengkap = ?, username = ?, role = ? WHERE id_user = ?')
                        ->execute([$nama, $username, $role, $id]);
                }
                if ($id === $saya) {
                    $_SESSION['user']['nama_lengkap'] = $nama;
                    $_SESSION['user']['username']     = $username;
                }
                set_flash('sukses', 'Data pengguna berhasil diperbarui.');
            }
            alihkan('dashboard/pengguna.php');
        }
        $form = ['id_user' => $id, 'nama_lengkap' => $nama, 'username' => $username, 'role' => $role];
    } elseif ($aksi === 'hapus') {
        $id_hapus = (int) ($_POST['id_user'] ?? 0);
        if ($id_hapus === $saya) {
            set_flash('error', 'Kamu tidak bisa menghapus akunmu sendiri.');
        } else {
            $pakai = $pdo->prepare('SELECT (SELECT COUNT(*) FROM tiket WHERE id_pelapor = ? OR id_teknisi = ?)
                                         + (SELECT COUNT(*) FROM riwayat_status WHERE id_user = ?)');
            $pakai->execute([$id_hapus, $id_hapus, $id_hapus]);
            if ((int) $pakai->fetchColumn() > 0) {
                set_flash('error', 'Akun ini punya riwayat tiket, jadi tidak bisa dihapus.');
            } else {
                $pdo->prepare('DELETE FROM users WHERE id_user = ?')->execute([$id_hapus]);
                set_flash('sukses', 'Pengguna berhasil dihapus.');
            }
        }
        alihkan('dashboard/pengguna.php');
    }
}

// Mode ubah: isi form dari data pengguna (lewat ?edit=ID)
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT id_user, nama_lengkap, username, role FROM users WHERE id_user = ?');
    $stmt->execute([(int) $_GET['edit']]);
    if ($baris = $stmt->fetch()) {
        $form = $baris;
    }
}

// Daftar pengguna + pencarian + pagination
$q      = trim($_GET['q'] ?? '');
$cari   = '%' . $q . '%';
$hitung = $pdo->prepare('SELECT COUNT(*) FROM users WHERE nama_lengkap LIKE ? OR username LIKE ?');
$hitung->execute([$cari, $cari]);
$total          = (int) $hitung->fetchColumn();
$total_halaman  = max(1, (int) ceil($total / PER_HALAMAN));
$hal            = min(halaman_sekarang(), $total_halaman);
$offset         = ($hal - 1) * PER_HALAMAN;

$stmt = $pdo->prepare('SELECT id_user, nama_lengkap, username, role, created_at FROM users
                       WHERE nama_lengkap LIKE ? OR username LIKE ?
                       ORDER BY id_user LIMIT ' . PER_HALAMAN . ' OFFSET ' . $offset);
$stmt->execute([$cari, $cari]);
$pengguna = $stmt->fetchAll();

tampil_header('Kelola Pengguna');
?>
<h1>Kelola Pengguna</h1>
<p class="sub">Tambah, ubah, dan hapus akun pengguna.</p>

<?php tampil_flash(); ?>

<form method="get" action="" class="cari-bar" data-tanpa-validasi>
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama atau username..." aria-label="Cari pengguna">
    <button type="submit" class="tombol tombol-kecil">Cari</button>
    <?php if ($q !== ''): ?><a class="tombol tombol-kecil tombol-abu" href="<?= BASE_URL ?>dashboard/pengguna.php">Reset</a><?php endif; ?>
</form>

<div class="gulir">
<table class="tabel">
    <thead><tr><th>Nama</th><th>Username</th><th>Role</th><th>Dibuat</th><th>Aksi</th></tr></thead>
    <tbody>
    <?php if (!$pengguna): ?>
        <tr><td colspan="5" class="kosong">Tidak ada pengguna yang cocok.</td></tr>
    <?php endif; ?>
    <?php foreach ($pengguna as $u): ?>
        <tr>
            <td><?= e($u['nama_lengkap']) ?></td>
            <td><?= e($u['username']) ?></td>
            <td><?= e(NAMA_ROLE[$u['role']] ?? $u['role']) ?></td>
            <td><?= e(format_tanggal($u['created_at'])) ?></td>
            <td>
                <div class="form-baris">
                    <a class="tombol tombol-kecil" href="?<?= e(http_build_query(['edit' => $u['id_user'], 'hal' => $hal, 'q' => $q])) ?>">Ubah</a>
                    <?php if ((int) $u['id_user'] !== $saya): ?>
                        <form method="post" action="" data-konfirmasi="Hapus pengguna ini?" data-tanpa-validasi>
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="hapus">
                            <input type="hidden" name="id_user" value="<?= (int) $u['id_user'] ?>">
                            <button type="submit" class="tombol tombol-kecil tombol-abu">Hapus</button>
                        </form>
                    <?php endif; ?>
                </div>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php tampil_paginasi($hal, $total_halaman, ['q' => $q]); ?>

<h2><?= $form['id_user'] ? 'Ubah pengguna' : 'Tambah pengguna' ?></h2>
<section class="kartu kartu-form">
    <?php foreach ($errors as $err): ?>
        <div class="pesan pesan-error"><?= e($err) ?></div>
    <?php endforeach; ?>
    <form method="post" action="">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="simpan">
        <input type="hidden" name="id_user" value="<?= (int) $form['id_user'] ?>">

        <label for="nama_lengkap">Nama lengkap</label>
        <input type="text" id="nama_lengkap" name="nama_lengkap" value="<?= e($form['nama_lengkap']) ?>" maxlength="100" required>

        <div class="dua-kolom">
            <div>
                <label for="username">Username</label>
                <input type="text" id="username" name="username" value="<?= e($form['username']) ?>" maxlength="50" pattern="[A-Za-z0-9_]{4,50}" title="4-50 karakter: huruf, angka, atau underscore" required>
            </div>
            <div>
                <label for="password">Password<?= $form['id_user'] ? ' (kosongkan jika tidak diganti)' : '' ?></label>
                <input type="password" id="password" name="password" minlength="6" autocomplete="new-password" <?= $form['id_user'] ? '' : 'required' ?>>
            </div>
        </div>

        <label for="role">Role</label>
        <select id="role" name="role" required <?= (int) $form['id_user'] === $saya ? 'disabled' : '' ?>>
            <?php foreach (NAMA_ROLE as $kode => $nama_role): ?>
                <option value="<?= e($kode) ?>" <?= $form['role'] === $kode ? 'selected' : '' ?>><?= e($nama_role) ?></option>
            <?php endforeach; ?>
        </select>

        <div class="baris-tombol">
            <?php if ($form['id_user']): ?>
                <a class="tombol tombol-abu" href="<?= BASE_URL ?>dashboard/pengguna.php">Batal</a>
            <?php else: ?>
                <span></span>
            <?php endif; ?>
            <button type="submit" class="tombol"><?= $form['id_user'] ? 'Simpan perubahan' : 'Tambah pengguna' ?></button>
        </div>
    </form>
</section>
<?php tampil_footer();