# P11 – Pemenuhan atau Penyerahan Objek Transaksi dengan MVC

## Implementasi
- Model `application/models/SerahTerima_model.php`: daftar, detail transaksi, kendaraan, validasi dan transaksi database.
- Controller `application/controllers/SerahTerima_controller.php`: daftar, detail, konfirmasi POST, validasi admin, CSRF, unggahan dokumen, PRG.
- Route dan menu admin ditambahkan untuk serah terima.
- View daftar dan detail/konfirmasi serah terima tersedia.

## Persyaratan bisnis
Transaksi harus berstatus disetujui, tepat satu DP valid, dokumen KTP dan SIM A tersedia serta minimal satu kendaraan. Konfirmasi mencatat waktu aktual pada `wkt_ambil`, mengubah `status_sewa` menjadi `aktif`, dan tidak mengubah status kendaraan yang telah `disewa`.

## Pengujian
Pemeriksaan sintaks PHP dilakukan pada berkas implementasi. Pengujian fungsional melalui aplikasi perlu dilakukan pada lingkungan Laragon dengan database yang aktif: skenario transaksi valid, DP tidak valid, dokumen kurang, tanpa kendaraan, dan konfirmasi berulang.
