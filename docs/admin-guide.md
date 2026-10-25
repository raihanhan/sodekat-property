# Panduan Admin

Panel administrasi dibangun dengan Filament dan berada di `/admin`.

## Aturan akses

- Hanya pengguna dengan `role` `admin` (`App\Enums\UserRole::Admin`) yang bisa masuk ke panel. Bisa login saja tidak cukup: `User::canAccessPanel()` mengembalikan `false` untuk semua user lain, dan panel merespons HTTP 403.
- Panel tidak memiliki self-registration.
- Halaman login, dashboard, dan settings starter kit Fortify telah dihapus. `/admin/login` adalah satu-satunya login, dan tamu yang mengunjungi route `auth` akan diarahkan ke sana.
- `role` tidak bisa di-mass assign.
- Database hanya menerima `NULL` atau `'admin'` untuk `role`, melalui constraint `users_role_check`.
- Form login Filament memperbolehkan 5 percobaan sebelum dibatasi rate limit.
- Setiap resource punya policy di `app/Policies`. Semua memperluas `AdminResourcePolicy`, sehingga setiap aksi membutuhkan role admin, bahkan jika panel access salah dikonfigurasi.
- Panel berjalan dengan `strictAuthorization()`, sehingga method policy yang hilang akan memicu error alih-alih dibolehkan atau ditolak diam-diam.

## Membuat administrator

Jalankan ini di terminal interaktif:

```bash
php artisan app:create-admin
```

Perintah ini akan menanyakan:

1. nama;
2. email;
3. password, dimasukkan dua kali dengan input tersembunyi.

Password minimal 12 karakter dan harus berisi huruf besar, huruf kecil, dan angka.

Kredensial tidak pernah diterima sebagai argumen atau option, sehingga tidak bisa masuk ke shell history. Menjalankan perintah dengan `--no-interaction` sengaja gagal.

Perintah ini menyimpan email dalam huruf kecil, menyimpan password yang sudah di-hash, menetapkan role `admin`, dan menandai email sebagai terverifikasi.

## Mengelola listing

Menu **Listing** berisi Properti, Tipe properti, Lokasi, Fasilitas, dan Kontak properti.

### Membuat dan mengedit properti

- Slug dibuat otomatis dari judul bila dikosongkan. Slug yang dibuat unik, termasuk terhadap listing yang sudah dihapus, dengan menambahkan `-2`, `-3`, dan seterusnya.
- Mengubah slug listing yang sudah dipublikasikan akan memutus URL lama. Belum ada redirect.
- **Harga** dimasukkan dalam rupiah utuh, misalnya `1.500.000.000`.
    - Harga sewa berlaku untuk satu periode sewa: **Per bulan** atau **Per tahun**.
    - Harga bulanan dan tahunan tidak pernah dikonversi satu sama lain.
- Field **Periode sewa** hanya muncul untuk listing sewa. Saat listing diubah menjadi sale, field tersebut dihapus.
- **Ketersediaan** hanya menawarkan nilai yang sesuai dengan tipe transaksi: _Terjual_ untuk listing sale dan _Tersewa_ untuk listing sewa.
- **Alamat** ditampilkan publik setelah listing dipublikasikan. Hilangkan detail yang harus tetap privat.
- **Kontak publik** bersifat opsional. Listing tanpa kontak memakai nomor WhatsApp default dari pengaturan situs.
- Validasi mengikuti constraint database yang dijelaskan di `docs/database.md`, sehingga input tidak valid menampilkan field error bukan server error.

### Publikasi

Status publikasi tidak bisa diedit di form. Ia berubah hanya melalui tombol di halaman edit:

| Tombol             | Diizinkan dari             | Efek                                                                                                                       |
| ------------------ | -------------------------- | -------------------------------------------------------------------------------------------------------------------------- |
| Publikasikan       | Draf, Diarsipkan           | Listing menjadi tampil di publik. `published_at` diisi pada publikasi pertama dan dipertahankan pada publikasi berikutnya. |
| Arsipkan           | Dipublikasikan             | Listing ditarik dari situs publik, dan `archived_at` diisi.                                                                |
| Kembalikan ke draf | Dipublikasikan, Diarsipkan | Listing disembunyikan sampai dipublikasikan lagi.                                                                          |

Simpan perubahan form sebelum memakai tombol-tombol ini.

Listing membutuhkan foto cover sebelum bisa dipublikasikan. Listing yang sudah dipublikasikan sebelum aturan ini ada, misalnya data demo, tetap publik namun tidak punya foto sampai foto diunggah.

### Foto

Foto dikelola di bagian **Foto** di bawah halaman edit properti.

- **Unggah foto** menerima file JPEG, PNG, dan WebP.
    - Setiap file maksimal 8 MB dan minimal lebar 800 piksel.
    - Sebuah listing maksimal memiliki 30 foto.
    - Form menampilkan batas yang benar-benar berlaku, yang bisa lebih rendah bila PHP `upload_max_filesize` lebih rendah; lihat `docs/architecture.md`.
- Setiap foto diperiksa berdasarkan isinya dan di-encode ulang ke WebP.
    - Metadata lokasi (EXIF/GPS) dan hal lain yang tertanam pada file asli dihapus.
    - File asli tidak disimpan.
    - Versi besar (longest edge 2560 px) dan thumbnail (640 px) disimpan.
- File yang gagal validasi tercantum di notifikasi error, dan tidak ada yang disimpan.
- Foto pertama menjadi cover.
    - Gunakan **Jadikan cover** untuk memilih yang lain.
    - Seret baris untuk mengubah urutan.
- **Teks alternatif** menjelaskan foto untuk screen reader.
- Menghapus cover akan mempromosikan foto berikutnya. Foto terakhir dari listing yang sudah dipublikasikan tidak bisa dihapus; arsipkan listing atau kembalikan ke draft dulu.

### Menghapus

- Menghapus properti adalah **soft delete**. Listing menghilang dari situs publik dan bisa dipulihkan dari tabel dengan filter "Dihapus". Listing yang dihapus tidak bisa diedit sampai dipulihkan.
- **Hapus permanen** hanya ditawarkan untuk listing yang sudah dihapus. Ini menghapus listing, foto, file foto, dan link amenitas. Inquiry tentang listing tetap disimpan bersama judul listing.
- Tipe properti, lokasi, atau amenitas tidak bisa dihapus saat masih dipakai oleh listing apa pun, termasuk listing yang sudah dihapus. Nonaktifkan dengan **Aktif** sebagai gantinya. Entri nonaktif tetap ada di listing lama dan ditandai "(nonaktif)" di form.
- Menghapus kontak properti memutus relasinya dari listing, yang kemudian memakai nomor WhatsApp default.
- `created_by_id` dan `updated_by_id` mencatat administrator yang membuat dan terakhir mengubah setiap listing.

## Inquiry (Pertanyaan)

Pengunjung mengirim inquiry dari form di halaman listing, atau dari halaman kontak (`/kontak`).

- Menu **Pertanyaan** menampilkan badge dengan jumlah inquiry baru.
- Buka inquiry untuk melihat detail kontak pengirim, pesan, dan listing terkait. Tautan listing membuka halaman edit listing; bila listing sudah dihapus permanen, judulnya tetap ditampilkan.
- Gunakan **Tandai diproses**, **Tandai selesai**, dan **Buka kembali** untuk melacak follow-up. Menutup inquiry memulai masa retensi.
- Inquiry dihapus otomatis 12 bulan setelah ditutup, atau 12 bulan setelah pembaruan terakhir bila belum pernah ditutup.
- Hapus inquiry manual bila pengirim meminta data mereka dihapus.
- Mengklik WhatsApp di website **tidak** membuat inquiry. Percakapan WhatsApp terjadi di luar sistem ini.

## Dashboard

Dashboard (`/admin`) menampilkan **jumlah record** dari database. Ini bukan statistik pengunjung atau conversion tracking:

- listing berdasarkan status publikasi;
- inquiry baru;
- 5 listing dengan pembaruan terbaru;
- 5 inquiry terbaru.

Setiap jumlah mengarah ke daftar yang sudah difilter sesuai.

## Konten situs

- **FAQ** menampilkan pertanyaan dan jawaban dalam teks biasa. Seret baris untuk mengurutkan ulang. Matikan **Tampilkan di situs** untuk menyembunyikan pertanyaan tanpa menghapusnya.
- **Pengaturan situs** mengedit pengaturan website publik:
    - slogan dan teks hero;
    - teks halaman About;
    - detail kontak (WhatsApp dalam format `62…`, telepon, email, alamat, jam kantor);
    - tautan sosial (`https://` saja);
    - deskripsi SEO default.

    Kosongkan field untuk memakai teks netral bawaan, atau sembunyikan detail itu. Tulis hanya informasi yang benar tentang bisnis. Jangan menaruh password atau API key di sini; tidak ada field untuk itu.

## Belum diimplementasikan

- Autentikasi multi-factor untuk administrator. Filament 5 mendukung MFA berbasis aplikasi, dan harus ditinjau serta diaktifkan sebelum produksi.
- Cara untuk menaikkan, menurunkan, atau menonaktifkan administrator dari panel. Sampai ada fitur itu, lakukan dari database console.
- Reset password admin dari panel.
