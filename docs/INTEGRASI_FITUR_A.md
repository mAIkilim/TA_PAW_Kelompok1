# Integrasi Fitur A: kategori tiket dan inventory

Branch target: `fitur/kategori-tiket`. Integrasi selektif dari
`D:\kuliah\Praktikum PAW\TA\TA_PAW_Kelompok1-main`, snapshot Git
`9823ee500be2c045aadfbb6e46184aeabe4148be`.

## Atribusi

Implementasi asli milik Kelompok 1 (Kelompok Dylan), Universitas Atma Jaya Yogyakarta,
repository `DylanAwikAwoka/TA_PAW_Kelompok1`. README sumber menugaskan Fitur A
kepada **Dylan Arya Immanuel Suhadi**. Riwayat Git sumber mencatat introduksi
`TicketType` dan `TicketInventoryService` pada commit `5adf902`, author **Michael Lim**.
Pembagian tugas kelompok dan author commit adalah dua catatan berbeda; integrasi ini
tidak mengubah atau mengklaim ulang kepengarangan tersebut. Model, migration,
inventory service, kategori controller/Blade, seeder, resource serta tes kategori dan
inventory diambil dari sumber; service pesanan dan UI checkout diadaptasi untuk basis target.
Tes integrasi tambahan dibuat untuk memverifikasi hasil port.

## Perubahan

- Tiga migration additive: tabel `ticket_types`, referensi pesanan dan backfill
  Reguler untuk konser lama, serta FK RESTRICT dengan preflight riwayat.
  Harga satuan dan total pesanan historis dipertahankan.
- Relasi konser-kategori-pesanan; stok kategori sebagai sumber dan stok konser
  sebagai agregat. Harga katalog minimum kategori tersedia, lalu minimum semua
  kategori ketika habis. Konser baru mulai tanpa kategori dengan stok nol.
- CRUD kategori melalui Blade admin, validasi harga/stok nonnegatif, serta larangan
  penghapusan kategori yang pernah dipakai pesanan.
- Service transaksi bersama untuk Blade/API: lock konser lalu kategori/pesanan,
  harga dihitung server, stok berkurang pada kategori terpilih, pembatalan pending
  memulihkan sekali, pesanan lunas tidak dapat dibatalkan.
- Metadata konser tidak menerima input stok; pengelolaan stok lewat kategori.
- API konser menampilkan `ticket_types`, harga katalog dan agregat stok. API pesanan
  menerima `ticket_type_id`, mengembalikan kategori dan harga/total historis.
  Endpoint API lama dipertahankan; sumber tidak memiliki API CRUD kategori.
- Blade detail, form pemesanan, daftar pesanan dan tautan kelola kategori disesuaikan.
  React checkout memilih kategori, menampilkan harga/stok/total dan mengirim ID kategori.
- Seeder sumber menyediakan 5 konser, 10 kategori dan 6 pesanan sintetis.

## Pemisahan I, G, J

Tidak mengimpor konfigurasi batas lima, action key/idempotency, kode tracking,
confirmation/lookup publik, activity log, middleware atau tabel fitur tersebut.
Pemesanan tidak membutuhkan action key dan boleh lebih dari lima sepanjang stok cukup.
Alur redirect pemesanan Blade target tetap ke daftar pesanan admin yang membutuhkan login;
confirmation/tracking publik adalah lingkup G, sehingga belum tersedia pada branch ini.

## Pengujian

`phpunit.xml` memaksa SQLite `:memory:`, DB_URL kosong dan APP_KEY khusus tes.
`Tests\TestCase` menolak koneksi selain SQLite in-memory sebelum RefreshDatabase.
Tidak menjalankan migration/seeder terhadap database development atau sumber.

Hasil aktual 18 Desember 2026:

| Pemeriksaan | Hasil |
| --- | --- |
| `composer install --no-interaction --prefer-dist --no-progress` | Lulus, dependency sesuai composer.lock |
| `php vendor/phpunit/phpunit/phpunit` | Lulus: 26 tests, 163 assertions (termasuk 2 regresi HapusKonser) |
| `npm --prefix react ci --offline=false --include=optional --ignore-scripts --no-audit --no-fund` | Lulus; manifest/lockfile tidak diubah |
| `npm --prefix react run build` | Lulus, Vite 8.3.8, 26 modules |
| `php artisan route:list --path=jenis-tiket` | Empat route CRUD terdaftar, middleware auth dari grup admin |
| Pint pada file PHP integrasi | Diterapkan |
| `git diff --check` | Lulus |

Tes meliputi stok kategori terpilih, stok kurang/kategori silang/tanpa kategori,
harga/status dari server, bayar dan penolakan batal pesanan lunas, pembatalan berulang,
FK RESTRICT, CRUD kategori, validasi negatif, stale model, rollback transaksi,
harga katalog saat tersedia/habis/kosong, render Blade, seeder, upgrade schema baseline,
backfill kategori Reguler, rollback tiga migration A dan preservasi harga historis.
Tes independensi memesan enam tiket tanpa action key dan memastikan schema/routes I/G/J tidak ada.

Instalasi React pertama sempat gagal build karena optional native binding Windows
belum tersedia. Setelah dependency tersebut tersedia dan instalasi ulang via `npm ci`
dengan lockfile asli, build akhir lulus. Generated assets tetap diabaikan Git.

SQLite memverifikasi transaksi, constraint dan perilaku aplikasi, tetapi tidak
membuktikan locking/concurrency MySQL. Uji browser interaktif dan uji konkurensi MySQL
belum dijalankan; tidak ada klaim bahwa keduanya lulus.

## Penggunaan

Setelah meninjau perubahan dan menyiapkan database target beserta backup, terapkan
migration additive dengan `php artisan migrate`. Perintah ini tidak dijalankan pada
database development selama integrasi. Login admin, buka Daftar Konser, lalu
**Kategori Tiket** untuk membuat/mengubah harga dan stok. Konser baru tanpa kategori
belum dapat dipesan. Seeder ditujukan untuk database baru; jangan seed ulang data aktif.

Contoh body `POST /api/konser/{konser}/pesanan`:

```json
{
  "ticket_type_id": 1,
  "nama_pemesan": "Pemesan Uji",
  "email": "pemesan@example.test",
  "jumlah": 2
}
```

Status, harga satuan dan total ditentukan server. Pembayaran/pembatalan tetap
menggunakan endpoint admin target yang dilindungi Sanctum.

Seluruh perubahan berada pada working tree branch target; tidak dilakukan commit,
push, penambahan remote atau perubahan identitas Git. Project sumber dibaca saja.

