{{--
    Perilaku daftar data seragam (dimuat sekali di layouts.app):
    1. <x-filter> : cari otomatis saat berhenti mengetik (0,6 dtk), filter pilihan langsung diterapkan, Esc mengosongkan,
       "/" memfokuskan kotak cari, parameter kosong tidak dikirim, fokus & kursor kembali ke kotak cari setelah halaman dimuat.
    2. Kata yang dicari disorot tipis di tabel hasil.
    3. Penjaga formulir: peringatan bawaan browser bila pengguna meninggalkan formulir yang sudah diubah tetapi belum disimpan.
       Tidak aktif untuk formulir di dalam modal, formulir GET, dan formulir bertanda data-tanpa-jaga.
--}}
<style>
    .filter-bar .form-control, .filter-bar .form-select { font-size: .875rem; }
    .filter-bar .filter-bar-kbd { font-size: 11px; padding: 1px 6px; background: var(--bs-light); color: var(--bs-secondary); border: 1px solid var(--bs-border-color); border-radius: 3px; }
    .filter-bar.sedang-memuat .filter-bar-kbd { display: none; }
    .filter-bar.sedang-memuat .spinner-border { display: inline-block !important; width: .85rem; height: .85rem; border-width: .15em; }
    .filter-bar input[type="search"]::-webkit-search-cancel-button { cursor: pointer; }
    mark.sorot-cari { background: rgba(255, 193, 7, .28); color: inherit; padding: 0 1px; border-radius: 2px; }
</style>
<script>
(function () {
    'use strict';
    var KUNCI_FOKUS = 'siakad-filter-fokus';

    function kirim(form) {
        if (form.dataset.terkirim) return;
        form.dataset.terkirim = '1';
        Array.prototype.forEach.call(form.elements, function (el) {
            if (el.name && !el.disabled && (el.value === '' || el.value == null) && el.type !== 'submit') el.disabled = true;
        });
        form.classList.add('sedang-memuat');
        form.submit();
    }

    document.querySelectorAll('form[data-filter-bar]').forEach(function (form) {
        var cari = form.querySelector('[data-filter-cari]');
        var awal = cari ? cari.value.trim() : '';
        var tunda;

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (cari && document.activeElement === cari) sessionStorage.setItem(KUNCI_FOKUS, cari.name);
            kirim(form);
        });

        form.querySelectorAll('select').forEach(function (s) {
            s.addEventListener('change', function () { kirim(form); });
        });

        if (!cari) return;
        cari.addEventListener('input', function () {
            clearTimeout(tunda);
            var v = cari.value.trim();
            if (v === awal || v.length === 1) return; // satu huruf terlalu umum: tunggu huruf berikutnya
            tunda = setTimeout(function () { sessionStorage.setItem(KUNCI_FOKUS, cari.name); kirim(form); }, 600);
        });
        cari.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && cari.value !== '') {
                e.preventDefault();
                cari.value = '';
                if (awal !== '') { sessionStorage.setItem(KUNCI_FOKUS, cari.name); kirim(form); }
            }
        });
        // type="search": tombol silang bawaan browser mengosongkan kotak → langsung tampilkan semua data
        cari.addEventListener('search', function () { if (cari.value === '' && awal !== '') kirim(form); });

        if (sessionStorage.getItem(KUNCI_FOKUS) === cari.name) {
            sessionStorage.removeItem(KUNCI_FOKUS);
            cari.focus();
            var n = cari.value.length;
            try { cari.setSelectionRange(n, n); } catch (e) {}
        }

        // Sorot kata yang dicari di tabel hasil (hanya teks, tidak menyentuh tombol/tautan aksi/isian)
        if (awal.length >= 2) sorot(awal);
    });

    function sorot(kata) {
        var daftar = [];
        kata.replace(/"([^"]+)"|(\S+)/g, function (_, frasa, satu) { var k = (frasa || satu || '').trim(); if (k.length >= 2) daftar.push(k); });
        if (!daftar.length) return;
        var pola = new RegExp('(' + daftar.map(function (k) { return k.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); }).join('|') + ')', 'gi');
        document.querySelectorAll('main table tbody td').forEach(function (td) {
            var jalan = document.createTreeWalker(td, NodeFilter.SHOW_TEXT, {
                acceptNode: function (n) {
                    if (!n.nodeValue.trim()) return NodeFilter.FILTER_REJECT;
                    var p = n.parentElement;
                    if (!p || p.closest('button, .btn, input, select, textarea, script, style, .dropdown-menu, mark')) return NodeFilter.FILTER_REJECT;
                    pola.lastIndex = 0;
                    return pola.test(n.nodeValue) ? NodeFilter.FILTER_ACCEPT : NodeFilter.FILTER_REJECT;
                }
            });
            var simpul = [];
            while (jalan.nextNode()) simpul.push(jalan.currentNode);
            simpul.forEach(function (n) {
                var frag = document.createDocumentFragment();
                n.nodeValue.split(pola).forEach(function (bagian, i) {
                    if (!bagian) return;
                    if (i % 2 === 1) { var m = document.createElement('mark'); m.className = 'sorot-cari'; m.textContent = bagian; frag.appendChild(m); }
                    else frag.appendChild(document.createTextNode(bagian));
                });
                n.parentNode.replaceChild(frag, n);
            });
        });
    }

    // "/" memfokuskan kotak cari pertama di halaman
    document.addEventListener('keydown', function (e) {
        if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) return;
        var a = document.activeElement;
        if (a && (a.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName))) return;
        var cari = document.querySelector('form[data-filter-bar] [data-filter-cari]');
        if (cari) { e.preventDefault(); cari.focus(); cari.select(); }
    });

    // Penjaga formulir yang belum disimpan
    var kotor = new Set();
    document.querySelectorAll('main form').forEach(function (form) {
        var metode = (form.getAttribute('method') || 'get').toLowerCase();
        if (metode !== 'post' || form.hasAttribute('data-tanpa-jaga') || form.closest('.modal')) return;
        var isian = form.querySelectorAll('input:not([type=hidden]):not([type=submit]):not([type=button]), textarea, select');
        if (isian.length < 3) return; // tombol hapus/aksi singkat tidak dijaga
        // Formulir yang disimpan lewat skrip (tanpa tombol submit sungguhan) tidak dijaga agar tidak ada peringatan palsu
        if (!form.querySelector('button:not([type]), button[type=submit], input[type=submit]')) return;
        var tandai = function (e) { if (e.isTrusted) kotor.add(form); };
        form.addEventListener('input', tandai);
        form.addEventListener('change', tandai);
        form.addEventListener('submit', function () { kotor.delete(form); });
    });
    // form.submit() dari skrip halaman tidak memicu event "submit": tetap dianggap menyimpan, bukan meninggalkan
    var kirimAsli = HTMLFormElement.prototype.submit;
    HTMLFormElement.prototype.submit = function () { kotor.delete(this); return kirimAsli.apply(this, arguments); };
    window.addEventListener('beforeunload', function (e) {
        if (!kotor.size) return;
        e.preventDefault();
        e.returnValue = '';
    });
})();
</script>
