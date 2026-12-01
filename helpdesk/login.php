<?php
require_once __DIR__ . '/komponen/auth.php';
require_once __DIR__ . '/komponen/layout.php';

// Kalau sudah login, langsung arahkan ke dashboard sesuai role.
if (sudah_login()) {
    alihkan(dashboard_url($_SESSION['user']['role']));
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = $pdo->prepare('SELECT id_user, nama_lengkap, username, password, role FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true); // cegah session fixation
            $_SESSION['user'] = [
                'id_user'      => (int) $user['id_user'],
                'nama_lengkap' => $user['nama_lengkap'],
                'username'     => $user['username'],
                'role'         => $user['role'],
            ];
            alihkan(dashboard_url($user['role'])); // redirect sesuai role
        }
        $error = 'Username atau password salah.';
    }
}

$pesan = $_GET['pesan'] ?? '';
$info = '';
if ($pesan === 'belum_login') {
    $info = 'Silakan login terlebih dahulu untuk membuka halaman itu.';
} elseif ($pesan === 'logout') {
    $info = 'Kamu sudah keluar.';
} elseif ($pesan === 'daftar_berhasil') {
    $info = 'Pendaftaran berhasil. Silakan masuk dengan akun barumu.';
}

tampil_header('Masuk', false);
?>
<section class="kartu kartu-login">
    <img class="logo-login" src="<?= BASE_URL ?>aset/logo.png" alt="Logo SMK Negeri 1 Depok">
    <h1>Helpdesk Sarpras</h1>
    <p class="sub">Layanan servis fasilitas sekolah</p>

    <?php if ($error): ?><div class="pesan pesan-error"><?= e($error) ?></div><?php endif; ?>
    <?php if ($info && !$error): ?><div class="pesan pesan-info"><?= e($info) ?></div><?php endif; ?>

    <form method="post" action="">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" value="<?= e($username) ?>" placeholder="masukkan username" autocomplete="username" required>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" placeholder="masukkan password" autocomplete="current-password" required>

        <button type="submit" class="tombol tombol-penuh">Masuk</button>
    </form>

    <p class="tautan">Belum punya akun? <a href="<?= BASE_URL ?>register.php">Daftar</a></p>
</section>
<?php tampil_footer();