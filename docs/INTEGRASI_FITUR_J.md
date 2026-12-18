# Integrasi Fitur J - Log Aktivitas Administrator

Target: `D:\kuliah\TA\TiketWar-Michael`, branch `fitur/log-aktivitas-admin`.
Baseline target: `ca119db` (merge Fitur I), working tree bersih sebelum integrasi.
Sumber dibaca saja: `D:\kuliah\Praktikum PAW\TA\TA_PAW_Kelompok1-main`,
snapshot `9823ee500be2c045aadfbb6e46184aeabe4148be`.

## Atribusi sumber

Implementasi sumber milik Kelompok 1 (Kelompok Dylan), Universitas Atma Jaya
Yogyakarta, repository `DylanAwikAwoka/TA_PAW_Kelompok1`. README sumber menugaskan
Fitur J kepada **Michael Lim** (230712366). Git sumber mencatat ActivityLogService
pada commit `5adf902`, author Michael Lim. Integrasi ini mempertahankan atribusi
tersebut dan tidak mengklaim ulang kepengarangan.

Diambil dari sumber: migration activity_logs beserta empat index, ActivityLog,
ActivityLogService, AdminCatalogService, ActivityLogController, Blade aktivitas,
TicketInventoryService, ActivityLogTest, dan ActivityMigrationTest. Hook pencatatan
PesananService dan controller katalog diadaptasi ke implementasi target.
ActivityLogFilterRequest dibuat mandiri sebagai FormRequest: aturan dan validasi
rentang diambil dari ActivityLogFilterRequest/ReportFilterRequest sumber tanpa
mengimpor fitur laporan lain. Tes disesuaikan ke route kategori dan kebijakan
akses API target; tambahan tes memeriksa index/rollback serta no-op kategori/promotor.

## Perubahan

- Migration additive `2026_12_14_000003_create_activity_logs_table.php`: actor ID
  nullable dengan FK nullOnDelete, snapshot nama admin, action, subject type/ID,
  deskripsi, metadata JSON dan created_at. Index created_at/id, user_id/created_at,
  action/created_at, serta subject_type/subject_id. Tidak membuat riwayat sintetis.
- Model menolak update/delete melalui event Eloquent, seluruh atribut guarded.
  Service menulis entri baru lewat forceFill; tidak ada endpoint mutasi log.
- AdminCatalogService menjalankan CRUD konser/promotor dengan lock dan transaksi.
  Controller Blade serta API konser menggunakannya. Penghapusan yang ditolak
  karena relasi pesanan/konser tetap menghasilkan pesan target dan tanpa log sukses.
- TicketInventoryService mencatat CRUD kategori; PesananService mencatat pembayaran
  dan pembatalan pending. Booking dan replay I tidak menghasilkan log admin.
- Log dan perubahan domain berada dalam transaksi yang sama. Kegagalan log
  menggagalkan perubahan domain dan stok. Retry transaksi tidak menyisakan log
  percobaan sebelumnya. Perubahan no-op dan transisi status berulang tidak dicatat.
- Actor berasal dari autentikasi, bukan input request. Metadata memakai allowlist;
  nama/email pelanggan, kode pesanan, password, token, action key, fingerprint,
  booking response, dan input request lain tidak disalin. Perubahan kontak promotor
  dan deskripsi konser hanya mencatat nama kolom yang berubah, tanpa nilainya.
- `GET /admin/activity-logs` bernama `activity-logs.index` memakai middleware web
  dan auth. Navigasi admin menampilkan Log Aktivitas. Halaman menampilkan actor,
  waktu WIB, jenis, subjek, dan deskripsi dengan escaping Blade.
- Filter tanggal valid Y-m-d, jenis aktivitas allowlist, pencarian literal hingga
  100 karakter (%, _ dan ! di-escape), pagination 20 entri, urutan created_at lalu
  ID descending. Filter tetap dibawa ke halaman berikutnya. Rentang terbalik dan
  input array ditolak; redirect validasi menuju URL bersih agar tidak berulang.
- Tanggal merupakan hari kalender Asia/Jakarta: awal inklusif dan akhir eksklusif
  pada tengah malam hari berikutnya, dikonversi ke UTC untuk query. Waktu tampil
  WIB tanpa mengubah penyimpanan UTC atau timezone global. Header private/no-store
  serta no-referrer diterapkan pada halaman log.

## Preservasi A, G, I

Alur booking target, limit konfigurasi, action key, canonical payload, fingerprint,
retry tabrakan kode dan snapshot replay tetap dipertahankan. Perubahan PesananService
hanya dependency log dan hook bayar/batal. Konfirmasi/guest tracking dan React tidak
diubah. Perhitungan harga dan agregat stok tetap dijalankan model/service A.

Tiga tes sebelumnya yang memastikan J belum ada kini memeriksa tabel J tersedia.
Tes upgrade baseline melakukan rollback enam migration additive A/G/I/J, bukan lima.
Tes replay menggunakan container untuk membangun instance PesananService karena kini
memerlukan ActivityLogService. Assertion perilaku booking/stok/harga tetap dipertahankan.
Kebijakan abilities API target dipertahankan; integrasi tidak mengimpor AdminAbilities
atau perubahan otorisasi lain dari sumber. Seperti baseline, user terautentikasi pada
aplikasi ini diperlakukan sebagai admin; tidak ditambahkan sistem role baru.

## Hasil pengujian aktual - 18 Desember 2026

`phpunit.xml` memaksa SQLite `:memory:`, DB_URL kosong, dan key testing.
`Tests\TestCase` menolak koneksi selain SQLite in-memory sebelum menjalankan migrasi.
ActivityMigrationTest hanya melakukan migrate:fresh pada koneksi terisolasi tersebut.
Tidak menjalankan migrasi/seeder pada database development atau sumber.

| Pemeriksaan | Hasil aktual |
| --- | --- |
| `php vendor/phpunit/phpunit/phpunit --filter Activity` | Lulus: 41 tests, 220 assertions |
| `php vendor/phpunit/phpunit/phpunit` | Lulus: 101 tests, 701 assertions, termasuk seluruh regresi A/G/I dan HapusKonser |
| `npm --prefix react run build` | Lulus: Vite 8.3.8, 29 modules |
| `php artisan route:list --path=activity-logs -v` | Satu route GET/HEAD, middleware web dan Authenticate |
| `php vendor/bin/pint --dirty` | Lulus, format PHP diterapkan |
| `git diff --check` | Lulus |

Tes mencakup 11 jenis aktivitas, actor/timestamp, penolakan operasi invalid/guest,
privasi payload, no-op, status berulang, sejarah setelah subjek/akun dihapus,
escaping HTML, akses read-only, filter/pagination, batas tanggal UTC/WIB,
rollback lima jenis operasi saat log gagal, retry deadlock sintetis, upgrade schema
13 ke 14 migration tanpa perubahan data lama, index, dan rollback khusus J.
Run awal integrasi 97 tests/673 assertions lulus. Setelah penambahan tes migration
dan no-op, run akhir seluruh suite 101 tests/701 assertions lulus.

## Keterbatasan dan penerapan

- SQLite memverifikasi perilaku transaksi/constraint dan rollback, tetapi tidak
  membuktikan locking/concurrency atau deadlock nyata MySQL. Tes MySqlActivityConcurrencyTest
  dan worker MySQL sumber tidak diimpor/dijalankan. Retry deadlock diuji secara sintetis.
- Browser interaktif dan end-to-end React belum diuji; render Blade diuji melalui
  HTTP feature tests dan build React lulus. Tampilan tidak disalin bersama tema
  sumber secara keseluruhan; filter memakai grid Bootstrap target.
- Read-only ditegakkan model dan routing aplikasi. Query builder, SQL langsung,
  operasi quiet/bypass event, atau akun database berhak tulis dapat melewatinya;
  ini bukan proteksi append-only pada tingkat database atau arsip tahan manipulasi.
- Pencatatan mencakup jalur service admin yang diintegrasikan. Mutasi SQL/model
  langsung di luar service tidak otomatis dicatat. Tidak ada backfill aktivitas lama.

Migration development belum dijalankan. Setelah review dan backup, operator dapat
menerapkan migration additive melalui `php artisan migrate`, login lalu membuka
Log Aktivitas. Tidak dilakukan commit, push, penambahan remote, perubahan identitas
Git, atau perubahan project sumber. Dokumen integrasi A/G/I tetap merupakan catatan
historis tahap sebelumnya; batasan ketiadaan J di sana tidak berlaku pada branch ini.
