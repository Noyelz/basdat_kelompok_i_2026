/*
 * Kalkulator zakat maal otomatis (perkiraan di browser).
 * Rumusnya sama dengan MaalCheckoutController; angka resmi tetap dihitung ulang oleh server.
 * Perhitungan dalam satuan sen agar tidak meleset karena angka desimal.
 */
(function (global) {
    const sen = (nilai) => Math.round((Number(nilai) || 0) * 100);

    function hitungPemilik(isian, hargaPerGram) {
        const emas = Math.round((Number(isian.emas_gram) || 0) * (Number(hargaPerGram) || 0) * 100);
        const aset = sen(isian.tabungan) + emas + sen(isian.investasi) + sen(isian.aset_dagang) + sen(isian.piutang);
        const bersih = Math.max(0, aset - sen(isian.utang));
        const nisab = 85 * sen(hargaPerGram);
        const wajib = nisab > 0 && Boolean(isian.sudah_haul) && bersih >= nisab;

        return {
            emas: emas / 100,
            bersih: bersih / 100,
            kurang: Math.max(0, nisab - bersih) / 100,
            haul: Boolean(isian.sudah_haul),
            wajib,
            zakat: wajib ? Math.round((bersih * 25) / 1000) / 100 : 0, // 2,5%
        };
    }

    function hitungSemua(daftar, hargaPerGram) {
        const pemilik = daftar.map((isian) => hitungPemilik(isian, hargaPerGram));

        return {
            nisab: (85 * sen(hargaPerGram)) / 100,
            pemilik,
            total: pemilik.reduce((jumlah, p) => jumlah + sen(p.zakat), 0) / 100,
        };
    }

    global.KalkulatorMaal = { hitungPemilik, hitungSemua };
    if (!global.document) return; // dipakai oleh pengujian di Node

    const ringkasan = global.document.getElementById('ringkasan-maal');
    const daftar = global.document.getElementById('daftar-subjek');
    if (!ringkasan || !daftar) return;

    const harga = Number(ringkasan.dataset.harga) || 0;
    const rupiah = (n) => 'Rp' + new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(n);

    function perbarui() {
        const kartu = [...daftar.querySelectorAll('.subjek-card')];
        const isian = kartu.map((k) => {
            const nilai = (nama) => k.querySelector(`[name$="[${nama}]"]:not([type="hidden"])`);
            const data = {};
            for (const nama of ['tabungan', 'emas_gram', 'investasi', 'aset_dagang', 'piutang', 'utang']) {
                data[nama] = nilai(nama)?.value;
            }
            data.sudah_haul = nilai('sudah_haul')?.checked;
            return data;
        });
        const hasil = hitungSemua(isian, harga);

        kartu.forEach((k, i) => {
            let kotak = k.querySelector('.hasil-subjek');
            if (!kotak) {
                kotak = global.document.createElement('div');
                kotak.className = 'hasil-subjek alert mt-3 mb-0';
                k.querySelector('.card-body').appendChild(kotak);
            }
            const p = hasil.pemilik[i];
            let keterangan;
            if (!harga) keterangan = 'Harga emas belum tersedia, jadi nisab belum bisa dihitung.';
            else if (p.wajib) keterangan = `Wajib zakat: ${rupiah(p.zakat)} (2,5%).`;
            else if (p.kurang > 0) keterangan = `Belum wajib: kurang ${rupiah(p.kurang)} dari nisab.`;
            else keterangan = 'Mencapai nisab, tetapi belum wajib karena haul belum dicentang.';
            kotak.classList.toggle('alert-success', p.wajib);
            kotak.classList.toggle('alert-info', !p.wajib);
            kotak.textContent = `Harta bersih ${rupiah(p.bersih)} (nilai emas ${rupiah(p.emas)}). ${keterangan}`;
        });

        ringkasan.querySelector('[data-total]').textContent = harga ? rupiah(hasil.total) : '—';
    }

    daftar.addEventListener('input', perbarui);
    daftar.addEventListener('change', perbarui);
    // Kartu pemilik ditambah atau dihapus.
    new MutationObserver((perubahan) => {
        if (perubahan.some((m) => m.target === daftar)) perbarui();
    }).observe(daftar, { childList: true });
    perbarui();
})(typeof window !== 'undefined' ? window : globalThis);
