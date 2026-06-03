# Dashboard Monitoring Pemesanan Kegiatan

Sistem ini menyediakan dashboard monitoring pemesanan kegiatan lengkap dengan:
- Ringkasan jumlah pemesanan, kegiatan, vendor, pack, dan status pembayaran.
- Tabel detail pemesanan dengan data kegiatan, vendor, jumlah pack, dan pembayaran.
- Export ke Excel-compatible CSV.
- Print-friendly view.

## Penggunaan
1. Sesuaikan `config.php` dengan kredensial database MySQL Anda.
2. Buka browser ke `http://localhost/pln/install.php` untuk membuat database dan tabel.
3. Setelah instalasi berhasil, buka `http://localhost/pln/index.php`.
4. Klik tombol "Download Excel (CSV)" untuk mengunduh laporan.

## File penting
- `config.php` — konfigurasi koneksi database.
- `database.sql` — skema database dan data contoh.
- `install.php` — skrip instalasi database dan data awal.
- `index.php` — dashboard monitoring dan export.
- `pemesanan.php` — halaman input dan daftar pemesanan.
- `kegiatan.php` — manajemen kegiatan.
- `vendor.php` — manajemen vendor.
- `pack.php` — manajemen pack.
- `db.php` — helper koneksi database dan format rupiah.

## Penyesuaian
- Jika Anda ingin menggunakan nama database lain, ubah `db_name` di `config.php`.
- Jika struktur tabel berbeda, sesuaikan query di `index.php` dan `database.sql`.
