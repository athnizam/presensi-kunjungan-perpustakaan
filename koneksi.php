<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Jakarta');

$dbHost = '127.0.0.1';
$dbName = 'perpustakaan_sekolah';
$dbUser = 'root';
$dbPass = '';

$pdo = null;
$dbError = '';

try {
    $dsn = "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4";
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    $dbError = 'Koneksi database gagal. Periksa apakah layanan MySQL aktif dan database perpustakaan_sekolah sudah dibuat.';
}
