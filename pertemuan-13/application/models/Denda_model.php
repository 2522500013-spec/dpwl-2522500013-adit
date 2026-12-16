<?php
class Denda_model
{
    private mysqli $db;
    public function __construct()
    {
        global $db;
        if (!$db instanceof mysqli) {
            throw new RuntimeException('Koneksi basis data tidak tersedia.');
        }
        $this->db = $db;
    }

    public function getDaftarDenda(): array
    {
        $sql = "SELECT k.kode_kembali,k.tgl_wkt_blk,k.stts_blk,
                       s.kode_sewa,s.tgl_mulai,s.tgl_selesai,s.wkt_ambil,s.status_sewa,
                       p.user_plg,p.nm_lngkp,b.kode_bayar,b.nominal AS nominal_pelunasan,
                       d.kode_denda,d.telat_jam,d.tarif_per_jam,
                       (d.telat_jam*d.tarif_per_jam) AS total_denda
                FROM t_kembali k
                INNER JOIN t_bayar b ON b.kode_bayar=k.kode_bayar
                INNER JOIN t_sewa s ON s.kode_sewa=b.kode_sewa
                INNER JOIN t_penyewa p ON p.user_plg=s.user_plg
                LEFT JOIN t_denda d ON d.kode_kembali=k.kode_kembali
                WHERE k.stts_blk='terlambat'
                  AND b.jns_byr='pelunasan' AND b.sttus_byr='valid'
                  AND EXISTS (SELECT 1 FROM t_bayar dp
                              WHERE dp.kode_sewa=s.kode_sewa
                                AND dp.jns_byr='dp' AND dp.sttus_byr='valid')
                ORDER BY k.tgl_wkt_blk DESC";
        $res = $this->db->query($sql);
        if (!$res) throw new RuntimeException('Daftar denda gagal diambil.');
        $rows = $res->fetch_all(MYSQLI_ASSOC);
        $res->free();
        $eligible=[]; $tercatat=[];
        foreach ($rows as $row) {
            if (!empty($row['kode_denda'])) $tercatat[]=$row;
            elseif ($row['status_sewa']==='lunas') $eligible[]=$row;
        }
        return ['eligible'=>$eligible,'tercatat'=>$tercatat];
    }

    public function getDetailDenda(string $kodeKembali): ?array
    {
        $sql = "SELECT k.kode_kembali,k.tgl_wkt_blk,k.stts_blk,
                       s.kode_sewa,s.tgl_mulai,s.tgl_selesai,s.wkt_ambil,s.status_sewa,
                       p.user_plg,p.nm_lngkp,p.no_hp,
                       b.kode_bayar,b.tgl_wkt_byr,b.nominal AS nominal_pelunasan,b.sttus_byr
                FROM t_kembali k
                INNER JOIN t_bayar b ON b.kode_bayar=k.kode_bayar
                INNER JOIN t_sewa s ON s.kode_sewa=b.kode_sewa
                INNER JOIN t_penyewa p ON p.user_plg=s.user_plg
                WHERE k.kode_kembali=? AND k.stts_blk='terlambat'
                  AND b.jns_byr='pelunasan' AND b.sttus_byr='valid'
                  AND EXISTS (SELECT 1 FROM t_bayar dp
                              WHERE dp.kode_sewa=s.kode_sewa
                                AND dp.jns_byr='dp' AND dp.sttus_byr='valid')
                LIMIT 1";
        $st=$this->db->prepare($sql);
        if(!$st) throw new RuntimeException('Query detail denda gagal disiapkan.');
        $st->bind_param('s',$kodeKembali);
        if(!$st->execute()) { $st->close(); throw new RuntimeException('Detail denda gagal diambil.'); }
        $row=$st->get_result()->fetch_assoc(); $st->close();
        if(!$row) return null;
        $st=$this->db->prepare("SELECT kode_denda,telat_jam,tarif_per_jam,
                                      (telat_jam*tarif_per_jam) total_denda
                                FROM t_denda WHERE kode_kembali=? LIMIT 1");
        $st->bind_param('s',$kodeKembali); $st->execute();
        $row['denda']=$st->get_result()->fetch_assoc(); $st->close();
        $st=$this->db->prepare("SELECT m.no_plat,m.nm_mobil,p.hrg_sewa,p.n_hari
                                FROM t_pilih p JOIN t_mobil m ON m.no_plat=p.no_plat
                                WHERE p.kode_sewa=? ORDER BY m.nm_mobil");
        $st->bind_param('s',$row['kode_sewa']); $st->execute();
        $row['kendaraan']=$st->get_result()->fetch_all(MYSQLI_ASSOC); $st->close();
        return $row;
    }

    private function buatKodeDenda(): string
    {
        $tanggal=(new DateTimeImmutable('now',new DateTimeZone('Asia/Jakarta')))->format('Ymd');
        $pola='FINE/'.$tanggal.'/%';
        $st=$this->db->prepare("SELECT kode_denda FROM t_denda WHERE kode_denda LIKE ? ORDER BY kode_denda DESC LIMIT 1");
        if(!$st) throw new RuntimeException('Pembuatan kode denda gagal disiapkan.');
        $st->bind_param('s',$pola); $st->execute();
        $last=$st->get_result()->fetch_assoc(); $st->close();
        // Format modul: FINE/YYYYMMDD/N (satu digit, maksimal 9 denda per hari).
        $nomor=$last ? ((int)substr((string)$last['kode_denda'], strrpos((string)$last['kode_denda'], '/')+1))+1 : 1;
        if($nomor>9) throw new RuntimeException('Nomor denda harian telah mencapai batas 9.');
        return sprintf('FINE/%s/%d',$tanggal,$nomor);
    }

    public function prosesDenda(string $kodeKembali,int $jam,int $tarif): string
    {
        if($jam<0 || $jam>127) throw new InvalidArgumentException('Jumlah jam keterlambatan harus 0 sampai 127.');
        if($tarif<1 || $tarif>8388607) throw new InvalidArgumentException('Tarif per jam harus antara Rp1 sampai Rp8.388.607.');
        $this->db->begin_transaction();
        try {
            $sql="SELECT k.kode_kembali,k.stts_blk,b.kode_bayar,b.kode_sewa,b.jns_byr,b.sttus_byr,
                         s.status_sewa
                  FROM t_kembali k
                  JOIN t_bayar b ON b.kode_bayar=k.kode_bayar
                  JOIN t_sewa s ON s.kode_sewa=b.kode_sewa
                  WHERE k.kode_kembali=? FOR UPDATE";
            $st=$this->db->prepare($sql);
            if(!$st) throw new RuntimeException('Validasi denda gagal disiapkan.');
            $st->bind_param('s',$kodeKembali); $st->execute();
            $row=$st->get_result()->fetch_assoc(); $st->close();
            if(!$row || $row['stts_blk']!=='terlambat') throw new DomainException('Pengembalian tidak ditemukan atau tidak berstatus terlambat.');
            if($row['status_sewa']!=='lunas') throw new DomainException('Transaksi harus berstatus lunas sebelum denda dicatat.');
            if($row['jns_byr']!=='pelunasan' || $row['sttus_byr']!=='valid') throw new DomainException('Pembayaran pelunasan belum valid.');
            $st=$this->db->prepare("SELECT kode_bayar FROM t_bayar WHERE kode_sewa=? AND jns_byr='dp' AND sttus_byr='valid' LIMIT 1");
            $st->bind_param('s',$row['kode_sewa']); $st->execute();
            $dp=$st->get_result()->fetch_assoc(); $st->close();
            if(!$dp) throw new DomainException('Pembayaran DP valid tidak ditemukan.');
            $st=$this->db->prepare('SELECT kode_denda FROM t_denda WHERE kode_kembali=? LIMIT 1 FOR UPDATE');
            $st->bind_param('s',$kodeKembali); $st->execute();
            $exists=$st->get_result()->fetch_assoc(); $st->close();
            if($exists) throw new DomainException('Denda untuk pengembalian ini sudah pernah dicatat.');
            $kodeDenda=$this->buatKodeDenda();
            $st=$this->db->prepare('INSERT INTO t_denda (kode_denda,telat_jam,tarif_per_jam,kode_kembali) VALUES (?,?,?,?)');
            if(!$st) throw new RuntimeException('Penyimpanan denda gagal disiapkan.');
            $st->bind_param('siis',$kodeDenda,$jam,$tarif,$kodeKembali);
            if(!$st->execute()) throw new RuntimeException('Penyimpanan denda gagal: '.$st->error);
            $st->close();
            $st=$this->db->prepare("UPDATE t_sewa SET status_sewa='selesai' WHERE kode_sewa=? AND status_sewa='lunas'");
            $st->bind_param('s',$row['kode_sewa']);
            if(!$st->execute() || $st->affected_rows!==1) throw new RuntimeException('Status transaksi gagal diperbarui.');
            $st->close();
            $st=$this->db->prepare("UPDATE t_mobil m JOIN t_pilih p ON p.no_plat=m.no_plat SET m.status_unit='tersedia' WHERE p.kode_sewa=?");
            $st->bind_param('s',$row['kode_sewa']);
            if(!$st->execute()) throw new RuntimeException('Status kendaraan gagal diperbarui.');
            $st->close();
            $this->db->commit();
            return $kodeDenda;
        } catch(Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function getBuktiDenda(string $kodeDenda): ?array
    {
        $sql="SELECT d.kode_denda,d.telat_jam,d.tarif_per_jam,
                     (d.telat_jam*d.tarif_per_jam) total_denda,d.kode_kembali,
                     k.tgl_wkt_blk,s.kode_sewa,s.tgl_mulai,s.tgl_selesai,
                     p.user_plg,p.nm_lngkp,p.no_hp,b.kode_bayar
              FROM t_denda d
              JOIN t_kembali k ON k.kode_kembali=d.kode_kembali
              JOIN t_bayar b ON b.kode_bayar=k.kode_bayar
              JOIN t_sewa s ON s.kode_sewa=b.kode_sewa
              JOIN t_penyewa p ON p.user_plg=s.user_plg
              WHERE d.kode_denda=? LIMIT 1";
        $st=$this->db->prepare($sql);
        if(!$st) throw new RuntimeException('Bukti denda gagal disiapkan.');
        $st->bind_param('s',$kodeDenda); $st->execute();
        $row=$st->get_result()->fetch_assoc(); $st->close(); return $row ?: null;
    }
}
