# Sodekat

Sodekat adalah website properti yang memungkinkan pengunjung melihat properti untuk dijual maupun disewa, menghubungi marketer melalui WhatsApp, atau mengirimkan pertanyaan. Administrator dapat mengelola daftar properti, foto, konten, dan pertanyaan melalui panel admin.

Aplikasi ini merupakan satu aplikasi Laravel tunggal:

- halaman publik dibuat dengan React dan TypeScript, disajikan melalui Inertia dengan server-side rendering (SSR);
- panel admin menggunakan Filament di `/admin`;
- PostgreSQL adalah satu-satunya database utama.

Versi 1 sengaja tidak mencakup akun publik, dashboard owner/agen, booking, pembayaran, maupun chat.

## Versi

Versi yang digunakan saat ini sudah dikunci dan di-resolve dalam `composer.lock` dan `package-lock.json`.

| Komponen                                                     | Versi                                          |
| ------------------------------------------------------------ | ---------------------------------------------- |
| PHP                                                          | 8.3.6                                          |
| Laravel                                                      | 13.38.0                                        |
| Filament / Livewire                                          | 5.10.3 / 4.4.8                                 |
| inertia-laravel / @inertiajs/react                           | 3.5.2 / 3.9.1                                  |
| React / React DOM                                            | 19.3.1                                         |
| TypeScript                                                   | 5.9.3                                          |
| Tailwind CSS                                                 | 4.3.3                                          |
| Vite+ (`vite-plus`, menggantikan Vite) / laravel-vite-plugin | 1.4.0 / 3.2.0                                  |
| Wayfinder                                                    | 0.1.23                                         |
| Pest / pest-plugin-browser / Playwright                      | 4.7.8 / 4.3.1 / 1.63.0                         |
| PHPStan (Larastan) / Pint                                    | 3.13.2 / 1.32.1                                |
| PostgreSQL (Docker image `postgres:18.6`)                    | 18.6                                           |
| Node.js / npm / Composer                                     | 24.21.0 / 11.19.0 / 2.9.4 (mesin pengembangan) |

Ekstensi PHP yang dibutuhkan adalah `pdo_pgsql`, `pgsql`, `gd` (dengan dukungan WebP), `exif`, `intl`, `mbstring`, `fileinfo`, dan `sockets` (hanya dipakai saat menjalankan browser test).

## Memulai

Laravel, Composer, Node.js, dan Vite berjalan langsung di mesin lokal (WSL). Hanya PostgreSQL yang dijalankan melalui Docker.

```bash
# 1. Menyiapkan secrets untuk container database lokal (tidak pernah dikomit)
cp .env.docker.example .env.docker   # lalu atur password yang kuat, misalnya `openssl rand -hex 32`

# 2. Environment Laravel
cp .env.example .env                 # set DB_PASSWORD = SODEKAT_DB_APP_PASSWORD dari .env.docker
php artisan key:generate

# 3. Dependencies
composer install
npm install

# 4. Database
docker compose up -d postgres        # tunggu sampai `docker compose ps` menampilkan status (healthy)
php artisan migrate
php artisan db:seed                  # opsional: data demo properti dan foto berpita "[CONTOH FIKTIF]"

# 5. Administrator pertama (interaktif, input password disembunyikan)
php artisan app:create-admin
```

## Pengembangan lokal

```bash
docker compose up -d postgres
composer dev        # web server, queue worker, log viewer, dan Vite (dengan SSR)
```

| URL                         | Keterangan                                 |
| --------------------------- | ------------------------------------------ |
| http://localhost:8000       | Website publik                             |
| http://localhost:8000/admin | Panel admin (akun dari `app:create-admin`) |

Untuk menghentikan, tekan `Ctrl+C`, lalu jalankan `docker compose stop postgres`. Data tetap tersimpan pada volume `sodekat_postgres_data`. Jangan menjalankan `docker compose down -v` kecuali Anda memang ingin menghapus semua data lokal.

Untuk mengecek SSR yang mirip produksi secara lokal:

```bash
npm run build:ssr
php artisan inertia:start-ssr   # terminal kedua
php artisan serve               # terminal ketiga
```

## Pemeriksaan dan test

Test dijalankan pada database PostgreSQL khusus, yaitu `sodekat_property_test`. Sebuah guard di `tests/TestCase.php` akan menghentikan eksekusi bila database bukan PostgreSQL dan nama database tidak diakhiri dengan `_test`.

| Perintah                | Keterangan                                              |
| ----------------------- | ------------------------------------------------------- |
| `composer test`         | Pint (check only), PHPStan, lalu Unit dan Feature suite |
| `php artisan test`      | Unit dan Feature suite saja                             |
| `npm run types:check`   | TypeScript                                              |
| `npm run check`         | Frontend lint dan format (Vite+)                        |
| `npm run build:ssr`     | Browser dan SSR bundles                                 |
| `composer test:browser` | Browser suite dengan Chromium                           |

Browser suite memiliki kebutuhan tambahan:

- Chromium, diinstall satu kali dengan `npx playwright install chromium`;
- asset terbaru dari `npm run build:ssr`;
- server SSR yang berjalan, dijalankan dengan `php artisan inertia:start-ssr`.

Ini memverifikasi halaman dirender di server dan hydrate tanpa error di console atau JavaScript.

CI (`.github/workflows/tests.yml`) menjalankan semua hal di atas terhadap kontainer PostgreSQL 18.6.

## Dokumentasi

| Dokumen                                      | Isi                                                                           |
| -------------------------------------------- | ----------------------------------------------------------------------------- |
| [docs/architecture.md](docs/architecture.md) | Halaman publik, katalog, detail, inquiry, SEO, gambar, dan keamanan           |
| [docs/database.md](docs/database.md)         | Skema, constraint, aturan penghapusan dan retention, PostgreSQL lokal, backup |
| [docs/admin-guide.md](docs/admin-guide.md)   | Penggunaan panel admin dan provisioning administrator                         |
| [docs/deployment.md](docs/deployment.md)     | Persyaratan produksi dan checklist pra-peluncuran                             |

## Batasan yang diketahui

- **Akun admin:** autentikasi multi-factor untuk administrator belum diaktifkan. Ini harus ditinjau sebelum produksi. Admin juga belum bisa reset password atau mengelola admin lain dari panel.
- **Inquiries:** inquiry baru belum dikirim ke administrator via email.
- **Header keamanan:** belum ada Content-Security-Policy.
- **SEO:** belum ada structured data (JSON-LD). Mengubah slug listing yang sudah dipublikasikan akan merusak URL lama karena belum ada redirect.
- **Gambar:** gambar hanya di-cache oleh browser, tidak pernah oleh CDN, supaya saat akses dicabut, gambar yang sudah ter-cache paling lama hanya bertahan satu jam.
- **Ukuran unggahan:** di mesin pengembangan, `upload_max_filesize` PHP (2 MB) membatasi unggahan foto di bawah konfigurasi 8 MB.
- **Halaman privasi:** menjelaskan perilaku yang sudah diterapkan, tetapi belum melalui review hukum.
- **Browser tests:** belum memvalidasi gambar. Server test merusak respons binary yang di-stream; penyajian gambar sudah dicakup oleh feature tests.

## Deployment

Deployment produksi di luar cakupan sampai disetujui secara terpisah. Persyaratan produksi dan checklist pra-peluncuran ada di [docs/deployment.md](docs/deployment.md).
