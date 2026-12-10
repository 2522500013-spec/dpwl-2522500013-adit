# pertemuan-12
# P12 - Penyelesaian atau Pengembalian Objek Transaksi dengan MVC

## A. Dokumentasi Persiapan Baseline P11

Proyek P12 dikembangkan dari source code P11 `dpwl-2522500002`. Struktur homemade MVC, konfigurasi MySQLi, fitur katalog, transaksi, pembayaran, pelunasan, manajemen admin, manajemen penyewa, kendaraan, dan serah terima dipertahankan.

## B. Fitur P12 yang Ditambahkan

- `application/models/Pengembalian_model.php`: daftar transaksi yang memenuhi syarat, detail transaksi, seluruh kendaraan, pembuatan kode RET, validasi dan transaksi database.
- `application/controllers/Pengembalian_controller.php`: autentikasi admin, validasi metode HTTP, CSRF, daftar, detail, dan proses.
- `application/views/admin/pengembalian.php`: daftar transaksi siap dikembalikan.
- `application/views/admin/pengembalian_detail.php`: informasi transaksi, penyewa, pembayaran pelunasan, kendaraan, dan formulir pengembalian.
- Route `admin/pengembalian`, `admin/pengembalian/detail/{kode}`, dan `admin/pengembalian/proses/{kode}`.
- Menu Pengembalian ditambahkan pada sidebar admin tanpa mengubah menu P11 lainnya.

## C. Aturan Bisnis

1. Transaksi harus berstatus `lunas`.
2. Pembayaran DP dan pelunasan harus berstatus `valid`.
3. Pembayaran pelunasan harus milik transaksi tersebut dan belum pernah dipakai pada `t_kembali`.
4. Transaksi harus mempunyai sekurang-kurangnya satu kendaraan.
5. Pengembalian dicatat satu kali untuk satu transaksi dan seluruh kendaraan diproses bersama.
6. Keterangan wajib diisi, maksimal 255 karakter.
7. Kode pengembalian menggunakan format `RET/YYYYMMDD/NN`.
8. Waktu aktual menggunakan `Asia/Jakarta` dan disimpan pada `t_kembali.tgl_wkt_blk`.
9. Normal: transaksi `selesai`, seluruh kendaraan `tersedia`.
10. Terlambat: transaksi tetap `lunas` untuk menunggu proses denda P13, seluruh kendaraan `tersedia`.
11. Rusak: transaksi `selesai`, seluruh kendaraan `tidaktersedia`.

## D. Persiapan Database

Pastikan tabel `t_kembali` sudah tersedia sesuai baseline P11. Jalankan penyesuaian enum berikut pada database `db_dpwl_naufal` bila definisi `stts_blk` belum memuat ketiga nilai P12:

```sql
ALTER TABLE t_kembali
MODIFY COLUMN stts_blk
ENUM('normal', 'terlambat', 'rusak')
COLLATE utf8mb4_unicode_520_ci
NOT NULL DEFAULT 'normal';
```

Kolom yang digunakan oleh implementasi P12 pada `t_kembali`: `kode_kembali`, `tgl_wkt_blk`, `stts_blk`, `ket_blk`, dan `kode_bayar`. Periksa nama dan tipe kolom pada phpMyAdmin sebelum menjalankan fitur. Jangan membuat tabel/kolom tambahan tanpa mencocokkan struktur baseline P11 dan ketentuan modul.

## E. Cara Menjalankan

1. Ekstrak folder proyek ke `C:\laragon\www\dpwl-2522500002`.
2. Jalankan Apache dan MySQL melalui Laragon.
3. Pastikan database `db_dpwl_naufal` sudah diimpor dan konfigurasi `application/config/database.php` sesuai lingkungan lokal.
4. Pastikan tabel `t_kembali` dan kolom-kolom yang disebutkan di atas tersedia.
5. Login sebagai admin, lalu buka menu **Pengembalian** atau URL `http://localhost/dpwl-2522500002/admin/pengembalian`.
6. Pilih transaksi, periksa informasi pembayaran dan semua kendaraan, isi kondisi serta keterangan, lalu konfirmasi.

## F. Pengujian yang Harus Dilakukan

Isi hasil aktual setelah menguji pada database lokal. Jangan menandai skenario berhasil sebelum memeriksa aplikasi dan phpMyAdmin.

| No. | Skenario | Hasil aktual | Status |
|---|---|---|---|
| 1 | Daftar transaksi siap dikembalikan | Belum diuji pada database lokal | Belum diuji |
| 2 | Detail transaksi dan semua kendaraan | Belum diuji pada database lokal | Belum diuji |
| 3 | Pengembalian normal | Belum diuji pada database lokal | Belum diuji |
| 4 | Pengembalian terlambat | Belum diuji pada database lokal | Belum diuji |
| 5 | Pengembalian rusak | Belum diuji pada database lokal | Belum diuji |
| 6 | Transaksi belum lunas | Belum diuji pada database lokal | Belum diuji |
| 7 | Pembayaran tidak valid/bukan milik transaksi | Belum diuji pada database lokal | Belum diuji |
| 8 | Pembayaran pelunasan sudah digunakan | Belum diuji pada database lokal | Belum diuji |
| 9 | Transaksi tanpa kendaraan | Belum diuji pada database lokal | Belum diuji |
| 10 | Keterangan kosong atau lebih dari 255 karakter | Belum diuji pada database lokal | Belum diuji |
| 11 | Kegagalan penyimpanan dan rollback | Belum diuji pada database lokal | Belum diuji |

Periksa konsistensi tabel `t_kembali`, `t_sewa`, dan `t_mobil` setelah setiap pengujian. Pastikan kode pembayaran tidak digunakan ulang.

## G. Catatan Validasi

Paket ini berisi implementasi P12 dan skrip penyesuaian struktur enum, bukan ekspor database lengkap. Ekspor `.sql` final harus dibuat dari phpMyAdmin setelah database lokal diperbarui agar struktur dan data yang diekspor benar-benar sesuai dengan database milik mahasiswa.
