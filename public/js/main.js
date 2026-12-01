/* Dapur Nara - JavaScript ringan.
   Dimuat dengan defer setelah Bootstrap, jadi window.bootstrap sudah tersedia. */
(function () {
  'use strict';

  var menu = document.getElementById('menuUtama');
  if (!menu || !window.bootstrap) return;

  // Di HP: tutup menu otomatis setelah salah satu tautan dipilih
  menu.addEventListener('click', function (e) {
    if (e.target.closest('.nav-link') && menu.classList.contains('show')) {
      window.bootstrap.Collapse.getOrCreateInstance(menu).hide();
    }
  });
})();
