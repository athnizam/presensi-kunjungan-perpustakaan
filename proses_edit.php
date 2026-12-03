<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/security.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

if (!csrf_token_valid()) {
    $_SESSION['form_errors'] = ['Sesi formulir tidak valid atau sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.'];
    header('Location: index.php');
    exit;
}

$id           = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$inputNama    = trim((string) ($_POST['nama_pengunjung'] ?? ''));
$inputKelas   = trim((string) ($_POST['kelas_jabatan'] ?? ''));
$inputTujuan  = trim((string) ($_POST['tujuan_kunjungan'] ?? ''));
$rawWaktu     = trim((string) ($_POST['waktu_masuk'] ?? ''));
$isManualMode = ($_POST['mode_waktu'] ?? 'manual') === 'manual';

$formErrors = [];

if ($pdo === null) {
    $formErrors[] = $dbError !== '' ? $dbError : 'Koneksi database tidak tersedia.';
}

if ($id === false || $id === null || $id <= 0) {
    $formErrors[] = 'Data kunjungan yang dipilih tidak valid.';
}

if ($inputNama === '') {
    $formErrors[] = 'Isi nama pengunjung sebelum menyimpan perubahan.';
} elseif (mb_strlen($inputNama) > 120) {
    $formErrors[] = 'Nama pengunjung maksimal 120 karakter.';
}

if ($inputKelas === '') {
    $formErrors[] = 'Isi kelas atau jabatan pengunjung.';
} elseif (mb_strlen($inputKelas) > 80) {
    $formErrors[] = 'Kelas atau jabatan maksimal 80 karakter.';
}

if ($inputTujuan === '') {
    $formErrors[] = 'Isi tujuan kunjungan.';
} elseif (mb_strlen($inputTujuan) > 100) {
    $formErrors[] = 'Tujuan kunjungan maksimal 100 karakter.';
}

$waktuSql = date('Y-m-d H:i:s');
$normalizedInputWaktu = date('Y-m-d\TH:i');

if ($rawWaktu === '') {
    $formErrors[] = 'Isi tanggal dan jam masuk pengunjung.';
} else {
    $dt = DateTime::createFromFormat('Y-m-d\TH:i', $rawWaktu);
    if ($dt === null) {
        $formErrors[] = 'Format tanggal dan jam masuk tidak valid.';
    } else {
        $detik = $isManualMode ? '00' : date('s');
        $waktuSql = $dt->format('Y-m-d H:i:') . $detik;
        $normalizedInputWaktu = $dt->format('Y-m-d\TH:i');
    }
}

if (!empty($formErrors)) {
    $_SESSION['form_errors'] = $formErrors;
    $_SESSION['old_input'] = [
        'nama_pengunjung' => $inputNama,
        'kelas_jabatan'   => $inputKelas,
        'tujuan_kunjungan' => $inputTujuan,
        'waktu_masuk'     => $normalizedInputWaktu,
        'mode_waktu'      => $isManualMode ? 'manual' : 'auto',
    ];
    $redirectTarget = ($id !== false && $id !== null && $id > 0)
        ? 'index.php?edit=' . $id
        : 'index.php';
    header('Location: ' . $redirectTarget);
    exit;
}

try {
    $stmt = $pdo->prepare(
        'UPDATE kunjungan_perpus
         SET nama_pengunjung = :nama,
             kelas_jabatan = :kelas,
             tujuan_kunjungan = :tujuan,
             waktu_masuk = :waktu
         WHERE id = :id'
    );
    $stmt->execute([
        ':nama' => $inputNama,
        ':kelas' => $inputKelas,
        ':tujuan' => $inputTujuan,
        ':waktu' => $waktuSql,
        ':id' => $id,
    ]);

    if ($stmt->rowCount() === 0) {
        $check = $pdo->prepare('SELECT 1 FROM kunjungan_perpus WHERE id = :id');
        $check->execute([':id' => $id]);
        if (!$check->fetchColumn()) {
            $_SESSION['form_errors'] = ['Data kunjungan tidak ditemukan atau sudah dihapus.'];
            header('Location: index.php');
            exit;
        }
    }
} catch (PDOException $e) {
    error_log('Gagal mengubah kunjungan: ' . $e->getMessage());
    $_SESSION['form_errors'] = ['Perubahan data gagal disimpan. Periksa database lalu coba lagi.'];
    $_SESSION['old_input'] = [
        'nama_pengunjung' => $inputNama,
        'kelas_jabatan' => $inputKelas,
        'tujuan_kunjungan' => $inputTujuan,
        'waktu_masuk' => $normalizedInputWaktu,
        'mode_waktu' => $isManualMode ? 'manual' : 'auto',
    ];
    header('Location: index.php?edit=' . $id);
    exit;
}

header('Location: index.php?status=diubah&highlight=' . $id);
exit;
