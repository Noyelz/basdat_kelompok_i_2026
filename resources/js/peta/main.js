// Peta 3D persebaran zakat: diorama Indonesia, tokoh berbaju adat, dan rincian kabupaten/kota.
import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import { BAJU, svgTokoh } from './tokoh.js';
import { KATEGORI, KOSONG, SKALA_NASIONAL, aman, angka, berat, persen, rupiah, warnaNasional } from './data.js';

const akar = document.getElementById('peta-zakat');
const $ = (id) => document.getElementById(id);
const panggung = $('panggung');
const tip = $('tip');
const slug = (s) => s.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
const ambil = async (url) => {
    const r = await fetch(url, { headers: { Accept: 'application/json' } });
    if (!r.ok) throw new Error(`Gagal memuat data (${r.status})`);
    return r.json();
};

// Proyeksi sederhana: bujur/lintang menjadi sumbu x/y peta.
const px = (lon) => lon - 118;
const py = (lat) => lat + 2;
// Geser tokoh di wilayah yang berdempetan.
const GESER = {
    'DKI Jakarta': [-0.3, 2.3], 'Banten': [-1.5, 0.3], 'Jawa Barat': [0, -1.5], 'DI Yogyakarta': [0.1, -1.7],
    'Jawa Tengah': [0, 0.7], 'Jawa Timur': [0.5, 0.2], 'Kepulauan Riau': [0.6, 0.4], 'Gorontalo': [0, 0.8], 'Sulawesi Barat': [-0.8, 0],
};

// Mode provinsi: halaman analisis satu provinsi membuka peta langsung di provinsi itu.
const modeProvinsi = akar.dataset.provinsi || null;
const modeKab = akar.dataset.kab || null; // halaman kab/kota: hanya wilayah ini yang disorot
const statusKab = modeProvinsi ? JSON.parse(akar.dataset.status || '{}') : null;
const STATUS = { menerima: ['#325c1c', 'Sudah menerima zakat (klik untuk melihat pantinya)'], belum: ['#d7d3c4', 'Belum menerima'] };
const statusDari = (nama) => (statusKab?.[nama] === 'menerima' ? 'menerima' : 'belum');

let geoNasional = [];
let data = { provinsi: {}, kabkota: {} };
let pilihan = null; // nama provinsi yang sedang dibuka
const cacheKab = {};

const dasar = () => $('f-warna')?.value || 'uang'; // 'uang' | 'beras'
const nilaiProvinsi = (nama) => data.provinsi[nama]?.[dasar()] || 0;
const terbesar = () => Math.max(0, ...Object.keys(data.provinsi).map(nilaiProvinsi));
const wilayah = (prov, kab) => data.kabkota[prov]?.[kab] || { panti: 0, mustahik: 0, uang: 0, uang_tersalur: 0, beras: 0, beras_tersalur: 0, kategori_uang: 'tanpa_panti', kategori_beras: 'tanpa_panti', indeks_uang: 0, indeks_beras: 0 };

/* ---------- Teks: tooltip, panel, legenda ---------- */
function baris(judul, terkumpul, tersalur, format) {
    const p = persen(tersalur, terkumpul);
    return `<div class="ukur"><b>${judul}</b><div class="besar">${format(terkumpul)}</div><small>tersalur ${format(tersalur)} (${p}%)</small><div class="bar"><i style="width:${p}%"></i></div></div>`;
}
const ringkas = (d) => `Uang ${rupiah(d.uang)} · tersalur ${rupiah(d.uang_tersalur)}<br>Beras ${berat(d.beras)} · tersalur ${berat(d.beras_tersalur)}`;

function tulisPanel(namaKab = []) {
    const nama = dasar() === 'uang' ? 'uang' : 'beras';
    const format = dasar() === 'uang' ? rupiah : berat;
    const daftar = (judul, isi) => `<h3>${judul}</h3>${isi.length ? `<ol>${isi.map((i) => `<li>${i}</li>`).join('')}</ol>` : '<p class="redup">Tidak ada.</p>'}`;
    let html;
    if (!pilihan) {
        const semua = Object.entries(data.provinsi);
        const jumlah = (k) => semua.reduce((s, [, v]) => s + v[k], 0);
        const urut = semua.filter(([, v]) => v[dasar()] > 0).sort((a, b) => b[1][dasar()] - a[1][dasar()]);
        const kosong = semua.filter(([, v]) => !(v[dasar()] > 0));
        const artinya = urut.length
            ? `${urut[0][0]} menerima ${nama} terbanyak (${persen(urut[0][1][dasar()], jumlah(dasar()))}% dari nasional); ${kosong.length} provinsi belum menerima ${nama} sama sekali.`
            : `Belum ada ${nama} zakat pada pilihan waktu dan jenis ini.`;
        html = `<h2>Indonesia</h2><p class="artinya"><b>Artinya:</b> ${aman(artinya)}</p>`
            + baris('Uang zakat', jumlah('uang'), jumlah('uang_tersalur'), rupiah)
            + baris('Beras zakat', jumlah('beras'), jumlah('beras_tersalur'), berat)
            + daftar('Paling banyak menerima', urut.slice(0, 5).map(([n, v]) => `${aman(n)} <span>${format(v[dasar()])}</span>`))
            + daftar(`Belum menerima (${kosong.length})`, kosong.slice(0, 8).map(([n]) => aman(n)));
    } else {
        const d = data.provinsi[pilihan];
        const isi = namaKab.map((n) => [n, wilayah(pilihan, n)]);
        const menerima = isi.filter(([, w]) => w[dasar()] > 0).sort((a, b) => b[1][dasar()] - a[1][dasar()]);
        const belum = isi.filter(([, w]) => w.panti > 0 && !(w[dasar()] > 0));
        const tanpa = isi.filter(([, w]) => !w.panti && !(w[dasar()] > 0));
        const berpanti = isi.filter(([, w]) => w.panti > 0).length;
        const artinya = `${menerima.length} dari ${namaKab.length} kabupaten/kota sudah menerima ${nama}; ${belum.length} punya panti tetapi belum tersentuh, dan ${tanpa.length} belum punya panti mitra.`;
        html = `<h2>${aman(pilihan)}</h2><div class="cakupan">${persen(menerima.length, berpanti)}%</div><p class="redup">cakupan: ${menerima.length} dari ${berpanti} kabupaten/kota berpanti sudah menerima ${nama}</p>`
            + `<p class="artinya"><b>Artinya:</b> ${aman(artinya)}</p>`
            + baris('Uang zakat', d.uang, d.uang_tersalur, rupiah)
            + baris('Beras zakat', d.beras, d.beras_tersalur, berat)
            + daftar('Paling banyak menerima', menerima.slice(0, 5).map(([n, w]) => `${aman(n)} <span>${format(w[dasar()])}</span>`))
            + daftar(`Berpanti, belum tersentuh (${belum.length})`, belum.slice(0, 8).map(([n]) => aman(n)))
            + daftar(`Belum ada panti (${tanpa.length})`, tanpa.slice(0, 8).map(([n]) => aman(n)))
            + `<p class="redup">Gudang beras: ${aman(d.ibu_kota)} · ${angka(d.panti)} panti · ${angka(d.mustahik)} penerima</p>`;
    }
    if ($('panel')) $('panel').innerHTML = html;
}

function tulisLegenda() {
    const kotak = (warna, teks, kelas = '') => `<span><i class="${kelas}" style="background-color:${warna}"></i>${teks}</span>`;
    if (modeKab) {
        $('legenda').innerHTML = '';
        return;
    }
    if (modeProvinsi) {
        $('legenda').innerHTML = Object.values(STATUS).map(([w, t]) => kotak(w, t)).join('');
        return;
    }
    $('legenda').innerHTML = pilihan
        ? Object.entries(KATEGORI).map(([k, [w, t]]) => kotak(w, t, k === 'tanpa_panti' ? 'arsir' : '')).join('') + '<small>Indeks = penerimaan per penerima dibanding rata-rata provinsi.</small>'
        : SKALA_NASIONAL.map(([, w, t]) => kotak(w, t)).join('') + kotak(KOSONG, 'Belum menerima') + '<small>Warna menurut jumlah yang diterima provinsi.</small>';
    $('remah').innerHTML = pilihan ? `<button type="button" id="kembali">← Indonesia</button> › <b>${aman(pilihan)}</b>` : '<b>Indonesia</b> · klik provinsi atau tokohnya';
    $('kembali')?.addEventListener('click', () => (modeProvinsi ? (location.href = akar.dataset.peta) : buka(null)));
}

const tipProvinsi = (nama) => `<b>${aman(nama)}</b><br><small>${aman(BAJU[nama]?.[0] || '')}</small><br>${data.provinsi[nama] ? ringkas(data.provinsi[nama]) : ''}`;
function tipKab(nama) {
    const w = wilayah(pilihan, nama);
    if (statusKab) {
        if (modeKab && nama !== modeKab) return `<b>${aman(nama)}</b>`;
        const s = statusDari(nama);
        if (modeKab) return `<b>${aman(nama)}</b><br>${angka(w.panti)} panti mitra`;
        return `<b>${aman(nama)}</b><br>${s === 'menerima' ? 'Sudah menerima zakat' : 'Belum menerima'}<br><small>${angka(w.panti)} panti mitra${s === 'menerima' ? ' · klik untuk rincian' : ''}</small>`;
    }
    const kategori = KATEGORI[w[`kategori_${dasar()}`]][1];
    return `<b>${aman(nama)}</b><br>${kategori}${w[`indeks_${dasar()}`] ? ` · indeks ${w[`indeks_${dasar()}`]}` : ''}<br>${ringkas(w)}<br><small>${angka(w.panti)} panti · ${angka(w.mustahik)} penerima</small>`;
}
function tampilTip(e, html) {
    tip.hidden = !html;
    if (!html) return;
    tip.innerHTML = html;
    tip.style.left = `${Math.min(e.clientX + 14, innerWidth - 260)}px`;
    tip.style.top = `${e.clientY + 14}px`;
}

/* ---------- Gambar 3D ---------- */
let renderer;
try {
    renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
} catch {
    renderer = null; // tanpa WebGL dipakai peta 2D
}

let scene, kamera, kontrol, grupNasional, grupKab, grupTokoh;
let animasi = [];
let diminta = false;
const objekProvinsi = {};

function gambar() {
    if (diminta || !renderer) return;
    diminta = true;
    requestAnimationFrame((t) => {
        diminta = false;
        animasi = animasi.filter((a) => {
            a.awal ??= t;
            const p = Math.min(1, (t - a.awal) / a.lama);
            a.langkah(1 - (1 - p) ** 3);
            return p < 1;
        });
        kontrol.update();
        renderer.render(scene, kamera);
        if (animasi.length) gambar();
    });
}
const gerak = (lama, langkah) => { animasi.push({ lama, langkah }); gambar(); };

const teksturArsir = (() => {
    const c = document.createElement('canvas');
    c.width = c.height = 32;
    const g = c.getContext('2d');
    g.fillStyle = KOSONG; g.fillRect(0, 0, 32, 32);
    g.strokeStyle = '#8f8a78'; g.lineWidth = 5;
    for (let i = -32; i < 64; i += 16) { g.beginPath(); g.moveTo(i, 32); g.lineTo(i + 32, 0); g.stroke(); }
    const t = new THREE.CanvasTexture(c);
    t.wrapS = t.wrapT = THREE.RepeatWrapping;
    t.repeat.set(5, 5);
    t.colorSpace = THREE.SRGBColorSpace;
    return t;
})();

function buatWilayah(poligon, tinggi, nama, jenis) {
    const grup = new THREE.Group();
    const atas = new THREE.MeshLambertMaterial({ color: KOSONG });
    const sisi = new THREE.MeshLambertMaterial({ color: '#7f8f6a' });
    const garis = new THREE.LineBasicMaterial({ color: '#ffffff' });
    for (const cincin of poligon) {
        const bentuk = new THREE.Shape(cincin.map(([lon, lat]) => new THREE.Vector2(px(lon), py(lat))));
        const geo = new THREE.ExtrudeGeometry(bentuk, { depth: tinggi, bevelEnabled: false });
        geo.rotateX(-Math.PI / 2);
        const mesh = new THREE.Mesh(geo, [atas, sisi]);
        mesh.userData = { nama, jenis };
        const tepi = new THREE.LineLoop(new THREE.BufferGeometry().setFromPoints(cincin.map(([lon, lat]) => new THREE.Vector3(px(lon), tinggi + 0.004, -py(lat)))), garis);
        grup.add(mesh, tepi);
    }
    grup.userData = { atas, sisi };
    return grup;
}

function buatTokoh(provinsi, diNasional = true) {
    const peta = new THREE.Texture();
    peta.colorSpace = THREE.SRGBColorSpace;
    const img = new Image();
    img.onload = () => { peta.image = img; peta.needsUpdate = true; gambar(); };
    img.src = `data:image/svg+xml;charset=utf-8,${encodeURIComponent(svgTokoh(provinsi.nama))}`;
    const sprite = new THREE.Sprite(new THREE.SpriteMaterial({ map: peta, transparent: true, depthTest: false }));
    sprite.center.set(0.5, 0.04);
    sprite.scale.set(1.15, 1.92, 1);
    const [dx, dy] = (diNasional && GESER[provinsi.nama]) || [0, 0];
    const [lon, lat] = provinsi.pusat;
    sprite.position.set(px(lon) + dx, 0.5, -(py(lat) + dy));
    sprite.userData = { nama: provinsi.nama, jenis: 'provinsi' };
    if (dx || dy) {
        const tali = new THREE.Line(new THREE.BufferGeometry().setFromPoints([new THREE.Vector3(px(lon), 0.42, -py(lat)), sprite.position.clone()]), new THREE.LineBasicMaterial({ color: '#263b20' }));
        grupTokoh.add(tali);
    }
    return sprite;
}

function arahkanKamera(pusat, jarak, lama = 800, tegak = false) {
    const dariT = kontrol.target.clone();
    const dariP = kamera.position.clone();
    // tegak: dilihat hampir dari atas, agar dinding wilayah sekitar tidak menutupi wilayah kecil.
    const keP = pusat.clone().add(tegak ? new THREE.Vector3(0, jarak * 0.97, jarak * 0.25) : new THREE.Vector3(0, jarak * 0.78, jarak * 0.63));
    gerak(lama, (p) => {
        kontrol.target.lerpVectors(dariT, pusat, p);
        kamera.position.lerpVectors(dariP, keP, p);
    });
}
const jarakUntuk = (lebar, tinggi) => {
    const setengah = Math.tan((kamera.fov * Math.PI) / 360);
    return Math.max(lebar / (2 * setengah * kamera.aspect), tinggi / (1.3 * setengah)) * 1.12;
};
const lihatNasional = (lama) => arahkanKamera(new THREE.Vector3(0, 0, 0.5), jarakUntuk(48, 20), lama);

function mulai3D() {
    scene = new THREE.Scene();
    kamera = new THREE.PerspectiveCamera(35, 2, 0.1, 500);
    kamera.position.set(0, 40, 34);
    renderer.setPixelRatio(Math.min(devicePixelRatio, 1.5));
    panggung.appendChild(renderer.domElement);
    kontrol = new OrbitControls(kamera, renderer.domElement);
    Object.assign(kontrol, { minPolarAngle: 0.15, maxPolarAngle: 1.15, minAzimuthAngle: -0.45, maxAzimuthAngle: 0.45, minDistance: modeKab ? 0.4 : 3, maxDistance: 90, screenSpacePanning: false });
    kontrol.addEventListener('change', gambar);
    scene.add(new THREE.HemisphereLight('#ffffff', '#b9c4a8', 2.2));
    const matahari = new THREE.DirectionalLight('#fff3d2', 1.1);
    matahari.position.set(-10, 20, 12);
    scene.add(matahari);

    grupNasional = new THREE.Group();
    grupTokoh = new THREE.Group();
    scene.add(grupNasional, grupTokoh);
    for (const p of geoNasional) {
        const g = buatWilayah(p.poligon, 0.4, p.nama, 'provinsi');
        objekProvinsi[p.nama] = g;
        grupNasional.add(g);
        grupTokoh.add(buatTokoh(p));
    }

    const sinar = new THREE.Raycaster();
    const kena = (e) => {
        const r = renderer.domElement.getBoundingClientRect();
        sinar.setFromCamera(new THREE.Vector2(((e.clientX - r.left) / r.width) * 2 - 1, -((e.clientY - r.top) / r.height) * 2 + 1), kamera);
        const sasaran = pilihan ? [grupKab].filter(Boolean) : [grupTokoh, grupNasional];
        return sinar.intersectObjects(sasaran, true).find((h) => h.object.userData.nama)?.object.userData;
    };
    let tekan = null;
    renderer.domElement.addEventListener('pointerdown', (e) => { tekan = [e.clientX, e.clientY]; });
    renderer.domElement.addEventListener('pointermove', (e) => {
        const h = kena(e);
        const bisaKlik = h && (h.jenis === 'provinsi' || (modeProvinsi && !modeKab && statusDari(h.nama) === 'menerima'));
        renderer.domElement.style.cursor = bisaKlik ? 'pointer' : 'grab';
        tampilTip(e, h ? (h.jenis === 'provinsi' ? tipProvinsi(h.nama) : tipKab(h.nama)) : '');
    });
    renderer.domElement.addEventListener('pointerleave', () => { tip.hidden = true; });
    renderer.domElement.addEventListener('pointerup', (e) => {
        // Geser peta tidak dianggap klik.
        if (!tekan || Math.hypot(e.clientX - tekan[0], e.clientY - tekan[1]) > 5) return;
        const h = kena(e);
        if (h?.jenis === 'provinsi') keHalamanProvinsi(h.nama);
        else if (h?.jenis === 'kab') keHalamanKab(h.nama);
    });

    const ukur = () => {
        const { clientWidth: l, clientHeight: t } = panggung;
        renderer.setSize(l, t, false);
        kamera.aspect = l / t;
        kamera.updateProjectionMatrix();
        gambar();
    };
    new ResizeObserver(ukur).observe(panggung);
    ukur();
    lihatNasional(0.001);
}

function bersihkanKab() {
    if (!grupKab) return;
    grupKab.traverse((o) => { if (!o.isSprite) o.geometry?.dispose(); });
    scene.remove(grupKab);
    grupKab = null;
}

function warnai() {
    if (!renderer) return gambar2D();
    const maks = terbesar();
    for (const [nama, g] of Object.entries(objekProvinsi)) {
        const warna = new THREE.Color(warnaNasional(nilaiProvinsi(nama), maks));
        if (pilihan) warna.lerp(new THREE.Color('#f2f1e8'), 0.75); // provinsi lain diredupkan
        g.userData.atas.color.copy(warna);
        g.visible = nama !== pilihan;
    }
    grupKab?.children.forEach((g) => {
        if (!g.userData.nama) return;
        const m = g.userData.atas;
        if (statusKab) {
            m.map = null;
            m.color.set(modeKab && g.userData.nama !== modeKab ? '#ece9dd' : STATUS[statusDari(g.userData.nama)][0]);
            m.needsUpdate = true;
            return;
        }
        const kategori = wilayah(pilihan, g.userData.nama)[`kategori_${dasar()}`];
        m.map = kategori === 'tanpa_panti' ? teksturArsir : null;
        m.color.set(kategori === 'tanpa_panti' ? '#ffffff' : KATEGORI[kategori][0]);
        m.needsUpdate = true;
    });
    gambar();
}

// Klik provinsi di peta Indonesia: kamera mendekat dan provinsi terangkat, lalu pindah ke halaman analisisnya.
async function keHalamanProvinsi(nama) {
    if (modeProvinsi || !akar.dataset.halaman) return buka(nama);
    await buka(nama);
    setTimeout(() => { location.href = `${akar.dataset.halaman}/${slug(nama)}`; }, renderer ? 950 : 0);
}

// Klik kab/kota hijau di halaman provinsi: kamera mendekat ke kab/kota itu, lalu buka halaman pantinya.
function keHalamanKab(nama) {
    if (!modeProvinsi || modeKab || statusDari(nama) !== 'menerima') return;
    const g = grupKab?.children.find((c) => c.userData.nama === nama);
    if (g && renderer) {
        const kotak = new THREE.Box3().setFromObject(g);
        const ukuran = kotak.getSize(new THREE.Vector3());
        arahkanKamera(kotak.getCenter(new THREE.Vector3()), jarakUntuk(ukuran.x + 0.3, ukuran.z + 0.3), 700);
    }
    setTimeout(() => { location.href = `${location.pathname.replace(/\/$/, '')}/${slug(nama)}`; }, g && renderer ? 750 : 0);
}

async function buka(nama) {
    tip.hidden = true;
    const kab = nama ? (cacheKab[nama] ||= await ambil(`${akar.dataset.geo}/kabkota/${slug(nama)}.json`)) : [];
    pilihan = nama;
    tulisLegenda();
    tulisPanel(kab.map((k) => k.nama));
    if (!renderer) return gambar2D();

    bersihkanKab();
    grupTokoh.visible = !nama;
    if (!nama) {
        warnai();
        return lihatNasional();
    }
    grupKab = new THREE.Group();
    for (const k of kab) {
        const g = buatWilayah(k.poligon, 0.5, k.nama, 'kab');
        g.userData.nama = k.nama;
        grupKab.add(g);
    }
    scene.add(grupKab);
    warnai();

    const sorot = modeKab && grupKab.children.find((g) => g.userData.nama === modeKab);
    const kotak = new THREE.Box3().setFromObject(sorot || grupKab);
    const ukuran = kotak.getSize(new THREE.Vector3());
    const pusat = kotak.getCenter(new THREE.Vector3());

    // Penanda gudang di ibu kota provinsi, beserta tokoh daerahnya.
    // Di halaman kab/kota tokoh berdiri di kab/kota itu; penanda gudang hanya bila kab/kota itu ibu kota.
    const ibuKota = kab.find((k) => k.nama === data.provinsi[nama].ibu_kota);
    const ibu = modeKab ? kab.find((k) => k.nama === modeKab) : ibuKota;
    if (ibu) {
        const skala = Math.max(ukuran.x, ukuran.z) / (modeKab ? 5 : 12);
        const pin = new THREE.Mesh(new THREE.ConeGeometry(0.16, 0.55, 16), new THREE.MeshLambertMaterial({ color: '#c47c00' }));
        pin.rotation.x = Math.PI;
        pin.scale.setScalar(skala);
        pin.position.set(px(ibu.pusat[0]), 0.5 + 0.3 * skala, -py(ibu.pusat[1]));
        const tokoh = buatTokoh({ nama, pusat: ibu.pusat }, false);
        tokoh.material.depthTest = false;
        tokoh.userData = {};
        tokoh.scale.multiplyScalar(skala);
        tokoh.position.set(px(ibu.pusat[0]) + 0.45 * skala, 0.55, -py(ibu.pusat[1]));
        grupKab.add(tokoh);
        if (ibu === ibuKota) grupKab.add(pin);
    }
    // Provinsi terangkat dari peta.
    gerak(modeProvinsi ? 1 : 900, (p) => { if (grupKab) grupKab.position.y = p * 0.8; });
    // Di halaman provinsi kamera langsung di posisi dekat (animasi sudah terjadi di peta Indonesia).
    arahkanKamera(pusat.setY(modeKab ? 1.3 : 0.8), jarakUntuk(ukuran.x + (modeKab ? 0.4 : 1), ukuran.z + (modeKab ? 0.4 : 1)), modeProvinsi ? 1 : 800, Boolean(modeKab));
}

/* ---------- Cadangan 2D (tanpa WebGL) ---------- */
function gambar2D() {
    const geo = pilihan ? cacheKab[pilihan] : geoNasional;
    const titik = geo.flatMap((g) => g.poligon.flat());
    const x = titik.map((t) => t[0]);
    const y = titik.map((t) => -t[1]);
    const maks = terbesar();
    panggung.innerHTML = `<svg viewBox="${Math.min(...x)} ${Math.min(...y)} ${Math.max(...x) - Math.min(...x)} ${Math.max(...y) - Math.min(...y)}" width="100%" height="100%">${geo.map((g) => {
        const warna = pilihan ? KATEGORI[wilayah(pilihan, g.nama)[`kategori_${dasar()}`]][0] : warnaNasional(nilaiProvinsi(g.nama), maks);
        return g.poligon.map((c) => `<path data-nama="${aman(g.nama)}" fill="${warna}" stroke="#fff" stroke-width="0.04" d="M${c.map(([a, b]) => `${a},${-b}`).join('L')}Z"/>`).join('');
    }).join('')}</svg>`;
    panggung.querySelectorAll('path').forEach((p) => {
        p.addEventListener('mousemove', (e) => tampilTip(e, pilihan ? tipKab(p.dataset.nama) : tipProvinsi(p.dataset.nama)));
        p.addEventListener('mouseleave', () => { tip.hidden = true; });
        if (!pilihan) p.addEventListener('click', () => keHalamanProvinsi(p.dataset.nama));
        else p.addEventListener('click', () => keHalamanKab(p.dataset.nama));
    });
}

/* ---------- Filter waktu (drill-down) ---------- */
function aturFilter() {
    if (!$('f-tahun')) return;
    const tahun = $('f-tahun').value;
    const kuartal = $('f-kuartal');
    const bulan = $('f-bulan');
    const hari = $('f-hari');
    kuartal.disabled = bulan.disabled = !tahun;
    if (!tahun) kuartal.value = bulan.value = '';
    for (const o of bulan.options) {
        o.hidden = Boolean(o.value && kuartal.value && Math.ceil(o.value / 3) !== Number(kuartal.value));
    }
    if (bulan.selectedOptions[0]?.hidden) bulan.value = '';
    hari.disabled = !bulan.value;
    if (!bulan.value) hari.value = '';
}

async function muat() {
    aturFilter();
    // Di dashboard /analitik filter waktu dan jenis datang dari remah OLAP halaman (data-filter).
    const tetap = JSON.parse(akar.dataset.filter || '{}');
    const q = new URLSearchParams();
    for (const nama of ['tahun', 'kuartal', 'bulan', 'hari', 'jenis']) {
        const v = $(`f-${nama}`)?.value || tetap[nama];
        if (v) q.set(nama, v);
    }
    data = await ambil(`${akar.dataset.url}?${q}`);
    tulisLegenda();
    tulisPanel(pilihan ? cacheKab[pilihan].map((k) => k.nama) : []);
    warnai();
}

(async () => {
    try {
        geoNasional = await ambil(`${akar.dataset.geo}/provinsi.json`);
        if (renderer) mulai3D();
        await muat();
        if (modeProvinsi) await buka(modeProvinsi);
        for (const el of akar.querySelectorAll('select')) el.addEventListener('change', () => muat().catch(galat));
    } catch (e) {
        galat(e);
    }
})();
function galat(e) {
    ($('panel') || $('remah')).innerHTML = `<p class="artinya">Peta gagal dimuat: ${aman(e.message)}. Muat ulang halaman.</p>`;
}
