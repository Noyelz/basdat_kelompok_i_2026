Lanjutkan proyek Portal Zakat (UAS Basis Data), Laravel 13, folder D:\semester 5\basdat\UAS_BASDAT_26, branch fitur-dw. Baca dulu docs/HANDOFF_SESI.md (terutama bagian 3, 6, dan 8) dan memori proyek, lalu cek git status dan status PR #3. Jangan ubah apa pun sebelum saya setuju.

ATURAN
- Bahasa Indonesia, santai, jangan bertele-tele. Kerjakan bertahap dan kabari tiap langkah. Setelah saya setuju, lanjut sampai selesai tanpa minta izin di tiap langkah.
- Commit tanpa trailer Co-Authored-By Claude, dan PR tanpa atribusi Claude.
- JANGAN push atau merge kalau tidak saya minta. Remote origin (Noyelz) menolak push dari akun saya, jadi push selalu ke remote fork (git push fork fitur-dw), lalu masuk lewat PR #3. gh CLI tidak ada; cek PR lewat API publik GitHub (https://api.github.com/repos/Noyelz/basdat_kelompok_i_2026/pulls/3, komentar di /issues/3/comments dan review di /pulls/3/comments).
- Jangan jalankan pekerjaan berat di laptop (seeder skala penuh, notebook). Beri saya perintahnya. Test suite boleh (±40-80 detik), pakai timeout panjang.
- Pakai Laragon:
  PHP: C:\laragon\bin\php\php-8.5.10-nts-Win32-vs17-x64\php.exe
  MySQL: C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysql.exe -uroot
  (php di PATH adalah XAMPP 8.2, jangan dipakai)
- Preview: konfigurasi "portal-zakat" di .claude/launch.json. Akun demo panitia: panitia.1@demo.test / Panti12345. Panel browser sempit, jadi set viewport ±1100x700 untuk melihat dashboard.
- Backup database ke D:\semester 5\basdat\backup_db\ sebelum mengubah data (termasuk menjalankan ETL atau menekan tombol Perbarui data).
- Jangan mengubah bagian lain di luar tugas (halaman depan, login, tab lain) kecuali saya minta.
- Perubahan visual besar: tunjukkan mockup atau screenshot dulu. Pilih sendiri skill yang cocok dan sebut singkat.

KEADAAN SEKARANG
- 141 test lulus. Semua kerja sudah di-push ke fork/fitur-dw dan masuk PR #3 (29 commit, tanpa konflik). Deskripsi PR sudah saya perbarui. Belum ada komentar atau review tim.
- Peta 3D diorama (keping provinsi + tokoh baju adat) di tab Pemerataan, halaman provinsi, dan halaman kab/kota sudah dipoles. Bingkai provinsi kepulauan sudah dirapikan, dan cadangan 2D sudah dicek. Gaya diorama ini pilihan saya; jangan diganti gaya lain.
- Rumus indeks pemerataan sudah satu tempat: app/Support/IndeksPemerataan.php.
- docs/DW_PANDUAN.md sudah ada: skema bintang, ETL, 10 query OLAP yang sudah diuji, naskah demo ujian, dan tanya-jawab.

TUGAS BERIKUTNYA (tanya saya dulu mana yang dikerjakan)
1. Cek komentar atau review tim di PR #3, lalu kerjakan revisinya.
2. Masukan saya untuk peta 3D, kalau ada (ukuran tokoh, tebal keping, kamera, warna). Setelan cepatnya ada di HANDOFF bagian 8.
3. Latihan naskah demo ujian (DW_PANDUAN bagian 7): jalankan alurnya di preview dan perbaiki kalau ada langkah yang tidak cocok.
4. Catatan kecil yang ditunda (HANDOFF bagian 7), kalau sempat.
