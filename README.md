# TOKOKU

TOKOKU adalah aplikasi point of sale (POS) dan manajemen toko berbasis web yang dibangun menggunakan Laravel, Vue 3, Inertia.js, dan Bootstrap 5. Aplikasi ini dibuat untuk kebutuhan toko retail modern dengan fitur utama penjualan, produk, pelanggan, supplier, transaksi, laporan, serta autentikasi multi-user.

## Fitur utama

- Dashboard admin
- POS / kasir
- Manajemen produk dan kategori
- Manajemen pelanggan
- Manajemen supplier
- Manajemen pengguna
- Membership pelanggan dengan kartu QR
- Poin loyalitas, reward, dan promo member
- Transaksi dan riwayat penjualan
- Pembayaran QRIS statis dengan unggah bukti dan verifikasi manual
- Dashboard status pembayaran dan performa kasir
- Laporan penjualan
- Ringkasan performa membership di dashboard dan laporan
- Upload gambar produk
- Cetak struk transaksi
- Bukti pembayaran disimpan privat; nota hanya dapat dicetak setelah transaksi lunas
- Login dan logout berbasis session Laravel

## Stack teknologi

- Laravel 12 / PHP 8.2
- Vue 3
- Inertia.js
- Bootstrap 5
- MySQL / MariaDB
- Vite

## Prasyarat

Pastikan perangkat Anda sudah memiliki:

- PHP 8.2+
- Composer
- Node.js 18+
- NPM
- MySQL/MariaDB

## Setup proyek

1. Clone repository
2. Masuk ke folder project
3. Install dependency PHP

```bash
composer install
```

4. Install dependency frontend

```bash
npm install
```

5. Copy file environment

```bash
cp .env.example .env
```

6. Atur konfigurasi database di file `.env`

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=tokoku
DB_USERNAME=root
DB_PASSWORD=
```

7. Generate app key

```bash
php artisan key:generate
```

8. Jalankan migrasi dan seeder

```bash
php artisan migrate --seed
```

9. Jalankan aplikasi

```bash
php artisan serve
```

Lalu jalankan frontend development:

```bash
npm run dev
```

## Login aplikasi

Aplikasi menggunakan autentikasi Laravel native dengan session.

### Route login

- URL login: `/login`
- URL register: `/register`
- URL dashboard setelah login: `/dashboard`

### Cara login

1. Buka halaman `/login`
2. Masukkan email dan password
3. Sistem akan melakukan validasi Laravel
4. Jika berhasil, session dibuat dan diarahkan ke dashboard
5. Untuk logout, klik tombol keluar di sidebar/topbar, lalu diarahkan kembali ke halaman login

### Akun demo

Akun biasanya dibuat melalui seeder atau register. Secara umum contoh akun yang dipakai untuk proses pengujian adalah:

```text
Email: admin@tokoku.test
Password: password
```

Seeder menyediakan akun demo untuk pengembangan. Registrasi publik hanya membuat akun pelanggan; untuk membuat akun Admin tambahan, gunakan perintah Artisan di bawah.

### Membuat akun Admin

Akun Admin baru dibuat melalui terminal. Jalankan perintah berikut dan masukkan nama, email, serta password saat diminta:

```bash
php artisan tokoku:create-admin
```

Password dimasukkan melalui prompt tersembunyi dan tidak menjadi argumen command. Admin yang sudah masuk dapat menambahkan akun Kasir dan Pelanggan melalui menu **Kelola Pengguna**; Kasir tidak memiliki akses untuk menambahkan pengguna.

## Role pengguna

Project ini membagi user menjadi:

- Admin: akses penuh ke dashboard, master data, transaksi, laporan, membership, dan pengaturan; memverifikasi semua pembayaran QRIS dan dapat memproses pengembalian
- Kasir: akses dashboard, POS, transaksi, pencarian member saat checkout, daftar pelanggan, laporan dan pembayaran miliknya sendiri
- Pelanggan: checkout melalui POS dengan metode QRIS dan mengunggah bukti untuk transaksinya sendiri

### Pembayaran QRIS

- Checkout baru selalu membuat transaksi QRIS berstatus `pending`; gambar QRIS statis resmi tidak dianggap sebagai bukti pembayaran.
- Bukti gambar JPG, PNG, atau WebP maksimal 2 MB disimpan pada disk privat.
- Admin dapat memverifikasi semua transaksi; kasir hanya dapat memverifikasi transaksi yang tercatat atas namanya. Status `paid` hanya diberikan setelah konfirmasi manual.
- Pendapatan laporan hanya menghitung transaksi lunas. Poin membership baru diberikan saat pembayaran dikonfirmasi.
- Penolakan atau pembatalan transaksi mengembalikan stok; pembatalan transaksi lunas hanya untuk admin dan membalik poin bila saldo mencukupi.

### Membership dan Loyalty

- Admin dapat mendaftarkan pelanggan lama atau membuat pelanggan baru tanpa menggandakan nomor telepon, mengelola status member, aturan poin, reward, dan promo.
- Setiap member mendapat nomor berurutan dan QR berisi token acak; pemindaian/pencarian member tersedia untuk admin dan kasir yang sudah login.
- Promo member dihitung ulang di server saat checkout. Poin dihitung dari total setelah diskon dan dicatat satu kali pada ledger.
- Penukaran reward mengunci saldo/stok dalam transaksi database dan memakai kunci idempotensi agar permintaan ulang tidak mendebit dua kali.
- Data pelanggan lama tetap disimpan di `tbl_pelanggan`; migration membership menambahkan kolom kontak yang diperlukan serta tabel membership dan ledger baru.
- Struk menampilkan identitas member dan poin transaksi; laporan PDF menyertakan ringkasan penjualan dan diskon member.

## Folder penting

- `app/Http/Controllers` → controller backend
- `app/Models` → model Eloquent
- `routes/web.php` → route utama aplikasi
- `routes/auth.php` → route autentikasi
- `resources/js/Pages` → halaman frontend Vue/Inertia
- `resources/css/app.css` → styling dan design system
- `database/migrations` → struktur database
- `database/seeders` → data awal aplikasi

## Catatan penting

- Database yang dipakai adalah database legacy `db_tokoku` sebagai sumber utama data.
- Aplikasi ini tidak menggantikan database lama dengan data dummy.
- Struktur legacy dipelihara dan dipetakan ke model Eloquent yang sesuai.
- Upload gambar produk disimpan pada storage Laravel dan ditampilkan di aplikasi.

## Developer note

Project ini bertujuan untuk menjadi aplikasi POS yang siap dipakai dalam kebutuhan usaha ritel, bukan sekadar template dashboard biasa. UI dibuat dengan pendekatan premium dan modern agar tampil seragam di seluruh modul.
