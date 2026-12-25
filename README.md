# MarketTrust

MarketTrust adalah marketplace produk digital dengan forum, pesan langsung, dan rekening bersama simulatif. Pembeli dapat memilih penawaran di katalog atau menyepakati harga dan tenggat bersama penjual melalui chat. Kedua jalur menghasilkan catatan transaksi yang dapat ditinjau saat penyerahan, konfirmasi, atau komplain.

**PBL Milestone 3 · Kelompok 3 · SIB 3D · Politeknik Negeri Malang · 2026/2027**

Tim terdiri dari Muhammad Ali Mirza, Muhammad Atabik Zinky, Fadhil Syahidan Arizky, dan Christoforus Avrio Witoberd.

[Aplikasi demo](https://markettrust.store/) · [Marketplace](https://markettrust.store/marketplace) · [Laporkan kendala](https://github.com/A1liiii/markettrust/issues)

Pembayaran menggunakan Midtrans Sandbox. Gunakan data fiktif dan simulator saat mencoba transaksi. Jangan mengirim uang sungguhan.

## Kontribusi tim

Tabel ini merangkum 38 pull request (PR) yang digabungkan hingga PR #38 berdasarkan pembuat PR. Tautan di kolom terakhir menunjukkan contoh perubahan yang dapat diperiksa. Pekerjaan bersama, pengujian, dokumentasi, dan integrasi juga berkontribusi pada hasil akhir.

| Anggota | Akun GitHub | PR digabung | Contoh pekerjaan |
| --- | --- | ---: | --- |
| Muhammad Ali Mirza | A1liiii | 19 | Integrasi Midtrans, rekonsiliasi pembayaran, pencairan, dan pengembalian dana ([#12](https://github.com/A1liiii/markettrust/pull/12), [#18](https://github.com/A1liiii/markettrust/pull/18), [#25](https://github.com/A1liiii/markettrust/pull/25)) |
| Muhammad Atabik Zinky | Muhammad-Zinky | 9 | Rekening pencairan penjual, lampiran pesan, dan penghitung produk terjual ([#14](https://github.com/A1liiii/markettrust/pull/14), [#17](https://github.com/A1liiii/markettrust/pull/17), [#38](https://github.com/A1liiii/markettrust/pull/38)) |
| Fadhil Syahidan Arizky | F4dhil54 | 4 | Katalog penjual, penyerahan produk, dan pratinjau foto ([#4](https://github.com/A1liiii/markettrust/pull/4), [#16](https://github.com/A1liiii/markettrust/pull/16), [#35](https://github.com/A1liiii/markettrust/pull/35)) |
| Christoforus Avrio Witoberd | AvrioWitoberd | 6 | Forum, notifikasi, pencarian, dan filter marketplace ([#5](https://github.com/A1liiii/markettrust/pull/5), [#13](https://github.com/A1liiii/markettrust/pull/13), [#33](https://github.com/A1liiii/markettrust/pull/33), [#36](https://github.com/A1liiii/markettrust/pull/36)) |

## Menjalankan aplikasi secara lokal

Siapkan Git, PHP 8.5 dengan PDO PostgreSQL dan SQLite, Composer 2, Node.js 22.23.x, npm 10, serta PostgreSQL dengan SSL aktif. Proyek menggunakan Laravel 13 dan Vite. Jalankan perintah berikut dari terminal Bash.

```bash
git clone https://github.com/A1liiii/markettrust.git
cd markettrust
cp .env.example .env
composer install
npm ci
php artisan key:generate
```

### Basis data

Gunakan basis data PostgreSQL baru yang terpisah dari produksi. Misalnya, buat basis data `markettrust_dev` lalu hubungkan klien SQL ke basis data itu sebagai pengguna aplikasi. Jalankan perintah berikut dengan hak membuat skema.

```sql
CREATE SCHEMA IF NOT EXISTS markettrust AUTHORIZATION CURRENT_USER;
```

Atur nilai berikut di `.env`. Isi `DB_USERNAME` dan `DB_PASSWORD` dengan kredensial lokal. Kosongkan `DB_URL` jika menggunakan pengaturan per kolom. Koneksi PostgreSQL dalam [config/database.php](config/database.php) menggunakan `search_path=markettrust` dan `sslmode=require`.

```dotenv
APP_ENV=local
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=pgsql
DB_URL=
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=markettrust_dev
MAIL_MAILER=log
MIDTRANS_IS_PRODUCTION=false
```

### Migrasi, katalog, dan server

```bash
php artisan config:clear
php artisan migrate
php artisan db:seed --class=DigitalCatalogExpansionSeeder
php artisan storage:link
npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

Buka [halaman utama lokal](http://127.0.0.1:8000). Seeder mengisi katalog produk dan varian. Penjual perlu menerbitkan penawaran agar produk dapat dibeli.

Biarkan server berjalan. Jalankan `php artisan queue:work` di terminal kedua dan `php artisan schedule:work` di terminal ketiga dari direktori proyek. [Penjadwal](routes/console.php) memeriksa tenggat pembayaran, penyerahan, konfirmasi, dan komplain setiap menit.

## Akun uji lokal

Pada instalasi lokal baru, buka [Daftar](http://127.0.0.1:8000/register) dan buat ketiga akun di bawah. Pilih kata sandi unik untuk masing-masing akun. Keluar setelah setiap pendaftaran. Identitas ini hanya berlaku di instalasi yang Anda siapkan.

| Peran | Username | Email contoh | Skenario |
| --- | --- | --- | --- |
| Pembeli | `buyer_demo` | `buyer@example.com` | Cari penawaran, bayar di Sandbox, lalu periksa hasil. |
| Penjual | `seller_demo` | `seller@example.com` | Atur rekening uji, terbitkan penawaran, dan serahkan produk. |
| Admin | `admin_demo` | `admin@example.com` | Periksa transaksi, komplain, dan pencairan simulatif. |

Pembeli dan penjual menggunakan tipe akun `USER`. Untuk menyiapkan admin, pastikan akun ketiga baru saja Anda daftarkan sendiri di basis data lokal yang terisolasi. Jalankan kueri berikut **hanya pada basis data uji tersebut**.

```sql
UPDATE markettrust.users
SET account_type = 'ADMIN'
WHERE username = 'admin_demo' AND email = 'admin@example.com'
RETURNING username, account_type;
```

Pastikan tepat satu baris menampilkan `admin_demo` dan `ADMIN`. Masuk kembali lewat [Login](http://127.0.0.1:8000/login) dengan username atau email dan kata sandi yang dibuat tadi. Admin dapat membuka [panel pengelolaan](http://127.0.0.1:8000/admin). Untuk mencoba pembeli dan penjual bersamaan, gunakan dua profil peramban berbeda.

## Integrasi dan alur transaksi

- **Pembayaran** — Isi `MIDTRANS_SERVER_KEY` dan `MIDTRANS_CLIENT_KEY` dengan kunci Sandbox milik penguji. Pertahankan `MIDTRANS_IS_PRODUCTION=false`. Untuk menerima notifikasi, arahkan Midtrans ke URL HTTPS lingkungan uji yang dapat dijangkau dari internet dengan jalur `/api/midtrans/notification`. URL localhost tidak dapat menerima notifikasi dari Midtrans.
- **Google OAuth** — Untuk login Google, isi `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, dan `GOOGLE_REDIRECT_URI`. Daftarkan URI yang sama dengan jalur `/auth/google/callback` di Google. Login lokal tersedia tanpa OAuth.
- **Berkas** — Untuk Supabase Storage, isi `SUPABASE_URL`, `SUPABASE_SECRET_KEY`, dan `SUPABASE_BUCKET`. Penyimpanan lokal menggunakan disk publik Laravel.
- **Email** — Dengan `MAIL_MAILER=log`, periksa log Laravel untuk pesan uji. Simpan seluruh rahasia di lingkungan lokal. Jangan mengunggah `.env`, kunci, atau log berisi data pribadi.

Setelah mengubah konfigurasi, jalankan `php artisan config:clear` dan mulai ulang server serta worker.

1. Penjual memilih varian di katalog, mengisi rincian produk dan harga, lalu menerbitkan penawaran.
2. Pembeli membuka penawaran atau menyepakati ketentuan di chat, lalu memeriksa tagihan.
3. Pembeli menyelesaikan pembayaran uji melalui [simulator Midtrans](https://simulator.sandbox.midtrans.com/). Penjual menunggu status pembayaran terkonfirmasi di aplikasi.
4. Penjual menyerahkan produk digital. Pembeli memeriksa hasil sebelum mengonfirmasi atau mengajukan komplain beserta bukti.
5. Admin memeriksa transaksi dan mencatat pencairan simulatif setelah konfirmasi. Jika ada komplain, admin meninjau bukti terlebih dahulu.

## Pengujian

Gunakan lingkungan uji yang terpisah dari produksi. [PHPUnit](phpunit.xml) dikonfigurasi menggunakan SQLite dalam memori. Cypress mengakses server lokal di `http://127.0.0.1:8000` dan dapat mengubah data uji.

```bash
php artisan test
npx cypress install
npm run cypress:run
```

Instalasi biner Cypress dilakukan secara eksplisit karena [konfigurasi npm](.npmrc) menonaktifkan skrip instalasi otomatis. Catatan pengujian terdahulu tersedia di [docs](docs/).
