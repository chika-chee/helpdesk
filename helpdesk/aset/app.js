// JavaScript Helpdesk Sarpras: validasi form, live search/filter, modal detail (AJAX), konfirmasi, cetak.
(function () {
    'use strict';

    var base = document.body.getAttribute('data-base') || '/';

    // ---------- 1. Validasi form di sisi client ----------
    function hapusError(form) {
        form.querySelectorAll('.error-js').forEach(function (el) { el.remove(); });
        form.querySelectorAll('.input-error').forEach(function (el) { el.classList.remove('input-error'); });
    }

    function tampilError(el, pesan) {
        el.classList.add('input-error');
        var kecil = document.createElement('small');
        kecil.className = 'error-js';
        kecil.setAttribute('role', 'alert');
        kecil.textContent = pesan;
        el.insertAdjacentElement('afterend', kecil);
    }

    function cekField(el) {
        if (el.disabled || el.type === 'hidden' || el.type === 'submit' || el.type === 'button') { return ''; }

        if (el.type === 'file') {
            if (el.files && el.files.length) {
                var f = el.files[0];
                if (!/^image\/(jpeg|png)$/.test(f.type)) { return 'Foto harus berformat JPG atau PNG.'; }
                var maks = Number(el.getAttribute('data-maks'));
                if (maks && f.size > maks) { return 'Ukuran foto maksimal 2 MB.'; }
            }
            return '';
        }

        var nilai = el.type === 'password' ? el.value : el.value.trim();
        if (el.required && nilai === '') { return 'Kolom ini wajib diisi.'; }
        if (nilai !== '' && el.minLength > 0 && nilai.length < el.minLength) {
            return 'Minimal ' + el.minLength + ' karakter.';
        }
        var pola = el.getAttribute('pattern');
        if (nilai !== '' && pola && !new RegExp('^(?:' + pola + ')$').test(nilai)) {
            return el.title || 'Format tidak sesuai.';
        }
        return '';
    }

    document.querySelectorAll('form').forEach(function (form) {
        if (form.hasAttribute('data-tanpa-validasi')) { return; }
        form.setAttribute('novalidate', 'novalidate');

        form.addEventListener('submit', function (e) {
            hapusError(form);
            var pertama = null;
            form.querySelectorAll('input, select, textarea').forEach(function (el) {
                var pesan = cekField(el);
                if (pesan) {
                    tampilError(el, pesan);
                    if (!pertama) { pertama = el; }
                }
            });
            if (pertama) {      // tahan pengiriman & arahkan fokus ke kolom yang bermasalah
                e.preventDefault();
                pertama.focus();
            }
        });

        form.addEventListener('input', function (e) {
            var el = e.target;
            if (el.classList && el.classList.contains('input-error')) {
                el.classList.remove('input-error');
                var next = el.nextElementSibling;
                if (next && next.classList.contains('error-js')) { next.remove(); }
            }
        });
    });

    // ---------- 2. Konfirmasi sebelum hapus ----------
    document.querySelectorAll('form[data-konfirmasi]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!window.confirm(form.getAttribute('data-konfirmasi'))) { e.preventDefault(); }
        });
    });

    // ---------- 3. Live search & filter status pada tabel ----------
    function terapkanFilter(idTabel) {
        var tabel = document.getElementById(idTabel);
        if (!tabel) { return; }
        var kolomCari = document.querySelector('[data-cari="' + idTabel + '"]');
        var kolomStatus = document.querySelector('[data-status="' + idTabel + '"]');
        var kata = kolomCari ? kolomCari.value.trim().toLowerCase() : '';
        var status = kolomStatus ? kolomStatus.value : '';

        tabel.querySelectorAll('tbody tr.baris').forEach(function (baris) {
            var cocokTeks = kata === '' || baris.textContent.toLowerCase().indexOf(kata) !== -1;
            var cocokStatus = status === '' || baris.getAttribute('data-status') === status;
            baris.hidden = !(cocokTeks && cocokStatus);
        });
    }

    document.querySelectorAll('[data-cari]').forEach(function (input) {
        input.addEventListener('input', function () { terapkanFilter(input.getAttribute('data-cari')); });
    });
    document.querySelectorAll('select[data-status]').forEach(function (select) {
        select.addEventListener('change', function () { terapkanFilter(select.getAttribute('data-status')); });
    });

    // ---------- 4. Modal detail tiket (AJAX) ----------
    var modal = document.getElementById('modal-tiket');

    function isiModal(data) {
        var t = data.tiket;
        document.getElementById('mt-judul').textContent = '#' + t.id_tiket + ' ' + t.judul;
        document.getElementById('mt-meta').textContent =
            t.nama_kategori + ' | ' + t.lokasi + ' | Pelapor: ' + t.pelapor +
            ' | Teknisi: ' + (t.teknisi || 'belum ditugaskan') + ' | Status: ' + t.status;
        document.getElementById('mt-deskripsi').textContent = t.deskripsi;

        var foto = document.getElementById('mt-foto');
        foto.textContent = '';
        if (t.foto_bukti) {
            var a = document.createElement('a');
            a.href = base + 'uploads/' + encodeURIComponent(t.foto_bukti);
            a.target = '_blank';
            a.rel = 'noopener';
            a.textContent = 'Lihat foto bukti';
            foto.appendChild(a);
        } else {
            foto.textContent = 'Tidak ada foto bukti.';
        }

        var daftar = document.getElementById('mt-riwayat');
        daftar.textContent = '';
        data.riwayat.forEach(function (r) {
            var li = document.createElement('li');
            li.textContent = r.waktu + ' - ' + r.status + ' oleh ' + r.oleh + (r.catatan ? ': ' + r.catatan : '');
            daftar.appendChild(li);
        });
    }

    document.addEventListener('click', function (e) {
        var tombol = e.target.closest('.btn-detail');
        if (tombol && modal) {
            fetch(base + 'dashboard/ajax_tiket.php?id=' + encodeURIComponent(tombol.getAttribute('data-id')), { credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data.error) { window.alert(data.error); return; }
                    isiModal(data);
                    modal.showModal();
                })
                .catch(function () { window.alert('Gagal memuat detail tiket.'); });
            return;
        }
        if (modal && (e.target.hasAttribute('data-tutup') || e.target === modal)) { modal.close(); }
    });

    // ---------- 5. Tombol cetak laporan ----------
    var cetak = document.getElementById('btn-cetak');
    if (cetak) { cetak.addEventListener('click', function () { window.print(); }); }
})();