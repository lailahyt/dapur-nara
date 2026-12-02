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
})();
