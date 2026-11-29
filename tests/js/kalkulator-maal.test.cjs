// Jalankan: node --test tests/js/
const test = require('node:test');
const assert = require('node:assert');
require('../../public/js/kalkulator-maal.js');
const { hitungPemilik, hitungSemua } = globalThis.KalkulatorMaal;

const HARGA = 1000000; // nisab 85 gram = Rp85.000.000
const pemilik = (ubah) => ({ tabungan: 0, emas_gram: 0, investasi: 0, aset_dagang: 0, piutang: 0, utang: 0, sudah_haul: true, ...ubah });

test('nisab dan kewajiban dihitung per pemilik, lalu zakatnya dijumlahkan', () => {
    const hasil = hitungSemua([
        pemilik({ tabungan: 100000000 }),
        pemilik({ tabungan: 60000000 }),
        pemilik({ tabungan: 20000000, sudah_haul: false }),
    ], HARGA);

    assert.strictEqual(hasil.nisab, 85000000);
    assert.deepStrictEqual(hasil.pemilik.map((p) => p.zakat), [2500000, 0, 0]);
    assert.strictEqual(hasil.total, 2500000);
});

test('emas dikonversi ke rupiah, utang mengurangi, tepat di nisab sudah wajib', () => {
    const hasil = hitungPemilik(pemilik({ emas_gram: 90, utang: 5000000 }), HARGA);

    assert.strictEqual(hasil.bersih, 85000000);
    assert.strictEqual(hasil.wajib, true);
    assert.strictEqual(hasil.zakat, 2125000);
});

test('harta bersih tidak pernah negatif dan isian kosong dianggap nol', () => {
    const hasil = hitungPemilik(pemilik({ tabungan: '', utang: '1000', investasi: undefined }), HARGA);

    assert.strictEqual(hasil.bersih, 0);
    assert.strictEqual(hasil.zakat, 0);
    assert.strictEqual(hasil.kurang, 85000000);
});

test('zakat dibulatkan dua desimal seperti server', () => {
    assert.strictEqual(hitungPemilik(pemilik({ tabungan: '85000000.30' }), HARGA).zakat, 2125000.01);
});

test('tanpa harga emas tidak ada yang dinyatakan wajib', () => {
    const hasil = hitungSemua([pemilik({ tabungan: 500000000 })], 0);

    assert.strictEqual(hasil.total, 0);
    assert.strictEqual(hasil.pemilik[0].wajib, false);
});
