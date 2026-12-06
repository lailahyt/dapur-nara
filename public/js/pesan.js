/* Dapur Nara - JavaScript form pesan (/pesan).
   Ringan, tanpa pustaka tambahan. Dimuat dengan defer.

   Isinya:
   1. Stepper jumlah dan ringkasan harga (total, DP, sisa pelunasan)
   2. Kalender bulanan dengan data kuota dari GET /kuota?bulan=YYYY-MM
   3. Daftar jam yang baru muncul setelah tanggal dipilih
   4. Pilihan ambil sendiri atau diantar
   5. Fokus ke ringkasan error, dan mencegah kirim ganda

   Semua angka di sini hanya tampilan. Server selalu menghitung ulang harga dan
   memeriksa kuota saat pesanan disimpan. */
(function () {
  'use strict';

  var form = document.getElementById('form-pesan');
  if (!form) return;

  var NAMA_BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus',
    'September', 'Oktober', 'November', 'Desember'];
  var NAMA_HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

  var minimal = parseInt(form.dataset.minimal, 10) || 0;
  var dpPersen = parseInt(form.dataset.dpPersen, 10) || 0;
  var kuotaUrl = form.dataset.kuotaUrl;

  /* ------------------------------------------------------------------
     Pembantu
     ------------------------------------------------------------------ */
  function dua(n) { return (n < 10 ? '0' : '') + n; }

  // 25000 -> "Rp25.000"
  function rupiah(angka) {
    return 'Rp' + String(angka).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }

  // DP = total x persen, dibulatkan ke atas ke ribuan, tidak lebih dari total (sama dengan server)
  function hitungDp(total) {
    var ribuan = Math.floor((total * dpPersen + 99999) / 100000);
    return Math.min(total, ribuan * 1000);
  }

  // Bulan dipegang sebagai {y: 2026, m: 12} (m = 1 sampai 12), tanpa objek Date
  // supaya zona waktu perangkat tidak ikut campur.
  function parseBulan(teks) {
    var bagian = String(teks).split('-');
    return { y: parseInt(bagian[0], 10), m: parseInt(bagian[1], 10) };
  }
  function kunciBulan(t) { return t.y + '-' + dua(t.m); }
  function selisihBulan(a, b) { return (a.y - b.y) * 12 + (a.m - b.m); }
  function geserBulan(t, n) {
    var indeks = t.y * 12 + (t.m - 1) + n;
    return { y: Math.floor(indeks / 12), m: (indeks % 12) + 1 };
  }

  // "2026-12-05" -> "Sabtu, 5 Desember 2026"
  function teksTanggal(kunci) {
    var b = kunci.split('-');
    var hari = new Date(+b[0], +b[1] - 1, +b[2]).getDay();
    return NAMA_HARI[hari] + ', ' + (+b[2]) + ' ' + NAMA_BULAN[+b[1] - 1] + ' ' + b[0];
  }

  function semua(selektor) {
    return [].slice.call(form.querySelectorAll(selektor));
  }

  /* ------------------------------------------------------------------
     1. Jumlah paket dan ringkasan harga
     ------------------------------------------------------------------ */
  var barisPaket = semua('[data-paket-baris]');
  var daftarRingkasan = form.querySelector('[data-ringkasan-daftar]');
  var ringkasanKosong = form.querySelector('[data-ringkasan-kosong]');
  var infoMinimal = form.querySelector('[data-minimal-info]');
  var teksSr = form.querySelector('[data-sr-ringkasan]');
  var timerSr = null;

  function inputJumlah(baris) { return baris.querySelector('input[type="number"]'); }

  // Jumlah sebagai bilangan bulat 0 sampai 1000 (isian kosong atau salah dianggap 0)
  function jumlahDari(input) {
    var n = parseInt(input.value, 10);
    if (isNaN(n) || n < 0) n = 0;
    return Math.min(n, 1000);
  }

  function hitung() {
    var item = [], total = 0, box = 0;

    barisPaket.forEach(function (baris) {
      var jumlah = jumlahDari(inputJumlah(baris));
      if (jumlah === 0) return;

      var subtotal = (parseInt(baris.dataset.harga, 10) || 0) * jumlah;
      item.push({ nama: baris.dataset.nama, jumlah: jumlah, subtotal: subtotal });
      total += subtotal;
      box += jumlah;
    });

    return { item: item, total: total, box: box, dp: hitungDp(total) };
  }

  function isiTeks(selektor, teks) {
    semua(selektor).forEach(function (el) { el.textContent = teks; });
  }

  function perbaruiRingkasan() {
    var h = hitung();

    // Rincian paket (dibuat dengan textContent, bukan innerHTML)
    daftarRingkasan.textContent = '';
    h.item.forEach(function (it) {
      var li = document.createElement('li');
      var kiri = document.createElement('span');
      var kanan = document.createElement('span');
      kiri.textContent = it.nama + ' × ' + it.jumlah;
      kanan.textContent = rupiah(it.subtotal);
      li.appendChild(kiri);
      li.appendChild(kanan);
      daftarRingkasan.appendChild(li);
    });
    ringkasanKosong.hidden = h.item.length > 0;

    isiTeks('[data-total]', rupiah(h.total));
    isiTeks('[data-dp]', rupiah(h.dp));
    isiTeks('[data-sisa]', rupiah(h.total - h.dp));

    // Petunjuk minimal box
    var kurang = h.box < minimal;
    infoMinimal.classList.toggle('kurang', kurang && h.box > 0);
    if (h.box === 0) {
      infoMinimal.textContent = 'Minimal ' + minimal + ' box.';
    } else if (kurang) {
      infoMinimal.textContent = 'Kurang ' + (minimal - h.box) + ' box dari minimal ' + minimal + '.';
    } else {
      infoMinimal.textContent = h.box + ' box, sudah memenuhi minimal.';
    }

    // Pembaca layar: diumumkan setelah berhenti mengetik, bukan tiap ketukan
    clearTimeout(timerSr);
    timerSr = setTimeout(function () {
      teksSr.textContent = h.box === 0
        ? ''
        : h.box + ' box. Total ' + rupiah(h.total) + ', DP ' + rupiah(h.dp) + '.';
    }, 600);

    perbaruiPeringatanKuota();
  }

  form.addEventListener('click', function (e) {
    var tombol = e.target.closest('[data-aksi]');
    if (!tombol) return;

    var input = inputJumlah(tombol.closest('[data-paket-baris]'));
    var jumlah = jumlahDari(input);

    if (tombol.dataset.aksi === 'tambah') {
      // Ketukan pertama pada form yang masih kosong langsung ke jumlah minimal
      jumlah = (jumlah === 0 && hitung().box === 0 && minimal > 0) ? minimal : jumlah + 1;
    } else {
      jumlah = jumlah - 1;
    }

    input.value = Math.max(0, Math.min(jumlah, 1000));
    perbaruiRingkasan();
  });

  barisPaket.forEach(function (baris) {
    var input = inputJumlah(baris);
    input.addEventListener('input', perbaruiRingkasan);
    // Setelah selesai mengetik, tampilkan angka yang sudah dirapikan (kosong atau salah -> 0)
    input.addEventListener('change', function () {
      input.value = jumlahDari(input);
      perbaruiRingkasan();
    });
  });

  /* ------------------------------------------------------------------
     2. Kalender
     ------------------------------------------------------------------ */
  var kal = form.querySelector('[data-kal]');
  var inputTanggal = form.querySelector('[data-tanggal]');
  var wadahJam = form.querySelector('[data-jam-wadah]');
  var labelTerpilih = form.querySelector('[data-tanggal-terpilih]');
  var peringatan = form.querySelector('[data-peringatan-kuota]');
  var peringatanTeks = form.querySelector('[data-peringatan-teks]');

  var bulanAwal = parseBulan(form.dataset.bulanAwal);
  var bulanAkhir = parseBulan(form.dataset.bulanAkhir);
  var cache = {};          // "2026-12" -> data JSON dari server
  var terpilih = '';       // "2026-12-05"
  var bulanTampil = null;
  var nomorMuat = 0;       // mencegah jawaban lama menimpa bulan yang baru dibuka

  function bulanDalamBatas(t) {
    return selisihBulan(t, bulanAwal) >= 0 && selisihBulan(t, bulanAkhir) <= 0;
  }

  function muatBulan(t) {
    var kunci = kunciBulan(t);
    if (cache[kunci]) return Promise.resolve(cache[kunci]);

    return fetch(kuotaUrl + '?bulan=' + encodeURIComponent(kunci), {
      headers: { 'Accept': 'application/json' },
      credentials: 'same-origin'
    }).then(function (res) {
      if (!res.ok) throw new Error('Kuota gagal dimuat: ' + res.status);
      return res.json();
    }).then(function (data) {
      cache[kunci] = data;
      return data;
    });
  }

  // Data kuota untuk satu tanggal, kalau bulannya sudah dimuat
  function infoTanggal(kunci) {
    var data = cache[kunci.slice(0, 7)];
    return data ? data[kunci] : null;
  }

  function tampilkanBulan(t) {
    bulanTampil = t;
    var nomor = ++nomorMuat;
    var judul = kal.querySelector('[data-kal-judul]');
    var grid = kal.querySelector('[data-kal-grid]');
    var status = kal.querySelector('[data-kal-status]');

    judul.textContent = NAMA_BULAN[t.m - 1] + ' ' + t.y;
    kal.querySelector('[data-kal-nav="-1"]').disabled = selisihBulan(t, bulanAwal) <= 0;
    kal.querySelector('[data-kal-nav="1"]').disabled = selisihBulan(t, bulanAkhir) >= 0;

    grid.setAttribute('aria-busy', 'true');
    status.textContent = 'Memuat kuota…';

    muatBulan(t).then(function (data) {
      if (nomor !== nomorMuat) return;
      status.textContent = '';
      grid.removeAttribute('aria-busy');
      gambarGrid(t, data);
      perbaruiPeringatanKuota();
    }).catch(function () {
      if (nomor !== nomorMuat) return;
      grid.textContent = '';
      status.textContent = 'Kuota belum bisa dimuat. ';
      var ulang = document.createElement('button');
      ulang.type = 'button';
      ulang.textContent = 'Coba lagi';
      ulang.addEventListener('click', function () { tampilkanBulan(t); });
      status.appendChild(ulang);
    });
  }

  function gambarGrid(t, data) {
    var grid = kal.querySelector('[data-kal-grid]');
    grid.textContent = '';

    var awalBulan = new Date(t.y, t.m - 1, 1).getDay();
    var kosong = (awalBulan + 6) % 7;                  // minggu dimulai hari Senin
    var jumlahHari = new Date(t.y, t.m, 0).getDate();
    var tombolBisa = [], tombolDipilih = null, tombolPertama = null;

    for (var i = 0; i < kosong; i++) {
      var sel = document.createElement('span');
      sel.className = 'kal-kosong';
      grid.appendChild(sel);
    }

    for (var d = 1; d <= jumlahHari; d++) {
      var kunci = kunciBulan(t) + '-' + dua(d);
      var info = data[kunci] || { status: 'tertutup', sisa: 0 };
      var bisa = info.status === 'tersedia' || info.status === 'hampir_penuh';
      var dipilih = kunci === terpilih;

      var tombol = document.createElement('button');
      tombol.type = 'button';
      tombol.className = 'kal-hari kal-' + info.status.replace('_', '-') + (dipilih ? ' kal-dipilih' : '');
      tombol.dataset.tanggal = kunci;
      tombol.setAttribute('aria-disabled', bisa ? 'false' : 'true');
      tombol.setAttribute('aria-pressed', dipilih ? 'true' : 'false');
      tombol.tabIndex = -1;

      var angka = document.createElement('span');
      angka.className = 'kal-angka';
      angka.textContent = d;
      tombol.appendChild(angka);

      var ket = document.createElement('span');
      ket.className = 'kal-ket';
      if (bisa) ket.appendChild(document.createTextNode('sisa ' + info.sisa));
      else if (info.status === 'penuh') ket.appendChild(document.createTextNode('Penuh'));
      tombol.appendChild(ket);

      // Tanda "!" di pojok kanan atas untuk tanggal yang hampir penuh (selain teks "sisa N")
      if (info.status === 'hampir_penuh') {
        var tanda = document.createElement('span');
        tanda.className = 'kal-tanda';
        tanda.setAttribute('aria-hidden', 'true');
        tanda.textContent = '!';
        tombol.appendChild(tanda);
      }

      // Label lengkap untuk pembaca layar (keadaan tidak hanya lewat warna)
      var label = teksTanggal(kunci) + ', ';
      if (bisa) label += 'sisa ' + info.sisa + ' box' + (info.status === 'hampir_penuh' ? ', hampir penuh' : '');
      else if (info.status === 'penuh') label += 'penuh, tidak bisa dipilih';
      else label += 'tidak bisa dipilih, sudah lewat batas pemesanan';
      tombol.setAttribute('aria-label', label);

      grid.appendChild(tombol);
      if (!tombolPertama) tombolPertama = tombol;
      if (bisa) tombolBisa.push(tombol);
      if (dipilih) tombolDipilih = tombol;
    }

    // Satu tombol saja yang bisa dijangkau dengan Tab (sisanya lewat tombol panah)
    var aktif = tombolDipilih || tombolBisa[0] || tombolPertama;
    if (aktif) aktif.tabIndex = 0;
  }

  function pilihTanggal(kunci) {
    terpilih = kunci;
    inputTanggal.value = kunci;

    semua('.kal-hari').forEach(function (tombol) {
      var ini = tombol.dataset.tanggal === kunci;
      tombol.classList.toggle('kal-dipilih', ini);
      tombol.setAttribute('aria-pressed', ini ? 'true' : 'false');
    });

    tampilkanTerpilih();
    perbaruiPeringatanKuota();
  }

  function tampilkanTerpilih() {
    labelTerpilih.hidden = !terpilih;
    labelTerpilih.textContent = terpilih ? 'Tanggal dipilih: ' + teksTanggal(terpilih) : '';
    wadahJam.hidden = !terpilih;

    // Pesan error server untuk tanggal tidak relevan lagi setelah memilih ulang
    var errTanggal = document.getElementById('err-tanggal_ambil');
    if (errTanggal && terpilih) errTanggal.hidden = true;
  }

  // Jumlah box melebihi sisa kuota tanggal yang dipilih
  function perbaruiPeringatanKuota() {
    var info = terpilih ? infoTanggal(terpilih) : null;
    var box = hitung().box;
    var lebih = info && box > 0 && box > info.sisa;

    peringatan.hidden = !lebih;
    if (lebih) {
      peringatanTeks.textContent = 'Sisa kuota tanggal ini ' + info.sisa + ' box. Kurangi jumlah atau pilih tanggal lain.';
    }
  }

  // Klik pada tanggal
  kal.addEventListener('click', function (e) {
    var tombol = e.target.closest('.kal-hari');
    if (!tombol || tombol.getAttribute('aria-disabled') === 'true') return;
    pilihTanggal(tombol.dataset.tanggal);
  });

  // Tombol panah, Home, dan End berpindah antar tanggal
  kal.addEventListener('keydown', function (e) {
    var tombol = e.target.closest('.kal-hari');
    if (!tombol) return;

    var semuaTombol = [].slice.call(kal.querySelectorAll('.kal-hari'));
    var indeks = semuaTombol.indexOf(tombol);
    var ke = {
      ArrowLeft: indeks - 1, ArrowRight: indeks + 1,
      ArrowUp: indeks - 7, ArrowDown: indeks + 7,
      Home: 0, End: semuaTombol.length - 1
    }[e.key];

    if (ke === undefined || ke < 0 || ke >= semuaTombol.length) return;
    e.preventDefault();

    semuaTombol.forEach(function (t) { t.tabIndex = -1; });
    semuaTombol[ke].tabIndex = 0;
    semuaTombol[ke].focus();
  });

  // Pindah bulan
  kal.addEventListener('click', function (e) {
    var nav = e.target.closest('[data-kal-nav]');
    if (!nav || nav.disabled) return;

    var berikut = geserBulan(bulanTampil, parseInt(nav.dataset.kalNav, 10));
    if (bulanDalamBatas(berikut)) tampilkanBulan(berikut);
  });

  function mulaiKalender() {
    kal.hidden = false;
    form.querySelector('[data-kal-keterangan]').hidden = false;

    // Tanpa JS, tanggal diisi lewat isian tanggal biasa di <noscript>. Dengan JS, kalender yang dipakai.
    var tanggalLama = /^\d{4}-\d{2}-\d{2}$/.test(inputTanggal.value) ? inputTanggal.value : '';
    terpilih = tanggalLama;

    var bulanBuka = parseBulan(form.dataset.bulanBuka);
    if (tanggalLama) {
      var bulanLama = parseBulan(tanggalLama.slice(0, 7));
      if (bulanDalamBatas(bulanLama)) bulanBuka = bulanLama;
    }
    if (!bulanDalamBatas(bulanBuka)) bulanBuka = bulanAwal;

    tampilkanTerpilih();
    tampilkanBulan(bulanBuka);
  }

  /* ------------------------------------------------------------------
     4. Ambil sendiri atau diantar
     ------------------------------------------------------------------ */
  semua('input[name="metode"]').forEach(function (radio) {
    radio.addEventListener('change', function () {
      if (radio.checked) form.dataset.metode = radio.value;
    });
  });

  /* ------------------------------------------------------------------
     4b. Nomor WhatsApp: periksa langsung saat mengetik
         - Huruf dan simbol lain dibuang, disertai pesan.
         - Angka dibatasi: 13 angka kalau diawali 0 (08...), 14 kalau diawali 62.
         - Terlalu pendek atau awalan salah diperiksa saat pindah dari kolom ini.
         Server tetap memeriksa ulang (lihat Katering::normalisasiWa).
     ------------------------------------------------------------------ */
  var inputWa = document.getElementById('no_wa');
  var wadahWa = form.querySelector('[data-peringatan-wa]');
  var teksWa = form.querySelector('[data-peringatan-wa-teks]');

  function pesanWa(teks) {
    wadahWa.hidden = !teks;
    teksWa.textContent = teks || '';
    if (teks) inputWa.setAttribute('aria-invalid', 'true');
    else inputWa.removeAttribute('aria-invalid');
  }

  function bersihkanWa() {
    var asli = inputWa.value;
    var hasil = '';
    var angka = 0;
    var adaHuruf = false;
    var kepanjangan = false;
    var batas = null;                       // ditentukan setelah dua angka pertama diketik

    for (var i = 0; i < asli.length; i++) {
      var c = asli.charAt(i);

      if (/\d/.test(c)) {
        if (angka === 1) batas = hasil.replace(/\D/g, '') === '0' ? 13 : 14;
        if (batas !== null && angka >= batas) { kepanjangan = true; continue; }
        angka++;
        hasil += c;
      } else if (c === '+' && hasil === '') {
        hasil += c;                          // "+" hanya boleh di depan
      } else if (/[\s\-().]/.test(c)) {
        hasil += c;                          // pemisah yang lazim
      } else {
        adaHuruf = true;
      }
    }

    // Kursor tidak dipindah kalau tidak ada yang berubah
    if (hasil !== asli) inputWa.value = hasil;

    if (adaHuruf) pesanWa('Nomor WhatsApp hanya boleh berisi angka.');
    else if (kepanjangan) pesanWa('Nomor terlalu panjang. Maksimal ' + (batas || 13) + ' angka.');
    else pesanWa('');
  }

  function periksaWaSelesai() {
    var digit = inputWa.value.replace(/\D/g, '');
    if (digit === '') { pesanWa(''); return; }

    if (!/^(0|62)8/.test(digit)) pesanWa('Nomor harus diawali 08 atau 628. Contoh: 0812 3456 7890.');
    else if ((digit.charAt(0) === '0' ? digit.length : digit.length - 1) < 10) pesanWa('Nomor terlalu pendek. Periksa lagi, contoh: 0812 3456 7890.');
    else pesanWa('');
  }

  if (inputWa) {
    inputWa.addEventListener('input', bersihkanWa);
    inputWa.addEventListener('blur', function () { bersihkanWa.call(inputWa); if (wadahWa.hidden) periksaWaSelesai(); });
  }

  /* ------------------------------------------------------------------
     5. Error dan kirim
     ------------------------------------------------------------------ */
  var ringkasanError = document.querySelector('[data-fokus-error]');
  if (ringkasanError) ringkasanError.focus();

  // Cegah kirim ganda: tombol dinonaktifkan setelah form dikirim
  var tombolKirim = semua('[data-kirim]');
  var sedangKirim = false;

  form.addEventListener('submit', function (e) {
    if (sedangKirim) { e.preventDefault(); return; }
    sedangKirim = true;
    tombolKirim.forEach(function (t) {
      t.disabled = true;
      t.textContent = 'Mengirim…';
    });
  });

  // Tombol Kembali di browser menampilkan form dari cache: aktifkan lagi tombolnya
  window.addEventListener('pageshow', function (e) {
    if (!e.persisted) return;
    sedangKirim = false;
    tombolKirim.forEach(function (t) {
      t.disabled = false;
      t.textContent = 'Kirim Pesanan';
    });
  });

  /* ------------------------------------------------------------------
     Mulai
     ------------------------------------------------------------------ */
  perbaruiRingkasan();
  mulaiKalender();
})();
