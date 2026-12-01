<?php
require_once __DIR__ . '/komponen/auth.php';
require_once __DIR__ . '/komponen/layout.php';

// Kalau sudah login, tidak perlu daftar lagi.
if (sudah_login()) {
    alihkan(dashboard_url($_SESSION['user']['role']));
}

$errors = [];
$nama = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama      = trim($_POST['nama_lengkap'] ?? '');
    $username  = trim($_POST['username'] ?? '');
    $password  = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';

    // Validasi input
    if ($nama === '' || mb_strlen($nama) > 100) {
        $errors[] = 'Nama lengkap wajib diisi (maksimal 100 karakter).';
    }
    if (!preg_match('/^[A-Za-z0-9_]{4,50}$/', $username)) {
        $errors[] = 'Username 4-50 karakter, hanya huruf, angka, dan underscore (_).';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password minimal 6 karakter.';
    }
    if ($password !== $konfirmasi) {
        $errors[] = 'Konfirmasi password tidak sama.';
    }

    // Cek username sudah dipakai atau belum
    if (!$errors) {
        $cek = $pdo->prepare('SELECT 1 FROM users WHERE username = ? LIMIT 1');
        $cek->execute([$username]);
        if ($cek->fetchColumn()) {
            $errors[] = 'Username sudah dipakai, pilih yang lain.';
        }
    }

    // Simpan akun baru. Role SELALU 'pelapor' (tidak diambil dari form),
    // supaya orang tidak bisa mendaftar sendiri sebagai admin/teknisi/kepala sarpras.
    if (!$errors) {
        try {
            $stmt = $pdo->prepare('INSERT INTO users (nama_lengkap, username, password, role) VALUES (?, ?, ?, ?)');
            $stmt->execute([$nama, $username, password_hash($password, PASSWORD_DEFAULT), 'pelapor']);
            alihkan('login.php?pesan=daftar_berhasil');
        } catch (PDOException $e) {
            // 23000 = pelanggaran UNIQUE (username bentrok saat bersamaan)
            $errors[] = ($e->getCode() === '23000')
                ? 'Username sudah dipakai, pilih yang lain.'
                : 'Pendaftaran gagal. Coba lagi.';
        }
    }
}

tampil_header('Daftar', false);
?>
<section class="kartu kartu-login">
    <img class="logo-login" src="<?= BASE_URL ?>aset/logo.png" alt="Logo SMK Negeri 1 Depok">
    <h1>Daftar Akun</h1>
    <p class="sub">Akun baru terdaftar sebagai Pelapor</p>

    <?php foreach ($errors as $err): ?>
        <div class="pesan pesan-error"><?= e($err) ?></div>
    <?php endforeach; ?>

    <form method="post" action="">
        <label for="nama_lengkap">Nama lengkap</label>
        <input type="text" id="nama_lengkap" name="nama_lengkap" value="<?= e($nama) ?>" placeholder="masukkan nama lengkap" maxlength="100" required>

        <label for="username">Username</label>
        <input type="text" id="username" name="username" value="<?= e($username) ?>" placeholder="huruf, angka, underscore" maxlength="50" autocomplete="username" required>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" placeholder="minimal 6 karakter" autocomplete="new-password" required>

        <label for="konfirmasi">Konfirmasi password</label>
        <input type="password" id="konfirmasi" name="konfirmasi" placeholder="ulangi password" autocomplete="new-password" required>

        <button type="submit" class="tombol tombol-penuh">Daftar</button>
    </form>

    <p class="tautan">Sudah punya akun? <a href="<?= BASE_URL ?>login.php">Masuk</a></p>
</section>
<?php tampil_footer();