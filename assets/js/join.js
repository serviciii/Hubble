document.addEventListener('DOMContentLoaded', function () {
  var btnOpenJoin = document.getElementById('input-kode-rapat');
  var modalJoin = document.getElementById('modal-join');
  var modalBerhasil = document.getElementById('modal-berhasil');
  var modalGagal = document.getElementById('modal-gagal');

  var btnMasukRapat = document.getElementById('btn-masuk-rapat');
  var btnCobaLagi = document.getElementById('btn-coba-lagi');
  var inputKode = document.getElementById('join-kode');
  var inputPass = document.getElementById('join-pass');

  // Buka modal input kode join rapat
  if (btnOpenJoin && modalJoin) {
    btnOpenJoin.addEventListener('click', function () {
      modalJoin.classList.add('show');
      if (inputKode) inputKode.focus();
    });
  }

  // Tombol "Masuk ke Rapat" pada modal berhasil
  if (btnMasukRapat) {
    btnMasukRapat.addEventListener('click', function () {
      var targetUrl = this.getAttribute('data-href');
      if (targetUrl) {
        window.location.href = targetUrl;
      }
    });
  }

  // Tombol "Coba Lagi" pada modal gagal -> tutup gagal & buka form input lagi
  if (btnCobaLagi && modalGagal && modalJoin) {
    btnCobaLagi.addEventListener('click', function () {
      modalGagal.classList.remove('show');
      modalJoin.classList.add('show');
      if (inputPass) {
        inputPass.value = '';
        inputPass.focus();
      } else if (inputKode) {
        inputKode.focus();
      }
    });
  }

  // Klik di luar kartu modal (area gelap) untuk menutup modal
  [modalJoin, modalBerhasil, modalGagal].forEach(function (overlay) {
    if (!overlay) return;
    overlay.addEventListener('click', function (e) {
      if (e.target === overlay) {
        overlay.classList.remove('show');
      }
    });
  });
});