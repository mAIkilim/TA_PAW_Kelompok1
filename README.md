# TiketWar

Platform penjualan tiket konser dengan antarmuka pelanggan React dan panel administrator Laravel Blade bertema **Midnight Violet**.

## Tentang Project

TiketWar dikembangkan untuk Tugas Akhir Praktikum Pemrograman Aplikasi Web (PAW), Kelompok 1, Universitas Atma Jaya Yogyakarta. Pelanggan dapat mencari konser, memilih kategori tiket, memesan tanpa akun, dan memantau status melalui kode pesanan.

## Demo Online

TiketWar telah di-deploy menggunakan Railway.

| Layanan | Link |
| --- | --- |
| Aplikasi Pelanggan (React) | [Buka TiketWar](https://tiketwar-customer-production.up.railway.app/) |
| Panel Administrator (Laravel) | [Login Admin](https://tiketwar-admin-production.up.railway.app/login) |
| REST API | [API Katalog Konser](https://tiketwar-admin-production.up.railway.app/api/konser) |

Aplikasi menggunakan database MySQL yang terhubung dengan backend Laravel di Railway.

## Fitur Utama

- Autentikasi administrator, validasi login, pembatasan percobaan, serta pencabutan token saat pergantian password.
- CRUD konser dan promotor.
- **A:** kategori tiket, harga per kategori, agregat stok, dan transaksi inventory.
- **I:** batas pembelian dari konfigurasi server, action key, dan idempotency agar pengiriman ulang tidak menggandakan pesanan. Batas pembelian maksimal 5 tiket per pesanan, berlaku pada Laravel Blade dan API.
- **G:** kode pesanan 12 karakter, konfirmasi dan guest tracking dengan respons publik tanpa identitas pelanggan.
- **J:** riwayat aktivitas admin atomik, penyaringan data sensitif, filter WIB, pencarian, dan pagination.
- Laporan penjualan terfilter yang konsisten pada Blade, API, dan ekspor PDF.

## Teknologi dan Arsitektur

Laravel **13.48.0** menyediakan routing, validasi, autentikasi, transaksi, dan REST API. React **19.3.1** dengan Vite **8.4.1** melayani pelanggan melalui API; Blade melayani halaman publik dan panel admin. MySQL/MariaDB menyimpan data domain. Sanctum mengamankan API admin melalui bearer token dan abilities, sementara DomPDF menghasilkan PDF.

Harga dan stok dihitung backend. Service transaksi mengunci data terkait sebelum memperbarui pesanan/inventory dan menyimpan log admin. React dan Blade menggunakan API/service yang sama; kode tracking hanya membuka ringkasan publik. Semua akun aplikasi adalah akun administrator; tidak tersedia registrasi publik.

## Prasyarat Instalasi

- PHP **8.4.1 atau lebih baru** sesuai dependency aktual `composer.lock` (diuji dengan PHP 8.5.4), Composer 2, serta ekstensi yang lolos `composer check-platform-reqs`, termasuk PDO MySQL dan SQLite untuk tes.
- Node.js **24** dan npm (diuji dengan Node 24.14.1). Vite pada lockfile menerima Node `^20.19.0 || >=22.12.0`.
- MySQL atau MariaDB; QA release dijalankan pada **MariaDB 10.4.32**. Siapkan database dan akun terpisah untuk aplikasi serta pengujian.
- Akses jaringan untuk instalasi dependency, Bootstrap/Bootstrap Icons CDN, dan foto ilustrasi Unsplash.

Gunakan `composer install` dan `npm ci`; pertahankan lockfile saat mereproduksi release.

## Cara Menjalankan Project

```sh
git clone https://github.com/mAIkilim/TA_PAW_Kelompok1.git
cd TA_PAW_Kelompok1
composer install
```

Salin `.env.example` menjadi `.env`. Atur `DB_CONNECTION`, host, port, nama database, dan akun database lokal yang sudah dibuat. Isi `ADMIN_NAME`, `ADMIN_EMAIL`, dan `ADMIN_PASSWORD` secara lokal untuk akun administrator; jangan masukkan credential ke Git.

```sh
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan serve --host=127.0.0.1 --port=8000
```

Seeder menyediakan data contoh dan admin dari environment. Jalankan seeder pada database baru/disposable, bukan untuk mereset data aktif. Jika konfigurasi admin kosong, AdminSeeder melewati pembuatan akun; tidak ada password bawaan.

Pada terminal lain:

```sh
npm --prefix react ci
npm --prefix react run dev
```

Buka React di `http://localhost:5173` dan Laravel di `http://127.0.0.1:8000`. Contoh konfigurasi frontend tersedia di [react/.env.example](react/.env.example). `VITE_API_BASE` mengatur alamat API publik, `VITE_LARAVEL_URL` mengatur navigasi admin, dan `LARAVEL_API_PROXY_TARGET` mengatur proxy dev/preview. Variabel `VITE_*` bersifat publik dan tidak boleh berisi rahasia.

## Dokumentasi API

Base lokal: `http://127.0.0.1:8000/api`.

| Endpoint | Akses dan fungsi |
| --- | --- |
| `GET /konser`, `GET /konser/{id}` | Katalog, kategori, harga, stok, dan batas pembelian |
| `POST /konser/{id}/pesanan` | Publik; memerlukan kategori, nama, email, jumlah, dan action key UUID |
| `GET /pesanan/cek/{kode}` | Ringkasan pesanan publik; kode diperlakukan sebagai rahasia akses |
| `POST /login`, `POST /logout` | Terbitkan/cabut bearer token admin |
| `GET /user` | Identitas akun terautentikasi |
| `GET /admin/pesanan` | Ability `pesanan:baca` |
| `GET /admin/laporan` | Ability `laporan:baca`; filter status/dari/sampai |
| `POST /konser`, `PUT/DELETE /konser/{id}` | Abilities `konser:buat`, `konser:ubah`, `konser:hapus` |
| `PATCH /pesanan/{id}/bayar`, `PATCH /pesanan/{id}/batal` | Abilities `pesanan:bayar`, `pesanan:batal` |

Token login berlaku satu jam. API memisahkan bearer token dari hak akses sesi browser. CRUD promotor/kategori dan log aktivitas tersedia melalui panel Blade; log tidak mempunyai API mutasi.

[Postman collection](docs/postman/TiketWar.postman_collection.json) dan [environment example](docs/postman/TiketWar-Local.postman_environment.json) menyediakan 33 request. Koleksi dibatasi ke instance QA disposable pada port **18081**; jangan arahkan ke database development/demo atau production. Runner [tests/run-postman.php](tests/run-postman.php) memverifikasi identitas instance dan membuat fixture/credential sementara. Prosedurnya ada di [panduan QA release](docs/RELEASE_QA.md).

## Pengujian

```sh
composer validate --strict
composer check-platform-reqs
composer audit --locked
php vendor/phpunit/phpunit/phpunit
npm --prefix react test
npm --prefix react run build
npm --prefix react audit
```

Tes default memakai SQLite in-memory. Guard menolak konfigurasi berbahaya sebelum migration. Untuk MariaDB disposable, gunakan `php tests/run-mysql.php` dengan koneksi QA eksplisit, bukan koneksi development; runner membuat schema acak beserta marker identitas dan membersihkan hanya schema yang dibuatnya. Panduan lengkap: [RELEASE_QA.md](docs/RELEASE_QA.md).

Hasil release 18 Desember 2026:

| Pemeriksaan | Hasil |
| --- | --- |
| PHPUnit SQLite | 161 lulus, 8 skipped khusus konkurensi MySQL; 1.208 assertions |
| PHPUnit MariaDB disposable | 169 lulus, 1.268 assertions, termasuk konkurensi multiproses |
| React tests | 12 lulus |
| Production build React | Lulus, 32 modules |
| Newman | 33 request dan 70 assertions lulus |
| HTTP integration | Laravel, Vite dev/preview, guest isolation dan CSRF lulus |
| Composer validate/platform/audit | Lulus; audit tanpa advisory atau abandoned package |
| React npm audit | 0 vulnerability |

Build container dan deployment berhasil dilakukan pada Railway. Pengujian menyeluruh terhadap responsivitas browser production belum didokumentasikan. Rincian pengujian tersedia pada [laporan final release](docs/FINAL_RELEASE_REPORT.md).

## Video Presentasi

[Video presentasi TiketWar](https://youtu.be/7Qhl-6louF8).

## Deployment

Konfigurasi Railway tersedia pada [deploy/README.md](deploy/README.md), dengan Dockerfile terpisah untuk Laravel/Apache dan React/Nginx. Gunakan repository root sebagai build context dan port 80; endpoint health Laravel `/up` dan React `/`. Atur `APP_ENV=production`, `APP_DEBUG=false`, APP_KEY, koneksi database, URL HTTPS, secure session cookie, CORS origin, serta konfigurasi admin melalui secret environment platform.

Build frontend membutuhkan `VITE_API_BASE` dan `VITE_LARAVEL_URL` publik. Migration/seeder tidak berjalan otomatis saat image build atau startup. Skrip `php deploy/initialize.php` hanya untuk operator setelah verifikasi target dan backup; guard membatasi host internal Railway dan database yang ditentukan. Seeding hanya diperbolehkan pada database baru yang kosong. Jangan menjalankan `migrate:fresh` pada production.

**Status:** Berhasil di-deploy pada Railway, 18 Desember 2026. Layanan Laravel, React, dan MySQL aktif. Database telah diinisialisasi menggunakan migration dan seeder.

## Anggota Kelompok

| Nama | NPM | Kontribusi |
| --- | --- | --- |
| Dylan Arya Immanuel Suhadi | 240712776 | Fitur A dan I |
| Michael Lim | 230712366 | Fitur G dan J |

## Atribusi

Basis aplikasi berasal dari kode praktikum PAW dan project Kelompok 1, dengan referensi finalisasi [DylanAwikAwoka/TA_PAW_Kelompok1](https://github.com/DylanAwikAwoka/TA_PAW_Kelompok1), snapshot `9823ee500be2c045aadfbb6e46184aeabe4148be`. Pembagian kontribusi kelompok dan author pada riwayat Git merupakan catatan berbeda yang dipertahankan.

Dokumentasi integrasi [A](docs/INTEGRASI_FITUR_A.md), [G](docs/INTEGRASI_FITUR_G.md), [I](docs/INTEGRASI_FITUR_I.md), [J](docs/INTEGRASI_FITUR_J.md), dan [UI](docs/INTEGRASI_UI_MIDNIGHT_VIOLET.md) mencatat atribusi serta verifikasi tiap tahap. Catatan tersebut bersifat historis; status release terbaru mengacu pada laporan final. Foto ilustrasi, Bootstrap, ikon, dan dependency tetap mengikuti atribusi/lisensi pemilik masing-masing. Tidak ditambahkan lisensi baru untuk repository ini.
