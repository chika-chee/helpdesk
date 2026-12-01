<?php
// Logika tiket: hitung status, daftar tiket (JOIN), buat tiket, tunjuk teknisi,
// ubah status, serta helper CSRF dan pesan flash.
require_once __DIR__ . '/auth.php';

// ---------- Keamanan form (CSRF) ----------
function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_cek()
{
    $ok = isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
    if (!$ok) {
        http_response_code(400);
        die('Permintaan tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}

// ---------- Pesan sekali tampil ----------
function set_flash($jenis, $teks)
{
    $_SESSION['flash'] = ['jenis' => $jenis, 'teks' => $teks];
}

function tampil_flash()
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        $kelas = $f['jenis'] === 'sukses' ? 'pesan-sukses' : 'pesan-error';
        echo '<div class="pesan ' . $kelas . '">' . e($f['teks']) . '</div>';
    }
}

// ---------- Tampilan kecil ----------
function badge_status($status)
{
    return '<span class="status status-' . e($status) . '">' . e(ucfirst($status)) . '</span>';
}

function format_tanggal($waktu)
{
    return $waktu ? date('d/m/Y', strtotime($waktu)) : '-';
}

// ---------- Data ----------
// Jumlah tiket per status. $kolom: null (semua), 'id_pelapor', atau 'id_teknisi'.
function hitung_status(PDO $pdo, $kolom = null, $id = null)
{
    $hasil = ['baru' => 0, 'diproses' => 0, 'selesai' => 0];
    if ($kolom === 'id_pelapor' || $kolom === 'id_teknisi') { // daftar putih nama kolom
        $stmt = $pdo->prepare("SELECT status, COUNT(*) AS jml FROM tiket WHERE $kolom = ? GROUP BY status");
        $stmt->execute([$id]);
    } else {
        $stmt = $pdo->query('SELECT status, COUNT(*) AS jml FROM tiket GROUP BY status');
    }
    foreach ($stmt as $r) {
        $hasil[$r['status']] = (int) $r['jml'];
    }
    return $hasil;
}

// Daftar tiket + pelapor + kategori + teknisi (JOIN). Filter opsional: id_pelapor, id_teknisi.
function daftar_tiket(PDO $pdo, array $filter = [], $batas = 50)
{
    $where = [];
    $param = [];
    if (isset($filter['id_pelapor'])) {
        $where[] = 't.id_pelapor = ?';
        $param[] = $filter['id_pelapor'];
    }
    if (isset($filter['id_teknisi'])) {
        $where[] = 't.id_teknisi = ?';
        $param[] = $filter['id_teknisi'];
    }
    $sql = 'SELECT t.id_tiket, t.judul, t.deskripsi, t.lokasi, t.foto_bukti, t.status,
                   t.tanggal_lapor, t.id_teknisi,
                   p.nama_lengkap AS pelapor, k.nama_kategori, tk.nama_lengkap AS teknisi
            FROM tiket t
            JOIN users p ON t.id_pelapor = p.id_user
            JOIN kategori k ON t.id_kategori = k.id_kategori
            LEFT JOIN users tk ON t.id_teknisi = tk.id_user'
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
        . ' ORDER BY t.tanggal_lapor DESC, t.id_tiket DESC LIMIT ' . (int) $batas;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($param);
    return $stmt->fetchAll();
}

function daftar_kategori(PDO $pdo)
{
    return $pdo->query('SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori')->fetchAll();
}

function daftar_teknisi(PDO $pdo)
{
    return $pdo->query("SELECT id_user, nama_lengkap FROM users WHERE role = 'teknisi' ORDER BY nama_lengkap")->fetchAll();
}

// Rekap performa: jumlah tiket total dan selesai per teknisi.
function rekap_teknisi(PDO $pdo)
{
    return $pdo->query("SELECT u.nama_lengkap AS teknisi,
                               COUNT(t.id_tiket) AS total,
                               COALESCE(SUM(t.status = 'selesai'), 0) AS selesai
                        FROM users u
                        LEFT JOIN tiket t ON t.id_teknisi = u.id_user
                        WHERE u.role = 'teknisi'
                        GROUP BY u.id_user, u.nama_lengkap
                        ORDER BY selesai DESC, u.nama_lengkap")->fetchAll();
}

// ---------- Pelapor: buat tiket ----------
// Mengembalikan daftar pesan error. Kosong = berhasil.
function buat_tiket(PDO $pdo, $id_pelapor, array $in, $file)
{
    $errors = [];
    $judul       = trim($in['judul'] ?? '');
    $lokasi      = trim($in['lokasi'] ?? '');
    $deskripsi   = trim($in['deskripsi'] ?? '');
    $id_kategori = (int) ($in['id_kategori'] ?? 0);

    if ($judul === '' || mb_strlen($judul) > 150) {
        $errors[] = 'Judul wajib diisi (maksimal 150 karakter).';
    }
    if ($lokasi === '' || mb_strlen($lokasi) > 100) {
        $errors[] = 'Lokasi wajib diisi (maksimal 100 karakter).';
    }
    if ($deskripsi === '') {
        $errors[] = 'Deskripsi kerusakan wajib diisi.';
    }
    $cek = $pdo->prepare('SELECT 1 FROM kategori WHERE id_kategori = ?');
    $cek->execute([$id_kategori]);
    if (!$cek->fetchColumn()) {
        $errors[] = 'Pilih kategori yang valid.';
    }

    // Validasi foto bukti (opsional, tapi kalau ada harus JPG/PNG maksimal 2 MB)
    $ekstensi = '';
    $ada_file = is_array($file) && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    if ($ada_file) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Upload foto gagal. Coba lagi.';
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Ukuran foto maksimal 2 MB.';
        } else {
            $info = @getimagesize($file['tmp_name']);
            $tipe = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png'];
            if (!$info || !isset($tipe[$info[2]])) {
                $errors[] = 'Foto harus berformat JPG atau PNG.';
            } else {
                $ekstensi = $tipe[$info[2]];
            }
        }
    }
    if ($errors) {
        return $errors;
    }

    // Simpan foto dengan nama acak (ekstensi ditentukan dari isi file, bukan dari nama aslinya)
    $nama_foto = null;
    if ($ada_file) {
        $folder = dirname(__DIR__) . '/uploads';
        if (!is_dir($folder)) {
            mkdir($folder, 0755, true);
        }
        $nama_foto = bin2hex(random_bytes(8)) . '.' . $ekstensi;
        if (!move_uploaded_file($file['tmp_name'], $folder . '/' . $nama_foto)) {
            return ['Foto gagal disimpan di server.'];
        }
    }

    // Simpan tiket + riwayat pertama dalam satu transaksi
    try {
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO tiket (id_pelapor, id_kategori, judul, deskripsi, lokasi, foto_bukti, status)
                       VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([$id_pelapor, $id_kategori, $judul, $deskripsi, $lokasi, $nama_foto, 'baru']);
        $id_tiket = (int) $pdo->lastInsertId();
        $pdo->prepare('INSERT INTO riwayat_status (id_tiket, id_user, status, catatan) VALUES (?, ?, ?, ?)')
            ->execute([$id_tiket, $id_pelapor, 'baru', 'Tiket dibuat']);
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        if ($nama_foto) {
            @unlink(dirname(__DIR__) . '/uploads/' . $nama_foto);
        }
        return ['Gagal menyimpan tiket. Coba lagi.'];
    }
    return [];
}

// ---------- Kepala Sarpras: tunjuk teknisi ----------
// Mengembalikan pesan error, atau '' kalau berhasil.
function tunjuk_teknisi(PDO $pdo, $id_tiket, $id_teknisi, $id_oleh)
{
    $stmt = $pdo->prepare("SELECT nama_lengkap FROM users WHERE id_user = ? AND role = 'teknisi'");
    $stmt->execute([$id_teknisi]);
    $teknisi = $stmt->fetch();
    if (!$teknisi) {
        return 'Teknisi tidak valid.';
    }

    $stmt = $pdo->prepare('SELECT status FROM tiket WHERE id_tiket = ?');
    $stmt->execute([$id_tiket]);
    $tiket = $stmt->fetch();
    if (!$tiket) {
        return 'Tiket tidak ditemukan.';
    }
    if ($tiket['status'] === 'selesai') {
        return 'Tiket yang sudah selesai tidak bisa ditugaskan ulang.';
    }

    try {
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE tiket SET id_teknisi = ? WHERE id_tiket = ?')->execute([$id_teknisi, $id_tiket]);
        $pdo->prepare('INSERT INTO riwayat_status (id_tiket, id_user, status, catatan) VALUES (?, ?, ?, ?)')
            ->execute([$id_tiket, $id_oleh, $tiket['status'], 'Ditugaskan kepada ' . $teknisi['nama_lengkap']]);
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        return 'Gagal menyimpan penugasan.';
    }
    return '';
}

// ---------- Teknisi: ubah status ----------
// Alur yang boleh: baru -> diproses -> selesai. Mengembalikan pesan error, atau '' kalau berhasil.
function ubah_status(PDO $pdo, $id_tiket, $id_teknisi, $status_baru, $catatan = '')
{
    $alur = ['baru' => 'diproses', 'diproses' => 'selesai'];

    // Tiket harus ditugaskan kepada teknisi yang sedang login
    $stmt = $pdo->prepare('SELECT status FROM tiket WHERE id_tiket = ? AND id_teknisi = ?');
    $stmt->execute([$id_tiket, $id_teknisi]);
    $tiket = $stmt->fetch();
    if (!$tiket) {
        return 'Tiket tidak ditemukan atau bukan tugas kamu.';
    }
    if (($alur[$tiket['status']] ?? null) !== $status_baru) {
        return 'Perubahan status tidak valid.';
    }

    try {
        $pdo->beginTransaction();
        $sql = 'UPDATE tiket SET status = ?' . ($status_baru === 'selesai' ? ', tanggal_selesai = NOW()' : '') . ' WHERE id_tiket = ?';
        $pdo->prepare($sql)->execute([$status_baru, $id_tiket]);
        $pdo->prepare('INSERT INTO riwayat_status (id_tiket, id_user, status, catatan) VALUES (?, ?, ?, ?)')
            ->execute([$id_tiket, $id_teknisi, $status_baru, $catatan]);
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        return 'Gagal menyimpan perubahan status.';
    }
    return '';
}

// ---------- Pagination ----------
function halaman_sekarang()
{
    return max(1, (int) ($_GET['hal'] ?? 1));
}

// Tampilkan tombol nomor halaman. $param = parameter lain yang ikut dibawa (misal pencarian).
function tampil_paginasi($halaman, $total_halaman, array $param = [])
{
    if ($total_halaman <= 1) {
        return;
    }
    echo '<nav class="paginasi" aria-label="Halaman">';
    if ($halaman > 1) {
        echo '<a href="?' . e(http_build_query(array_merge($param, ['hal' => $halaman - 1]))) . '">&laquo; Sebelumnya</a>';
    }
    for ($i = 1; $i <= $total_halaman; $i++) {
        if ($i === $halaman) {
            echo '<span class="aktif">' . $i . '</span>';
        } else {
            echo '<a href="?' . e(http_build_query(array_merge($param, ['hal' => $i]))) . '">' . $i . '</a>';
        }
    }
    if ($halaman < $total_halaman) {
        echo '<a href="?' . e(http_build_query(array_merge($param, ['hal' => $halaman + 1]))) . '">Berikutnya &raquo;</a>';
    }
    echo '</nav>';
}

function tanggal_valid($teks)
{
    $d = DateTime::createFromFormat('Y-m-d', (string) $teks);
    return $d && $d->format('Y-m-d') === $teks;
}