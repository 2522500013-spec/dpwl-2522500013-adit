<?php
require APPPATH.'views/templates/header.php'; require APPPATH.'views/templates/sidebar.php';
$eligible=$eligible??[]; $tercatat=$tercatat??[]; $flash=$flash??null;
$e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
$rp=static fn($v)=>'Rp '.number_format((float)$v,0,',','.');
?>
<style>
.p13-wrap{color:#263445}.p13-hero{background:linear-gradient(120deg,#145da0,#2879c7);color:#fff;padding:22px;border-radius:12px;margin-bottom:18px}
.p13-box{border:1px solid #d7e5f2;border-radius:10px;overflow:hidden}.p13-box>.box-header{background:#f1f7fc;padding:15px}
.p13-table th{background:#e5f1fb;color:#204d78;white-space:nowrap}.p13-empty{text-align:center;padding:24px!important;color:#718096}
</style>
<div class="content-wrapper p13-wrap">
<section class="content-header"><h1>Denda Keterlambatan <small>Pengelolaan biaya keterlambatan kendaraan</small></h1>
<ol class="breadcrumb"><li><a href="<?= $e(site_url('admin')) ?>">Dashboard</a></li><li class="active">Denda</li></ol></section>
<section class="content">
<div class="p13-hero"><h2><i class="fa fa-money"></i> Administrasi Denda</h2><p>Catat denda untuk transaksi lunas dengan pembayaran pelunasan valid dan pengembalian berstatus terlambat.</p></div>
<?php if(is_array($flash)&&!empty($flash['message'])): ?><div class="alert <?= ($flash['type']??'')==='success'?'alert-success':'alert-danger' ?>"><?= $e($flash['message']) ?></div><?php endif; ?>
<div class="box p13-box"><div class="box-header"><h3 class="box-title">Pengembalian yang memenuhi syarat denda</h3></div>
<div class="box-body table-responsive"><table class="table table-bordered table-striped p13-table"><thead><tr><th>No</th><th>Kode Pengembalian</th><th>Kode Transaksi</th><th>Penyewa</th><th>Waktu Kembali</th><th>Status Transaksi</th><th>Aksi</th></tr></thead><tbody>
<?php if(!$eligible): ?><tr><td colspan="7" class="p13-empty">Tidak ada pengembalian yang menunggu pencatatan denda.</td></tr>
<?php else: foreach($eligible as $i=>$r): ?><tr><td><?= $i+1 ?></td><td><strong><?= $e($r['kode_kembali']) ?></strong></td><td><?= $e($r['kode_sewa']) ?></td><td><?= $e($r['nm_lngkp']) ?><br><small><?= $e($r['user_plg']) ?></small></td><td><?= $e($r['tgl_wkt_blk']) ?></td><td><span class="label label-warning"><?= $e($r['status_sewa']) ?></span></td><td><a class="btn btn-primary btn-sm" href="<?= $e(site_url('admin/denda/detail/'.str_replace('/','~',$r['kode_kembali']))) ?>"><i class="fa fa-edit"></i> Proses denda</a></td></tr><?php endforeach; endif; ?>
</tbody></table></div></div>
<div class="box p13-box"><div class="box-header"><h3 class="box-title">Denda yang telah tercatat</h3></div>
<div class="box-body table-responsive"><table class="table table-bordered table-striped p13-table"><thead><tr><th>No</th><th>Kode Denda</th><th>Kode Transaksi</th><th>Penyewa</th><th>Jam</th><th>Tarif/Jam</th><th>Total Denda</th><th>Aksi</th></tr></thead><tbody>
<?php if(!$tercatat): ?><tr><td colspan="8" class="p13-empty">Belum ada denda yang tercatat.</td></tr>
<?php else: foreach($tercatat as $i=>$r): ?><tr><td><?= $i+1 ?></td><td><strong><?= $e($r['kode_denda']) ?></strong></td><td><?= $e($r['kode_sewa']) ?></td><td><?= $e($r['nm_lngkp']) ?></td><td><?= (int)$r['telat_jam'] ?></td><td><?= $rp($r['tarif_per_jam']) ?></td><td><strong><?= $rp($r['total_denda']) ?></strong></td><td><a class="btn btn-success btn-sm" href="<?= $e(site_url('admin/denda/cetak/'.str_replace('/','~',$r['kode_denda']))) ?>" target="_blank"><i class="fa fa-print"></i> Bukti</a></td></tr><?php endforeach; endif; ?>
</tbody></table></div></div>
</section></div>
<?php require APPPATH.'views/templates/footer.php'; ?>
