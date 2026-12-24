<?php
require APPPATH.'views/templates/header.php'; require APPPATH.'views/templates/sidebar.php';
$d=$detail??[]; $flash=$flash??null; $e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8'); $rp=static fn($v)=>'Rp '.number_format((float)$v,0,',','.');
$rp=static fn($v)=>'Rp '.number_format((float)$v,0,',','.');
$expected=DateTimeImmutable::createFromFormat('Y-m-d H:i:s',($d['tgl_selesai']??'').' '.($d['wkt_ambil']??'00:00:00'));
$actual=DateTimeImmutable::createFromFormat('Y-m-d H:i:s',(string)($d['tgl_wkt_blk']??''));
$diff=($expected&&$actual)?$expected->diff($actual):null;
$durasi=$diff?($diff->invert?'Tidak terlambat menurut selisih waktu':$diff->days.' hari '.$diff->h.' jam '.$diff->i.' menit'):'Tidak tersedia';
?>
<style>.p13d{color:#263445}.p13d-hero{background:linear-gradient(120deg,#145da0,#2879c7);color:#fff;padding:20px;border-radius:12px;margin-bottom:18px}.p13d-box{border:1px solid #d7e5f2;border-radius:10px}.p13d-box>.box-header{background:#f1f7fc}</style>
<div class="content-wrapper p13d"><section class="content-header"><h1>Detail Denda <small><?= $e($d['kode_kembali']??'') ?></small></h1></section><section class="content">
<div class="p13d-hero"><h2><i class="fa fa-clock-o"></i> Pemeriksaan Keterlambatan</h2><p>Dasar kelayakan denda adalah status pengembalian terlambat dan pembayaran yang valid.</p></div>
<?php if(is_array($flash)&&!empty($flash['message'])): ?><div class="alert alert-danger"><?= $e($flash['message']) ?></div><?php endif; ?>
<div class="box p13d-box"><div class="box-header"><h3 class="box-title">Informasi transaksi dan pengembalian</h3></div><div class="box-body">
<dl class="dl-horizontal"><dt>Kode transaksi</dt><dd><?= $e($d['kode_sewa']) ?></dd><dt>Kode pengembalian</dt><dd><?= $e($d['kode_kembali']) ?></dd><dt>Penyewa</dt><dd><?= $e($d['nm_lngkp']) ?> (<?= $e($d['user_plg']) ?>)</dd><dt>Periode sewa</dt><dd><?= $e($d['tgl_mulai']) ?> s.d. <?= $e($d['tgl_selesai']) ?></dd><dt>Waktu ambil</dt><dd><?= $e($d['wkt_ambil']) ?></dd><dt>Waktu seharusnya</dt><dd><?= $e($expected?$expected->format('Y-m-d H:i:s'):'-') ?></dd><dt>Waktu aktual</dt><dd><?= $e($d['tgl_wkt_blk']) ?></dd><dt>Selisih waktu</dt><dd><?= $e($durasi) ?></dd><dt>Status pengembalian</dt><dd><span class="label label-warning"><?= $e($d['stts_blk']) ?></span></dd><dt>Status transaksi</dt><dd><?= $e($d['status_sewa']) ?></dd><dt>Pembayaran pelunasan</dt><dd><?= $e($d['kode_bayar']) ?> - <?= $e($d['sttus_byr']) ?></dd></dl>
</div></div>
<div class="box p13d-box"><div class="box-header"><h3 class="box-title">Kendaraan dalam transaksi</h3></div><div class="box-body table-responsive"><table class="table table-bordered"><thead><tr><th>No</th><th>Nama kendaraan</th><th>No. Polisi</th><th>Harga/Hari</th><th>Lama Sewa</th></tr></thead><tbody><?php foreach(($d['kendaraan']??[]) as $i=>$m): ?><tr><td><?= $i+1 ?></td><td><?= $e($m['nm_mobil']) ?></td><td><?= $e($m['no_plat']) ?></td><td><?= $rp($m['hrg_sewa']) ?></td><td><?= (int)$m['n_hari'] ?> hari</td></tr><?php endforeach; ?></tbody></table></div></div>
<?php if(!empty($d['denda'])): ?><div class="alert alert-success">Denda sudah tercatat dengan kode <strong><?= $e($d['denda']['kode_denda']) ?></strong>. Total <?= $rp($d['denda']['total_denda']) ?>.</div><a class="btn btn-success" target="_blank" href="<?= $e(site_url('admin/denda/cetak/'.str_replace('/','~',$d['denda']['kode_denda']))) ?>"><i class="fa fa-print"></i> Cetak bukti denda</a>
<?php else: ?>
<div class="box p13d-box"><div class="box-header"><h3 class="box-title">Form pencatatan denda</h3></div><div class="box-body">
<div class="alert alert-info">Tarif awal Rp50.000 per jam. Total denda dihitung otomatis berdasarkan jumlah jam dikalikan tarif per jam. Jumlah jam boleh 0 sesuai ketentuan modul.</div>
<form method="post" action="<?= $e(site_url('admin/denda/proses/'.str_replace('/','~',$d['kode_kembali']))) ?>">
<input type="hidden" name="_token" value="<?= $e($token??'') ?>">
<div class="form-group"><label for="telat_jam">Jumlah jam keterlambatan (0–127)</label><input class="form-control" type="number" min="0" max="127" step="1" id="telat_jam" name="telat_jam" value="1" required></div>
<div class="form-group"><label for="tarif_per_jam">Tarif denda per jam (Rupiah)</label><input class="form-control" type="number" min="1" max="8388607" step="1" id="tarif_per_jam" name="tarif_per_jam" value="50000" required></div>
<div class="well"><strong>Perkiraan total denda:</strong> <span id="totalDenda">Rp 50.000</span></div>
<button class="btn btn-primary" type="submit" onclick="return confirm('Simpan pencatatan denda dan ubah status transaksi?')"><i class="fa fa-save"></i> Simpan denda</button>
<a class="btn btn-default" href="<?= $e(site_url('admin/denda')) ?>">Kembali</a>
</form></div></div>
<script>
(function(){var j=document.getElementById('telat_jam'),t=document.getElementById('tarif_per_jam'),o=document.getElementById('totalDenda');function hitung(){var v=(Math.max(0,parseInt(j.value||0,10))*Math.max(0,parseInt(t.value||0,10)));o.textContent='Rp '+v.toLocaleString('id-ID');}j.addEventListener('input',hitung);t.addEventListener('input',hitung);hitung();})();
</script>
<?php endif; ?>
</section></div><?php require APPPATH.'views/templates/footer.php'; ?>
