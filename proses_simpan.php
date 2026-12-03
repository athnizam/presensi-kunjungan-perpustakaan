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

$inputNama    = trim((string) ($_POST['nama_pengunjung'] ?? ''));
$inputKelas   = trim((string) ($_POST['kelas_jabatan'] ?? ''));
$inputTujuan  = trim((string) ($_POST['tujuan_kunjungan'] ?? ''));
$rawWaktu     = trim((string) ($_POST['waktu_masuk'] ?? ''));
$isManualMode = ($_POST['mode_waktu'] ?? 'auto') === 'manual';

$formErrors = [];

if ($pdo === null) {
    $formErrors[] = $dbError !== '' ? $dbError : 'Koneksi database tidak tersedia.';
}

if ($inputNama === '') {
    $formErrors[] = 'Isi nama pengunjung sebelum menyimpan.';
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
    $dt = parse_datetime_local($rawWaktu);
    if ($dt === null) {
        $formErrors[] = 'Format tanggal dan jam masuk tidak valid.';
    } else {
        // Jika mode otomatis, pakai detik saat ini agar urutan entri di menit yang sama tetap akurat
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
    header('Location: index.php');
    exit;
}

try {
    $stmt = $pdo->prepare(
        'INSERT INTO kunjungan_perpus (nama_pengunjung, kelas_jabatan, tujuan_kunjungan, waktu_masuk)
         VALUES (:nama, :kelas, :tujuan, :waktu)'
    );
    $stmt->execute([
        ':nama' => $inputNama,
        ':kelas' => $inputKelas,
        ':tujuan' => $inputTujuan,
        ':waktu' => $waktuSql,
    ]);
} catch (PDOException $e) {
    error_log('Gagal menyimpan kunjungan: ' . $e->getMessage());
    $_SESSION['form_errors'] = ['Data kunjungan gagal disimpan. Periksa database lalu coba lagi.'];
    $_SESSION['old_input'] = [
        'nama_pengunjung' => $inputNama,
        'kelas_jabatan' => $inputKelas,
        'tujuan_kunjungan' => $inputTujuan,
        'waktu_masuk' => $normalizedInputWaktu,
        'mode_waktu' => $isManualMode ? 'manual' : 'auto',
    ];
    header('Location: index.php');
    exit;
}

$newId = (int) $pdo->lastInsertId();
header('Location: index.php?status=tersimpan&highlight=' . $newId);
exit;
