// Tokoh berbaju adat per provinsi (ilustrasi sederhana). Daftar ini HARUS diperiksa tim:
// lihat docs/TOKOH_BAJU_ADAT.md. Kolom: nama pakaian, warna baju, warna aksen, warna bawahan, penutup kepala.
export const BAJU = {
    'Aceh': ['Ulee Balang', '#1b1b1b', '#d4a017', '#6b1d1d', 'meukeutop'],
    'Sumatera Utara': ['Ulos Batak', '#7a1620', '#f4f1e8', '#1b1b1b', 'ikat'],
    'Sumatera Barat': ['Bundo Kanduang', '#8b1a1a', '#d4a017', '#5a1010', 'tanduk'],
    'Riau': ['Melayu Teluk Belanga', '#1f6f50', '#e0b23a', '#5a3d0c', 'tanjak'],
    'Kepulauan Riau': ['Kurung Melayu', '#c47c00', '#f4e3b0', '#7a4a00', 'tanjak'],
    'Jambi': ['Melayu Jambi', '#6a1b4d', '#e0b23a', '#3d0f2c', 'tanjak'],
    'Sumatera Selatan': ['Aesan Gede', '#a01f2c', '#e0b23a', '#7a1220', 'mahkota'],
    'Kepulauan Bangka Belitung': ['Paksian', '#b3243b', '#e0b23a', '#6b1424', 'mahkota'],
    'Bengkulu': ['Melayu Bengkulu', '#222831', '#c9a227', '#7a1620', 'tanjak'],
    'Lampung': ['Tulang Bawang', '#f4f1e8', '#d4a017', '#8b1a1a', 'siger'],
    'DKI Jakarta': ['Pangsi Betawi', '#f4f1e8', '#c0392b', '#1b1b1b', 'peci'],
    'Jawa Barat': ['Pangsi Sunda', '#202020', '#7a4a21', '#202020', 'iket'],
    'Banten': ['Pangsi Banten', '#1d1d1d', '#4b2e83', '#1d1d1d', 'iket'],
    'Jawa Tengah': ['Beskap', '#1d1d1d', '#d4a017', '#6b4423', 'blangkon'],
    'DI Yogyakarta': ['Surjan', '#4a3b2a', '#d9c08c', '#5a3a1a', 'blangkon'],
    'Jawa Timur': ['Pesa’an Madura', '#1b1b1b', '#c0392b', '#1b1b1b', 'udeng', true],
    'Bali': ['Payas Madya', '#f3efe4', '#d4a017', '#c47c00', 'udeng-putih'],
    'Nusa Tenggara Barat': ['Lambung Sasak', '#101010', '#c0392b', '#7a1620', 'sapuk'],
    'Nusa Tenggara Timur': ['Tenun Rote', '#5a2d0c', '#e67e22', '#3b1d08', 'tilangga'],
    'Kalimantan Barat': ['King Baba', '#7a4a21', '#c0392b', '#3b240f', 'bulu'],
    'Kalimantan Tengah': ['Sangkarut', '#3d2b1f', '#e0b23a', '#7a1620', 'bulu'],
    'Kalimantan Selatan': ['Bagajah Gamuling', '#d4a017', '#8b1a1a', '#5a1010', 'mahkota'],
    'Kalimantan Timur': ['Kustin', '#2d2d2d', '#c0392b', '#1b1b1b', 'bulu'],
    'Kalimantan Utara': ['Ta’a Dayak', '#1b1b1b', '#f1c40f', '#7a1620', 'bulu'],
    'Sulawesi Utara': ['Laku Tepu', '#a0183c', '#f4d35e', '#5a0d22', 'ikat'],
    'Gorontalo': ['Biliu', '#c47c00', '#7d2181', '#7d2181', 'mahkota'],
    'Sulawesi Tengah': ['Nggembe', '#e8b923', '#1f6f50', '#1b1b1b', 'ikat'],
    'Sulawesi Barat': ['Pattuqduq Towaine', '#c0392b', '#e0b23a', '#5a1010', 'sanggul'],
    'Sulawesi Selatan': ['Baju Bodo', '#d6336c', '#d4a017', '#6a1b4d', 'sanggul'],
    'Sulawesi Tenggara': ['Babu Nggawi', '#6c3483', '#e0b23a', '#3d1f4b', 'ikat'],
    'Maluku': ['Cele', '#b22222', '#f4f1e8', '#5a1010', 'destar'],
    'Maluku Utara': ['Manteren Lamo', '#1f3a5f', '#e0b23a', '#10233b', 'destar'],
    'Papua': ['Busana Papua dengan noken', '#6b3e1f', '#f1c40f', '#3b240f', 'cenderawasih', false, true],
    'Papua Barat': ['Ewer', '#7a4a21', '#e67e22', '#3b240f', 'cenderawasih', false, true],
    'Papua Selatan': ['Busana Asmat dengan noken', '#8a5a2b', '#c0392b', '#4a2f14', 'bulu', false, true],
    'Papua Tengah': ['Busana Mee dengan noken', '#5e3a1c', '#27ae60', '#33200f', 'bulu', false, true],
    'Papua Pegunungan': ['Busana Lani dengan noken', '#4e342e', '#e0b23a', '#2b1d19', 'cenderawasih', false, true],
    'Papua Barat Daya': ['Boe Moi', '#6d4c41', '#2e86c1', '#3e2723', 'cenderawasih', false, true],
};

const kepala = {
    meukeutop: () => ['#c0392b', '#f1c40f', '#27ae60', '#111'].map((c, i) => `<rect x="23" y="${12 - i * 4}" width="14" height="4" fill="${c}"/>`).join(''),
    peci: () => '<rect x="21" y="12" width="18" height="7" rx="2" fill="#111"/>',
    iket: (a) => `<path d="M20 21q10-14 20 0l0-5q-10-14-20 0z" fill="${a}"/><path d="M39 16l8-5-4 9z" fill="${a}"/>`,
    blangkon: (a) => `<path d="M20 21q10-15 20 0l0-6q-10-13-20 0z" fill="${a}"/><circle cx="41" cy="19" r="3" fill="${a}"/>`,
    udeng: (a) => `<path d="M20 20q10-14 20 0l0-6q-10-12-20 0z" fill="${a}"/><path d="M28 11l2-8 5 8z" fill="${a}"/>`,
    'udeng-putih': () => '<path d="M20 20q10-14 20 0l0-6q-10-12-20 0z" fill="#fff" stroke="#d4a017"/><path d="M28 11l2-8 4 8z" fill="#fff" stroke="#d4a017"/>',
    tanjak: (a) => `<path d="M20 19L24 6l7 8 8-6 1 11q-10-7-20 0z" fill="${a}"/>`,
    ikat: (a) => `<rect x="20" y="15" width="20" height="5" rx="2" fill="${a}"/><path d="M39 16l7 2-6 4z" fill="${a}"/>`,
    sapuk: (a) => `<path d="M20 20q10-12 20 0l-1-7-9-4-9 4z" fill="${a}"/>`,
    destar: (a) => `<path d="M21 19h18l-4-9H25z" fill="${a}" stroke="#00000055"/>`,
    tanduk: (a) => `<path d="M8 6q22 18 44 0-9 18-22 12Q17 24 8 6z" fill="${a}" stroke="#8b1a1a"/>`,
    mahkota: (a) => `<path d="M19 19V7l5 6 6-11 6 11 5-6v12z" fill="${a}" stroke="#00000044"/>`,
    siger: (a) => `<path d="M12 18L14 4l5 9 4-11 4 10 3-12 3 12 4-10 4 11 5-9 2 14q-18-8-36 0z" fill="${a}"/>`,
    sanggul: (a) => `<circle cx="40" cy="17" r="7" fill="#111"/><circle cx="40" cy="14" r="2.5" fill="${a}"/>`,
    tilangga: () => '<path d="M15 19q15-14 30 0z" fill="#d9b26f"/><path d="M30 10V0" stroke="#d9b26f" stroke-width="3"/>',
    bulu: (a) => [-2, -1, 0, 1, 2].map((i) => `<ellipse cx="${30 + i * 7}" cy="9" rx="2.6" ry="9" fill="${i % 2 ? '#f1c40f' : a}" transform="rotate(${i * 17} ${30 + i * 7} 17)"/>`).join('') + `<rect x="20" y="16" width="20" height="4" fill="${a}"/>`,
    cenderawasih: (a) => `<path d="M30 15Q12 14 8 2q14 2 22 10Q38 4 52 2 48 14 30 15z" fill="${a}"/><path d="M30 14q-5-9 0-14 5 5 0 14z" fill="#e67e22"/><rect x="20" y="16" width="20" height="4" fill="#7a1620"/>`,
};

export function svgTokoh(provinsi) {
    const [, baju, aksen, bawah, tutup, garis, noken] = BAJU[provinsi] || ['', '#325c1c', '#ffc933', '#263b20', 'peci'];
    const motif = garis ? [0, 1, 2, 3].map((i) => `<rect x="24" y="${37 + i * 7}" width="12" height="3.5" fill="#c0392b"/>`).join('') : '';
    const tas = noken ? '<path d="M20 36L44 58" stroke="#d9b26f" stroke-width="2"/><path d="M40 54h13l-2 13h-9z" fill="#d9b26f" stroke="#7a4a21"/>' : '';
    return `<svg xmlns="http://www.w3.org/2000/svg" width="180" height="300" viewBox="0 0 60 100">
<ellipse cx="30" cy="96" rx="17" ry="3.5" fill="#00000033"/>
<rect x="22" y="64" width="7" height="30" fill="${bawah}"/><rect x="31" y="64" width="7" height="30" fill="${bawah}"/>
<rect x="20" y="92" width="10" height="4" rx="2" fill="#2b1a0e"/><rect x="30" y="92" width="10" height="4" rx="2" fill="#2b1a0e"/>
<path d="M20 34L10 58l6 3 8-17zM40 34l10 24-6 3-8-17z" fill="${baju}" stroke="#00000033"/>
<circle cx="13" cy="61" r="3.4" fill="#d9a066"/><circle cx="47" cy="61" r="3.4" fill="#d9a066"/>
<path d="M19 34q11-6 22 0l3 34H16z" fill="${baju}" stroke="#00000044"/>${motif}
<rect x="18" y="57" width="24" height="5" fill="${aksen}"/><path d="M24 33l6 12 6-12" fill="none" stroke="${aksen}" stroke-width="2.4"/>${tas}
<circle cx="30" cy="23" r="10" fill="#d9a066"/>
<circle cx="26.5" cy="23" r="1.3" fill="#2b1a0e"/><circle cx="33.5" cy="23" r="1.3" fill="#2b1a0e"/><path d="M26.5 27.5q3.5 3 7 0" stroke="#7a3b1d" stroke-width="1.3" fill="none"/>
${(kepala[tutup] || kepala.peci)(aksen)}
</svg>`;
}
