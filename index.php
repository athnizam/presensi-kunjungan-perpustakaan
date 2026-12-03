<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/security.php';
$csrfToken = csrf_token();

// Ambil pesan error atau input sebelumnya jika validasi gagal
$formErrors = $_SESSION['form_errors'] ?? [];
$oldInput   = $_SESSION['old_input'] ?? [];
unset($_SESSION['form_errors'], $_SESSION['old_input']);

// Cek apakah sedang dalam mode edit
$editId   = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$editData = null;

if ($pdo !== null && $editId !== false && $editId !== null && $editId > 0) {
    try {
    $stmtEdit = $pdo->prepare(
        'SELECT id, nama_pengunjung, kelas_jabatan, tujuan_kunjungan, waktu_masuk
         FROM kunjungan_perpus
         WHERE id = :id'
    );
    $stmtEdit->execute([':id' => $editId]);
    $editData = $stmtEdit->fetch() ?: null;
    } catch (PDOException $e) {
        error_log('Gagal mengambil data edit: ' . $e->getMessage());
        $formErrors[] = 'Data kunjungan gagal dimuat. Silakan coba lagi.';
    }

    if ($editData === null && empty($formErrors)) {
        $formErrors[] = 'Data kunjungan yang ingin diubah tidak ditemukan.';
    }
}

$isEditMode = ($editData !== null);

if (!empty($oldInput)) {
    $inputNama    = (string) ($oldInput['nama_pengunjung'] ?? '');
    $inputKelas   = (string) ($oldInput['kelas_jabatan'] ?? '');
    $inputTujuan  = (string) ($oldInput['tujuan_kunjungan'] ?? '');
    $inputWaktu   = (string) ($oldInput['waktu_masuk'] ?? date('Y-m-d\TH:i'));
    $isManualMode = (($oldInput['mode_waktu'] ?? 'auto') === 'manual');
} elseif ($isEditMode) {
    $inputNama    = (string) $editData['nama_pengunjung'];
    $inputKelas   = (string) $editData['kelas_jabatan'];
    $inputTujuan  = (string) $editData['tujuan_kunjungan'];
    $tsEdit       = strtotime((string) $editData['waktu_masuk']);
    $inputWaktu   = $tsEdit !== false ? date('Y-m-d\TH:i', $tsEdit) : date('Y-m-d\TH:i');
    $isManualMode = true;
} else {
    $inputNama    = '';
    $inputKelas   = '';
    $inputTujuan  = '';
    $inputWaktu   = date('Y-m-d\TH:i');
    $isManualMode = false;
}

// Ambil riwayat kunjungan dari waktu masuk terbaru
$riwayatKunjungan = [];
if ($pdo !== null) {
    try {
        $query = $pdo->query(
            'SELECT id, nama_pengunjung, kelas_jabatan, tujuan_kunjungan, waktu_masuk
             FROM kunjungan_perpus
             ORDER BY waktu_masuk DESC, id DESC'
        );
        $riwayatKunjungan = $query->fetchAll();
    } catch (PDOException $e) {
        error_log('Gagal mengambil riwayat: ' . $e->getMessage());
        $formErrors[] = 'Riwayat kunjungan gagal dimuat. Silakan muat ulang halaman.';
    }
}

$statusAksi  = (string) ($_GET['status'] ?? '');
$highlightId = filter_input(INPUT_GET, 'highlight', FILTER_VALIDATE_INT) ?: 0;

$pesanSukses = '';
if ($statusAksi === 'tersimpan') {
    $pesanSukses = 'Kehadiran berhasil dicatat.';
} elseif ($statusAksi === 'diubah') {
    $pesanSukses = 'Perubahan berhasil disimpan.';
} elseif ($statusAksi === 'dihapus') {
    $pesanSukses = 'Data berhasil dihapus.';
}

function formatTanggalIndonesia(string $datetimeStr): string
{
    $bulanIndo = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
    ];
    $ts = strtotime($datetimeStr);
    if ($ts === false) {
        return $datetimeStr;
    }
    $hari  = date('d', $ts);
    $bulan = $bulanIndo[(int) date('n', $ts)];
    $tahun = date('Y', $ts);
    $jam   = date('H:i', $ts);

    return "{$hari} {$bulan} {$tahun}, {$jam}";
}

function tanggalHariIniIndonesia(): string
{
    $hariIndo = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulanIndo = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    $now = time();
    return $hariIndo[(int) date('w', $now)] . ', ' . date('j', $now) . ' ' . $bulanIndo[(int) date('n', $now)] . ' ' . date('Y', $now);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Buku Kunjungan Perpustakaan</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/style.css?v=4">
</head>
<body>
  <main class="buku-register">
    <header class="kepala-register">
      <h1 class="judul-utama">Presensi Kunjungan Perpustakaan</h1>
      <p class="tanggal-hari-ini"><?= htmlspecialchars(tanggalHariIniIndonesia(), ENT_QUOTES, 'UTF-8') ?></p>
    </header>

    <div class="ruang-kerja">
      <section class="panel-catat <?= $isEditMode ? 'sedang-ubah' : '' ?>" aria-labelledby="judul-form">
        <div class="kepala-panel-catat">
          <h2 id="judul-form" class="judul-bagian">
            <?= $isEditMode ? 'Ubah Data Kunjungan' : 'Catat Kehadiran' ?>
          </h2>
          <?php if ($isEditMode): ?>
            <a href="index.php" class="tautan-batal">Batal</a>
          <?php endif; ?>
        </div>

        <?php if ($isEditMode): ?>
          <p class="keterangan-ubah">
            Mengubah data kunjungan milik <strong><?= htmlspecialchars($editData['nama_pengunjung'], ENT_QUOTES, 'UTF-8') ?></strong>.
          </p>
        <?php endif; ?>

        <?php if ($dbError !== ''): ?>
          <div class="pesan-galat" role="alert">
            <?= htmlspecialchars($dbError, ENT_QUOTES, 'UTF-8') ?>
          </div>
        <?php endif; ?>

        <?php if (!empty($formErrors)): ?>
          <div class="pesan-galat" role="alert">
            <ul>
              <?php foreach ($formErrors as $err): ?>
                <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <?php if ($pesanSukses !== ''): ?>
          <div class="pesan-sukses" role="status">
            <?= htmlspecialchars($pesanSukses, ENT_QUOTES, 'UTF-8') ?>
          </div>
        <?php endif; ?>

        <form method="post" action="<?= $isEditMode ? 'proses_edit.php' : 'proses_simpan.php' ?>">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
          <?php if ($isEditMode): ?>
            <input type="hidden" name="id" value="<?= (int) $editData['id'] ?>">
          <?php endif; ?>
          <input type="hidden" name="mode_waktu" id="mode_waktu" value="<?= $isManualMode ? 'manual' : 'auto' ?>">

          <div class="grup-input">
            <label for="nama_pengunjung" class="label-input">Nama pengunjung</label>
            <input
              type="text"
              id="nama_pengunjung"
              name="nama_pengunjung"
              class="bidang-teks"
              maxlength="120"
              placeholder="Contoh: Rina Safitri"
              value="<?= htmlspecialchars($inputNama, ENT_QUOTES, 'UTF-8') ?>"
              required
              autofocus
            >
          </div>

          <div class="grup-input">
            <label for="kelas_jabatan" class="label-input">Kelas atau jabatan</label>
            <input
              type="text"
              id="kelas_jabatan"
              name="kelas_jabatan"
              class="bidang-teks"
              maxlength="80"
              placeholder="Contoh: XI RPL 1 atau Guru BK"
              value="<?= htmlspecialchars($inputKelas, ENT_QUOTES, 'UTF-8') ?>"
              required
            >
          </div>

          <div class="grup-input">
            <label for="tujuan_kunjungan" class="label-input">Tujuan kunjungan</label>
            <input
              type="text"
              id="tujuan_kunjungan"
              name="tujuan_kunjungan"
              class="bidang-teks"
              maxlength="100"
              placeholder="Contoh: Membaca buku atau mencari referensi"
              value="<?= htmlspecialchars($inputTujuan, ENT_QUOTES, 'UTF-8') ?>"
              required
            >
          </div>

          <div class="grup-input">
            <label for="waktu_masuk" class="label-input">Waktu masuk</label>
            <input
              type="datetime-local"
              id="waktu_masuk"
              name="waktu_masuk"
              class="bidang-teks"
              value="<?= htmlspecialchars($inputWaktu, ENT_QUOTES, 'UTF-8') ?>"
              required
            >
            <div class="info-waktu">
              <span id="status_waktu" class="status-waktu <?= $isManualMode ? 'mode-manual' : '' ?>">
                <span class="titik-status" aria-hidden="true"></span>
                <span id="teks_status_waktu">
                  <?= $isManualMode
                      ? ($isEditMode ? 'Mempertahankan waktu tercatat' : 'Waktu diubah manual')
                      : 'Terisi otomatis sesuai jam saat ini' ?>
                </span>
              </span>
              <button
                type="button"
                id="tombol_reset_waktu"
                class="tombol-reset-waktu"
                <?= $isManualMode ? '' : 'hidden' ?>
              >
                Gunakan waktu sekarang
              </button>
            </div>
          </div>

          <button type="submit" class="tombol-simpan" <?= $pdo === null ? 'disabled' : '' ?>>
            <?= $isEditMode ? 'Simpan Perubahan' : 'Simpan Kehadiran' ?>
          </button>
        </form>
      </section>

      <section class="panel-riwayat" aria-labelledby="judul-riwayat">
        <div class="kepala-riwayat">
          <h2 id="judul-riwayat" class="judul-bagian">Riwayat Kunjungan Terbaru</h2>
          <p class="jumlah-tercatat"><?= count($riwayatKunjungan) ?> kunjungan tercatat</p>
        </div>

        <?php if (empty($riwayatKunjungan)): ?>
          <p class="keadaan-kosong">
            Belum ada kunjungan yang tercatat. Isi nama dan kelas pengunjung pada formulir di samping untuk mulai mencatat kehadiran.
          </p>
        <?php else: ?>
          <div class="pembungkus-tabel">
            <table class="tabel-kunjungan">
              <thead>
                <tr>
                  <th scope="col">Nama pengunjung</th>
                  <th scope="col">Kelas atau jabatan</th>
                  <th scope="col">Tujuan kunjungan</th>
                  <th scope="col">Waktu masuk</th>
                  <th scope="col" class="kolom-aksi-header">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($riwayatKunjungan as $index => $baris): ?>
                  <?php
                    $barisId      = (int) $baris['id'];
                    $isSedangEdit = ($isEditMode && (int) $editData['id'] === $barisId);
                    $isDisorot    = ($highlightId > 0 && $highlightId === $barisId);

                    $kelasBaris = [];
                    if ($isSedangEdit) {
                        $kelasBaris[] = 'baris-diedit';
                    }
                    if ($isDisorot) {
                        $kelasBaris[] = 'animasi-sorot';
                    }
                  ?>
                  <tr class="<?= implode(' ', $kelasBaris) ?>">
                    <td><?= htmlspecialchars($baris['nama_pengunjung'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($baris['kelas_jabatan'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($baris['tujuan_kunjungan'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="kolom-waktu">
                      <?= htmlspecialchars(formatTanggalIndonesia($baris['waktu_masuk']), ENT_QUOTES, 'UTF-8') ?>
                    </td>
                    <td class="kolom-aksi">
                      <div class="grup-aksi">
                        <a
                          href="index.php?edit=<?= $barisId ?>"
                          class="aksi-ubah <?= $isSedangEdit ? 'aktif' : '' ?>"
                        >
                          Ubah
                        </a>
                        <form
                          method="post"
                          action="proses_hapus.php"
                          class="form-hapus-inline"
                          data-nama="<?= htmlspecialchars($baris['nama_pengunjung'], ENT_QUOTES, 'UTF-8') ?>"
                        >
                          <input type="hidden" name="id" value="<?= $barisId ?>">
                          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                          <button type="submit" class="aksi-hapus">Hapus</button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>
    </div>
  </main>

  <script src="assets/script.js?v=4"></script>
</body>
</html>
