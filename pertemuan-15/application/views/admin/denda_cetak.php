<?php
$b=$bukti??[]; $e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$rp=static fn($v)=>'Rp '.number_format((float)$v,0,',','.');
$total=(int)($b['telat_jam']??0)*(int)($b['tarif_per_jam']??0);
?>
<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Bukti Denda <?= $e($b['kode_denda']??'') ?></title>
<link rel="stylesheet" href="<?= $e(base_url('../template/AdminLTE-2.4.18/bower_components/bootstrap/dist/css/bootstrap.min.css')) ?>">
<style>body{background:#f3f6fa;color:#263445}.paper{max-width:850px;margin:35px auto;background:#fff;padding:38px;border:1px solid #dce3eb;border-radius:8px}.head{border-bottom:3px solid #2476b9;padding-bottom:18px;margin-bottom:25px}.amount{font-size:25px;font-weight:700;color:#145da0}.muted{color:#718096}@media print{body{background:#fff}.paper{border:0;margin:0;max-width:none;padding:15px}.no-print{display:none!important}}</style></head><body>
<div class="paper"><div class="head"><h2><strong>RENTAL</strong> <small>Bukti Pencatatan Denda</small></h2><p class="muted">Dokumen administrasi biaya keterlambatan pengembalian kendaraan</p></div>
<div class="row"><div class="col-xs-6"><strong>Kode Denda</strong><p><?= $e($b['kode_denda']) ?></p><strong>Kode Pengembalian</strong><p><?= $e($b['kode_kembali']) ?></p></div><div class="col-xs-6 text-right"><strong>Tanggal Pengembalian</strong><p><?= $e($b['tgl_wkt_blk']) ?></p><strong>Kode Transaksi</strong><p><?= $e($b['kode_sewa']) ?></p></div></div><hr>
<h4>Informasi Penyewa</h4><table class="table table-bordered"><tr><th width="35%">Username</th><td><?= $e($b['user_plg']) ?></td></tr><tr><th>Nama</th><td><?= $e($b['nm_lngkp']) ?></td></tr><tr><th>Nomor HP</th><td><?= $e($b['no_hp']) ?></td></tr></table>
<h4>Rincian Perhitungan</h4><table class="table table-bordered"><tr><th>Jumlah jam keterlambatan</th><td class="text-right"><?= (int)$b['telat_jam'] ?> jam</td></tr><tr><th>Tarif per jam</th><td class="text-right"><?= $rp($b['tarif_per_jam']) ?></td></tr><tr><th>Total denda</th><td class="text-right amount"><?= $rp($total) ?></td></tr></table>
<p class="muted">Rumus: jumlah jam keterlambatan × tarif denda per jam.</p><p class="muted">Bukti ini diterbitkan oleh sistem berdasarkan pencatatan admin.</p>
<div class="text-right no-print"><button class="btn btn-primary" onclick="window.print()"><i class="glyphicon glyphicon-print"></i> Cetak / Simpan PDF</button> <button class="btn btn-default" onclick="window.close()">Tutup</button></div></div></body></html>
