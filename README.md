# Eventra

Eventra adalah aplikasi web untuk membuat, mempromosikan, dan mengelola acara gratis. Mulai dari membuka pendaftaran peserta, menerbitkan tiket digital dengan kode QR, sampai memeriksa tiket saat peserta datang di hari acara.

Aplikasi ini ditujukan untuk penyelenggara acara komunitas, kampus, atau acara berskala kecil dan menengah. Semua fitur di versi MVP ini gratis untuk peserta. Pembayaran, tiket berbayar, refund, dan aplikasi mobile native belum tersedia.

## Untuk siapa Eventra?

| Peran | Yang bisa dilakukan |
| --- | --- |
| Pengunjung | Melihat daftar acara publik, mencari acara, memfilter berdasarkan kategori, format, dan tanggal, lalu membuka detail acara tanpa perlu login. |
| Peserta | Membuat akun, memverifikasi email, mendaftar ke acara gratis, melihat tiket dan kode QR di dompet tiket, serta melihat status tiket setelah check-in. |
| Penyelenggara (organizer) | Membuat profil penyelenggara, membuat dan mengelola acara, mempublikasikan atau membatalkan acara, mengatur staf, melihat peserta, mengekspor data peserta ke CSV, dan melihat analitik acara. |
| Staf acara | Membantu proses check-in hanya untuk acara yang ditugaskan kepada dirinya. Staf tidak bisa mengubah acara atau melihat data acara lain. |
| Admin platform | Mengelola kategori, meninjau dan membatalkan acara, serta menangguhkan atau memulihkan akun pengguna. Semua aksi penting tercatat di log audit. |

## Yang sudah bisa dilakukan

### Mencari dan melihat acara

- Halaman publik hanya menampilkan acara berstatus terbit yang belum berakhir.
- Pencarian dapat dilakukan berdasarkan judul, ringkasan, deskripsi, nama tempat, dan alamat.
- Filter tersedia untuk kategori, format acara (tatap muka atau online), dan tanggal mulai.
- Detail acara menampilkan jadwal sesuai zona waktu acara, lokasi atau informasi acara online, profil penyelenggara, kapasitas, dan status pendaftaran.
- Acara yang pernah terbit lalu dibatalkan tetap bisa dibuka lewat tautan langsung agar pengunjung tahu acara tersebut dibatalkan. Acara yang dibatalkan sebelum pernah terbit tidak dapat diakses publik.

### Pendaftaran dan tiket digital

- Pendaftaran hanya bisa dilakukan oleh pengguna yang sudah login dan emailnya sudah terverifikasi.
- Peserta hanya bisa mendaftar saat acara terbit, pendaftaran sedang dibuka, acara belum berakhir, dan kapasitas masih tersedia.
- Satu peserta hanya bisa memiliki satu pendaftaran untuk satu acara.
- Kapasitas tidak akan terlampaui walaupun banyak orang mendaftar pada waktu yang hampir bersamaan. Proses pendaftaran dan pembuatan tiket dijalankan dalam satu transaksi database.
- Setiap pendaftaran yang berhasil langsung mendapatkan satu tiket dengan kode referensi acak dan kode QR.
- Tiket dapat dilihat di halaman `My tickets`. Halaman tiket hanya bisa dibuka oleh pemilik tiket.
- Email konfirmasi pendaftaran dikirim melalui antrean (queue) dan berisi informasi acara serta tautan ke tiket. Jika email gagal terkirim, tiket tetap bisa diakses dari dompet tiket.

### Pengelolaan acara oleh penyelenggara

- Membuat profil penyelenggara setelah verifikasi email.
- Membuat acara sebagai draf terlebih dahulu, lalu melengkapinya sebelum diterbitkan.
- Mengatur judul, ringkasan, deskripsi, kategori, jenis acara, lokasi atau tautan acara online, jadwal, zona waktu, periode pendaftaran, dan kapasitas.
- Menerbitkan acara jika semua data wajib sudah lengkap dan valid.
- Membatalkan acara berstatus draf atau terbit. Acara yang sudah dibatalkan tidak bisa diubah lagi oleh penyelenggara.
- Tautan acara online bersifat privat dan tidak ditampilkan di halaman publik maupun email konfirmasi. Saat ini tautan tersebut belum ditampilkan otomatis di halaman tiket, sehingga penyelenggara perlu membagikannya secara terpisah kepada peserta.
- Melihat daftar peserta, mencari peserta berdasarkan nama atau email, dan mengekspor daftar peserta ke CSV.
- Melihat analitik acara: jumlah pendaftar, kapasitas terpakai, status tiket, jumlah check-in, dan tingkat kehadiran.
- Menugaskan pengguna terdaftar sebagai staf untuk acara tertentu.

### Check-in di pintu masuk

- Check-in bisa dilakukan oleh pemilik acara, admin platform, atau staf yang ditugaskan ke acara tersebut.
- Petugas dapat memasukkan kode referensi tiket secara manual atau memakai pemindai QR yang bekerja seperti keyboard (misalnya scanner USB atau Bluetooth) untuk mengetikkan kode QR ke kolom yang tersedia.
- Hasil check-in ditampilkan dengan jelas: berhasil, sudah pernah check-in, tiket tidak valid, tiket dicabut, tiket dari acara lain, atau acara sudah dibatalkan.
- Satu tiket hanya bisa check-in satu kali. Jika tiket yang sama dipindai lagi, sistem menolak dan menampilkan status sudah check-in.
- Setiap check-in mencatat petugas, acara, tiket, waktu, dan metode check-in.

### Administrasi platform

- Admin dapat mengelola kategori acara: membuat kategori baru, mengubah nama atau deskripsi, dan menonaktifkan kategori tanpa menghapus hubungannya dengan acara yang sudah ada.
- Admin dapat meninjau acara dan membatalkannya dengan alasan yang wajib diisi.
- Admin dapat meninjau pengguna, menangguhkan akun dengan alasan, dan memulihkan akun yang ditangguhkan.
- Admin tidak bisa menangguhkan dirinya sendiri atau admin platform lainnya.
- Akun yang ditangguhkan tidak bisa login dan akan keluar dari sesi yang sedang aktif.
- Perubahan kategori, pembatalan acara, serta penangguhan dan pemulihan akun dicatat di log audit.

## Mencoba alur lengkap

Bagian ini membantu Anda mencoba Eventra dari awal sampai check-in. Semua langkah dijalankan di komputer sendiri.

1. Siapkan aplikasi terlebih dahulu dengan mengikuti bagian [Menjalankan di komputer](#menjalankan-di-komputer).
2. Buka `http://localhost:8000` lalu buat akun penyelenggara di halaman **Create account**.
3. Buka email verifikasi di Mailpit (`http://localhost:8025`) dan klik tautan verifikasi.
4. Setelah login, buka halaman **Organizer** dan lengkapi profil penyelenggara.
5. Buat acara baru, isi data acara, lalu terbitkan. Acara akan muncul di halaman **Explore events**.
6. Buka jendela browser lain atau mode penyamaran, lalu daftar sebagai peserta dan verifikasi emailnya.
7. Buka detail acara dan klik **Register for free**. Tiket akan muncul di **My tickets**.
8. Kembali sebagai penyelenggara, buka menu **Staff** untuk acara tersebut dan tugaskan akun staf.
9. Login sebagai staf, buka halaman **Check-in** untuk acara tersebut, lalu masukkan kode referensi tiket atau pindai kode QR tiket.
10. Coba masukkan kode yang sama untuk kedua kalinya. Sistem harus menolak dengan pesan bahwa tiket sudah check-in.

Untuk mencoba halaman admin, buat akun admin terlebih dahulu lewat terminal:

```bash
php artisan eventra:create-admin admin@example.com
```

Perintah tersebut akan meminta password secara interaktif. Jika email sudah terdaftar, akun yang ada akan dijadikan admin platform. Perintah ini aman dijalankan berulang kali dan tidak membuat akun ganda.

## Aturan penting yang dijaga aplikasi

- **Tiket gratis saja.** Tidak ada alur pembayaran atau refund di MVP.
- **Kapasitas aman.** Pendaftaran mengunci baris acara di database, memeriksa ulang status, waktu pendaftaran, dan kapasitas, lalu membuat pendaftaran beserta tiket dalam satu transaksi.
- **Tidak ada pendaftaran ganda.** Kombinasi acara dan peserta memiliki batasan unik di database.
- **Check-in hanya sekali.** Perubahan status tiket dan pencatatan check-in dilakukan secara atomik. Percobaan bersamaan hanya menghasilkan satu check-in yang berhasil.
- **Kode QR tidak berisi data pribadi.** Kode QR hanya berisi token acak. Database hanya menyimpan hash token, bukan token aslinya. Halaman tiket memakai kode referensi acak, bukan ID database.
- **Hak akses diperiksa di server.** Menyembunyikan tombol di tampilan bukan pengaman. Setiap akses ke acara, peserta, tiket, check-in, dan halaman admin diperiksa di sisi Laravel.
- **Waktu mengikuti zona waktu acara.** Waktu disimpan dalam UTC dan ditampilkan sesuai zona waktu acara yang dipilih penyelenggara.
- **Akun dan aksi sensitif dibatasi.** Login, pendaftaran akun, reset password, pendaftaran acara, dan check-in memiliki batas percobaan. Email pengguna harus terverifikasi untuk mengakses fitur utama.

## Teknologi

| Bagian | Teknologi |
| --- | --- |
| Backend | PHP 8.3+, Laravel 13 |
| Autentikasi | Laravel Fortify |
| Jembatan server dan tampilan | Inertia.js 3 |
| Frontend | React 19, TypeScript 7 |
| Styling | Tailwind CSS 4 |
| Build tool | Vite 8 |
| Database | PostgreSQL 17 (didukung juga oleh PostgreSQL yang kompatibel) |
| Pengujian | PHPUnit 12 |
| Format kode PHP | Laravel Pint |
| CI | GitHub Actions |

Laravel menangani validasi, otorisasi, penyimpanan data, antrean email, dan aturan bisnis. React hanya menampilkan halaman dan mengirim permintaan ke server. Tidak ada API REST terpisah dan tidak ada akses langsung dari browser ke database.

## Menjalankan di komputer

### Yang dibutuhkan

Pastikan perangkat sudah memiliki:

- PHP 8.3 atau lebih baru dengan ekstensi `mbstring`, `pdo_pgsql`, `pgsql`, `gd`, `intl`, `zip`, dan `bcmath`.
- Composer 2.
- PostgreSQL 17 atau versi PostgreSQL yang kompatibel.
- Node.js 22 dan npm.
- Git.

Di Windows, Laragon bisa dipakai untuk menyediakan PHP, PostgreSQL, dan Mailpit sekaligus.

### 1. Unduh dan siapkan proyek

```bash
git clone https://github.com/felixedsntsa/eventra.git
cd eventra
composer install
npm install
```

### 2. Siapkan file lingkungan

Salin contoh konfigurasi menjadi `.env`:

```powershell
# Windows PowerShell
Copy-Item .env.example .env
```

```bash
# macOS atau Linux
cp .env.example .env
```

Lalu buat kunci aplikasi:

```bash
php artisan key:generate
```

Buka `.env` dan sesuaikan bagian berikut:

```dotenv
APP_NAME=Eventra
APP_URL=http://localhost:8000

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=eventra
DB_USERNAME=postgres
DB_PASSWORD=
```

Isi `DB_USERNAME` dan `DB_PASSWORD` sesuai pengaturan PostgreSQL di komputer Anda.

### 3. Buat database

Buat dua database PostgreSQL:

- `eventra` untuk aplikasi sehari-hari.
- `eventra_test` untuk menjalankan test otomatis.

Contoh lewat terminal:

```bash
createdb -U postgres eventra
createdb -U postgres eventra_test
```

Anda juga bisa membuatnya lewat pgAdmin atau Laragon.

### 4. Siapkan tabel dan data awal

```bash
php artisan migrate --seed
```

Perintah ini membuat semua tabel dan mengisi 10 kategori awal. Seeder juga membuat satu akun demo lokal:

- Email: `test@example.com`
- Password: `password`

Akun demo dan data seeder hanya untuk pengembangan lokal. Jangan menjalankan seeder di produksi.

Jika hanya ingin mengisi kategori tanpa akun demo, jalankan:

```bash
php artisan db:seed --class=CategorySeeder
```

### 5. Jalankan aplikasi

Cara paling mudah adalah menjalankan server Laravel, pemroses antrean email, dan Vite sekaligus:

```bash
composer run dev
```

Setelah berjalan, buka `http://localhost:8000`.

Jika Anda lebih suka menjalankan terpisah:

```bash
php artisan serve
php artisan queue:work
npm run dev
```

Untuk membuat build frontend siap produksi:

```bash
npm run build
```

### Email lokal

Secara bawaan, `.env.example` mengarahkan email ke Mailpit di `smtp://127.0.0.1:1025`. Jika Mailpit aktif, buka `http://localhost:8025` untuk melihat email verifikasi dan konfirmasi pendaftaran.

Jika tidak ingin menjalankan Mailpit, ubah `.env`:

```dotenv
MAIL_MAILER=log
```

Email akan ditulis ke `storage/logs/laravel.log`.

Email konfirmasi pendaftaran dikirim lewat antrean. Karena itu, pastikan `php artisan queue:work` atau `composer run dev` sedang berjalan agar email benar-benar terkirim.

## Halaman penting

| Alamat | Fungsi |
| --- | --- |
| `/` | Beranda Eventra |
| `/events` | Mencari dan melihat daftar acara publik |
| `/events/{slug}` | Detail acara dan tombol pendaftaran |
| `/login`, `/register` | Masuk dan membuat akun |
| `/my/tickets` | Dompet tiket milik peserta |
| `/my/tickets/{reference}` | Detail tiket dan kode QR |
| `/organizer` | Ringkasan acara milik penyelenggara |
| `/organizer/onboarding` | Membuat profil penyelenggara |
| `/organizer/events` | Daftar acara yang dikelola |
| `/organizer/events/{id}/participants` | Daftar peserta dan ekspor CSV |
| `/organizer/events/{id}/analytics` | Analitik acara |
| `/organizer/events/{id}/staff` | Pengaturan staf acara |
| `/organizer/events/{id}/check-in` | Halaman check-in |
| `/admin` | Ringkasan admin platform |
| `/admin/categories` | Pengelolaan kategori |
| `/admin/events` | Moderasi acara |
| `/admin/users` | Moderasi pengguna |
| `/up` | Pemeriksaan kesehatan aplikasi |

## Menjalankan test dan pengecekan

Test otomatis wajib memakai PostgreSQL dan database yang namanya berakhiran `_test`. Konfigurasi test ada di `phpunit.xml` dan secara bawaan memakai database `eventra_test`.

Pastikan database `eventra_test` sudah dibuat, lalu jalankan:

```bash
php artisan test --compact
```

Menjalankan satu file atau satu test tertentu:

```bash
php artisan test --compact tests/Feature/AcceptanceJourneyTest.php
php artisan test --compact --filter=test_name
```

Pengecekan lain yang dipakai proyek ini:

```bash
# Format kode PHP yang berubah
vendor/bin/pint --dirty --format agent

# Pemeriksaan tipe TypeScript
npm run typecheck

# Build aset frontend
npm run build
```

Test mencakup autentikasi, verifikasi email, hak akses dan IDOR, siklus hidup acara, pendaftaran, tiket, check-in, moderasi admin, ekspor CSV, notifikasi, header keamanan, batas percobaan, serta pengujian konkurensi PostgreSQL untuk pendaftaran dan check-in.

CI di GitHub Actions menjalankan Pint, pemeriksaan tipe, build frontend, migrasi database, dan seluruh test pada PostgreSQL 17 dengan PHP 8.3 dan Node.js 22.

## Struktur proyek

```text
app/
  Actions/               Proses bisnis utama, misalnya pendaftaran dan check-in
  Enums/                 Status dan jenis yang dipakai di domain
  Http/Controllers/      Controller per area: Public, Attendee, Organizer, Admin
  Http/Requests/         Validasi input dari pengguna
  Models/                Model database
  Notifications/         Email konfirmasi pendaftaran
  Policies/              Aturan hak akses
database/
  factories/             Data palsu untuk test
  migrations/            Struktur tabel database
  seeders/               Data awal seperti kategori
docs/                    Dokumen produk, arsitektur, keamanan, dan deployment
resources/
  css/app.css            Token warna, tema terang/gelap, dan gaya dasar
  js/components/         Komponen tampilan bersama
  js/layouts/            Kerangka halaman
  js/pages/              Halaman Inertia
  js/types/              Tipe data bersama untuk TypeScript
routes/web.php           Daftar alamat halaman dan aksi
tests/Feature/           Test fitur dan alur HTTP
tests/Unit/              Test unit
```

## Dokumentasi lengkap

Dokumen di folder `docs/` adalah sumber acuan produk dan teknis:

- [PRD](docs/PRD.md): tujuan produk, masalah yang diselesaikan, peran, dan kebutuhan fitur.
- [Aturan domain](docs/domain-rules.md): aturan siklus hidup acara, pendaftaran, tiket, check-in, dan moderasi.
- [Arsitektur](docs/architecture.md): pembagian tanggung jawab aplikasi dan alur permintaan.
- [Database](docs/database.md): struktur tabel, relasi, indeks, dan aturan kapasitas.
- [Keamanan](docs/security.md): autentikasi, otorisasi, perlindungan tiket QR, dan batas percobaan.
- [Desain](docs/design.md): arah visual, komponen, responsivitas, dan aksesibilitas.
- [Testing](docs/testing.md): cakupan test dan batasan pengujian saat ini.
- [Deployment](docs/deployment.md): langkah rilis, antrean, scheduler, backup, rollback, dan checklist produksi.
- [Observability](docs/observability.md): log, kesehatan aplikasi, dan pemantauan.
- [Backlog](docs/backlog.md) dan [Roadmap](docs/roadmap.md): catatan pekerjaan yang sudah selesai dan rencana berikutnya.

## Status, batasan, dan catatan produksi

- Fitur MVP utama sudah tersedia di repository ini dan dicakup oleh test otomatis.
- Deployment ke staging dan produksi belum diverifikasi. Hal-hal seperti HTTPS, cookie aman, backup dan restore PostgreSQL, antrean dan scheduler produksi, pemantauan, penyimpanan permanen, serta rahasia produksi masih harus disiapkan dan dicatat oleh operator. Lihat [checklist deployment](docs/deployment.md).
- Versi ini hanya mendukung tiket gratis. Pembayaran, tiket berbayar, refund, waitlist, kursi bernomor, acara berulang, ulasan publik, dan multi-mata uang belum tersedia.
- Setiap pengguna hanya memiliki satu profil penyelenggara. Pengelolaan banyak organisasi atau tim penyelenggara belum tersedia.
- Upload gambar sampul acara atau logo penyelenggara belum tersedia.
- Tautan acara online belum ditampilkan otomatis kepada peserta yang sudah mendaftar.
- Peserta belum bisa membatalkan pendaftaran sendiri dari halaman web.
- Pemindaian QR di halaman check-in memakai scanner eksternal yang mengetik kode ke kolom input atau input kode manual. Pemindaian langsung lewat kamera browser belum tersedia.
- Belum ada test browser end-to-end atau alat pembaca layar otomatis. Pemeriksaan manual di browser dan pembaca layar perlu dilakukan terpisah.
- Teks antarmuka aplikasi saat ini berbahasa Inggris, sedangkan README ini ditulis dalam bahasa Indonesia.

## Lisensi

Proyek ini menggunakan lisensi MIT.
