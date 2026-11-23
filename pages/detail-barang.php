<?php
require_once __DIR__.'/../config/database.php';
$id=(int)($_GET['id']??0);
$stmt=$pdo->prepare("SELECT l.*,k.nama_kategori,u.nama FROM laporan_barang l LEFT JOIN kategori k ON k.id=l.kategori_id LEFT JOIN users u ON u.id=l.user_id WHERE l.id=?");
$stmt->execute([$id]);$item=$stmt->fetch();
if(!$item){http_response_code(404);$pageTitle='Barang Tidak Ditemukan';require __DIR__.'/../includes/header.php';require __DIR__.'/../includes/navbar.php';echo '<main class="section"><div class="container"><h1>Laporan tidak ditemukan.</h1></div></main>';require __DIR__.'/../includes/footer.php';exit;}
require_once __DIR__.'/../includes/functions.php';
$isOwner=!empty($_SESSION['user_id'])&&((int)$_SESSION['user_id']===(int)$item['user_id']);
$isAdmin=($_SESSION['user_role']??'')==='admin';
if($item['status']==='Menunggu Verifikasi'&&!$isOwner&&!$isAdmin){
    http_response_code(404);$pageTitle='Barang Tidak Ditemukan';require __DIR__.'/../includes/header.php';require __DIR__.'/../includes/navbar.php';
    echo '<main class="section"><div class="container"><h1>Laporan belum tersedia untuk publik.</h1><a class="btn btn-outline" href="'.e(base_url('pages/cari-barang.php')).'">Kembali ke pencarian</a></div></main>';
    require __DIR__.'/../includes/footer.php';exit;
}
$pageTitle=e($item['nama_barang']).' - CampusFind';
require __DIR__.'/../includes/header.php';require __DIR__.'/../includes/navbar.php';
$message='';
if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['claim'])){
 require_once __DIR__.'/../includes/functions.php';
 require_login();
 $keterangan=trim($_POST['keterangan']??'');
 if(!$keterangan)$message='Jelaskan bukti kepemilikan Anda.';
 else{
  $existing=$pdo->prepare("SELECT id FROM klaim_barang WHERE laporan_id=? AND user_id=? AND status='Menunggu'");
  $existing->execute([$id,$_SESSION['user_id']]);
  if($existing->fetch()){$message='Anda sudah memiliki pengajuan klaim yang menunggu proses.';}
  else{
    $claim=$pdo->prepare("INSERT INTO klaim_barang (laporan_id,user_id,keterangan) VALUES (?,?,?)");
    $claim->execute([$id,$_SESSION['user_id'],$keterangan]);$message='Pengajuan klaim berhasil dikirim.';
  }
 }
}
?>
<section class="page-header"><div class="container"><h1>Detail Barang</h1></div></section>
<main class="section"><div class="container">
<?php if($message):?><div class="alert alert-success"><?=e($message)?></div><?php endif;?>
<a class="muted" href="<?=e(base_url('pages/cari-barang.php'))?>"><i class="fa-solid fa-arrow-left"></i> Kembali ke Pencarian</a>
<div class="detail-grid" style="margin-top:18px">
 <div class="detail-photo"><?= $item['foto']?'<img src="'.e(base_url('uploads/barang/'.$item['foto'])).'" alt="'.e($item['nama_barang']).'">':'<div style="height:100%;display:grid;place-items:center"><i class="fa-solid fa-box-open" style="font-size:90px;color:var(--violet)"></i></div>' ?></div>
 <div class="detail-info"><span class="badge <?=$item['jenis_laporan']==='Kehilangan'?'badge-lost':'badge-found'?>"><?=e($item['jenis_laporan'])?></span><h1><?=e($item['nama_barang'])?></h1>
 <p><strong>Kategori:</strong> <?=e($item['nama_kategori']??'-')?></p><p><strong>Merek:</strong> <?=e($item['merek']??'-')?></p><p><strong>Warna:</strong> <?=e($item['warna']??'-')?></p><p><strong>Lokasi:</strong> <?=e($item['lokasi']??'-')?></p><p><strong>Tanggal:</strong> <?=e($item['tanggal_kejadian']??'-')?></p><p><strong>Status:</strong> <?=e($item['status'])?></p><p><strong>Deskripsi:</strong><br><?=nl2br(e($item['deskripsi']??'-'))?></p>
 <p><strong>Pelapor:</strong> <?=e($item['nama'])?><br><small class="muted">Informasi kontak hanya digunakan untuk koordinasi pengembalian.</small></p>
 <?php if(!empty($_SESSION['user_id'])):?><button class="btn btn-outline" onclick="document.getElementById('claim-form').style.display='block'"><i class="fa-solid fa-hand"></i> Ajukan Klaim Barang</button><?php else:?><a class="btn btn-outline" href="<?=e(base_url('pages/login.php'))?>">Masuk untuk Mengajukan Klaim</a><?php endif;?>
 </div>
</div>
<form id="claim-form" class="contact-card" method="post" style="display:none;margin-top:20px"><input type="hidden" name="claim" value="1"><div class="form-group"><label>Keterangan kepemilikan</label><textarea class="form-control" name="keterangan" rows="4" required></textarea></div><button class="btn btn-purple">Kirim Pengajuan Klaim</button></form>
</div></main><?php require __DIR__.'/../includes/footer.php'; ?>
