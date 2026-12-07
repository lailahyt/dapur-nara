/* Dapur Nara - JavaScript halaman admin (ringan, tanpa pustaka tambahan).
   Dimuat dengan defer. Menu pengguna memakai dropdown Bootstrap, jadi tidak perlu kode di sini. */
(function () {
  'use strict';

  /* ------------------------------------------------------------------
     Ringkasan error di atas form: fokus langsung pindah ke sana, supaya
     pembaca layar dan pengguna keyboard tahu ada yang perlu diperbaiki.
     Pasang atribut data-fokus-error pada elemen ringkasan (punya tabindex="-1").
     ------------------------------------------------------------------ */
  function fokusKeError() {
    var ringkasan = document.querySelector('[data-fokus-error]');
    if (ringkasan) ringkasan.focus();
  }

  fokusKeError();

  /* ------------------------------------------------------------------
     Dialog Batalkan Pesanan: kalau server menolak (alasan kosong), halaman
     dimuat ulang dengan atribut data-buka-modal supaya dialog terbuka lagi
     beserta pesan errornya. Saat terbuka, fokus ke isian alasan.
     ------------------------------------------------------------------ */
  document.querySelectorAll('.modal').forEach(function (modal) {
    /* Pindahkan dialog ke <body>. Di dalam .admin-isi (yang beranimasi) dialog terjebak di
       lapisan sendiri dan tertutup lapisan gelap Bootstrap, sehingga tombolnya tidak bisa diklik. */
    document.body.appendChild(modal);
    modal.addEventListener('shown.bs.modal', function () {
      var isian = modal.querySelector('textarea, input:not([type="hidden"])');
      if (isian) isian.focus();
    });

    if (modal.hasAttribute('data-buka-modal') && window.bootstrap) {
      window.bootstrap.Modal.getOrCreateInstance(modal).show();
    }
  });

  /* ------------------------------------------------------------------
     Isian tanggal: di sebagian browser HP, mengetuk ikon kalender tidak
     membuka pemilih tanggal. Ketukan di mana pun pada isian dibuat membuka
     pemilih lewat showPicker() (aman: dibungkus try, dan hanya dipanggil
     karena ketukan pengguna). Kalau browser tidak mendukung, perilaku bawaan tetap jalan.
     ------------------------------------------------------------------ */
  document.querySelectorAll('input[type="date"]').forEach(function (isian) {
    isian.addEventListener('click', function () {
      if (typeof isian.showPicker !== 'function') return;
      try {
        isian.showPicker();
      } catch (e) {
        /* Sudah terbuka, atau browser menolak: biarkan perilaku bawaan */
      }
    });
  });
})();
