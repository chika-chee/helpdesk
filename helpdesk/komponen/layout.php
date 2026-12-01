<?php
// Kerangka halaman (header, menu, footer) yang dipakai semua halaman.
function menu_role($role)
{
    $menu = [
        'admin' => [
            'Dashboard' => 'dashboard/admin.php',
            'Pengguna'  => 'dashboard/pengguna.php',
            'Kategori'  => 'dashboard/kategori.php',
            'Laporan'   => 'dashboard/laporan.php',
        ],
        'pelapor' => [
            'Dashboard'  => 'dashboard/pelapor.php',
            'Buat Tiket' => 'dashboard/buat_tiket.php',
        ],
        'teknisi' => [
            'Dashboard' => 'dashboard/teknisi.php',
        ],
        'kepala_sarpras' => [
            'Dashboard' => 'dashboard/kepala_sarpras.php',
            'Laporan'   => 'dashboard/laporan.php',
        ],
    ];
    return $menu[$role] ?? [];
}

function tampil_header($judul, $tampilkan_menu = true)
{
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> - Helpdesk Sarpras</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>aset/style.css">
</head>
<body data-base="<?= e(BASE_URL) ?>">
<?php if ($tampilkan_menu && sudah_login()): ?>
    <header class="topbar">
        <div class="brand">
            <img src="<?= BASE_URL ?>aset/logo.png" alt="Logo SMK Negeri 1 Depok">
            <span>Helpdesk Sarpras</span>
        </div>
        <div class="akun">
            <span><?= e($_SESSION['user']['nama_lengkap']) ?></span>
            <span class="badge"><?= e(NAMA_ROLE[$_SESSION['user']['role']] ?? '') ?></span>
            <a class="tombol-keluar" href="<?= BASE_URL ?>logout.php">Keluar</a>
        </div>
    </header>
    <nav class="menu" aria-label="Menu utama">
        <?php foreach (menu_role($_SESSION['user']['role']) as $label => $path): ?>
            <a href="<?= BASE_URL . $path ?>" class="<?= basename($path) === basename($_SERVER['SCRIPT_NAME']) ? 'aktif' : '' ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
<?php endif; ?>
<main class="isi">
<?php
}

function tampil_footer()
{
    ?>
</main>
<script src="<?= BASE_URL ?>aset/app.js" defer></script>
</body>
</html>
<?php
}