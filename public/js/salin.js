/* Dapur Nara - tombol "Salin" (kode pesanan, nomor rekening).
   Dimuat dengan defer. Tombol disembunyikan di HTML (atribut hidden) dan baru
   ditampilkan di sini, jadi tanpa JavaScript tidak ada tombol yang tidak berfungsi.

   Pakai: <button data-salin="teks yang disalin" data-salin-nama="Kode pesanan" hidden>
            <span class="salin-teks">Salin</span>
          </button>
          <p id="salin-status" role="status" aria-live="polite" class="visually-hidden"></p> */
(function () {
  'use strict';

  var tombol = document.querySelectorAll('[data-salin]');
  if (!tombol.length) return;

  var status = document.getElementById('salin-status');

  /* Cara modern (HTTPS atau localhost), dengan cadangan execCommand untuk peramban lama */
  function salin(teks) {
    if (navigator.clipboard && window.isSecureContext) {
      return navigator.clipboard.writeText(teks);
    }

    return new Promise(function (berhasil, gagal) {
      var area = document.createElement('textarea');
      area.value = teks;
      area.setAttribute('readonly', '');
      area.style.cssText = 'position:fixed;top:0;left:0;opacity:0;';
      document.body.appendChild(area);
      area.select();

      try {
        document.execCommand('copy') ? berhasil() : gagal(new Error('gagal'));
      } catch (e) {
        gagal(e);
      } finally {
        document.body.removeChild(area);
      }
    });
  }

  function umumkan(pesan) {
    if (status) status.textContent = pesan;
  }

  tombol.forEach(function (t) {
    t.hidden = false;

    var label = t.querySelector('.salin-teks');
    var teksAwal = label ? label.textContent : '';
    var nama = t.getAttribute('data-salin-nama') || 'Teks';
    var timer = null;

    t.addEventListener('click', function () {
      salin(t.getAttribute('data-salin')).then(function () {
        if (label) label.textContent = 'Tersalin';
        umumkan(nama + ' disalin.');
      }, function () {
        if (label) label.textContent = 'Gagal';
        umumkan(nama + ' gagal disalin. Salin secara manual.');
      }).then(function () {
        clearTimeout(timer);
        timer = setTimeout(function () {
          if (label) label.textContent = teksAwal;
        }, 2000);
      });
    });
  });
})();
