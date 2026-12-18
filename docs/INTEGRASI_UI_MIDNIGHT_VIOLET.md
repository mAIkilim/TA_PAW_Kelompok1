# Finalisasi UI TiketWar - Midnight Violet

Target: `D:\kuliah\TA\TiketWar-Michael`, branch `refactor/ui`.
Sumber dibaca saja: `D:\kuliah\Praktikum PAW\TA\TA_PAW_Kelompok1-main`.
Snapshot sumber: `9823ee500be2c045aadfbb6e46184aeabe4148be`.

## Atribusi

Tampilan diport dari project final Kelompok 1 (Kelompok Dylan), Universitas Atma
Jaya Yogyakarta, repository `DylanAwikAwoka/TA_PAW_Kelompok1`. Riwayat sumber untuk
CSS mencatat commit `5adf902` dan finalisasi `293ebe2`, author Michael Lim.
Ini integrasi tampilan yang sudah tersedia, bukan desain baru. Atribusi integrasi
A/G/I/J sebelumnya tetap ada di dokumen masing-masing. Foto ilustrasi Unsplash,
Bootstrap 5.3.3 dan Bootstrap Icons 1.11.3 tetap menggunakan referensi sumber;
tidak mengklaim kepemilikan aset pihak ketiga.

## File dan tampilan

Daftar lengkap file yang benar-benar berubah/ditambahkan ada pada
`docs/UI_PORT_MANIFEST.json`. Manifest dibuat dari diff dan untracked files target,
bukan seluruh daftar file sumber. File yang sudah identik tidak diubah secara logis.

- `react/src/App.jsx`, `pages/DaftarKonser.jsx`, `context/DiscoveryContext.jsx`:
  shell pelanggan, hero, poster konser, pencarian, kota, filter stok, pengurutan,
  tampilan grid/list, navigasi desktop/mobile, footer, empty/error/loading/retry.
- `react/src/pages/DetailKonser.jsx`: refresh katalog sesudah booking; state
  checkout, retry dan recovery I target dipertahankan. CekPesanan dan Icon dicocokkan
  ke sumber; beberapa file ini sudah identik sehingga tidak menghasilkan diff.
- `react/src/styles.css`, `main.jsx`, `public/css/style.css`, `discovery.css`,
  `public/js/discovery.js`, `public/images/venue.svg`: tema Midnight Violet,
  discovery bersama React/Blade, hero venue, poster ilustrasi, responsivitas,
  feedback, focus/skip link dan navigasi. Banner JPG/favicon target sudah sama.
- Blade: homepage/dashboard, katalog, detail, form tambah/edit konser, daftar/edit
  promotor, login, password, pesanan, laporan/PDF, about/kontak dan partial fields,
  badge, footer, navbar, sidebar, public discovery serta layout utama.
- Konfirmasi, tracking, form pemesanan, form promotor-create, kategori tiket dan
  activity log juga diperiksa terhadap sumber. File yang sudah sama tetap dipakai;
  activity log kembali memakai grid tema sumber. Nama route target dipertahankan.
- `react/src/config.mjs`, `api.js`, `vite.config.js`: konfigurasi URL publik aman,
  normalisasi API base, proxy dev/preview menuju Laravel. Tambahan config tests
  dari sumber; package.json hanya menambah script test. Tidak mengubah dependency
  atau lockfile. Tes booking tambahan target tetap dipertahankan seluruhnya.
- `tests/Feature/MidnightVioletUiTest.php`: render halaman publik/admin, kontrak form
  action_key/ticket_type_id, filter PDF dan PDF biner nyata dengan fixture sintetis.
  PublicOrderTest menyesuaikan label badge dari Batal menjadi Dibatalkan.

## Kompatibilitas backend yang diubah

Hanya `app/Http/Controllers/LaporanController.php` berubah:

1. Mengirim `filters` (status/dari/sampai) ke Blade dan PDF agar input filter serta
   tautan unduh template sumber memiliki data yang dibutuhkan.
2. Eager-load `ticketType` bersama konser untuk kolom kategori laporan/PDF.

Perhitungan, query filter dan kontrak laporan target tetap dipakai: kartu ringkasan
menghitung seluruh pesanan, sedangkan tabel/PDF mengikuti filter. Teks penjelas
laporan diadaptasi agar sesuai perilaku tersebut. Tidak mengimpor ReportService,
CSV, perubahan otorisasi, controller lain atau fitur backend tambahan dari sumber.

Route kategori target `/konser/{konser}/jenis-tiket` tetap dipakai melalui named
routes; sumber menggunakan path `/jenis`. Semua link/form template memakai nama
route yang tersedia dan diuji render. Route/API A/G/I/J, service transaksi,
model, migration dan pengaturan autentikasi target tidak diubah.

## Pengujian aktual - 18 Desember 2026

Backend memakai SQLite `:memory:` yang dipaksa phpunit.xml; TestCase menolak
koneksi lain sebelum migrasi. Tidak menjalankan migration/seeder development atau
sumber. PDF diuji memakai DomPDF dan diverifikasi header serta signature `%PDF-`.

| Pemeriksaan | Hasil aktual |
| --- | --- |
| `php vendor/phpunit/phpunit/phpunit` | Lulus: 103 tests, 772 assertions, termasuk A/G/I/J dan 2 tes UI baru |
| `npm --prefix react test` | Lulus: 12 tests, 0 failure |
| `npm --prefix react run build` | Lulus: Vite 8.3.8, 32 modules; CSS 50.56 kB, JS 292.76 kB |
| Pint pada controller laporan dan tes yang diedit | Lulus |
| `git diff --check` | Lulus setelah merapikan blank line EOF CSS sumber |
| Perbandingan file UI terhadap sumber | Seluruh file tersedia; perbedaan disengaja dijelaskan di bawah |

Regresi awal: 100/101 lulus; satu ekspektasi teks Batal berbeda dari badge sumber
Dibatalkan, lalu disesuaikan. Tes render baru sempat gagal dimuat karena BOM UTF-8
pada file tes; BOM dihapus. Dua tes render kemudian lulus (71 assertions), dan
run akhir seluruh suite lulus. React run awal 10 tests lulus; dua tes tambahan
storage target dipulihkan sebelum run akhir 12 tests lulus. Pemeriksaan whitespace
sempat menemukan blank line EOF CSS sumber; diperbaiki dan diff check akhir lulus.

Tes UI backend memeriksa homepage guest/admin, katalog, detail, checkout, tracking,
login, about/kontak, create/edit konser, kategori, create/edit promotor, pesanan,
laporan, PDF, password dan activity log. Regresi sebelumnya tetap menguji konfirmasi,
privasi lookup, idempotency, limit, inventori, audit atomik dan batas tanggal WIB.
React tests memeriksa helper booking/transport/storage/config/proxy; bukan DOM
interaction tests untuk seluruh komponen React.

## Perbedaan tersisa dan keterbatasan

- Template dan aset mengikuti snapshot final sumber. Perbedaan disengaja pada
  UI hanya teks ringkasan laporan agar jujur terhadap backend target; whitespace
  akhir CSS dirapikan. `react/src/booking.js` target dipertahankan karena menangani
  akses sessionStorage yang ditolak, tanpa mengubah desain sumber.
- Tidak mengimpor fitur laporan backend sumber yang berbeda. Kartu laporan target
  tetap global, sedangkan sumber memakai ringkasan terfilter. Tampilan kartu sama,
  nilai mengikuti perilaku target. Ini perbedaan fungsional yang dipertahankan.
- Gambar konser tetap ilustrasi sesuai sumber, bukan upload gambar konser baru.
  Bootstrap/icons melalui CDN dan foto Unsplash memerlukan akses jaringan; belum
  diverifikasi pemuatannya pada browser ini. Tidak menyalin file credential/env,
  database, vendor, node_modules, atau generated dist dari sumber.
- Browser inventory dicoba melalui CUA, tetapi menghasilkan
  `The browser access host is unavailable` dan daftar browser kosong.
  Uji browser pada viewport 360, 390, 768, 1280 dan 1920 piksel belum dilakukan.
  Tidak ada klaim pixel parity, bebas overflow, interaksi sidebar, atau hasil
  screenshot pada ukuran tersebut. Media query sumber dibawa tanpa desain ulang.
- SQLite tidak membuktikan locking/konkurensi MySQL; build dan helper tests React
  tidak membuktikan semua interaksi browser. Visual PDF belum diperiksa secara
  manual walaupun PDF biner berhasil dibuat.
- Proxy dev dan preview tersedia; hasil build statis memerlukan reverse proxy
  `/api` ke Laravel dan fallback SPA pada deployment. `VITE_LARAVEL_URL` mengatur
  link Login Admin, `VITE_API_BASE` mengatur API, dan `LARAVEL_API_PROXY_TARGET`
  mengatur proxy lokal. Default sumber menuju Laravel `http://127.0.0.1:8000`.
  Tidak ada deployment dilakukan.

Seluruh dokumen integrasi sebelumnya dipertahankan. Project sumber dibaca saja;
tidak ada perubahan migration historis, remote, identitas Git, commit atau push.
Generated assets build target tetap diabaikan Git.
