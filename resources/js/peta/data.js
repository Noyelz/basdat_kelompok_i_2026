// Warna, format angka, dan kalimat ringkasan peta (tanpa Three.js, bisa diuji sendiri).
export const KATEGORI = {
    sangat: ['#325c1c', 'Sangat terjangkau (75–100)'],
    cukup: ['#6f9a4b', 'Cukup (50–74)'],
    kurang: ['#ffc933', 'Kurang (25–49)'],
    sangat_kurang: ['#e8892b', 'Sangat kurang (1–24)'],
    belum: ['#d7d3c4', 'Belum tersentuh'],
    tanpa_panti: ['#d7d3c4', 'Belum ada panti mitra'],
};
export const SKALA_NASIONAL = [
    [0.6, '#325c1c', 'Terbanyak'],
    [0.3, '#6f9a4b', 'Banyak'],
    [0.1, '#a9c48e', 'Sedang'],
    [0, '#dcead0', 'Sedikit'],
];
export const KOSONG = '#d7d3c4';

export const angka = (n, desimal = 0) => new Intl.NumberFormat('id-ID', { maximumFractionDigits: desimal }).format(n || 0);
export function rupiah(n) {
    if (n >= 1e9) return `Rp${angka(n / 1e9, 2)} M`;
    if (n >= 1e6) return `Rp${angka(n / 1e6, 2)} jt`;
    return `Rp${angka(n)}`;
}
export const berat = (kg) => (kg >= 1000 ? `${angka(kg / 1000, 2)} ton` : `${angka(kg, 1)} kg`);
export const persen = (bagian, total) => (total > 0 ? Math.round((bagian / total) * 100) : 0);

export function warnaNasional(nilai, terbesar) {
    if (!(nilai > 0) || !(terbesar > 0)) return KOSONG;
    const r = nilai / terbesar;
    return SKALA_NASIONAL.find(([batas]) => r >= batas)[1];
}

export const aman = (s) => String(s).replace(/[&<>"']/g, (c) => `&#${c.charCodeAt(0)};`);
