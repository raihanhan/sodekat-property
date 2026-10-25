# Database

Sodekat memakai PostgreSQL sebagai satu-satunya database utama.

## Skema

```
property_types 1──* properties *──1 locations
                       │  *──0..1 property_contacts
                       │  *──0..1 users (created_by_id / updated_by_id)
                       ├──* property_images
                       ├──* property_amenity *──1 amenities
                       └──* inquiries (property_id nullable)

faqs, site_settings: standalone
users: Laravel default plus role
```

### Konvensi

- Primary key adalah `bigint`. Setiap tabel kecuali `property_amenity` punya `created_at` dan `updated_at`.
- Set nilai tetap disimpan sebagai `varchar` dengan constraint `CHECK` PostgreSQL dan dicerminkan oleh enum PHP di `app/Enums`. Tipe `ENUM` native PostgreSQL dihindari karena sulit diubah.
- PostgreSQL tidak membuat index otomatis untuk foreign key, jadi setiap kolom foreign key punya index eksplisit.
- Constraint `CHECK` menerima hasil `NULL`, dan `NULL IN (...)` menghasilkan `NULL`. Constraint yang mengharuskan nilai harus dengan jelas memakai `IS NOT NULL`; lihat `properties_rent_period_check`.

### Tabel

| Tabel               | Tujuan dan aturan penting                                                                                                                                                                                                                                                |
| ------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `property_types`    | `name` dan `slug` unik, `sort_order`, `is_active`.                                                                                                                                                                                                                       |
| `locations`         | Model datar: `name` (nama area), `city`, `province`. `slug` unik dan `(name, city)` unik.                                                                                                                                                                                |
| `amenities`         | `name` dan `slug` unik, `icon` opsional.                                                                                                                                                                                                                                 |
| `property_contacts` | Detail kontak yang disetujui untuk ditampilkan publik. `whatsapp_number` harus cocok `^62[0-9]{7,13}$`. Minimal salah satu dari `phone`, `whatsapp_number`, atau `email` wajib ada.                                                                                      |
| `properties`        | Lihat di bawah. Soft deleted.                                                                                                                                                                                                                                            |
| `property_images`   | Menyimpan `disk` dan path relatif, bukan URL absolut. `(disk, path)` unik. `mime_type` harus `image/jpeg`, `image/png`, atau `image/webp`, sehingga SVG ditolak. Ukuran dan dimensi harus positif. Partial unique index membatasi maksimal satu `is_cover` per properti. |
| `property_amenity`  | Primary key `(property_id, amenity_id)`, mencegah duplikat pasangan.                                                                                                                                                                                                     |
| `inquiries`         | Lihat di bawah.                                                                                                                                                                                                                                                          |
| `faqs`              | `question` dan `answer` plain text, `sort_order`, `is_published`.                                                                                                                                                                                                        |
| `site_settings`     | `key` unik dan `value` (`jsonb`). Kunci di-whitelist oleh `App\Enums\SiteSettingKey`, yang cast-nya menolak kunci lain. Password, API key, dan secret lainnya tidak pernah disimpan di sini.                                                                             |

### `properties`

Constraint `CHECK` menegaskan hal berikut:

- `transaction_type` adalah `sale` atau `rent`.
- `publication_status` adalah `draft`, `published`, atau `archived`.
- `availability_status` adalah `available`, `sold`, atau `rented`. `sold` hanya valid untuk listing sale dan `rented` hanya valid untuk listing sewa.
- `price` adalah `bigint` dalam rupiah utuh, dan harus lebih dari 0.
- `rent_period` (`monthly` atau `yearly`) wajib untuk listing sewa dan harus `NULL` untuk listing sale.
- `bedrooms`, `bathrooms`, dan `carports` antara 0 dan 100 bila ada.
- `building_area_m2` dan `land_area_m2` lebih dari 0 bila ada.
- `construction_year` minimal 1800. Aplikasi memvalidasi batas atas.
- `certificate_type` adalah salah satu nilai `App\Enums\CertificateType` bila ada.
- `latitude` dan `longitude` harus keduanya hadir atau keduanya tidak hadir, dan masing-masing dalam rentang yang valid.
- Listing `published` punya `published_at`, dan listing `archived` punya `archived_at`.
- `slug` unik di semua baris, termasuk soft-deleted, sehingga URL lama tidak pernah dipakai ulang.

`publication_status`, `published_at`, `archived_at`, dan kolom audit bukan mass assignable. Mereka berubah hanya melalui action aplikasi eksplisit.

**Visibilitas publik** didefinisikan satu kali, oleh `Property::publiclyVisible()` dan `Property::isPubliclyVisible()`. Listing dianggap tampil publik bila:

- `publication_status = 'published'`;
- `published_at` diisi dan `published_at <= now()`;
- `deleted_at IS NULL`.

Katalog, halaman detail, akses gambar, dan sitemap semuanya memakai definisi ini.

Listing yang sudah terjual atau disewa dan sudah dipublikasikan tetap terlihat. URL detail mereka tetap bisa dibuka dengan label "Terjual" atau "Tersewa", dan katalog hanya menampilkan listing yang tersedia kecuali pengunjung memilih sebaliknya.

**Harga sewa** tidak pernah dikonversi antara bulanan dan tahunan. Filter harga dan sorting harga hanya membandingkan listing yang sama tipe transaksi dan periode sewa. Saat hasil campur, mereka dikelompokkan berdasarkan tipe transaksi dan periode dulu, lalu diurutkan berdasarkan harga.

**Sorting luas** menawarkan dua opsi eksplisit:

- "Luas bangunan terbesar" (`building_area_m2 DESC NULLS LAST`);
- "Luas tanah terbesar" (`land_area_m2 DESC NULLS LAST`).

### `inquiries`

- `source` adalah `property` atau `contact`.
    - Inquiry properti menyimpan `property_title_snapshot`.
    - Inquiry dari halaman kontak tidak punya `property_id` dan tidak punya snapshot.
- Minimal salah satu dari `phone` atau `email` wajib ada.
- `status` adalah `new`, `in_progress`, atau `closed`. `closed_at` diisi bila dan hanya bila status adalah `closed`.
- `consented_at` mencatat saat pengunjung menyetujui privacy notice.
- Alamat IP dan user agent tidak disimpan. Rate limiting memakai cache.
- **Retention:** inquiry dihapus permanen 12 bulan setelah ditutup, atau 12 bulan setelah pembaruan terakhir jika belum pernah ditutup. `Inquiry` memakai `MassPrunable`. `php artisan model:prune --model="App\\Models\\Inquiry"` dijalankan harian dari `routes/console.php`, jadi produksi perlu scheduler Laravel. Tambahkan `--pretend` untuk menghitung baris yang akan di-prune tanpa menghapusnya. Periode diatur oleh `inquiries.retention_months` di `config/inquiries.php`.

### Perilaku penghapusan

| Record yang dihapus                                | Efek                                                                                                                                                                                                                 |
| -------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Tipe properti, lokasi, atau amenitas masih dipakai | Ditolak (`RESTRICT`). Nonaktifkan dengan `is_active` sebagai gantinya.                                                                                                                                               |
| Kontak properti                                    | `properties.property_contact_id` menjadi `NULL`, dan situs kembali ke nomor WhatsApp default dari `site_settings`.                                                                                                   |
| Properti, soft deleted                             | Gambar, link amenitas, dan inquiry tetap disimpan. Listing tidak lagi terlihat publik.                                                                                                                               |
| Properti, force deleted                            | Baris `property_images` dan `property_amenity` dihapus oleh cascade. File gambar dihapus oleh `ForceDeleteProperty` setelah transaksi commit. Inquiry tetap disimpan dengan `property_id = NULL` dan judul snapshot. |
| User                                               | `properties.created_by_id` dan `properties.updated_by_id` menjadi `NULL`.                                                                                                                                            |

### Data seed untuk development

`php artisan db:seed` menjalankan `DemoContentSeeder` lalu `DemoPhotoSeeder`.

`DemoPhotoSeeder` menghasilkan foto placeholder berlabel "CONTOH FIKTIF" untuk listing demo yang belum punya foto. Ia memakai pipeline sanitizing yang sama seperti upload admin, menulis file ke disk `property_images`, dan menolak jalan di production.

- Konten yang di-seed bersifat fiktif. Setiap judul listing dan pertanyaan FAQ diawali dengan `[CONTOH FIKTIF]`, dan detail kontak dibuat jelas palsu (`620000000001`, `example.com`).
- Aman dijalankan berulang kali.
- Melempar exception di production.
- Tidak membuat akun pengguna. Buat administrator dengan `php artisan app:create-admin`.

## Development lokal

PostgreSQL dijalankan di Docker Compose. Laravel, Composer, Node.js, dan Vite berjalan langsung di WSL.

| Item                 | Nilai                                                     |
| -------------------- | --------------------------------------------------------- |
| Image                | `postgres:18.6`                                           |
| Container            | `sodekat-postgres`                                        |
| Host port            | `127.0.0.1:5433` (container port 5432; localhost only)    |
| Data volume          | `sodekat_postgres_data`, mounted di `/var/lib/postgresql` |
| Application database | `sodekat_property`                                        |
| Test database        | `sodekat_property_test`                                   |
| Application role     | `sodekat_app`                                             |

Image PostgreSQL 18 menyimpan data di `/var/lib/postgresql/18/docker`. Volume dipasang satu level di atas, di `/var/lib/postgresql`, yang memang diperkirakan oleh image 18+.

### Setup pertama kali

1. Salin `.env.docker.example` ke `.env.docker` dan atur password kuat, misalnya dengan `openssl rand -hex 32`.
2. Di Laravel `.env`, atur `DB_PASSWORD` ke nilai yang sama dengan `SODEKAT_DB_APP_PASSWORD`.
3. Jalankan container: `docker compose up -d postgres`.
4. Tunggu sampai status healthy: `docker compose ps`.
5. Jalankan migrasi: `php artisan migrate`.

Pada startup pertama dengan volume kosong, `docker/postgres/init/01-create-app-role.sh` membuat:

- role login `sodekat_app`, dengan `NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION`;
- kedua database, dimiliki oleh `sodekat_app`, dengan akses `PUBLIC` dicabut.

Script init tidak berjalan lagi setelah volume berisi data. Mengubah password di `.env.docker` setelahnya tidak akan mengubah password yang tersimpan di database.

### Perintah sehari-hari

| Tugas                                    | Perintah                                            |
| ---------------------------------------- | --------------------------------------------------- |
| Start                                    | `docker compose up -d postgres`                     |
| Status dan health                        | `docker compose ps`                                 |
| Stop (tetap menyimpan data)              | `docker compose stop postgres`                      |
| Hapus container (tetap menyimpan volume) | `docker compose down`                               |
| Superuser shell                          | `docker exec -it sodekat-postgres psql -U postgres` |

Jangan pernah menjalankan `docker compose down -v` kecuali Anda memang ingin menghapus semua data database lokal. Ini akan menghapus named volume.

### Environment variables

Laravel `.env` (nama saja):

- `DB_CONNECTION=pgsql`
- `DB_HOST=127.0.0.1`
- `DB_PORT=5433`
- `DB_DATABASE`
- `DB_USERNAME`
- `DB_PASSWORD`

`.env.docker` (untracked, dibaca oleh `compose.yaml`):

- `POSTGRES_USER`
- `POSTGRES_PASSWORD`
- `POSTGRES_DB`
- `SODEKAT_DB_APP_USER`
- `SODEKAT_DB_APP_PASSWORD`
- `SODEKAT_DB_DATABASE`
- `SODEKAT_DB_TEST_DATABASE`

Variabel yang ditetapkan melalui `env_file` terlihat oleh siapa pun yang bisa menjalankan `docker inspect` di mesin ini. Ini dapat diterima untuk development lokal saja.

## Tests

`phpunit.xml` mengarahkan test ke `pgsql` / `sodekat_property_test`. Username dan password diambil dari `.env`.

`Tests\TestCase::createApplication()` menghentikan run test bila koneksi bukan `pgsql` dan nama database tidak diakhiri `_test`. Pemeriksaan ini berjalan sebelum `RefreshDatabase`, sehingga konfigurasi yang salah atau cache tidak bisa menghapus database development. Bila konfigurasi sudah di-cache, jalankan `php artisan config:clear` dulu (`composer test` sudah melakukannya).

## Pemisahan role produksi

Image `POSTGRES_USER` adalah superuser. Ia dan setup lokal di atas bukan model produksi. Di produksi:

- **Owner/migration role**: memiliki database dan schema serta menjalankan `php artisan migrate` saat deploy. Ia bukan superuser, dan credentials-nya hanya tersedia untuk proses deploy.
- **Runtime application role**: dipakai oleh proses web dan queue yang berjalan. Berikan `CONNECT` pada database, `USAGE` pada schema, `SELECT, INSERT, UPDATE, DELETE` pada tabel, dan `USAGE, SELECT` pada sequences. Gunakan `ALTER DEFAULT PRIVILEGES` agar tabel yang dibuat di migration berikutnya mendapat grant yang sama. Jangan berikan hak DDL.
- **Backup role**: akses read-only untuk `pg_dump`, atau gunakan mekanisme backup dari penyedia managed.
- **Superuser**: dipakai hanya untuk administrasi. Jangan masukkan ke `.env` aplikasi.

Persyaratan produksi lain:

- Wajib pakai TLS (`DB_SSLMODE=require` atau lebih ketat).
- Batasi akses jaringan hanya untuk host aplikasi.
- Gunakan password unik yang dirotasi, disimpan di secret manager.

Deployment sendiri di luar cakupan sampai disetujui secara terpisah. Lihat `docs/deployment.md`.

## Backup dan restore (lokal)

```bash
# Dump database aplikasi (format custom)
docker exec sodekat-postgres pg_dump -U postgres -Fc sodekat_property > sodekat_property.dump

# Restore ke database yang sudah ada dan masih kosong
docker exec -i sodekat-postgres pg_restore -U postgres -d sodekat_property --no-owner --role=sodekat_app < sodekat_property.dump
```

Jangan simpan file dump di repositori. File itu bisa berisi data pribadi dari inquiry.
