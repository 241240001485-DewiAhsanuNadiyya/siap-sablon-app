# SIAP-SABLON

Aplikasi manajemen pesanan dan produksi workshop sablon. Backend menggunakan Laravel 12, frontend Vue 3, dan database SQLite secara default.

## Menjalankan di Windows

Persyaratan: PHP 8.2+, Composer, Node.js, dan npm.

1. Salin `.env.example` menjadi `.env`, lalu siapkan aplikasi:

   ```powershell
   Copy-Item .env.example .env
   composer install
   php artisan key:generate
   ```

2. Jalankan migrasi dan data contoh:

   ```powershell
   php artisan migrate --seed
   ```

   Perintah ini mempertahankan data yang sudah ada. Hindari `migrate:fresh` pada database yang berisi data penting karena perintah itu menghapus seluruh tabel.

3. Pasang dependency frontend:

   ```powershell
   npm install
   ```

4. Buka dua terminal di folder proyek. Jalankan backend di terminal pertama:

   ```powershell
   php artisan serve
   ```

   Jalankan Vite di terminal kedua:

   ```powershell
   npm run dev
   ```

5. Buka `http://127.0.0.1:8000`.

## Login pengembangan

- Login kantor menerima username atau email. Pada setup lokal baru, isi `LOCAL_ADMIN_PASSWORD=admin` di `.env` sebelum `php artisan migrate --seed` untuk login admin dengan `admin` / `admin`. Seeder hanya memakai nilai ini pada environment `local`.
- Jika database sudah pernah di-seed, atur password admin secara interaktif:

  ```powershell
  php artisan user:set-password admin
  ```

  Pada environment lokal, password minimal 5 karakter; untuk environment lain minimal 12 karakter. Akun owner bisa diatur dengan `php artisan user:set-password owner`.
- Login workshop memakai PIN contoh `1234` (Kepala Produksi) atau `1111` (Operator).
- PIN contoh hanya untuk pengembangan; ganti sebelum penggunaan nyata.
- Jangan gunakan password `admin` di server produksi.

## Pengujian dan build

```powershell
php artisan test
npm run build
```

Tes backend menggunakan database SQLite in-memory.
