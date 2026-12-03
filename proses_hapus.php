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

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if ($pdo === null) {
    $_SESSION['form_errors'] = [$dbError !== '' ? $dbError : 'Koneksi database tidak tersedia.'];
    header('Location: index.php');
    exit;
}

if ($id === false || $id === null || $id <= 0) {
    $_SESSION['form_errors'] = ['Data kunjungan yang akan dihapus tidak valid.'];
    header('Location: index.php');
    exit;
}

try {
    $stmt = $pdo->prepare('DELETE FROM kunjungan_perpus WHERE id = :id');
    $stmt->execute([':id' => $id]);
    if ($stmt->rowCount() === 0) {
        $_SESSION['form_errors'] = ['Data kunjungan tidak ditemukan atau sudah dihapus.'];
        header('Location: index.php');
        exit;
    }
} catch (PDOException $e) {
    error_log('Gagal menghapus kunjungan: ' . $e->getMessage());
    $_SESSION['form_errors'] = ['Data kunjungan gagal dihapus. Periksa database lalu coba lagi.'];
    header('Location: index.php');
    exit;
}

header('Location: index.php?status=dihapus');
exit;
