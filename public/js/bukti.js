/* Dapur Nara - pratinjau dan pemeriksaan foto bukti transfer di halaman status pesanan.
   Dimuat dengan defer hanya saat form upload ada. Ini hanya kemudahan di browser:
   server tetap memeriksa jenis dan ukuran file saat dikirim. */
(function () {
  'use strict';

  var form = document.querySelector('[data-bukti-form]');
  if (!form) return;

  var input = form.querySelector('input[type="file"]');
  var pesan = form.querySelector('[data-bukti-pesan]');
  var pesanTeks = form.querySelector('[data-bukti-pesan-teks]');
  var pratinjau = form.querySelector('[data-bukti-pratinjau]');
  var gambar = pratinjau ? pratinjau.querySelector('img') : null;
  var nama = form.querySelector('[data-bukti-nama]');
  if (!input || !pesan || !pesanTeks || !pratinjau || !gambar) return;

  var MAKS_BYTE = 2 * 1024 * 1024;                 // sama dengan batas di server (2 MB)
  var JENIS = ['image/jpeg', 'image/png', 'image/webp'];
  var alamatSementara = null;

  function bersihkanPratinjau() {
    if (alamatSementara) {
      URL.revokeObjectURL(alamatSementara);
      alamatSementara = null;
    }
    gambar.removeAttribute('src');
    pratinjau.hidden = true;
  }

  function tampilkanPeringatan(teks) {
    pesanTeks.textContent = teks;
    pesan.hidden = false;
    input.setAttribute('aria-invalid', 'true');
  }

  function sembunyikanPeringatan() {
    pesan.hidden = true;
    pesanTeks.textContent = '';
    input.removeAttribute('aria-invalid');
  }

  input.addEventListener('change', function () {
    sembunyikanPeringatan();
    bersihkanPratinjau();

    var berkas = input.files && input.files[0];
    if (!berkas) return;

    if (JENIS.indexOf(berkas.type) === -1) {
      tampilkanPeringatan('File harus berupa foto jpg, png, atau webp.');
      input.value = '';
      return;
    }

    if (berkas.size > MAKS_BYTE) {
      tampilkanPeringatan('Ukuran foto maksimal 2 MB. Kecilkan fotonya dulu.');
      input.value = '';
      return;
    }

    alamatSementara = URL.createObjectURL(berkas);
    gambar.src = alamatSementara;
    if (nama) nama.textContent = berkas.name;
    pratinjau.hidden = false;
  });

  /* Cegah kirim form kosong lebih awal dengan pesan yang jelas */
  form.addEventListener('submit', function (e) {
    if (!input.files || !input.files.length) {
      e.preventDefault();
      tampilkanPeringatan('Pilih foto bukti transfer dulu.');
      input.focus();
    }
  });
})();
