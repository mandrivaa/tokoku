# Struktur Database TOKOKU

Dokumen ini merangkum struktur basis data utama yang digunakan pada aplikasi TOKOKU dan sumber utamanya adalah database `db_tokoku` yang tersedia pada MariaDB lokal serta dump SQL dari repository GitHub `stokpribadidipa-ship-it/db_tokoku`.

## 1. Tabel utama

### `tbl_pelanggan`
- `id_pelanggan` (PK, INT, AUTO_INCREMENT)
- `nama_pelanggan` (VARCHAR 100)
- `kota` (VARCHAR 50)
- Relasi: satu pelanggan memiliki banyak transaksi `tbl_transaksi`

### `tbl_transaksi`
- `id_transaksi` (PK, INT, AUTO_INCREMENT)
- `tanggal` (DATE)
- `id_pelanggan` (FK ke `tbl_pelanggan.id_pelanggan`)
- `total_belanja` (DECIMAL 12,2)
- Relasi: satu transaksi memiliki banyak detail `tbl_detail_transaksi`

### `tbl_detail_transaksi`
- `id_detail` (PK, INT, AUTO_INCREMENT)
- `id_transaksi` (FK ke `tbl_transaksi.id_transaksi`)
- `nama_produk` (VARCHAR 100)
- `jumlah` (INT)
- `harga` (DECIMAL 12,2)

### `tbl_cabang`
- `id_cabang` (PK)
- `kota` (VARCHAR 50)

### `log_pelanggan`
- Log otomatis setelah insert pelanggan baru.

### `log_perubahan_pelanggan`
- Log otomatis saat ada update data pelanggan.

## 2. Relasi

- `tbl_pelanggan` 1-to-many `tbl_transaksi`
- `tbl_transaksi` 1-to-many `tbl_detail_transaksi`
- Semua relasi didefinisikan dengan foreign key pada MariaDB.

## 3. View penting

- `view_pelanggan`: menampilkan data pelanggan
- `view_transaksi_pelanggan`: gabungan transaksi dan data pelanggan
- `view_total_belanja`: agregasi total belanja per pelanggan

## 4. Stored procedure dan fungsi

- `CariPelanggan`, `CekTransaksi`, `HitungPelanggan`, `LaporanTransaksi`, `TambahPelanggan`, `TampilPelanggan`
- `HitungDiskon`, `HitungPajak`, `HitungTotal`, `KategoriBelanja`, `KonversiNilai`

Fungsi dan prosedur ini tetap dipertahankan untuk kompatibilitas data, dan aplikasi Laravel memanfaatkan struktur relasi serta tabel asli sebagai sumber utama untuk fitur POS, pelanggan, dan laporan.

## 5. Struktur tambahan untuk aplikasi TOKOKU

Karena database sumber utama belum mencakup produk dan pengguna sistem, aplikasi menambahkan tabel berikut agar sesuai kebutuhan admin dan kasir:

- `users` (Laravel auth)
- `categories`
- `products`

Kolom baru pada `users`:
- `role` (`admin`, `cashier`, atau `pelanggan`; disimpan sebagai string)
- `phone`
- `is_active`

Tabel tambahan untuk laporan neraca:
- `tbl_akun_neraca` menyimpan master `kode_akun` unik, `kategori`, dan `nama_akun`.
- `tbl_saldo_neraca` menyimpan saldo snapshot manual per akun dan tanggal laporan.
- Kategori akun meliputi enam kelompok Neraca serta pendapatan dan beban.
- `tbl_jurnal` mengelompokkan jurnal per sumber; `tbl_jurnal_detail` menyimpan tanggal, tipe (CD/CR/SJ/PJ/GJ), referensi, keterangan, akun, debet, dan kredit.
- Setiap jurnal otomatis harus seimbang. POS, pembelian, dan pengeluaran membuat jurnal untuk transaksi baru.
- Buku Besar menggunakan snapshot saldo sebelum tanggal mulai sebagai saldo awal, lalu menghitung mutasi dan saldo berjalan dari detail jurnal.

## 6. Catatan implementasi

- Tidak menghapus atau memodifikasi tabel yang sudah ada di `db_tokoku`.
- Tabel asli tetap dipakai untuk data pelanggan dan transaksi.
- Struktur tambahan dibuat hanya untuk kebutuhan autentikasi, manajemen user, dan katalog produk.
