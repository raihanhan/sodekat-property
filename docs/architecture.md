# Arsitektur

Sodekat adalah satu aplikasi Laravel:

- halaman publik dibuat dengan komponen React yang dirender melalui Inertia, dengan server-side rendering;
- panel administrasi menggunakan Filament, di `/admin`;
- PostgreSQL adalah satu-satunya database utama.

Dokumen ini menjelaskan apa yang sudah diimplementasikan di versi 1.

## Halaman publik

- Halaman publik berada di `resources/js/pages/public/` dan memakai `layouts/public-layout.tsx` (skip link, header, footer). `app.tsx` menerapkan layout ke setiap halaman yang namanya dimulai dengan `public/`.
- Controller berada di `app/Http/Controllers/PublicSite/`. Mereka mengirim prop yang **dipetakan secara eksplisit** dan aman untuk publik. Model tidak pernah dikirim utuh.
    - `App\Data\PropertyCardData` adalah satu-satunya bentuk yang dipakai untuk kartu listing. Data ini tidak menyertakan alamat, field audit, atau path storage.
    - Gambar hanya diekspos sebagai URL dari route gambar yang dikontrol aksesnya.
- Harga (`App\Support\Rupiah`) dan luas (`App\Support\Area`) diformat di server. Server-side rendering (Node) dan browser bisa memformat angka sedikit berbeda, dan itu bisa menimbulkan hydration mismatch.
- `App\Support\SiteSettings` membaca `site_settings` yang di-whitelist sekali per request.
    - Ini didaftarkan sebagai service `scoped`, dan saat pengaturan disimpan atau dihapus, cache-nya dibersihkan.
    - Prop `site` hanya mengekspos profil kontak.
    - Nomor WhatsApp harus cocok pola `^62[0-9]{7,13}$` agar dipakai, dan tautan sosial harus memakai `https://`.
    - Nilai yang tidak ada akan jatuh ke default netral. Tidak ada detail kontak, statistik, atau testimoni yang dibuat-buat.
- URL memakai bahasa Indonesia: `/properti`, `/properti/{slug}`, `/tentang`, `/kontak`, `/faq`, `/kebijakan-privasi`. Path ini didefinisikan satu kali di `resources/js/lib/public-paths.ts` dan dipakai oleh navigasi, form, dan tautan.
- Pencarian di landing page adalah form `GET` biasa ke `/properti`, sehingga bekerja tanpa JavaScript dan menghasilkan URL yang bisa dibagikan. FAQ memakai elemen `<details>` bawaan browser.
- Feature test memanggil `withoutVite()` (lihat `tests/TestCase.php`), jadi test PHP tidak tergantung pada build frontend yang baru.

## Katalog properti

`GET /properti` ditangani oleh `PublicSite\PropertyCatalogController` (route `properties.index`).

### Validasi

- `PropertyCatalogRequest` adalah satu-satunya tempat parameter query divalidasi, dan hanya parameter yang di-whitelist yang diterima.
- Berbeda dengan form request biasa, ia **tidak pernah redirect**. Filter yang tidak valid dibuang dan dikembalikan sebagai `filterErrors`, sementara halaman tetap dirender. URL yang dibagikan atau diedit manual karenanya selalu menampilkan hasil dengan penjelasan.
- Laravel memanggil `passedValidation()` bahkan setelah `failedValidation()`, sehingga request hanya membaca data yang valid apabila validasi benar-benar berhasil.

### Querying

- `App\Queries\PropertyCatalogQuery` membangun query dari `App\Data\CatalogFilters` yang sudah valid.
- Ia dimulai dari `Property::publiclyVisible()`. Listing yang terjual dan disewa dikecualikan kecuali `include_unavailable` diaktifkan.
- Hanya kolom yang di-whitelist yang dipakai untuk filter dan sort.

### Filter

Semua filter hidup di query string, sehingga URL bisa dibagikan:

- `location` dan `type` memakai slug;
- `transaction` adalah `sale` atau `rent`, dan `period` adalah `monthly` atau `yearly` (hanya untuk sewa);
- `min_price` dan `max_price`;
- `bedrooms` dan `bathrooms` menetapkan jumlah minimum;
- `min_building_area`, `max_building_area`, `min_land_area`, dan `max_land_area` menetapkan rentang;
- `amenities[]` cocok hanya dengan listing yang memiliki **semua** amenitas yang dipilih;
- `include_unavailable`;
- `sort`;
- `page`.

Ada 12 hasil per halaman.

### Aturan perbandingan harga

- Batas harga hanya diterima bersama dengan `transaction`, dan untuk sewa juga dengan `period`.
- Tanpa itu, request melaporkan error dan mengabaikan batas harga. UI menonaktifkan input harga sampai scope dipilih.
- Harga sewa bulanan dan tahunan tidak pernah dikonversi satu sama lain.
- Sort harga di hasil campuran terlebih dahulu mengurutkan berdasarkan grup (sale, lalu sewa bulanan, lalu sewa tahunan), baru kemudian berdasarkan harga. Halaman memberi tahu pengunjung saat pengelompokan berlaku (`groupedPriceSort`).

### Sorting

| Nilai `sort`              | Urutan                                                     |
| ------------------------- | ---------------------------------------------------------- |
| `newest` (default)        | `published_at DESC`                                        |
| `price_asc`, `price_desc` | harga, dikelompokkan seperti dijelaskan di atas            |
| `building_area_desc`      | luas bangunan, listing tanpa nilai terakhir (`NULLS LAST`) |
| `land_area_desc`          | luas tanah, listing tanpa nilai terakhir (`NULLS LAST`)    |

Setiap sort diakhiri dengan `id DESC`, sehingga urutannya stabil.

### Frontend

- Panel filter adalah form `GET` biasa, jadi tetap bekerja tanpa JavaScript.
- Dengan JavaScript, form dikirim melalui Inertia, nilai kosong dibuang agar URL tetap bersih, dan hasil diberi efek redup saat loading (`aria-busy`).
- Di layar kecil, panel disembunyikan di balik tombol toggle.

## Halaman detail properti

`GET /properti/{slug}` ditangani oleh `PublicSite\PropertyShowController` (route `properties.show`, dan `Property::publicUrl()`).

- Hanya listing yang terlihat publik yang disajikan. Draft, diarsipkan, dijadwalkan, soft-deleted, dan slug tidak dikenal menghasilkan **404**, sehingga listing yang belum dipublikasikan tidak terungkap. Listing yang sudah terjual dan disewa tetap dapat diakses dengan label.
- `App\Data\PropertyDetailData` adalah pemetaan publik yang eksplisit.
    - Deskripsi adalah teks biasa, dibagi menjadi paragraf pada baris kosong dan dirender dengan escaping. HTML dalam deskripsi ditampilkan sebagai teks.
    - Spesifikasi, harga, dan tanggal publikasi diformat di server.
    - Hanya amenitas aktif yang ditampilkan, dengan ikon dari whitelist.
    - Gambar disusun cover dulu, sebagai URL yang dikontrol aksesnya.
- Peta adalah tautan eksternal OpenStreetMap. Tidak ada peta pihak ketiga yang disematkan, jadi tidak ada script atau cookie pihak ketiga yang dimuat.
- Galeri memiliki lightbox yang bisa diakses keyboard (panah, Esc, focus trap dari Radix Dialog).

### WhatsApp

- `App\Support\WhatsApp::chatUrl()` membangun `https://wa.me/{number}?text=...` di server dengan `rawurlencode`.
- Pesan berisi judul listing dan URL-nya.
- Nomor adalah kontak **aktif** dari listing, dengan fallback ke nomor WhatsApp default dari pengaturan situs. Nomor dipakai hanya bila cocok `^62[0-9]{7,13}$`; jika tidak, tombol WhatsApp tidak ditampilkan.
- Membuka tautan hanya mengisi pesan di WhatsApp pengunjung. Tidak ada yang disimpan, dan klik bukan inquiry maupun percakapan yang dikonfirmasi.
- URL listing pada pesan dihasilkan dengan `route()`. Di produksi, root URL dipaksa ke `APP_URL` dan header `Host` yang tidak dipercaya ditolak (`trustHosts()`), sehingga header `Host` palsu tidak bisa mengubah link.

### Listing terkait

`App\Queries\RelatedPropertiesQuery` menghasilkan maksimal 3 listing yang tersedia dan terlihat publik:

- dari lokasi yang sama atau tipe yang sama;
- lokasi sama lebih diutamakan;
- lalu diurutkan berdasarkan `published_at`.

### Simulasi KPR

- Hanya muncul untuk listing **dijual** yang masih **tersedia**. `PropertyDetailData` mengirim `mortgagePrice` (harga dalam rupiah utuh); untuk listing sewa, terjual, atau tersewa nilainya `null` dan bagian ini tidak dirender.
- Perhitungan berjalan sepenuhnya di browser (`resources/js/lib/mortgage.ts`), dengan rumus anuitas dan satu suku bunga untuk seluruh tenor. Tidak ada data yang dikirim ke server atau disimpan.
- Nilai awal (uang muka 20%, tenor 15 tahun, bunga 7,5% per tahun) hanya ilustrasi dan diberi label asumsi. Halaman menyatakan bahwa simulasi bukan penawaran kredit.
- Rupiah diformat tanpa `Intl`, dengan aturan yang sama seperti `App\Support\Rupiah`, supaya hasil render server dan browser selalu sama.
- Batas input: uang muka 0–90%, tenor 1–30 tahun (bilangan bulat), bunga 0–30%. Desimal boleh memakai koma ("7,5").

## Inquiry

### Endpoint

| Route                              | Name                         | Tujuan                                                                          |
| ---------------------------------- | ---------------------------- | ------------------------------------------------------------------------------- |
| `POST /properti/{slug}/pertanyaan` | `properties.inquiries.store` | Pertanyaan tentang listing. Hanya listing yang terlihat publik, jika tidak 404. |
| `POST /kontak`                     | `contact.inquiries.store`    | Pertanyaan umum dari halaman kontak (`/kontak`).                                |

### Penanganan request

- Kedua endpoint dilindungi oleh CSRF Laravel. Request tanpa token akan mendapat **419**; ini sudah diverifikasi di server yang sedang berjalan, karena test mengesampingkan CSRF.
- `StoreInquiryRequest` memvalidasi input dan mengembalikan pesan Bahasa Indonesia:
    - `name` wajib diisi;
    - `phone` (digit, spasi, `()-` dan awalan `+`) **atau** `email` wajib diisi;
    - `message` harus berisi 10–2000 karakter;
    - `consent` harus disetujui.
- Field tersembunyi `website` berfungsi sebagai honeypot. Bila diisi, request tetap mendapat respons sukses normal tetapi tidak ada data yang disimpan.
- `App\Actions\Inquiries\StoreInquiry` menyimpan:
    - nama, detail kontak, dan pesan;
    - `source`;
    - `property_title_snapshot`;
    - `consented_at`.
- **Tidak ada alamat IP atau user agent yang disimpan.**

### Rate limiting

- Limiter `inquiries`, yang dikonfigurasi di `AppServiceProvider` dan `config/inquiries.php`, mengizinkan 5 pengiriman per 10 menit per alamat IP untuk kedua endpoint.
- Alamat IP hanya dipakai sebagai kunci cache sementara.
- Saat batas terlampaui, pengunjung diarahkan kembali dengan error di level form, bukan halaman HTTP 429.

### Admin dan retention

- Di panel admin, **Pertanyaan** menampilkan daftar dan detail inquiry; tidak ada halaman create/edit.
    - `ChangeInquiryStatus` memindahkan inquiry di antara Baru, Diproses, dan Selesai, serta menjaga `closed_at` tetap konsisten.
    - Administrator dapat menghapus inquiry, misalnya untuk permintaan penghapusan data.
    - Badge navigasi menghitung inquiry baru.
- Retention ditangani oleh `MassPrunable` dan `model:prune`, yang berjalan harian: inquiry dihapus 12 bulan setelah ditutup, atau 12 bulan setelah pembaruan terakhir. Lihat `docs/database.md`.
- Inquiry baru **tidak dikirim via email** ke administrator di v1, karena email belum dikonfigurasi.

## Halaman konten dan error

### Halaman konten

`PublicSite\ContentPageController` melayani empat halaman:

| Route                | Halaman                                                                                                                                                                                                                                                                                             |
| -------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `/tentang`           | Tentang. Teks berasal dari setting `about_content`, dengan default netral yang hanya menjelaskan website.                                                                                                                                                                                           |
| `/kontak`            | Kontak. Menggunakan endpoint inquiry umum, menampilkan detail kontak yang dikonfigurasi dan tombol WhatsApp bila nomor valid tersedia.                                                                                                                                                              |
| `/faq`               | Semua FAQ yang dipublikasikan, dalam urutan.                                                                                                                                                                                                                                                        |
| `/kebijakan-privasi` | Menjelaskan apa yang sebenarnya dilakukan aplikasi terhadap data pribadi: retention dari konfigurasi, tidak ada IP atau user agent yang disimpan, cookie yang dipakai, serta tautan pihak ketiga. Harus tetap sinkron dengan implementasi dan ditinjau sebelum peluncuran; ini bukan nasihat hukum. |

### Halaman error

`bootstrap/app.php` merender halaman Inertia `error` untuk request browser yang berakhir dengan 403, 404, 429, 500, atau 503.

- Request JSON dan Livewire tetap memakai respons normal.
- Saat `APP_DEBUG` aktif, error server masih menampilkan halaman debug Laravel. Di produksi tidak ada detail error yang ditampilkan.
- 419 (session CSRF kedaluwarsa) akan redirect kembali dengan pesan di level form.
- Halaman error tidak bergantung pada shared props, karena bisa dirender untuk URL yang tidak cocok route. Saat tidak ada route yang cocok, middleware web tidak berjalan, jadi shared props seperti `site` tidak ada.

## SEO

### Metadata halaman

- Setiap controller publik mengirim prop `seo` yang dibangun oleh `App\Support\Seo`, lalu React `<Seo>` merender ke `<head>`. Karena halaman dirender di server, tag ini ada di HTML awal.
- Tag yang dirender adalah:
    - `<title>`;
    - meta description: cuplikan teks biasa sepanjang maksimal 155 karakter, default ke setting `default_seo_description`;
    - canonical URL;
    - robots;
    - Open Graph (`og:title`, `og:description`, `og:url`, `og:type`, `og:locale=id_ID`, `og:site_name`, dan `og:image` untuk listing dengan cover);
    - `twitter:card`.
- `head-key` mencegah tag duplikat saat navigasi Inertia.
- Metadata hanya mengulang data yang sudah terlihat di halaman. Listing yang belum dipublikasikan mengembalikan 404, jadi tidak pernah menghasilkan metadata. Belum ada structured data (JSON-LD).

### Aturan indexing

| Halaman                                                                               | Robots            | Canonical           |
| ------------------------------------------------------------------------------------- | ----------------- | ------------------- |
| Beranda, katalog tanpa query, Tentang, Kontak, FAQ, Kebijakan privasi, detail listing | `index, follow`   | halaman itu sendiri |
| Katalog dengan parameter query apa pun (filter, sort, page)                           | `noindex, follow` | `/properti`         |
| Halaman error                                                                         | `noindex`         | tidak ada           |

### Sitemap dan robots.txt

- `GET /sitemap.xml` (`SitemapController`) menampilkan enam halaman statis dan setiap listing yang terlihat publik, dengan `lastmod` diambil dari `updated_at`. Listing yang sudah terjual dan disewa ikut masuk karena halaman mereka tetap publik. Listing di-stream dengan `lazyById`.
- `GET /robots.txt` (`RobotsController`) menggantikan file statis bawaan Laravel.
    - Di produksi ia memperbolehkan crawling kecuali `/admin` dan menautkan sitemap.
    - Di lingkungan lain ia adalah `Disallow: /`, sehingga situs lokal dan staging tetap tidak muncul di mesin pencari.

### URL di produksi

`AppServiceProvider::configureUrls()` memaksa root URL (dan `https`) ke `APP_URL` di produksi. Canonical URL, sitemap, dan pesan WhatsApp karenanya tidak tergantung pada `Host` header request. `trustHosts()` di `bootstrap/app.php` juga menolak request untuk host selain `APP_URL` (di luar lingkungan lokal dan testing). Trusted proxies tetap perlu dikonfigurasi untuk host produksi; lihat `docs/deployment.md`.

### Batasan

Server-side rendering dan tag-tag ini tidak menjamin indexing atau ranking. Mereka hanya membuat konten dan metadata tersedia untuk crawler.

## Dasar keamanan

- **Headers:** `App\Http\Middleware\SetSecurityHeaders` menambahkan hal berikut ke setiap response web:
    - `X-Content-Type-Options: nosniff`
    - `Referrer-Policy: strict-origin-when-cross-origin`
    - `X-Frame-Options: SAMEORIGIN`
    - `Permissions-Policy` yang ketat

    Belum ada Content-Security-Policy; lihat checklist pra-peluncuran di `docs/deployment.md`.

- **Hosts:** `trustHosts()` menolak request untuk host selain `APP_URL` di luar lingkungan lokal dan testing.
- **Forms:** CSRF protection mencakup semua form, termasuk inquiry.
- **Rate limits:** inquiry dibatasi per IP address, dan login admin juga dibatasi oleh Filament.
- **Authorization:**
    - panel admin membutuhkan role `admin` (`User::canAccessPanel()`);
    - setiap resource punya policy admin-only di `app/Policies`, di bawah `strictAuthorization()`;
    - pembacaan publik lewat `Property::publiclyVisible()`.
- **Output:** tidak ada HTML yang tidak dipercaya dirender. Deskripsi, jawaban, dan pesan adalah teks biasa yang di-escape oleh React, Blade, dan Filament.
- **Dependencies:** `composer audit` dan `npm audit` melaporkan tidak ada kerentanan yang diketahui pada akhir Phase 15.

## Browser tests

`tests/Browser` (dijalankan dengan `composer test:browser`) menggerakkan Chromium melalui plugin browser Pest dan Playwright.

- Halaman dirender di server melalui server SSR yang sedang berjalan, lalu dihydrate di browser.
- `assertNoSmoke()` gagal bila ada console log atau JavaScript error, termasuk React hydration mismatch. Mismatch yang sengaja dibuat terbukti gagal test dengan React error #418.
- Suite ini juga mencakup:
    - keyboard skip link;
    - mobile menu;
    - filter katalog yang menghasilkan URL yang bisa dibagikan;
    - gallery lightbox yang bisa dioperasikan keyboard;
    - pengiriman inquiry dan error validasinya;
    - halaman 404;
    - halaman login admin.
- Gambar tidak diuji di sini, karena server in-process milik plugin memotong body respons yang di-stream sehingga gambar biner rusak. Penyajian gambar dicakup oleh `tests/Feature/Images`.
- Kata biasa yang dipakai sebagai selector dicocokkan sebagai teks yang terlihat, sehingga test memakai selector CSS eksplisit untuk elemen yang dikenali lewat atribut.

## Gambar properti

### Storage

- Gambar disimpan di disk privat `property_images`, di `storage/app/private/property-images`. Disk ini memakai `serve => false`, sehingga tidak ada file di dalamnya yang punya URL publik langsung.
- Baris di `property_images` menyimpan nama disk dan path relatif seperti `{property_id}/{uuid}.webp`. Varian diturunkan berdasarkan konvensi: `{uuid}-thumb.webp`.
- Pengaturan ada di `config/property_images.php`: batas, ukuran varian, kualitas WebP, lama cache, dan masa tenggang untuk file yatim (orphan).

### Pipeline upload

Pipeline-nya adalah `ImagesRelationManager` → `App\Actions\Properties\StorePropertyImage` → `App\Support\Images\ImageSanitizer`.

1. Filament memvalidasi tipe MIME gambar, ukuran file, dan jumlah file. Livewire menyimpan upload di direktori temporernya.
2. `ImageSanitizer` memvalidasi file berdasarkan isinya dan mengabaikan nama file:
    - `getimagesize` dan `finfo` harus sepakat bahwa file adalah JPEG, PNG, atau WebP;
    - jumlah piksel diperiksa sebelum decoding, sehingga decompression bomb ditolak;
    - gambar harus memenuhi lebar minimum.
3. Gambar di-decode dengan GD. Orientasi EXIF JPEG diterapkan, lalu gambar di-encode ulang ke WebP dalam setiap ukuran yang dikonfigurasi. Hanya data piksel yang tersisa; yang tidak ikut terbawa antara lain:
    - metadata EXIF dan GPS;
    - profil warna;
    - byte yang ditambahkan ke file (misalnya kode PHP di file polyglot);
    - SVG, yang memang tidak pernah diterima.
4. File ditulis lebih dulu, lalu baris disisipkan dalam transaksi yang mengunci baris properti. Lock itu menjaga aturan "foto pertama menjadi cover" dan urutan foto tetap konsisten. Bila ada yang gagal, file yang sudah ditulis dihapus.
5. Upload temporer dihapus.

### Penyajian dan kontrol akses

`GET /media/property-images/{image}/{variant}` ditangani oleh `App\Http\Controllers\PropertyImageController`. `variant` adalah `large` atau `thumb`.

- Path selalu diambil dari baris database, tidak pernah dari request, dan hanya disk yang dikonfigurasi yang diterima.
- Akses diperiksa pada **setiap** request:
    - gambar dari listing yang terlihat publik, sesuai `Property::isPubliclyVisible()`, terbuka untuk semua orang;
    - semua gambar lain (listing draft, diarsipkan, dijadwalkan, dan soft-deleted) hanya disajikan untuk administrator.
- Request yang tidak berhak mendapat **404**, sehingga keberadaan listing yang belum dipublikasikan tidak terungkap.
- URL tidak di-sign, sehingga tidak ada signature yang tetap berlaku setelah izin berubah.

### Caching dan pencabutan akses

| Kasus                                 | `Cache-Control`         |
| ------------------------------------- | ----------------------- |
| Listing yang terlihat publik          | `private, max-age=3600` |
| Listing lainnya (hanya administrator) | `private, no-store`     |

Semua respons juga mengirim `X-Content-Type-Options: nosniff`.

- Respons hanya bisa di-cache oleh browser, tidak pernah oleh shared cache atau CDN. Begitu listing tidak lagi publik, server langsung menolak gambarnya, dan browser yang sudah meng-cache gambar tetap menampilkannya paling lama selama `public_cache_seconds`, yaitu satu jam.
- Respons melewati middleware group `web` dan bisa membawa session cookie. Bila nanti CDN dipasang di depan gambar, dibutuhkan route tanpa session dan keputusan yang disengaja soal jeda pencabutan akses.

### Konsistensi dan pembersihan

- Partial unique index membatasi maksimal satu cover per properti. `SetCoverImage` melepas cover lama dan menetapkan yang baru dalam satu transaksi.
- `DeletePropertyImage` mempromosikan gambar berikutnya saat cover dihapus, dan menolak menghapus gambar terakhir dari listing yang sudah dipublikasikan.
- `PublishProperty` mewajibkan gambar cover.
- File gambar baru dihapus **setelah** transaksi database commit:
    - `DeletePropertyImage` dan `ForceDeleteProperty` memakai `DB::afterCommit`;
    - karena itu, penghapusan yang gagal tidak pernah menghilangkan file yang masih direferensikan.
- `php artisan app:prune-orphaned-property-images` menghapus file yang tidak direferensikan baris mana pun dan berumur lebih dari `orphan_grace_hours` (24 jam). Jalankan dengan `--dry-run` untuk hanya menampilkan daftarnya. Perintah ini dijadwalkan harian di `routes/console.php`, sehingga produksi membutuhkan scheduler Laravel yang berjalan.

### Batas upload PHP

Form admin membatasi ukuran upload pada nilai terkecil antara 8 MB yang dikonfigurasi dan `upload_max_filesize` PHP.

Di mesin pengembangan ini, konfigurasi PHP CLI (`/etc/php/8.3/cli/php.ini`) yang dipakai oleh `php artisan serve` memiliki batas berikut:

- `upload_max_filesize = 2M`
- `post_max_size = 8M`

Akibatnya, batas efektif di lokal adalah 2 MB. Untuk mengizinkan upload 8 MB, atur nilai berikut di konfigurasi PHP yang melayani aplikasi (CLI ini untuk `artisan serve`, PHP-FPM di produksi):

- `upload_max_filesize` minimal `8M`;
- `post_max_size` minimal `10M`.
