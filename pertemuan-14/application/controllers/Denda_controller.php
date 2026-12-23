<?php
require_once APPPATH.'models/Denda_model.php';
require_once APPPATH.'helpers/auth_helper.php';
class Denda_controller extends Controller
{
    private Denda_model $model;
    public function __construct(){ $this->model=new Denda_model(); }
    private function method(string $m):void {
        if(strtoupper($_SERVER['REQUEST_METHOD']??'GET')!==$m){http_response_code(405);header('Allow: '.$m);exit('Method Not Allowed');}
    }
    private function token():string {
        if(empty($_SESSION['_csrf_p13'])) $_SESSION['_csrf_p13']=bin2hex(random_bytes(32));
        return $_SESSION['_csrf_p13'];
    }
    private function cekToken():void {
        $sent=(string)($_POST['_token']??'');
        if($sent===''||!hash_equals($this->token(),$sent)){http_response_code(419);exit('Token keamanan tidak valid. Muat ulang halaman.');}
    }
    private function flash(string $type,string $message,string $url):never {
        $_SESSION['flash_denda']=['type'=>$type,'message'=>$message];
        header('Location: '.site_url($url)); exit;
    }
    private function ambilFlash():?array {
        $f=$_SESSION['flash_denda']??null; unset($_SESSION['flash_denda']); return $f;
    }
    public function index():void {
        require_admin_login(); $this->method('GET');
        try {
            $data=$this->model->getDaftarDenda();
            $this->view('admin/denda',['username'=>$_SESSION['admin_username'],
                'eligible'=>$data['eligible'],'tercatat'=>$data['tercatat'],'flash'=>$this->ambilFlash()]);
        } catch(Throwable $e) {
            error_log('P13 daftar denda: '.$e->getMessage()); http_response_code(500);
            exit('Daftar denda belum dapat ditampilkan. Periksa struktur tabel t_denda.');
        }
    }
    public function detail(string $kode=''):void {
        require_admin_login(); $this->method('GET'); $kode=trim(str_replace('~','/',$kode));
        if($kode===''){http_response_code(400);exit('Kode pengembalian wajib tersedia.');}
        try {
            $d=$this->model->getDetailDenda($kode);
            if(!$d){http_response_code(404);exit('Data pengembalian terlambat tidak ditemukan.');}
            $this->view('admin/denda_detail',['username'=>$_SESSION['admin_username'],
                'detail'=>$d,'flash'=>$this->ambilFlash(),'token'=>$this->token()]);
        } catch(Throwable $e) {
            error_log('P13 detail denda: '.$e->getMessage()); http_response_code(500); exit('Detail denda gagal ditampilkan.');
        }
    }
    public function proses(string $kode=''):void {
        require_admin_login(); $this->method('POST'); $this->cekToken();
        $kode=trim(str_replace('~','/',$kode)); $url='admin/denda/detail/'.str_replace('/','~',$kode);
        $jam=filter_var($_POST['telat_jam']??null,FILTER_VALIDATE_INT);
        $tarif=filter_var($_POST['tarif_per_jam']??null,FILTER_VALIDATE_INT);
        if($jam===false||$jam===null||$tarif===false||$tarif===null) $this->flash('error','Jumlah jam dan tarif harus berupa bilangan bulat.',$url);
        try {
            $kodeDenda=$this->model->prosesDenda($kode,(int)$jam,(int)$tarif);
            $this->flash('success','Denda berhasil dicatat dengan kode '.$kodeDenda.'.','admin/denda');
        } catch(Throwable $e) {
            error_log('P13 proses denda '.$kode.': '.$e->getMessage());
            $msg=($e instanceof DomainException||$e instanceof InvalidArgumentException)?$e->getMessage():'Denda gagal diproses. Periksa database dan coba kembali.';
            $this->flash('error',$msg,$url);
        }
    }
    public function cetak(string $kode=''):void {
        require_admin_login(); $this->method('GET'); $kode=trim(str_replace('~','/',$kode));
        try {
            $b=$this->model->getBuktiDenda($kode);
            if(!$b){http_response_code(404);exit('Bukti denda tidak ditemukan.');}
            $this->view('admin/denda_cetak',['username'=>$_SESSION['admin_username'],'bukti'=>$b]);
        } catch(Throwable $e) {
            error_log('P13 cetak denda: '.$e->getMessage()); http_response_code(500); exit('Bukti denda gagal ditampilkan.');
        }
    }
}
