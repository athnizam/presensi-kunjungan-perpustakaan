<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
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

$stmt = $pdo->prepare('DELETE FROM kunjungan_perpus WHERE id = :id');
$stmt->execute([':id' => $id]);

header('Location: index.php?status=dihapus');
exit;
