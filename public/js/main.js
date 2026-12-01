/* Dapur Nara - JavaScript ringan.
   Dimuat dengan defer setelah Bootstrap, jadi window.bootstrap sudah tersedia. */
(function () {
  'use strict';

  /* ------------------------------------------------------------------
     1. Menu HP: tutup otomatis setelah salah satu tautan dipilih
     ------------------------------------------------------------------ */
  function menuTutupOtomatis() {
    var menu = document.getElementById('menuUtama');
    if (!menu || !window.bootstrap) return;

    menu.addEventListener('click', function (e) {
      if (e.target.closest('.nav-link') && menu.classList.contains('show')) {
        window.bootstrap.Collapse.getOrCreateInstance(menu).hide();
      }
    });
  }

  /* ------------------------------------------------------------------
     2. Bayangan navigasi setelah halaman digulir
        Memakai penanda tak terlihat di puncak halaman + IntersectionObserver,
        jadi tidak perlu event scroll.
     ------------------------------------------------------------------ */
  function bayanganNavigasi() {
    var nav = document.querySelector('.nav-utama');
    if (!nav || !('IntersectionObserver' in window)) return;

    var penanda = document.createElement('div');
    penanda.setAttribute('aria-hidden', 'true');
    penanda.style.cssText = 'position:absolute;top:0;left:0;width:1px;height:24px;pointer-events:none;';
    document.body.insertBefore(penanda, document.body.firstChild);

    new IntersectionObserver(function (entri) {
      nav.classList.toggle('nav-bergulir', !entri[0].isIntersecting);
    }).observe(penanda);
  }

  /* ------------------------------------------------------------------
     3. Motion saat scroll
        - Elemen ".reveal" muncul saat masuk layar dan kembali ke keadaan awal
          setelah sepenuhnya keluar, jadi animasi berulang saat scroll ke bawah
          maupun ke atas.
        - Arah animasi mengikuti arah scroll: elemen yang keluar lewat sisi atas
          layar disiapkan masuk lagi dari atas (atribut data-sisi="atas").
        - Elemen yang masuk bersamaan muncul bergantian (jeda 100 ms, maksimal 400 ms).
          Urutannya dibalik saat scroll ke atas.
        - Tanpa event scroll dan hanya memakai opacity + transform (lihat style.css).
     ------------------------------------------------------------------ */
  function motionScroll() {
    var html = document.documentElement;
    window.__gerakSiap = true;                       // tanda untuk skrip pengaman di layout

    // "js" dicabut oleh skrip pengaman (main.js terlambat dimuat): biarkan konten tampil apa adanya
    if (!html.classList.contains('js')) return;

    var kurangiGerak = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (kurangiGerak || !('IntersectionObserver' in window)) {
      html.classList.remove('js');                   // semua langsung tampil, tanpa animasi
      return;
    }

    var JEDA = 100;          // ms antar elemen yang masuk bersamaan
    var JEDA_MAKS = 400;     // batas jeda agar elemen terakhir tidak terasa lambat

    var elemen = document.querySelectorAll('.reveal');
    var yTerakhir = window.scrollY;
    var arah = 'bawah';

    // Dibaca di dalam callback observer saja, jadi tidak perlu event scroll
    function perbaruiArah() {
      var y = window.scrollY;
      if (y > yTerakhir) arah = 'bawah';
      else if (y < yTerakhir) arah = 'atas';
      yTerakhir = y;
    }

    // Pengamat 1: menampilkan elemen. rootMargin -12% di bawah = elemen muncul setelah
    // sedikit masuk layar, bukan persis di tepi, jadi tidak berkedip di batas layar.
    var pengamatMasuk = new IntersectionObserver(function (entri) {
      perbaruiArah();

      var masuk = entri
        .filter(function (e) { return e.isIntersecting && !e.target.classList.contains('is-visible'); })
        .map(function (e) { return e.target; })
        .sort(function (a, b) {
          return (a.compareDocumentPosition(b) & Node.DOCUMENT_POSITION_FOLLOWING) ? -1 : 1;
        });

      if (arah === 'atas') masuk.reverse();          // saat scroll ke atas, yang bawah muncul dulu

      masuk.forEach(function (el, i) {
        var manual = el.getAttribute('data-delay');
        var jeda = manual !== null ? Number(manual) : Math.min(i * JEDA, JEDA_MAKS);
        el.style.setProperty('--delay', jeda + 'ms');
        el.classList.add('is-visible');
      });
    }, { rootMargin: '0px 0px -12% 0px', threshold: 0 });

    // Pengamat 2: mengembalikan elemen ke keadaan awal HANYA setelah sepenuhnya keluar layar,
    // jadi pengguna tidak pernah melihat elemen menghilang di depan matanya.
    var pengamatKeluar = new IntersectionObserver(function (entri) {
      entri.forEach(function (e) {
        if (e.isIntersecting) return;
        var el = e.target;

        // Keluar lewat sisi atas (sudah digulir lewat) atau sisi bawah (belum sampai)
        el.setAttribute('data-sisi', e.boundingClientRect.top < 0 ? 'atas' : 'bawah');

        if (el.classList.contains('is-visible')) {
          el.style.transition = 'none';              // reset seketika (elemen sedang tidak terlihat)
          el.classList.remove('is-visible');
          void el.offsetWidth;                       // paksa browser menerapkan keadaan awal
          el.style.transition = '';
        }
      });
    }, { threshold: 0 });

    elemen.forEach(function (el) {
      pengamatMasuk.observe(el);
      pengamatKeluar.observe(el);
    });
  }

  menuTutupOtomatis();
  bayanganNavigasi();
  motionScroll();
})();
