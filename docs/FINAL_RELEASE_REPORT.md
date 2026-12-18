# Final Release Integration - TiketWar

Tanggal QA: 18 Desember 2026. Branch: `chore/finalization`.
Baseline target: `2200171cf5c84360611aa5d381dd1405eb194b62`.
Sumber: final project Kelompok 1, snapshot `9823ee500be2c045aadfbb6e46184aeabe4148be`.
Laporan ini merupakan status target terbaru; laporan tahap integrasi sebelumnya dan
arsip sumber tetap dipertahankan sebagai catatan historis.

## Ringkasan hasil

Seluruh tracked files sumber diperiksa. Bagian release yang belum tersedia telah
diintegrasikan: autentikasi/abilities, pemisahan bearer/session, validasi keamanan,
laporan terfilter bersama PDF/API, dependency lockfile, konfigurasi Railway,
Postman, guard database, dan tes konkurensi/regresi. A/G/I/J serta UI Midnight Violet
tetap ada. README disusun ulang untuk pengumpulan dengan 12 bagian yang diminta.

Aplikasi lulus automated QA pada SQLite dan MariaDB disposable. Konfigurasi
production tersedia, tetapi belum ada bukti build image atau deployment Railway
pada release ini. Browser acceptance/responsive belum dapat dijalankan. Tidak ada
commit, push, merge, perubahan remote/identitas Git, atau deployment.

## Perbandingan sumber dan seluruh perubahan file

[RELEASE_SOURCE_COMPARISON.json](RELEASE_SOURCE_COMPARISON.json) mencatat semua
207 tracked files sumber, hash source/target, status byte/normalisasi line ending,
serta alasan setiap perbedaan tersisa. Perbandingan awal: 42 file hilang, 45 berbeda
setelah normalisasi CRLF/LF, dan 12 tracked files khusus target. Seluruh file sumber
kini tersedia: 142 sama setelah normalisasi line ending dan 65 berbeda disengaja
(termasuk format Pint serta banner arsip). Tidak ada file sumber yang hilang.

[RELEASE_FILES.json](RELEASE_FILES.json) memuat seluruh file berubah/baru relatif
baseline target. Dependency/vendor/generated assets tidak dimasukkan ke manifest.
Sumber berstatus Git bersih pada akhir pemeriksaan. Tidak ada migration historis
yang diubah pada finalisasi ini.

Perubahan fungsional:

| Area | File utama dan hasil |
| --- | --- |
| Autentikasi | AuthController, AkunController, Api/TokenController, LoginRequest, AuthInput; input string/ukuran password aman, session regeneration, token satu jam dan pencabutan token/session lain saat ganti password |
| Otorisasi API | AdminApiAuthentication, AdminAbilities, bootstrap/app.php, routes/api.php; abilities per aksi, bearer eksplisit tidak mewarisi privilege browser, stateful browser tetap dilindungi CSRF |
| Keamanan konfigurasi | AppServiceProvider, config/cors.php, .env.example, .gitignore; throttle login IP/account dengan normalisasi input, allowlist origin dan pengecualian secret/cache/backup |
| Katalog | Controller konser Blade/API memvalidasi kota; aturan target yang melarang input stok langsung dan eager loading kategori tetap dipertahankan |
| Laporan | SalesReport, ReportFilterRequest, kedua LaporanController, Blade laporan; status/tanggal tervalidasi, ringkasan/tabel/API/PDF memakai dataset filter yang sama |
| Aktivitas | ActivityLogFilterRequest memakai validator rentang laporan yang kini tersedia; log atomik dan allowlist metadata J dipertahankan |
| UI | Midnight Violet dipertahankan; teks laporan kembali sesuai sumber karena ringkasan kini terfilter. Kategori checkout diurutkan menurut nama |
| Dependency | composer.lock dan react/package-lock.json sama dengan sumber; install bersih sesuai lockfile, tanpa update dependency sembarang |
| Deployment | .dockerignore, Dockerfile admin/customer, Apache/Nginx dan initialize.php; tidak menjalankan migration/seeder saat build/startup |
| QA | Test keamanan/API/laporan/database guard/upgrade/konkurensi, worker multiproses, Postman collection/environment, runner Newman dan HTTP smoke dengan verifikasi instance |
| Dokumentasi | README profesional, panduan QA release, laporan/manifest/perbandingan, serta arsip teknis sumber dengan banner provenance |

## Perbedaan disengaja terhadap final source

Daftar per-file lengkap ada dalam JSON perbandingan. Kelompok alasan:

- Migration kode pesanan target tetap menghapus unique index sebelum drop kolom.
  Ini perbaikan kompatibilitas rollback SQLite yang sudah diuji pada integrasi G;
  tidak ditimpa versi sumber dan tidak diubah lagi pada finalisasi ini.
- Route kategori target `/konser/{konser}/jenis-tiket` tetap didukung melalui named
  routes. Sumber memakai `/jenis`. Tes impor menyesuaikan path, bukan menghapus
  endpoint target yang sudah berfungsi. Auth session kini ditambahkan seperti sumber.
- `sisa` tetap prohibited pada input metadata konser Blade/API; stok hanya melalui
  kategori. Eager loading kategori/konser pada respons target dipertahankan untuk
  menghindari pengurangan data respons dan query tambahan. Validasi kota diperketat.
- Helper booking React target tetap tahan terhadap akses sessionStorage yang
  ditolak. Dua tes tambahan storage target dipertahankan. File CSS hanya berbeda
  whitespace EOF, package.json hanya urutan script, tanpa perubahan UI sumber.
- Tes tambahan A/G/I/J/UI target tetap tersedia. Tes migrasi target diperbaiki agar
  tidak bergantung pada transaksi untuk DDL MariaDB: database dibangun ulang hanya
  setelah guard memverifikasi disposable target. Pesan error unik tidak lagi
  diperiksa berdasarkan teks SQLite, melainkan kelas UniqueConstraintViolationException.
- Tes lama disesuaikan dengan abilities dan guard web eksplisit. Tes API otorisasi
  baru tetap memeriksa kegagalan privilege, bukan menonaktifkan middleware.
  Dua nama metode source PublicOrderTest memiliki cakupan ekuivalen pada tes
  confirmation target dan BookingIntegrationTest (guest replay/conflict), sehingga
  tidak diduplikasi hanya demi nama metode yang sama.
- PHPUnit memberikan APP_KEY testing khusus dan tetap mendukung override koneksi
  runner MySQL yang wajib lolos DatabaseSafety. Key testing publik ini bukan
  credential aplikasi. Tidak membaca/menyalin APP_KEY development ke repository.
- Port Postman berubah dari 8001 menjadi 18081 karena 8001 sudah dipakai. Tidak ada
  request yang dikirim ke instance 8001. Runner baru memeriksa port/datadir MariaDB
  terisolasi, membuat schema baru, dan memverifikasi HTTP nonce/schema sebelum Newman.
- HTTP smoke source yang dapat memakai database lokal kini fail-closed: hanya
  menerima schema disposable dari runner, memverifikasi nonce server dan membatasi
  penantian cleanup child process. Server QA memakai proc_open/proc_terminate native
  agar cleanup tidak bergantung pada taskkill/WMI di Windows terbatas.
- README target ditulis ulang. Dokumen integrasi lama tidak dihapus atau ditulis
  ulang. Arsip sumber diberi banner agar hasil/URL/prosedur historis tidak dianggap
  bukti release ini. catatan-praktikum target tetap dipertahankan.
- Sisa perbedaan PHP lainnya berupa format Pint, import/FQCN, nama variabel dan
  susunan kode setara; bukan fitur source yang dihilangkan.

## Hasil QA aktual

PHP 8.5.4, Node 24.14.1, MariaDB 10.4.32; dependency terpasang Laravel 13.48.0,
React 19.3.1, Vite 8.4.1. Composer lock berisi 117 paket termasuk dev.

| Pemeriksaan | Hasil aktual |
| --- | --- |
| Composer install sesuai lockfile sumber | Lulus; dependency backend tersinkron |
| composer validate --strict | Lulus |
| composer check-platform-reqs dan --lock | Lulus pada PHP 8.5.4 |
| composer audit --locked --format=json | 0 advisories, 0 abandoned packages |
| PHPUnit SQLite | 169 tests: 161 lulus, 8 skipped khusus konkurensi MySQL; 1.208 assertions |
| PHPUnit MariaDB disposable | 169 lulus, 1.268 assertions, termasuk multi-process booking/admin races |
| npm --prefix react ci | Lulus, lockfile dipertahankan |
| React tests | 12 lulus, 0 gagal |
| Production build React | Lulus: Vite 8.4.1, 32 modules; CSS 50.56 kB, JS 292.23 kB |
| React npm audit | 0 vulnerabilities |
| Newman 6.2.3, seluruh collection | 33 requests, 70 assertions, 0 failed |
| Static Postman validator | 33 requests cocok dengan route target, 37 script compile, secret defaults kosong |
| Real HTTP smoke | Lulus: Laravel, Vite dev/preview proxy, Blade publik, guest isolation dan penolakan missing CSRF |
| PHP syntax pada file executable berubah/baru | 45 files, 0 error |
| Pint | Diterapkan pada PHP integrasi |
| Local Markdown links | 18 Markdown, 0 broken local links; JSON tervalidasi |
| git diff --check | Lulus |
| Browser acceptance/responsive | Tidak dijalankan; browser access host unavailable |
| Docker build / Railway deployment | Tidak dijalankan; Docker daemon tidak berjalan dan deployment tidak diotorisasi |

### Isolasi dan identitas

MariaDB dibuat dengan datadir baru di direktori temporary acak dan bind loopback
port 13379. Sebelum QA, `SELECT @@port, @@datadir, @@version, DATABASE()` diverifikasi
terhadap instance baru. PHPUnit MySQL menggunakan schema acak
`tiketwar_phase2_test_` dengan marker workspace/identity/token; schema dihapus oleh
runner hanya jika cocok dengan identitas miliknya.

Newman menggunakan schema berbeda `tiketwar_http_test_`, HTTP port 18081 dan nonce
router test-only. HTTP smoke memakai 18000/15173/14173 yang dicek kosong sebelum
start. Credential, token, kode pesanan dan fixture bersifat sintetis, dibuat runtime
dan tidak dicommit. Semua schema QA dibersihkan; instance QA dihentikan sesudah
verifikasi akhir. Tidak mengakses/menghapus schema development/demo.

### Kegagalan sementara yang diselesaikan

- Composer audit awal dan instalasi Newman awal terhalang proxy/offline cache.
  Proses QA diulang dengan proxy proses dinonaktifkan dan cache lokal QA; audit
  serta Newman kemudian berhasil. Konfigurasi proxy global tidak diubah.
- Run awal SQLite: dua tes target perlu abilities/guard web yang kini eksplisit.
  Middleware tidak dilemahkan; fixture tes diperbaiki.
- Run MariaDB awal sempat berimpitan dengan pemasangan dependency, menghasilkan
  error vendor sementara. Sesudah install selesai, run diulang. Tes upgrade target
  juga harus membersihkan schema disposable sebelum baseline migration, dan tes
  constraint unik perlu exception yang portable. Hasil akhir seluruh MariaDB lulus.
- HTTP smoke awal gagal memulai Vite sebelum dependency frontend disinkronkan dan
  cleanup proses Windows sempat tertahan. Node/Vite diinstall ulang dari lockfile,
  runner cleanup disesuaikan, dan run akhir Newman plus smoke selesai normal.
  Tidak ada proses aplikasi milik pengguna yang dihentikan.

## Secret dan repository hygiene

Pemeriksaan mencakup seluruh tracked dan calon file release, tanpa menampilkan
nilai rahasia. Pola private key, AWS access key, GitHub token dan URL bercredential
diperiksa. Satu kecocokan URL credential merupakan fixture negatif
`react/tests/config.test.mjs` pada domain example.test; bukan rahasia nyata.
Environment Postman field secret seluruhnya kosong dan .env.example tidak memuat
credential aplikasi. Tidak ada file .env aktual, database dump, vendor, node_modules,
generated dist, QA token/environment, atau cache yang masuk daftar perubahan.

Pemeriksaan ini bukan bukti matematis bahwa semua kemungkinan secret tidak ada,
dan tidak mencakup penghapusan/penulisan ulang riwayat Git lama. Metadata lisensi
Composer yang sudah ada tidak diubah; tidak ditambahkan lisensi repository baru.

## Kesiapan dan blocker

Kode, README, API collection, laporan PDF, automated regression serta konfigurasi
release siap ditinjau untuk pengumpulan. Masih ada gate yang belum terbukti:

1. Browser acceptance dan viewport 360/390/768/1280/1920. CUA melaporkan daftar
   browser kosong dan `The browser access host is unavailable`. HTTP/render tests
   tidak membuktikan visual parity, overflow, atau seluruh interaksi browser.
2. Build image admin/customer dan smoke deployment Railway. Docker Desktop CLI
   tersedia, tetapi Linux engine pipe tidak ada/daemon berhenti. Tidak ada URL
   production yang diuji atau dinyatakan aktif. Konfigurasi ditinjau secara statis.
3. Review manual tampilan PDF serta pemuatan aset eksternal CDN/Unsplash di browser.

Prosedur reproduksi ada di [RELEASE_QA.md](RELEASE_QA.md) dan deployment di
[deploy/README.md](../deploy/README.md). Arsip deployment sumber bukan bukti deploy
baru. Tidak menjalankan initialize.php terhadap Railway atau database pengguna.

## Atribusi

Basis kode dari praktikum PAW dan project final Kelompok 1 UAJY,
`DylanAwikAwoka/TA_PAW_Kelompok1`. Pembagian kontribusi: Dylan Arya Immanuel Suhadi
(240712776), A/I; Michael Lim (230712366), G/J, UI dan finalisasi. Riwayat source
mencatat initial `5adf902` serta finalisasi UI/security `293ebe2` oleh Michael Lim.
Pembagian tugas dan author commit dipertahankan sebagai catatan yang berbeda.
Implementasi integrasi tidak mengklaim ulang kepengarangan sumber/aset pihak ketiga.
