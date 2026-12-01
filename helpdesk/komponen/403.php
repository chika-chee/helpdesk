<?php
// Tampilan error akses ilegal (login benar, tapi bukan role yang berhak).
require_once __DIR__ . '/layout.php';
tampil_header('Akses ditolak');
?>
<section class="kartu kartu-error">
    <h1>Akses ditolak</h1>
    <p>Akun kamu (<?= e(NAMA_ROLE[$_SESSION['user']['role']] ?? '') ?>) tidak punya izin untuk membuka halaman ini.</p>
    <p><a class="tombol" href="<?= BASE_URL . dashboard_url($_SESSION['user']['role']) ?>">Kembali ke dashboard</a></p>
</section>
<?php tampil_footer();