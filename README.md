# TiketWar

Aplikasi pemesanan tiket konser berbasis Laravel (Blade dan REST API) serta React.
Snapshot ini merupakan versi dasar sebelum pengembangan fitur tambahan tugas akhir.

## Menjalankan secara lokal

Siapkan PHP 8.4.1 atau lebih baru sesuai dependency lockfile, Composer, Node.js yang kompatibel dengan Vite (20.19+ pada seri 20 atau 22.12+), serta MySQL. Gunakan database lokal baru dan kosong.

```powershell
composer install
Copy-Item .env.example .env
```

Isi konfigurasi database serta `ADMIN_EMAIL` dan `ADMIN_PASSWORD` di `.env`. Jangan publikasikan `.env`.

```powershell
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Pada terminal terpisah:

```powershell
npm --prefix react ci
npm --prefix react run dev
```

- Laravel (Blade dan API): http://127.0.0.1:8000
- React: http://localhost:5173


## Integrasi Fitur A

Kategori tiket dan inventory telah diintegrasikan secara selektif. Lihat
[catatan integrasi, atribusi dan pengujian](docs/INTEGRASI_FITUR_A.md).
Jalankan `php vendor/phpunit/phpunit/phpunit` untuk tes SQLite in-memory terisolasi.

## Integrasi Fitur I

Batas pembelian dan durable idempotency tersedia bersama A/G, tanpa Activity Log.
Lihat [kontrak booking, atribusi dan hasil tes](docs/INTEGRASI_FITUR_I.md).
Klien API wajib menyertakan action key UUID v4 dan mempertahankannya saat retry.
