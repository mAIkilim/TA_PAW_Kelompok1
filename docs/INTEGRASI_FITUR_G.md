# Integrasi Fitur G — Riwayat Pesanan dan Guest Tracking

Target: `D:\kuliah\TA\TiketWar-Michael`, branch `fitur/riwayat-pesanan`.
Sumber dibaca saja: `D:\kuliah\Praktikum PAW\TA\TA_PAW_Kelompok1-main`,
snapshot Git `9823ee500be2c045aadfbb6e46184aeabe4148be`.

## Atribusi

Kode sumber milik Kelompok 1 (Kelompok Dylan), Universitas Atma Jaya Yogyakarta,
repository `DylanAwikAwoka/TA_PAW_Kelompok1`. README sumber menugaskan Fitur G
kepada **Michael Lim** (230712366). Git sumber mencatat PublicPesananResource
pada commit `5adf902`, author Michael Lim. Integrasi ini tidak mengklaim ulang
kepengarangan kode sumber.

Diambil dari sumber: migration kode, hook model creating, PublicPesananResource,
PublicOrderController, tiga Blade konfirmasi/tracking/ringkasan, CekPesanan React,
dan komponen Icon pendukung. Method API cek, rate limiter dan PublicOrderTest
diadaptasi secara selektif. Routing, checkout/admin target dan CSS disesuaikan;
tes tambahan migrasi/privasi/pemisahan I/J dibuat untuk hasil integrasi.

## Hasil integrasi

- Kode acak uppercase alfanumerik 12 karakter, unique index, backfill pesanan lama,
  otomatis untuk model create termasuk seeder. Kode bukan mass assignable.
- API publik `GET /api/pesanan/cek/{kode?}` menerima uppercase/lowercase;
  kode salah dan tidak ditemukan memberi pesan generik 404 yang sama.
- Respons checkout dan lookup memakai allowlist PublicPesananResource, tanpa
  nama, email atau ID internal. Respons admin tetap memuat identitas dan kode.
- `GET /pesanan/konfirmasi` membaca kode dari sesi checkout, tanpa kode di URL.
  Tidak ada sesi pesanan menghasilkan 404. `GET/POST /cek-pesanan` memakai form
  POST dengan CSRF. Semua tampilan tersebut memakai no-store dan no-referrer.
- Lookup API dan POST Blade dibatasi 30 permintaan/menit per IP. Kode berfungsi
  sebagai rahasia akses; simpan dengan aman. Endpoint GET API tetap membawa kode
  pada path, sehingga pengelola server perlu memperhatikan retensi access log.
- React `/cek-pesanan` menampilkan status, kategori, jumlah, total dan tanggal;
  checkout menampilkan kode dan tautan tracking. Navigasi Blade menyediakan cek.
- Service transaksi, aturan stok, kategori dan harga Fitur A dipertahankan.
  Tidak mengimpor batas pembelian, action key/idempotency, booking snapshot,
  activity log atau migration I/J. Dua request sah tetap membuat dua pesanan.

## Pengujian

Konfigurasi phpunit memaksa SQLite `:memory:` dan DB_URL kosong; TestCase menolak
koneksi lain sebelum migrasi. Tidak menjalankan migrate/seed terhadap database
sumber atau development. Tes A menyesuaikan redirect checkout publik dan keberadaan
route G; assertion stok/harga/kategori tetap dipertahankan. Rollback upgrade kini
mencakup empat migration additive A/G. OrderCodeMigrationTest memeriksa backfill,
unique constraint, preservasi data dan rollback khusus G.

Hasil aktual 18 Desember 2026:

| Pemeriksaan | Hasil |
| --- | --- |
| Composer install sesuai lockfile | Lulus, 117 paket; manifest/lockfile tetap |
| `php vendor/phpunit/phpunit/phpunit` | Lulus: 37 tests, 316 assertions, termasuk seluruh regresi A dan HapusKonser |
| `npm --prefix react ci --ignore-scripts --no-audit --no-fund` | Lulus |
| `npm --prefix react run build` | Lulus: Vite 8.3.8, 28 modules |
| `php artisan route:list --path=pesanan` | Lulus: 11 route pesanan terdaftar |
| `php vendor/bin/pint --dirty` | Lulus, format PHP diterapkan |
| `git diff --check` | Lulus |

Run pertama: 37 tes, 34 lulus, satu failure label dan dua error rollback.
Migration sumber diperbaiki dengan dropUnique sebelum dropColumn; ekspektasi
label tes menggunakan badge target ?Batal?. Run akhir seluruh suite lulus.
Build awal dan build akhir React lulus; tidak ada klaim tes browser.


## Batas pengujian dan penerapan

SQLite tidak membuktikan locking/concurrency MySQL. Browser interaktif dan tes
end-to-end React belum dijalankan; build tidak membuktikan seluruh interaksi UI.
Pembuatan kode memakai cek tabrakan lalu insert dengan unique index; tabrakan
sangat jarang tetap ditolak database, tanpa retry khusus collision. Kolom nullable
mengikuti sumber untuk kompatibilitas upgrade; insert SQL langsung yang melewati
model dapat menghasilkan NULL. Backfill sumber memakai pluck seluruh ID, sehingga
migrasi data sangat besar perlu evaluasi kapasitas.

Migration development belum dijalankan. Setelah review dan backup database,
operator dapat menerapkan `php artisan migrate`. Tidak dilakukan commit, push,
penambahan remote, perubahan identitas Git, atau perubahan project sumber.
Dokumen INTEGRASI_FITUR_A.md adalah catatan historis saat A saja diintegrasikan;
ketiadaan G di dokumen itu tidak menggambarkan branch integrasi G ini.
