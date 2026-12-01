<?php
// Fungsi login, role, dan SESSION GUARD.
require_once __DIR__ . '/../koneksi.php';

// Halaman tujuan setelah login, sesuai role (multi-role redirect).
const HALAMAN_ROLE = [
    'admin'          => 'dashboard/admin.php',
    'pelapor'        => 'dashboard/pelapor.php',
    'teknisi'        => 'dashboard/teknisi.php',
    'kepala_sarpras' => 'dashboard/kepala_sarpras.php',
];

const NAMA_ROLE = [
    'admin'          => 'Admin',
    'pelapor'        => 'Pelapor',
    'teknisi'        => 'Teknisi',
    'kepala_sarpras' => 'Kepala Sarpras',
];

function e($teks)
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

function sudah_login()
{
    return !empty($_SESSION['user']);
}

function alihkan($path)
{
    header('Location: ' . BASE_URL . $path);
    exit;
}

function dashboard_url($role)
{
    return HALAMAN_ROLE[$role] ?? 'login.php';
}

// SESSION GUARD 1: halaman hanya bisa dibuka kalau sudah login.
function wajib_login()
{
    if (!sudah_login()) {
        alihkan('login.php?pesan=belum_login');
    }
}

// SESSION GUARD 2: halaman hanya untuk role tertentu.
function wajib_role(array $role_diizinkan)
{
    wajib_login();
    if (!in_array($_SESSION['user']['role'], $role_diizinkan, true)) {
        http_response_code(403);
        require __DIR__ . '/403.php';
        exit;
    }
}