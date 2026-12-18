# Integrasi Fitur I: pembatasan pembelian dan durable idempotency

Branch: `fitur/pembatasan-pembelian`.
Baseline target sebelum integrasi: `27435a3b32c561a2e983c5520ede3a8649a459b6`.
Sumber dibaca dari `D:\kuliah\Praktikum PAW\TA\TA_PAW_Kelompok1-main`,
snapshot `9823ee500be2c045aadfbb6e46184aeabe4148be`.
Perubahan dipindahkan per file terkait, bukan menyalin seluruh project.

## Atribusi sumber

Implementasi asli milik Kelompok 1 (Kelompok Dylan), Universitas Atma Jaya Yogyakarta,
repository `DylanAwikAwoka/TA_PAW_Kelompok1`. README sumber menugaskan Fitur A dan I
kepada **Dylan Arya Immanuel Suhadi**, serta G dan J kepada **Michael Lim**.
Riwayat Git sumber memperkenalkan `BookingAction` pada commit `5adf902`, author
**Michael Lim**. Penugasan kelompok dan author commit dicatat terpisah, tanpa
mengubah kepengarangan atau mengklaim implementasi asli sebagai karya integrator.

Diambil dari sumber: config TiketWar, PesananRequest, BookingAction, BookingRateLimit,
migration idempotency, logika booking/replay/retry PesananService, Blade pemesanan
serta conflict, logika checkout React, helper booking dan tes I.
Integrasi melepas dependency ActivityLogService; tes tambahan memverifikasi hasil port.
Helper storage diperbaiki sedikit agar penolakan akses properti sessionStorage sendiri
juga tertangani. Tidak mengubah project sumber.

## Perubahan dan kontrak

- `config/tiketwar.php`: batas lima tiket **per pesanan**, bukan kuota kumulatif pembeli.
- Kedua controller checkout memakai `PesananRequest`. Aturan input dibagi melalui
  BookingAction agar pemanggilan langsung service juga tervalidasi. Validasi struktur
  jumlah dilakukan di request; pemeriksaan batas config dilakukan service **setelah
  lookup replay**, sesuai final. Menaruh max sebelum replay akan merusak pemulihan
  pesanan sah ketika kebijakan berubah.
- Migration additive menambah `booking_key_hash` unik, `booking_fingerprint` dan
  `booking_response`. Ketiganya nullable untuk pesanan historis; kode, status,
  harga dan total historis tidak ditulis ulang. Field internal disembunyikan model.
- Key wajib UUID v4 melalui `action_key` atau header `Idempotency-Key`. Jika keduanya
  ada, nilainya harus sama. Canonical payload menormalkan tipe integer, trim nama,
  lowercase email/key; fingerprint memakai HMAC dengan key aksi. Raw key tidak disimpan
  ke database, hanya hash SHA-256-nya.
- Transaksi booking mengunci konser lalu kategori, memeriksa stok dan harga server,
  menyimpan pesanan, mengurangi stok kategori/agregat A, lalu menyimpan snapshot publik G
  dalam transaksi yang sama. Kegagalan membatalkan seluruh mutasi.
- Retry identik mengembalikan kode dan snapshot yang tersimpan dengan HTTP 201 tanpa
  pesanan atau potongan stok tambahan. Snapshot API tetap sama meski status, harga,
  stok atau kebijakan berubah. Lookup G tetap membaca status terkini.
- Payload berbeda dengan key terpakai menghasilkan HTTP 409, tanpa membocorkan kode
  pesanan sebelumnya. Key berbeda menyatakan pembelian baru yang disengaja.
- Sesuai final, unique-constraint collision dicoba ulang maksimal tiga percobaan.
  Collision hash yang sudah berhasil dibuat diambil sebagai replay/conflict; collision
  kode pesanan membuat instance baru dengan kode baru. Setelah tiga kegagalan,
  exception diteruskan dengan transaksi sudah rollback.
- Middleware BookingRateLimit terpasang hanya pada POST booking web/API: 20 request
  baru per menit per IP, dengan budget terpisah 60 replay identik per menit. Ketika
  budget request baru habis, payload berbeda/key baru mendapat 429; replay identik
  tetap bisa dipulihkan selama budget replay tersedia. 409 berlaku saat request lolos limiter.
- Blade mempertahankan key setelah validation error, menampilkan batas config dan
  batas stok kategori, menonaktifkan submit selama pengiriman dan menyediakan halaman
  conflict. Layout target kini merender stack scripts agar proteksi client berjalan.
- React memakai ref untuk mencegah submission bersamaan, payload immutable saat retry,
  serta mempertahankan key setelah network error/response tidak valid. Replay memuat
  stok terbaru dari server, sehingga tidak mengurangi stok lokal untuk kedua kalinya.
- Session storage hanya menyimpan key, state dan whitelist receipt publik. Nama,
  email, payload form dan ID internal tidak dipersist. Pending checkout setelah reload
  meminta pengguna mengisi ulang payload yang sama. Akses storage ditolak/kuota penuh
  ditangani; key saat itu tetap di memori, tetapi tidak dapat dijamin bertahan reload
  ketika browser menolak penyimpanan. Tidak menggunakan localStorage.

## Pelestarian A/G dan pengecualian J

CRUD kategori, model/relasi A, stok per kategori, pembayaran/pembatalan, seeder,
konfirmasi tamu, pencarian kode dan resource minimal G dipertahankan.
Tidak menambahkan model/service/controller/routes/migration Activity Log.
Tes memastikan tabel `activity_logs` tidak ada.

Fixture regresi A/G diberi action key sesuai kontrak baru. Dua ekspektasi historis
(tanpa batas dan tanpa replay) disesuaikan; pemeriksaan privasi, harga, stok dan
tracking tetap dijalankan. Tes rollback baseline kini menghitung lima migration A/G/I.
Dokumen integrasi A/G merupakan catatan historis tahap masing-masing; kontrak terbaru
untuk booking dijelaskan dalam dokumen ini.

## Hasil pengujian aktual, 18 Desember 2026

Seluruh tes database menggunakan SQLite `:memory:` sesuai phpunit.xml. Guard pada
Tests\TestCase menolak koneksi di luar database tersebut sebelum RefreshDatabase.
Tidak menjalankan migrate/seeder pada database development maupun database sumber.

| Pemeriksaan | Hasil aktual |
| --- | --- |
| Baseline sebelum integrasi | 37 tes A/G lulus, 316 assertions |
| Seluruh backend: `php vendor/phpunit/phpunit/phpunit` | **60 tes lulus, 481 assertions**, tanpa skip |
| Regresi seluruh kelas tes A/G (filter KategoriTiket, InventoryConsistency, HapusKonser, PublicOrder, OrderCodeMigration) | **37 tes lulus, 316 assertions** |
| `node --test --test-isolation=none react/tests/booking.test.mjs` | **9 tes lulus** |
| `npm --prefix react run build` | Lulus, Vite 8.3.8, 29 modules |
| `php artisan route:list --path=pesan -vv` | BookingRateLimit terpasang di POST web/API; route G/admin dipertahankan |
| Pint pada file PHP integrasi | Diterapkan |
| `git diff --check` | Lulus |

Cakupan backend I: batas 5 diterima/6 ditolak tanpa stok berkurang, batas berasal
config, jumlah invalid, header/body key, canonical retry, conflict lintas payload dan
konser, key baru, snapshot setelah perubahan harga/status/kebijakan, rollback sesudah
potongan stok, constraint hash unik, rate-limit replay, double submit Blade, pemulihan
setelah service/session/cache baru, collision kode sukses pada percobaan ketiga dan
collision yang menghabiskan tiga percobaan, snapshot hilang yang ditolak aman,
serta upgrade/rollback schema dengan preservasi data lama.

Tes JavaScript mencakup batas policy/stok, immutable retry, key lintas reload,
whitelist storage, response hilang, status 422/409, malformed response, akses storage
ditolak dan quota failure. Runner Node biasa sempat gagal `spawn EPERM` pada sandbox;
mode `--test-isolation=none` berhasil menjalankan seluruh sembilan tes.

## Batas pengujian

SQLite tidak membuktikan perilaku locking/race MySQL antarkoneksi. Uji konkurensi
MySQL multiproses dan interaksi browser end-to-end belum dijalankan. Tes JS memeriksa
helper/transport, bukan klik ganda nyata pada komponen DOM. Replay diverifikasi dari
record database setelah service/session/cache baru; restart proses/server sungguhan
belum disimulasikan. Build membuktikan kompilasi React, bukan validasi visual browser.
Tidak menyalin runner MySQL sumber yang memerlukan perubahan guard SQLite target.

## Penggunaan

Sesudah review dan penyiapan backup database target, jalankan `php artisan migrate`
untuk menambah kolom idempotency. Perintah itu belum dijalankan pada database aktif.
Form Blade/React otomatis menyediakan key. Klien API perlu menyediakan UUID v4:

```json
{
  "action_key": "9f33ec7d-452f-4a35-b26c-89c6a7c3d30e",
  "ticket_type_id": 1,
  "nama_pemesan": "Pemesan Uji",
  "email": "pemesan@example.test",
  "jumlah": 2
}
```

Kirim ulang key dan payload yang sama jika hasil belum diketahui. Gunakan key baru
hanya untuk pembelian baru yang disengaja. API klien lama tanpa key sekarang mendapat
422, sesuai kontrak final. Aktivasi deployment perlu menerapkan migration sebelum
menjalankan kode baru.

Perubahan dibiarkan pada working tree branch target. Tidak menambah remote,
mengubah identitas Git, commit atau push.
