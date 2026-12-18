# QA final release

Panduan ini memakai instance database terpisah. Jangan menggunakan database development/demo atau production. Hasil release aktual ada di [FINAL_RELEASE_REPORT.md](FINAL_RELEASE_REPORT.md).

## SQLite dan frontend

```sh
composer install
composer validate --strict
composer check-platform-reqs --lock
composer audit --locked
php vendor/phpunit/phpunit/phpunit --do-not-cache-result
npm --prefix react ci
npm --prefix react test
npm --prefix react run build
npm --prefix react audit
```

Default phpunit memakai SQLite in-memory; APP_ENV, cache dan session testing dipaksa dan APP_KEY testing khusus diberikan. `DatabaseSafety` dijalankan sebelum trait migration; menolak configuration cache, DB_URL, read/write override, SQLite file, atau schema MySQL tanpa marker workspace/connection/token yang benar. Jangan memaksa force DB_CONNECTION pada phpunit.xml: hal itu akan menghalangi runner MySQL.

## MariaDB disposable di Windows

Siapkan executable MariaDB `mysql_install_db.exe`, `mysqld.exe`, `mysql.exe`, dan `mysqladmin.exe` pada PATH lokal. Contoh berikut membuat datadir baru dan server loopback terpisah, tanpa mengubah service MariaDB yang sudah berjalan. Pastikan port 13379 kosong sebelum memulai.

```powershell
$qaRoot = Join-Path ([IO.Path]::GetTempPath()) ('tiketwar-release-' + [guid]::NewGuid().ToString('N'))
$qaData = Join-Path $qaRoot 'data'
New-Item -ItemType Directory -Path $qaRoot | Out-Null
& mysql_install_db.exe "--datadir=$qaData" --port=13379 --silent
$qaServer = Start-Process (Get-Command mysqld.exe).Source -ArgumentList @('--no-defaults', "--datadir=$qaData", '--port=13379', '--bind-address=127.0.0.1', '--console') -WindowStyle Hidden -PassThru
$env:DB_CONNECTION = 'mysql'
$env:DB_HOST = '127.0.0.1'
$env:DB_PORT = '13379'
$env:DB_DATABASE = 'mysql'
$env:DB_USERNAME = 'root'
$env:DB_PASSWORD = ''
$env:DB_URL = ''
$env:APP_ENV = 'testing'
$env:APP_KEY = (php artisan key:generate --show)
$env:TIKETWAR_QA_MARIADB_DATADIR = $qaData
& mysql.exe --no-defaults --host=127.0.0.1 --port=13379 --user=root --execute='SELECT @@port, @@datadir, @@version, DATABASE();'
```

Verifikasi datadir dan port persis sesuai instance yang baru dibuat. Akun root tanpa password pada contoh hanya berlaku untuk instance disposable loopback baru tersebut; gunakan autentikasi sesuai kebijakan lokal jika diperlukan. Jangan menerapkan konfigurasi ini pada server aplikasi.

```powershell
php tests/run-mysql.php
```

Runner membuat schema baru `tiketwar_phase2_test_` dengan suffix acak, marker sementara dan token runtime. Child PHPUnit dan worker konkurensi memeriksa marker sebelum operasi schema. Runner hanya drop schema yang dibuatnya sendiri. Tes migration menggunakan rebuild fixture tersendiri karena DDL MariaDB melakukan implicit commit; transaksi tes tidak dipakai untuk membungkus perubahan schema tersebut.

## Postman/Newman dan HTTP integration

Port 18081 harus kosong. Runner memeriksa host/port/datadir MariaDB, membuat schema baru `tiketwar_http_test_` dan fixture sintetis, menyalakan HTTP test server pada loopback, lalu memverifikasi nonce/schema melalui test-only router sebelum request koleksi. Router identity tidak ditambahkan pada routing aplikasi production.

Install Newman pada direktori tool sementara, bukan sebagai dependency aplikasi:

```powershell
$qaTools = Join-Path $qaRoot 'tools'
npm install --prefix $qaTools --no-save --package-lock=false newman@6.2.3
$env:TIKETWAR_NEWMAN_JS = Join-Path $qaTools 'node_modules/newman/bin/newman.js'
$env:TIKETWAR_RUN_HTTP_SMOKE = '1'
php tests/run-postman.php
```

Koleksi lengkap menjalankan 33 request dan 70 assertions. Secret environment example kosong; admin password/token/receipt dibuat sementara dan dihapus saat cleanup. Script juga dapat menjalankan `tests/http-smoke.mjs` pada port 18000/15173/14173 untuk memeriksa Laravel, proxy Vite dev/preview, guest isolation, dan CSRF tanpa browser. Script menolak dipanggil tanpa nama schema disposable dan penanda yang cocok.

Validasi statis route/schema/script Postman (tidak mengirim request):

```powershell
php artisan route:list --json --path=api | node tests/validate-postman.mjs
```

Setelah semua proses QA berhenti dan schema sementara sudah dihapus, verifikasi identitas MariaDB sekali lagi, lalu hentikan hanya instance yang dibuat pada langkah ini:

```powershell
& mysqladmin.exe --no-defaults --host=127.0.0.1 --port=13379 --user=root shutdown
```

Datadir fixture dapat diarsipkan lokal atau dibersihkan setelah memastikan path berada di direktori QA acak tersebut. Jangan menggunakan wildcard penghapusan terhadap direktori database lain. Tutup terminal QA atau bersihkan variabel environment testing sebelum menjalankan aplikasi biasa.

## Batas hasil

HTTP smoke bukan browser acceptance. Pengujian viewport 360/390/768/1280/1920, tampilan PDF secara manual, dan container build tetap memerlukan lingkungan browser/Docker yang tersedia. `docker info` gagal pada release ini karena daemon tidak berjalan; tidak dilakukan deploy atau request production.
