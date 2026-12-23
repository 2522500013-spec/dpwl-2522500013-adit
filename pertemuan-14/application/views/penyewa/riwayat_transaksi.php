<?php
require __DIR__.'/../katalog/header.php';
require __DIR__.'/../katalog/navbar.php';
$riwayat=$riwayat??[];
$e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$rp=static fn($v)=>'Rp '.number_format((float)$v,0,',','.');
$labels=['diajukan'=>'Diajukan','disetujui'=>'Disetujui','ditolak'=>'Ditolak','aktif'=>'Aktif','lunas'=>'Lunas','selesai'=>'Selesai','batal'=>'Dibatalkan'];
$colors=['diajukan'=>'warning','disetujui'=>'info','ditolak'=>'danger','aktif'=>'primary','lunas'=>'success','selesai'=>'secondary','batal'=>'dark'];
?>
<style>.history-hero{background:linear-gradient(120deg,#145da0,#2785c5);color:white;padding:32px 0}.history-card{border:1px solid #e2e8f0;border-radius:12px;overflow:hidden}.history-card .card-header{background:#f5f8fb;padding:18px}.history-table th{white-space:nowrap;background:#f1f5f9}.history-empty{padding:55px 20px;text-align:center;color:#64748b}</style>
<section class="history-hero"><div class="container"><h1>Riwayat Transaksi</h1><p class="mb-0">Seluruh transaksi yang tercatat pada akun penyewa Anda.</p></div></section>
<section class="container py-5">
<?php if(empty($riwayat)): ?><div class="alert alert-info">Belum terdapat transaksi pada akun Anda.</div>
<?php else: ?><h2 class="h4 mb-4">Daftar Transaksi (<?= count($riwayat) ?>)</h2>
<?php foreach($riwayat as $i=>$trx): $status=(string)($trx['status_sewa']??'');$id='riwayat-detail-'.$i; ?>
<article class="card history-card shadow-sm mb-4"><div class="card-header d-flex flex-wrap justify-content-between align-items-center"><div><strong><?= $e($trx['kode_sewa']) ?></strong><div class="small text-muted"><?= $e($trx['tgl_mulai']) ?> sampai <?= $e($trx['tgl_selesai']) ?> | Pengambilan <?= $e($trx['wkt_ambil']) ?></div></div><span class="badge bg-<?= $e($colors[$status]??'secondary') ?>"><?= $e($labels[$status]??$status) ?></span></div>
<div class="card-body"><h3 class="h6">Kendaraan</h3>
<?php if(empty($trx['kendaraan'])): ?><p class="small text-muted">Belum ada rincian kendaraan.</p><?php else: ?><div class="table-responsive"><table class="table table-sm table-bordered align-middle history-table"><thead><tr><th>Nama kendaraan</th><th>Nomor polisi</th><th class="text-end">Harga/hari</th><th>Hari</th><th class="text-end">Subtotal</th></tr></thead><tbody><?php foreach($trx['kendaraan'] as $m): ?><tr><td><?= $e($m['nm_mobil']) ?></td><td><?= $e($m['no_plat']) ?></td><td class="text-end"><?= $rp($m['hrg_sewa']) ?></td><td><?= (int)$m['n_hari'] ?></td><td class="text-end"><?= $rp((int)$m['hrg_sewa']*(int)$m['n_hari']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<button class="btn btn-outline-success btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#<?= $e($id) ?>" aria-expanded="false">Lihat pembayaran dan proses transaksi</button>
<div class="collapse mt-4" id="<?= $e($id) ?>">
<h3 class="h6">Riwayat Pembayaran</h3>
<?php if(empty($trx['pembayaran'])): ?><p class="small text-muted">Belum ada pembayaran.</p><?php else: ?><div class="table-responsive"><table class="table table-sm table-bordered"><thead><tr><th>Kode</th><th>Jenis</th><th>Tanggal</th><th>Metode</th><th class="text-end">Nominal</th><th>Status</th></tr></thead><tbody><?php foreach($trx['pembayaran'] as $b): ?><tr><td><?= $e($b['kode_bayar']) ?></td><td><?= $e(strtoupper($b['jns_byr']??'-')) ?></td><td><?= $e($b['tgl_wkt_byr']) ?></td><td><?= $e(ucfirst($b['mtode_byr']??'-')) ?></td><td class="text-end"><?= $rp($b['nominal']) ?></td><td><?= $e(ucfirst($b['sttus_byr']??'-')) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<h3 class="h6 mt-3">Pengembalian Kendaraan</h3>
<?php if(empty($trx['pengembalian'])): ?><p class="small text-muted">Belum terdapat data pengembalian.</p><?php else: ?><div class="table-responsive"><table class="table table-sm table-bordered"><thead><tr><th>Kode</th><th>Tanggal/waktu</th><th>Status</th></tr></thead><tbody><?php foreach($trx['pengembalian'] as $k): ?><tr><td><?= $e($k['kode_kembali']) ?></td><td><?= $e($k['tgl_wkt_blk']) ?></td><td><?= $e($k['stts_blk']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<h3 class="h6 mt-3">Denda Keterlambatan</h3>
<?php if(empty($trx['denda'])): ?><p class="small text-muted">Tidak ada pencatatan denda.</p><?php else: ?><div class="table-responsive"><table class="table table-sm table-bordered"><thead><tr><th>Kode denda</th><th>Jam</th><th class="text-end">Tarif/jam</th><th class="text-end">Total</th></tr></thead><tbody><?php foreach($trx['denda'] as $d): ?><tr><td><?= $e($d['kode_denda']) ?></td><td><?= (int)$d['telat_jam'] ?></td><td class="text-end"><?= $rp($d['tarif_per_jam']) ?></td><td class="text-end"><?= $rp($d['total_denda']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
</div></div></article>
<?php endforeach; endif; ?></section>
<?php require __DIR__.'/../katalog/footer.php'; ?>
