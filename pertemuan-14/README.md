# P14 - Dasbor Analitik dan Laporan Transaksi Berbasis MVC

## Berkas yang diubah
| Berkas | Perubahan |
|---|---|
| application/models/Dasbor_model.php | Diisi: indikator, grafik, laporan (prepared statement, subquery) |
| application/controllers/Admin.php | Autentikasi, validasi periode, data dasbor |
| application/controllers/Laporan_controller.php | Baru: laporan sewa dan rekapitulasi |
| application/config/routes.php | Route `admin/laporan/sewa` |
| application/views/templates/sidebar.php | Dasbor Analitik, Laporan Sewa, Logout |
| application/views/admin/index.php | 6 indikator, filter, grafik Doughnut |
| application/views/admin/laporan_sewa.php | Baru: filter, rekapitulasi, tabel |

Catatan: seluruh periode selain pembayaran mengikuti `t_sewa.tgl_mulai`, sesuai kode Bagian C.

## F.3. Pengujian (isi dari hasil di Laragon)
| No. | Skenario | Hasil Aktual | Status |
|---|---|---|---|
| 1 | Menampilkan dasbor analitik | ... | Belum Diperiksa |
| 2 | Filter periode dasbor | ... | Belum Diperiksa |
| 3 | Grafik transaksi berdasarkan status | ... | Belum Diperiksa |
| 4 | Halaman Laporan Sewa | ... | Belum Diperiksa |
| 5 | Filter periode laporan | ... | Belum Diperiksa |
| 6 | Ringkasan pembayaran dan denda | ... | Belum Diperiksa |
| 7 | Tabel laporan transaksi | ... | Belum Diperiksa |
| 8 | Regresi menu dan fitur P1-P13 | ... | Belum Diperiksa |

## Gambar 1. 
![Gambar 1](dokumentasi/1.png)

### Gambar 2. 
![Gambar 2](dokumentasi/2.png)
### Gambar 3. 
![Gambar 3](dokumentasi/3.png)