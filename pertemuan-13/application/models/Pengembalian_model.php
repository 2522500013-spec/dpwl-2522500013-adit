<?php
class Pengembalian_model {
    private mysqli $db;
    public function __construct(){ global $db; if(!$db instanceof mysqli) throw new RuntimeException('Koneksi basis data tidak tersedia.'); $this->db=$db; }

    public function getDaftarPengembalian(): array {
        $sql="SELECT s.kode_sewa,s.tgl_mulai,s.tgl_selesai,s.status_sewa,p.user_plg,p.nm_lngkp,p.no_hp,
              b.kode_bayar,b.tgl_wkt_byr,b.nominal nominal_pelunasan,
              (SELECT COUNT(*) FROM t_pilih tp WHERE tp.kode_sewa=s.kode_sewa) jumlah_kendaraan
              FROM t_sewa s INNER JOIN t_penyewa p ON p.user_plg=s.user_plg
              INNER JOIN t_bayar b ON b.kode_sewa=s.kode_sewa AND b.jns_byr='pelunasan' AND b.sttus_byr='valid'
              WHERE s.status_sewa='lunas'
              AND EXISTS(SELECT 1 FROM t_bayar dp WHERE dp.kode_sewa=s.kode_sewa AND dp.jns_byr='dp' AND dp.sttus_byr='valid')
              AND NOT EXISTS(SELECT 1 FROM t_kembali k WHERE k.kode_bayar=b.kode_bayar)
              ORDER BY s.tgl_selesai ASC";
        $st=$this->db->prepare($sql); if(!$st) throw new RuntimeException('Query daftar pengembalian gagal disiapkan.');
        if(!$st->execute()) throw new RuntimeException('Daftar pengembalian gagal diambil.');
        $rows=$st->get_result()->fetch_all(MYSQLI_ASSOC); $st->close(); return $rows;
    }

    public function getDetailPengembalian(string $kodeSewa): ?array {
        $kodeSewa=trim($kodeSewa); if($kodeSewa==='') throw new InvalidArgumentException('Kode transaksi wajib diisi.');
        $sql="SELECT s.kode_sewa,s.tgl_mulai,s.tgl_selesai,s.wkt_ambil,s.status_sewa,
              p.user_plg,p.nm_lngkp,p.nik,p.no_hp,p.almt_lngkp,
              b.kode_bayar,b.tgl_wkt_byr,b.nominal nominal_pelunasan,b.mtode_byr,b.sttus_byr
              FROM t_sewa s INNER JOIN t_penyewa p ON p.user_plg=s.user_plg
              INNER JOIN t_bayar b ON b.kode_sewa=s.kode_sewa AND b.jns_byr='pelunasan' AND b.sttus_byr='valid'
              WHERE s.kode_sewa=? AND s.status_sewa='lunas'
              AND EXISTS(SELECT 1 FROM t_bayar dp WHERE dp.kode_sewa=s.kode_sewa AND dp.jns_byr='dp' AND dp.sttus_byr='valid')
              AND NOT EXISTS(SELECT 1 FROM t_kembali k WHERE k.kode_bayar=b.kode_bayar) LIMIT 1";
        $st=$this->db->prepare($sql); if(!$st) throw new RuntimeException('Query detail pengembalian gagal disiapkan.');
        $st->bind_param('s',$kodeSewa); if(!$st->execute()) throw new RuntimeException('Detail pengembalian gagal diambil.');
        $d=$st->get_result()->fetch_assoc(); $st->close(); if(!$d) return null;
        $d['daftar_kendaraan']=$this->getDaftarKendaraan($kodeSewa); return $d;
    }

    private function getDaftarKendaraan(string $kode): array {
        $sql="SELECT m.no_plat,m.nm_mobil,m.status_unit,p.hrg_sewa,p.n_hari FROM t_pilih p
              INNER JOIN t_mobil m ON m.no_plat=p.no_plat WHERE p.kode_sewa=? ORDER BY m.nm_mobil,m.no_plat";
        $st=$this->db->prepare($sql); if(!$st) throw new RuntimeException('Query kendaraan gagal disiapkan.');
        $st->bind_param('s',$kode); if(!$st->execute()) throw new RuntimeException('Daftar kendaraan gagal diambil.');
        $r=$st->get_result()->fetch_all(MYSQLI_ASSOC); $st->close(); return $r;
    }

    private function buatKodePengembalian(string $tanggal): string {
        $pola='RET/'.$tanggal.'/%'; $st=$this->db->prepare("SELECT kode_kembali FROM t_kembali WHERE kode_kembali LIKE ? ORDER BY kode_kembali DESC LIMIT 1");
        if(!$st) throw new RuntimeException('Pembuatan kode pengembalian gagal disiapkan.');
        $st->bind_param('s',$pola); $st->execute(); $last=$st->get_result()->fetch_assoc(); $st->close();
        $next=1; if($last){$parts=explode('/',(string)$last['kode_kembali']);$next=((int)end($parts))+1;}
        if($next>99) throw new RuntimeException('Nomor pengembalian harian telah mencapai batas 99.');
        return sprintf('RET/%s/%02d',$tanggal,$next);
    }

    public function prosesPengembalian(string $kodeSewa,string $kodeBayar,string $kondisi,string $keterangan): string {
        $kodeSewa=trim($kodeSewa); $kodeBayar=trim($kodeBayar); $keterangan=trim($keterangan);
        if($kodeSewa==='' || $kodeBayar==='') throw new InvalidArgumentException('Kode transaksi dan pembayaran wajib diisi.');
        if(!in_array($kondisi,['normal','terlambat','rusak'],true)) throw new InvalidArgumentException('Kondisi pengembalian tidak valid.');
        if($keterangan==='' || mb_strlen($keterangan)>255) throw new InvalidArgumentException('Keterangan wajib diisi dan maksimal 255 karakter.');
        $now=new DateTimeImmutable('now',new DateTimeZone('Asia/Jakarta')); $waktu=$now->format('Y-m-d H:i:s'); $tanggal=$now->format('Ymd');
        $lockName='p12_pengembalian_'.substr(hash('sha256',$tanggal),0,32); $lock=$this->db->prepare('SELECT GET_LOCK(?,10) hasil');
        if(!$lock) throw new RuntimeException('Pengunci pengembalian gagal disiapkan.'); $lock->bind_param('s',$lockName); $lock->execute(); $got=(int)$lock->get_result()->fetch_assoc()['hasil']; $lock->close();
        if($got!==1) throw new RuntimeException('Sistem sedang memproses pengembalian lain. Coba kembali.');
        try {
            $this->db->begin_transaction();
            $st=$this->db->prepare("SELECT kode_sewa,status_sewa FROM t_sewa WHERE kode_sewa=? FOR UPDATE"); $st->bind_param('s',$kodeSewa); $st->execute(); $sewa=$st->get_result()->fetch_assoc(); $st->close();
            if(!$sewa || $sewa['status_sewa']!=='lunas') throw new DomainException('Transaksi tidak ditemukan atau belum berstatus lunas.');
            $st=$this->db->prepare("SELECT kode_bayar FROM t_bayar WHERE kode_sewa=? AND jns_byr='dp' AND sttus_byr='valid' FOR UPDATE"); $st->bind_param('s',$kodeSewa); $st->execute(); $dp=$st->get_result()->fetch_assoc(); $st->close(); if(!$dp) throw new DomainException('Pembayaran DP belum valid. Pengembalian tidak dapat diproses.');
            $st=$this->db->prepare("SELECT kode_bayar FROM t_bayar WHERE kode_sewa=? AND jns_byr='pelunasan' AND sttus_byr='valid' FOR UPDATE"); $st->bind_param('s',$kodeSewa); $st->execute(); $bayars=$st->get_result()->fetch_all(MYSQLI_ASSOC); $st->close();
            if(count($bayars)!==1 || !hash_equals((string)$bayars[0]['kode_bayar'],$kodeBayar)) throw new DomainException('Pembayaran pelunasan tidak valid atau bukan milik transaksi ini.');
            $st=$this->db->prepare("SELECT kode_bayar FROM t_kembali WHERE kode_bayar=? LIMIT 1 FOR UPDATE"); $st->bind_param('s',$kodeBayar); $st->execute(); $used=$st->get_result()->fetch_assoc(); $st->close();
            if($used) throw new DomainException('Pembayaran pelunasan ini sudah digunakan untuk pengembalian.');
            $st=$this->db->prepare('SELECT COUNT(*) jumlah FROM t_pilih WHERE kode_sewa=?'); $st->bind_param('s',$kodeSewa); $st->execute(); $count=(int)$st->get_result()->fetch_assoc()['jumlah']; $st->close();
            if($count<1) throw new DomainException('Transaksi tidak memiliki kendaraan.');
            $kodeKembali=$this->buatKodePengembalian($tanggal);
            // Nama kolom mengikuti struktur t_kembali pada modul P12.
            $st=$this->db->prepare('INSERT INTO t_kembali (kode_kembali,tgl_wkt_blk,stts_blk,ket_blk,kode_bayar) VALUES (?,?,?,?,?)');
            if(!$st) throw new RuntimeException('Penyimpanan pengembalian gagal disiapkan.');
            $st->bind_param('sssss',$kodeKembali,$waktu,$kondisi,$keterangan,$kodeBayar); if(!$st->execute()) throw new RuntimeException('Data pengembalian gagal disimpan.'); $st->close();
            if($kondisi==='normal' || $kondisi==='rusak') {$statusSewa='selesai';$st=$this->db->prepare('UPDATE t_sewa SET status_sewa=? WHERE kode_sewa=?');$st->bind_param('ss',$statusSewa,$kodeSewa);}
            else {$st=$this->db->prepare("UPDATE t_sewa SET status_sewa='lunas' WHERE kode_sewa=?");$st->bind_param('s',$kodeSewa);}
            if(!$st->execute()) throw new RuntimeException('Status transaksi gagal diperbarui.'); $st->close();
            $statusUnit=$kondisi==='rusak'?'tidaktersedia':'tersedia'; $st=$this->db->prepare('UPDATE t_mobil m INNER JOIN t_pilih p ON p.no_plat=m.no_plat SET m.status_unit=? WHERE p.kode_sewa=?');
            if(!$st) throw new RuntimeException('Pembaruan status kendaraan gagal disiapkan.');
            $st->bind_param('ss',$statusUnit,$kodeSewa);
            // affected_rows dapat bernilai 0 jika status kendaraan memang sudah sesuai (misalnya tersedia saat terlambat).
            if(!$st->execute()) throw new RuntimeException('Status kendaraan gagal diperbarui: '.$st->error);
            $st->close();
            $this->db->commit(); return $kodeKembali;
        } catch(Throwable $e) { $this->db->rollback(); throw $e; }
        finally { $st=$this->db->prepare('SELECT RELEASE_LOCK(?)'); if($st){$st->bind_param('s',$lockName);$st->execute();$st->close();} }
    }
}
