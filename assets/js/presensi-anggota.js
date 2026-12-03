document.addEventListener('DOMContentLoaded', function () {
  var viewDibuka = document.querySelector('[data-view="dibuka"]');
  var viewVerifHadir = document.querySelector('[data-view="verif-hadir"]');
  var viewIzin = document.querySelector('[data-view="izin"]');

  var btnHadir = document.getElementById('btn-hadir');
  var btnKembaliHadir = document.getElementById('btn-kembali-hadir');
  var inputKode = document.getElementById('kode-presensi-input');
  var btnKirimHadir = document.getElementById('btn-kirim-hadir');

  var btnIzin = document.getElementById('btn-izin');
  var btnKembali = document.getElementById('btn-kembali');

  // Pilih Hadir -> buka form kode 4 digit
  if (btnHadir && viewDibuka && viewVerifHadir) {
    btnHadir.addEventListener('click', function () {
      viewDibuka.hidden = true;
      viewVerifHadir.hidden = false;
      if (inputKode) inputKode.focus();
    });
  }

  if (btnKembaliHadir && viewDibuka && viewVerifHadir) {
    btnKembaliHadir.addEventListener('click', function () {
      viewVerifHadir.hidden = true;
      viewDibuka.hidden = false;
    });
  }

  // Hanya terima 4 digit angka & aktifkan tombol Konfirmasi Hadir jika sudah 4 digit
  if (inputKode && btnKirimHadir) {
    inputKode.addEventListener('input', function () {
      this.value = this.value.replace(/\D/g, '').slice(0, 4);
      btnKirimHadir.disabled = this.value.length !== 4;
    });
  }

  // Pilih Izin -> buka form alasan izin
  if (btnIzin && viewDibuka && viewIzin) {
    btnIzin.addEventListener('click', function () {
      viewDibuka.hidden = true;
      viewIzin.hidden = false;
    });
  }

  if (btnKembali && viewDibuka && viewIzin) {
    btnKembali.addEventListener('click', function () {
      viewIzin.hidden = true;
      viewDibuka.hidden = false;
    });
  }
});