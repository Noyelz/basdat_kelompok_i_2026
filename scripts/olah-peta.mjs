// Memperkecil batas wilayah BIG menjadi berkas ringan untuk peta 3D.
// Jalankan sekali: node scripts/olah-peta.mjs "<folder berisi provinsi.geojson dan kabkota.geojson>"
// Sumber: github.com/dmxsan/indonesia-admin-boundaries (data (c) Badan Informasi Geospasial, non-komersial).
import fs from 'node:fs';
import path from 'node:path';

const sumber = process.argv[2];
if (!sumber) throw new Error('Sebutkan folder sumber geojson.');
const baca = (nama) => JSON.parse(fs.readFileSync(path.join(sumber, nama), 'utf8')).features;

// Nama provinsi dan kabupaten/kota resmi website diambil dari form registrasi.
const registrasi = fs.readFileSync('resources/views/auth/register.blade.php', 'utf8');
const blok = registrasi.slice(registrasi.indexOf('const dataWilayah'), registrasi.indexOf('const provinsiSelect'));
const daftar = Object.fromEntries([...blok.matchAll(/"([^"]+)":\s*\[([^\]]*)\]/g)]
    .map((m) => [m[1], [...m[2].matchAll(/"([^"]+)"/g)].map((x) => x[1])]));

const aliasProvinsi = { 'Daerah Istimewa Yogyakarta': 'DI Yogyakarta', 'Daerah Khusus Ibukota Jakarta': 'DKI Jakarta' };
const slug = (s) => s.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
const inti = (s) => s.toLowerCase()
    .replace(/^(kota administrasi|administrasi|kabupaten|kab\.|kota )\s*/, '')
    .replace(/^kep\.\s*/, 'kepulauan ')
    .replace(/[^a-z]/g, '');

function namaResmi(provinsi, asli) {
    const kota = /^Kota /.test(asli);
    const calon = (daftar[provinsi] || []).filter((n) => inti(n) === inti(asli));
    const cocok = calon.find((n) => /^Kab\./.test(n) !== kota) || calon[0];
    return cocok || (kota ? asli.replace('Kota Administrasi', 'Kota') : `Kab. ${asli.replace(/^Administrasi /, '')}`);
}

// Douglas-Peucker iteratif.
function sederhanakan(titik, toleransi) {
    const simpan = new Uint8Array(titik.length);
    simpan[0] = simpan[titik.length - 1] = 1;
    const tumpukan = [[0, titik.length - 1]];
    while (tumpukan.length) {
        const [a, b] = tumpukan.pop();
        const [ax, ay] = titik[a];
        const dx = titik[b][0] - ax;
        const dy = titik[b][1] - ay;
        const panjang = dx * dx + dy * dy;
        let terjauh = 0;
        let indeks = 0;
        for (let i = a + 1; i < b; i++) {
            const t = panjang ? Math.max(0, Math.min(1, ((titik[i][0] - ax) * dx + (titik[i][1] - ay) * dy) / panjang)) : 0;
            const jarak = (titik[i][0] - ax - t * dx) ** 2 + (titik[i][1] - ay - t * dy) ** 2;
            if (jarak > terjauh) [terjauh, indeks] = [jarak, i];
        }
        if (terjauh > toleransi * toleransi) {
            simpan[indeks] = 1;
            tumpukan.push([a, indeks], [indeks, b]);
        }
    }
    return titik.filter((_, i) => simpan[i]);
}

const luas = (r) => Math.abs(r.reduce((s, [x, y], i) => {
    const [x2, y2] = r[(i + 1) % r.length];
    return s + x * y2 - x2 * y;
}, 0)) / 2;

function ringkas(geometri, toleransi, luasMinimum) {
    const poligon = geometri.type === 'Polygon' ? [geometri.coordinates] : geometri.coordinates;
    const cincin = poligon.map((p) => p[0].map(([x, y]) => [x, y])).sort((a, b) => luas(b) - luas(a));
    const hasil = cincin
        .filter((r, i) => i === 0 || luas(r) >= luasMinimum)
        .map((r, i) => {
            let s = sederhanakan(r, toleransi);
            if (s.length < 4) s = i === 0 ? sederhanakan(r, toleransi / 8) : [];
            return s.map(([x, y]) => [Math.round(x * 1000) / 1000, Math.round(y * 1000) / 1000]);
        })
        .filter((r) => r.length >= 4);
    const utama = hasil[0];
    // Titik tengah cincin terbesar (centroid luas).
    let a = 0; let cx = 0; let cy = 0;
    utama.forEach(([x, y], i) => {
        const [x2, y2] = utama[(i + 1) % utama.length];
        const k = x * y2 - x2 * y;
        a += k; cx += (x + x2) * k; cy += (y + y2) * k;
    });
    const pusat = a ? [cx / (3 * a), cy / (3 * a)] : utama[0];
    return { pusat: pusat.map((v) => Math.round(v * 1000) / 1000), poligon: hasil };
}

fs.mkdirSync('public/geo/kabkota', { recursive: true });

const provinsi = baca('provinsi.geojson').map((f) => {
    const nama = aliasProvinsi[f.properties.WADMPR] || f.properties.WADMPR;
    if (!daftar[nama]) throw new Error(`Provinsi tidak dikenal: ${nama}`);
    return { nama, slug: slug(nama), ...ringkas(f.geometry, 0.035, 0.004) };
});
fs.writeFileSync('public/geo/provinsi.json', JSON.stringify(provinsi));

const perProvinsi = {};
for (const f of baca('kabkota.geojson')) {
    const p = aliasProvinsi[f.properties.WADMPR] || f.properties.WADMPR;
    (perProvinsi[p] ||= []).push({ nama: namaResmi(p, f.properties.WADMKK), ...ringkas(f.geometry, 0.006, 0.0004) });
}
for (const [nama, isi] of Object.entries(perProvinsi)) {
    fs.writeFileSync(`public/geo/kabkota/${slug(nama)}.json`, JSON.stringify(isi));
}
const jumlah = Object.values(perProvinsi).reduce((s, x) => s + x.length, 0);
const resmi = Object.entries(perProvinsi).flatMap(([p, x]) => x.filter((k) => daftar[p].includes(k.nama))).length;
console.log(`${provinsi.length} provinsi, ${jumlah} kabupaten/kota (${resmi} cocok dengan form registrasi)`);
