CREATE DATABASE IF NOT EXISTS perpustakaan_sekolah
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE perpustakaan_sekolah;

CREATE TABLE IF NOT EXISTS kunjungan_perpus (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_pengunjung VARCHAR(120) NOT NULL,
  kelas_jabatan VARCHAR(80) NOT NULL,
  tujuan_kunjungan VARCHAR(100) NOT NULL,
  waktu_masuk DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
