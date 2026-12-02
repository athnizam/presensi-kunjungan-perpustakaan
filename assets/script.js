(function () {
  // Notifikasi sukses tampil selama 3 detik, lalu menghilang.
  const pesanSukses = document.querySelector('.pesan-sukses');
  if (pesanSukses) {
    window.setTimeout(function () {
      pesanSukses.classList.add('menghilang');
      window.setTimeout(function () {
        pesanSukses.remove();
      }, 200);
    }, 2800);
  }

  const inputWaktu = document.getElementById('waktu_masuk');
  const modeInput = document.getElementById('mode_waktu');
  const statusWrapper = document.getElementById('status_waktu');
  const teksStatus = document.getElementById('teks_status_waktu');
  const tombolReset = document.getElementById('tombol_reset_waktu');

  if (inputWaktu && modeInput) {
    let modeManual = modeInput.value === 'manual';

    function formatWaktuLokalSekarang() {
      const sekarang = new Date();
      const tahun = sekarang.getFullYear();
      const bulan = String(sekarang.getMonth() + 1).padStart(2, '0');
      const tanggal = String(sekarang.getDate()).padStart(2, '0');
      const jam = String(sekarang.getHours()).padStart(2, '0');
      const menit = String(sekarang.getMinutes()).padStart(2, '0');
      return `${tahun}-${bulan}-${tanggal}T${jam}:${menit}`;
    }

    function perbaruiWaktuOtomatis() {
      if (!modeManual) {
        inputWaktu.value = formatWaktuLokalSekarang();
      }
    }

    function aktifkanModeManual() {
      if (modeManual) return;
      modeManual = true;
      modeInput.value = 'manual';
      statusWrapper.classList.add('mode-manual');
      teksStatus.textContent = 'Waktu diubah manual';
      tombolReset.hidden = false;
    }

    function kembalikanModeOtomatis() {
      modeManual = false;
      modeInput.value = 'auto';
      statusWrapper.classList.remove('mode-manual');
      teksStatus.textContent = 'Terisi otomatis sesuai jam saat ini';
      tombolReset.hidden = true;
      perbaruiWaktuOtomatis();
    }

    inputWaktu.addEventListener('input', aktifkanModeManual);
    if (tombolReset) {
      tombolReset.addEventListener('click', kembalikanModeOtomatis);
    }

    perbaruiWaktuOtomatis();
    setInterval(perbaruiWaktuOtomatis, 1000);
  }

  // Konfirmasi sebelum menghapus catatan kunjungan
  const formHapusList = document.querySelectorAll('.form-hapus-inline');
  formHapusList.forEach(function (form) {
    form.addEventListener('submit', function (event) {
      const nama = form.getAttribute('data-nama') || 'pengunjung ini';
      const setuju = window.confirm('Hapus catatan kunjungan milik ' + nama + '?');
      if (!setuju) {
        event.preventDefault();
      }
    });
  });
})();
