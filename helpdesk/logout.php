<?php
require_once __DIR__ . '/komponen/auth.php';

// Hapus semua data session lalu kembali ke halaman login.
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();

alihkan('login.php?pesan=logout');