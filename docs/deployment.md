# Deployment

Deployment produksi adalah **di luar cakupan sampai disetujui secara terpisah**. Dokumen ini mencantumkan apa yang dibutuhkan lingkungan produksi berdasarkan cara aplikasi dibangun. Ini adalah checklist, bukan runbook untuk host tertentu.

## Persyaratan runtime

- **PHP 8.3** dengan:
    - `pdo_pgsql` dan `pgsql`;
    - `gd` dengan dukungan WebP;
    - `exif`, `intl`, `mbstring`, dan `fileinfo`.
- **Node.js 24**, untuk membangun aset dan menjalankan SSR server.
- **PostgreSQL 18.**
- Web server (misalnya Nginx) dengan PHP-FPM.

## Environment

| Variabel                                            | Nilai produksi                                                                                                |
| --------------------------------------------------- | ------------------------------------------------------------------------------------------------------------- |
| `APP_ENV`                                           | `production`                                                                                                  |
| `APP_DEBUG`                                         | `false`                                                                                                       |
| `APP_URL`                                           | URL publik `https://`. Juga dipakai untuk canonical URLs, sitemap, pesan WhatsApp, dan trusted-host checks.   |
| `APP_KEY`                                           | Dibuat sekali dan disimpan sebagai rahasia                                                                    |
| `DB_*`                                              | Pengaturan koneksi untuk **runtime role** (lihat di bawah), dengan `DB_SSLMODE=require` atau yang lebih ketat |
| `SESSION_SECURE_COOKIE`                             | `true`                                                                                                        |
| `CACHE_STORE`, `SESSION_DRIVER`, `QUEUE_CONNECTION` | `database` bekerja. Redis opsional.                                                                           |
| `MAIL_*`                                            | Hanya diperlukan saat fitur email ditambahkan; v1 belum memakai sama sekali.                                  |

- Simpan secret di secret store host, bukan di repositori.
- `.env.docker` hanya untuk pengembangan lokal.

## Host, proxy, dan HTTPS

- `bootstrap/app.php` mengaktifkan `trustHosts()`. Di luar lingkungan lokal dan testing, hanya request untuk host `APP_URL` dan subdomain-nya yang diterima; header `Host` lain mendapat HTTP 400.
- Di produksi, `AppServiceProvider::configureUrls()` memaksa URL yang dibuat ke `APP_URL`, memakai `https` bila `APP_URL` memakai HTTPS.
- Di balik load balancer atau reverse proxy, konfigurasikan trusted proxies dengan `$middleware->trustProxies(...)` di `bootstrap/app.php`. Tanpa itu, Laravel tidak bisa melihat IP client asli (sehingga rate limiting inquiry tidak berfungsi dengan benar) maupun scheme asli. Percayai hanya alamat proxy.
- Akhiri TLS di depan aplikasi dan redirect HTTP ke HTTPS.

## Kompresi

Aktifkan kompresi gzip atau brotli di web server untuk respons teks: HTML, CSS, JavaScript, JSON, dan XML (sitemap). `php artisan serve` tidak mengompresi apa pun. Pada pengukuran Lighthouse di lokal, kompresi diperkirakan menghemat sekitar 440 KiB di halaman beranda, dan ini paling terasa di koneksi seluler. File font WOFF2 dan gambar WebP sudah terkompresi, jadi tidak perlu dikompresi ulang.

## Role database

Setup Docker lokal memakai satu role owner. Produksi sebaiknya memisahkan ini:

| Role                | Dipakai oleh                              | Hak akses                                                                                                                                               |
| ------------------- | ----------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Owner / migration   | `php artisan migrate --force` saat deploy | Memiliki schema. Bukan superuser.                                                                                                                       |
| Runtime application | Proses web, queue, dan scheduler          | `CONNECT`, `USAGE` pada schema, `SELECT/INSERT/UPDATE/DELETE` pada tabel, dan `USAGE/SELECT` pada sequences, via `ALTER DEFAULT PRIVILEGES`. Tanpa DDL. |
| Backup              | Job backup                                | Akses read-only, atau mekanisme backup dari layanan managed.                                                                                            |

Detail lebih lanjut ada di `docs/database.md`.

## Build dan release

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build:ssr            # public/build dan bootstrap/ssr
php artisan migrate --force  # sebagai role owner/migration
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan filament:optimize
```

- `composer install` menjalankan `filament:upgrade`, yang mempublikasikan asset Filament ke `public/`.
- Seeder hanya untuk development. `DemoContentSeeder` dan `DemoPhotoSeeder` menolak jalan di produksi.
- Buat administrator pertama secara interaktif dengan `php artisan app:create-admin`.

## Proses yang berjalan lama

| Proses       | Perintah                                    | Alasan                                                                                                                                                                                                  |
| ------------ | ------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| SSR server   | `php artisan inertia:start-ssr`             | Server-side rendering halaman publik. Tanpa ini, halaman tetap bisa berjalan tetapi hanya dirender di browser. Jalankan di process manager dan restart setelah deploy (`php artisan inertia:stop-ssr`). |
| Scheduler    | `* * * * * php artisan schedule:run` (cron) | Retention inquiry harian (`model:prune`) dan pembersihan gambar tak terpakai                                                                                                                            |
| Queue worker | `php artisan queue:work`                    | Tidak dibutuhkan oleh fitur v1, tetapi diperlukan bila nanti ada job yang ditambahkan                                                                                                                   |

## Batas upload PHP

Foto dapat sampai 8 MB tiap file, seperti yang diatur di `config/property_images.php`. PHP-FPM harus mengizinkan:

- `upload_max_filesize` minimal `8M`;
- `post_max_size` minimal `10M`.

Batas request body web server (misalnya Nginx `client_max_body_size`) juga harus setidaknya sebesar itu. Form admin menampilkan batas yang berlaku.

## Storage dan backup

| Yang diproteksi          | Dimana                                                         | Backup                                                                                                                                                                                                                                                  |
| ------------------------ | -------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Database                 | PostgreSQL                                                     | Backup rutin dengan `pg_dump`, atau backup dari layanan managed. Uji restore. Dump berisi data pribadi inquiry, jadi simpan terenkripsi dengan akses terbatas dan simpan tidak lebih lama daripada retention inquiry 12 bulan plus jendela backup Anda. |
| Foto properti            | `storage/app/private/property-images` (`property_images` disk) | Backup bersama database. Baris dan file harus tetap konsisten.                                                                                                                                                                                          |
| Upload temporer Livewire | `storage/app/private/livewire-tmp`                             | Tidak dibutuhkan. Livewire membersihkan otomatis setelah 24 jam.                                                                                                                                                                                        |

Gambar tidak pernah disajikan langsung oleh web server. **Jangan** buat symlink atau expose `storage/app/private`.

## Checklist keamanan sebelum peluncuran

- [ ] `APP_DEBUG=false`, `APP_ENV=production`, dan `APP_URL` memakai `https://`.
- [ ] Trusted proxies dikonfigurasi bila aplikasi berada di balik proxy; trusted hosts bekerja lewat `APP_URL`.
- [ ] Pemisahan role database owner dan runtime, dengan TLS ke database.
- [ ] **MFA administrator ditinjau dan diaktifkan.** Filament 5 mendukung MFA berbasis aplikasi melalui `->multiFactorAuthentication()` di panel.
- [ ] Content-Security-Policy dirancang dan diuji. Ia perlu mengizinkan aset Vite, script tema inline di `resources/views/app.blade.php`, dan Filament/Livewire.
- [ ] Halaman privasi (`/kebijakan-privasi`) ditinjau untuk akurasi hukum.
- [ ] Pengaturan situs diisi dengan detail kontak nyata, dan tidak ada konten demo fiktif di database.
- [ ] Scheduler cron dan process manager SSR berjalan.
- [ ] Backup dijadwalkan dan restore sudah diuji.
- [ ] `composer audit` dan `npm audit` bersih.
