# SIAP-SABLON

Aplikasi manajemen pesanan dan produksi workshop sablon. Backend menggunakan Laravel 12, frontend Vue 3, dan MySQL sebagai database default.

## Menjalankan di Windows

Persyaratan: PHP 8.2+, Composer, Node.js, npm, dan MySQL 8+.

1. Salin `.env.example` menjadi `.env`, lalu siapkan aplikasi:

   ```powershell
   Copy-Item .env.example .env
   composer install
   php artisan key:generate
   ```

   Atur `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` pada `.env` sesuai MySQL lokal.

2. Untuk login Owner/Admin di pengembangan lokal, isi `LOCAL_ADMIN_PASSWORD` sebelum seeding. Untuk login Google, daftarkan URL callback `${APP_URL}/auth/google/callback` di Google OAuth Client dan isi:

   ```dotenv
   GOOGLE_CLIENT_ID=
   GOOGLE_CLIENT_SECRET=
   GOOGLE_REDIRECT_URI="${APP_URL}/auth/google/callback"
   ```

   Email Google Owner/Admin harus sama dengan email whitelist pada tabel pengguna. Login password hanya tersedia pada environment `local` dan `testing`.

3. Jalankan migrasi dan data contoh:

   ```powershell
   php artisan migrate --seed
   ```

   Perintah ini mempertahankan data yang sudah ada. Hindari `migrate:fresh` pada database yang berisi data penting karena perintah itu menghapus seluruh tabel.

   Agar mockup dan bukti klaim dapat dibuka lewat aplikasi, jalankan:

   ```powershell
   php artisan storage:link
   ```

4. Pasang dependency frontend:

   ```powershell
   npm install
   ```

5. Buka dua terminal di folder proyek. Jalankan backend di terminal pertama:

   ```powershell
   php artisan serve
   ```

   Jalankan Vite di terminal kedua:

   ```powershell
   npm run dev
   ```

6. Buka `http://127.0.0.1:8000`.

## Login pengembangan

- Login kantor produksi menggunakan Google OAuth dengan email Owner/Admin yang sudah terdaftar. Pada setup lokal, login password dapat digunakan untuk pengembangan.
- Pada setup lokal baru, isi `LOCAL_ADMIN_PASSWORD` di `.env` sebelum `php artisan migrate --seed` untuk mengatur password admin.
- Jika database sudah pernah di-seed, atur password admin secara interaktif:

  ```powershell
  php artisan user:set-password admin
  ```

  Pada environment lokal, password minimal 5 karakter; untuk environment lain minimal 12 karakter. Akun owner bisa diatur dengan `php artisan user:set-password owner`.
- Login workshop memakai PIN contoh `1234` (Kepala Produksi) atau `1111` (Operator).
- PIN contoh hanya untuk pengembangan; ganti sebelum penggunaan nyata.
- Aturan loyalty sengaja nonaktif sampai seluruh parameter diatur di Master Data.

## Pengujian dan build

```powershell
php artisan test
npm run build
```

Tes backend menggunakan database SQLite in-memory.
