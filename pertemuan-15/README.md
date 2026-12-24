# P15 - Laporan Lanjutan, Pencetakan, dan Penguatan Arsitektur MVC

## A. Validasi Baseline P14
| Komponen | Hasil Pemeriksaan | Status |
|---|---|---|
| Sumber artefak P14 | Proyek dpwl-2522500013 (README P14) | Sesuai |
| Workspace dan konfigurasi | base_url dan RewriteBase `/dpwl-2522500013/` | Sesuai |
| Struktur aplikasi dan MVC | Controller, Model, View, config, helper, templat tersedia | Sesuai |
| Koneksi basis data | MySQLi ke `db_dpwl_adit`; koneksi belum dijalankan | Belum Diperiksa |
| Route Laporan Sewa | `admin/laporan/sewa` tersedia | Sesuai |
| Controller Laporan Sewa | Method `sewa()` tersedia | Sesuai |
| Model pengolahan laporan | `getLaporanTransaksi()` tersedia | Sesuai |
| View Laporan Sewa | `admin/laporan_sewa.php` tersedia | Sesuai |
| Fitur P1–P14 | Belum diuji di Laragon | Belum Diperiksa |
| Pengujian kondisi awal | Belum diuji di Laragon | Belum Diperiksa |

**Temuan dan perbaikan:** berkas `.sql` tidak ada dalam arsip yang diperiksa.
**Status Baseline P14:** menunggu pengujian di Laragon.

## B. Analisis Kebutuhan Laporan Lanjutan dan Pencetakan
### B.1. Kebutuhan Laporan Lanjutan
Melanjutkan Laporan Sewa P14 dengan filter periode: periode, rincian transaksi, jumlah transaksi, total pembayaran sewa, total denda.
### B.2. Kebutuhan Keluaran Cetak
Parameter periode sama dengan layar, rincian dan rekapitulasi, CSS `@media print`, `window.print()`, elemen antarmuka disembunyikan, akses khusus admin.
### B.3–B.4. Pemetaan MVC
| Komponen | File/Method | Tanggung Jawab |
|---|---|---|
| Model | `Dasbor_model::getLaporanTransaksi()` | Mengambil data (digunakan kembali) |
| Controller | `sewa()`, `cetakSewa()`, `ambilDataLaporanSewa()` | Akses, parameter, rekapitulasi |
| View | `laporan_sewa.php`, `laporan_sewa_cetak.php` | Tampilan layar dan cetak |
| Route | `admin/laporan/sewa/cetak` | Menuju `cetakSewa()` |
### B.5. Ketentuan
Model P14 digunakan kembali, fitur P1–P14 dipertahankan, struktur basis data tidak diubah.

## C. Pengolahan Data Laporan
`application/models/Dasbor_model.php`, method `getLaporanTransaksi($tanggalMulai, $tanggalSelesai)`: MySQLi, prepared statement, INNER JOIN, subquery, COUNT()/SUM(), filter `tgl_mulai`.
- Periode, kondisi data, dan kecocokan dengan basis data: **belum diperiksa**.
- Kesimpulan: dari peninjauan kode, Model dapat digunakan kembali; subquery mencegah penggandaan nilai.

## D. Controller Laporan dan Keluaran Cetak
`Laporan_controller.php`: `sewa()`, `cetakSewa()`, `ambilDataLaporanSewa()`, `validasiTanggal()`, `wajibMetode()`. Menerapkan akses admin, metode GET, validasi tanggal dan urutannya, serta penanganan kesalahan.
### D.4. Hasil Pengujian (PHP 8.3 CLI dengan Model tiruan, bukan basis data)
- Periode valid: data dan rekapitulasi `sewa()` dan `cetakSewa()` sama. Berhasil.
- Tanggal `2026-02-30`: ditolak. Berhasil.
- Tanggal mulai melebihi selesai: ditolak. Berhasil.
- Halaman di peramban, periode kosong, akses tanpa login: belum diperiksa.

## E. Route dan Navigasi
| No. | Aspek | Hasil Aktual | Status |
|---|---|---|---|
| 1 | Route laporan | Menuju `Laporan_controller/sewa` | Sesuai (tinjauan kode) |
| 2 | Pemanggilan `sewa()` | Belum diuji di peramban | Belum Diperiksa |
| 3 | Menu Laporan | Tautan ada di sidebar | Sesuai (tinjauan kode) |
| 4 | Menu Dasbor Analitik | Ada di sidebar | Sesuai (tinjauan kode) |
| 5 | Route dan menu P1–P14 | Tidak dihapus; belum diuji | Belum Diperiksa |
| 6 | Akses admin | `require_admin_login()` terpasang; belum diuji | Belum Diperiksa |

## F. View Laporan dan Keluaran Cetak
- `laporan_sewa.php`: tombol Cetak Laporan, meneruskan periode, tab baru.
- `laporan_sewa_cetak.php` (baru): judul, periode, rekapitulasi, rincian; `@page` A4 landscape, `@media print`, `window.print()`.

### F.3. Hasil Pengujian
| Skenario | Status |
|---|---|
| Tombol cetak dan parameter periode | Belum Diperiksa |
| Kesesuaian rekapitulasi dan rincian | Belum Diperiksa |
| Data kosong | Belum Diperiksa |
| Pratinjau cetak dan simpan PDF | Belum Diperiksa |
| Akses route cetak tanpa login | Belum Diperiksa |

Pemeriksaan sintaks PHP (`php -l`) pada `application/`: tidak ada kesalahan.

## G. Penguatan Arsitektur MVC
### Alur Pemrosesan
`index.php` → Router (`routes.php`) → `Laporan_controller` → `Dasbor_model` → MySQL → Controller → View.
### Pemisahan Tanggung Jawab
- Front Controller dan Router: menerima permintaan dan menentukan tujuan.
- Controller: akses, parameter, alur, pemilihan View.
- Model: kueri dan pengambilan data.
- View: penyajian tanpa kueri basis data.
### Pemetaan ke CodeIgniter 3 (konseptual)
| Komponen | Homemade MVC DPWL | CodeIgniter 3 |
|---|---|---|
| Front Controller | `index.php` | `index.php` |
| Routing | `system/core/Router.php`, `application/config/routes.php` | `system/core/Router.php`, `application/config/routes.php` |
| Controller / Model / View | `application/controllers`, `models`, `views` | sama |
| Konfigurasi | `application/config/` | `application/config/` |
### Kesimpulan
Pemisahan tanggung jawab MVC memungkinkan satu sumber data dipakai untuk dua tampilan. Konsep ini menjadi dasar mempelajari framework web.

## Gambar 1. 
![Gambar 1](dokumentasi/1.png)

### Gambar 2. 
![Gambar 2](dokumentasi/2.png)
### Gambar 3. 
![Gambar 3](dokumentasi/3.png)