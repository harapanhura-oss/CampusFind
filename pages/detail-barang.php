<?php
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../includes/auth-check.php';
require_once __DIR__.'/../includes/functions.php';

$id=(int)($_GET['id']??0);
$stmt=$pdo->prepare("SELECT l.*,k.nama_kategori,u.nama FROM laporan_barang l LEFT JOIN kategori k ON k.id=l.kategori_id LEFT JOIN users u ON u.id=l.user_id WHERE l.id=?");
$stmt->execute([$id]);$item=$stmt->fetch();

if(!$item){
    http_response_code(404);
    $pageTitle='Barang Tidak Ditemukan';
    require __DIR__.'/../includes/header.php';
    require __DIR__.'/../includes/navbar.php';
    echo '<main class="section"><div class="container"><h1>Laporan tidak ditemukan.</h1></div></main>';
    require __DIR__.'/../includes/footer.php';
    exit;
}

if(!table_has_column($pdo,'klaim_barang','foto')){
    try{
        $pdo->exec("ALTER TABLE klaim_barang ADD COLUMN foto VARCHAR(255) NULL AFTER keterangan");
    }catch(PDOException $e){}
}

$recommendations=[];
if(($item['status']??'')!=='Menunggu Verifikasi'){
    $opposite=$item['jenis_laporan']==='Kehilangan'?'Ditemukan':'Kehilangan';
    $candidateStmt=$pdo->prepare("SELECT l.*,k.nama_kategori FROM laporan_barang l LEFT JOIN kategori k ON k.id=l.kategori_id WHERE l.jenis_laporan=? AND l.status NOT IN ('Menunggu Verifikasi','Ditolak','Diarsipkan') AND l.id<>? ORDER BY l.created_at DESC LIMIT 20");
    $candidateStmt->execute([$opposite,(int)$item['id']]);
    foreach($candidateStmt->fetchAll() as$candidate){
        $score=0;
        if(strcasecmp(trim($candidate['nama_barang']),trim($item['nama_barang']))===0)$score+=35;
        elseif(similar_text(strtolower($candidate['nama_barang']),strtolower($item['nama_barang']))>8)$score+=20;
        if((int)$candidate['kategori_id']===(int)$item['kategori_id'])$score+=25;
        if(trim($candidate['lokasi'])!==''&&stripos(strtolower($item['lokasi']??''),strtolower($candidate['lokasi']))!==false)$score+=15;
        if(!empty($candidate['tanggal_kejadian'])&&!empty($item['tanggal_kejadian'])){
            $days=abs((strtotime($candidate['tanggal_kejadian'])-strtotime($item['tanggal_kejadian']))/86400);
            if($days<=7)$score+=15;
        }
        if($score>=30){$candidate['_match_score']=$score;$recommendations[]=$candidate;}
    }
    usort($recommendations,fn($a,$b)=>$b['_match_score']<=>$a['_match_score']);
    $recommendations=array_slice($recommendations,0,5);
}

$isOwner=!empty($_SESSION['user_id'])&&((int)$_SESSION['user_id']===(int)$item['user_id']);
$isAdmin=($_SESSION['user_role']??'')==='admin';
$isLost=$item['jenis_laporan']==='Kehilangan';
$canSubmit=!in_array($item['status'],['Selesai','Ditolak','Diarsipkan'],true)&&!$isOwner;

if($item['status']==='Menunggu Verifikasi'&&!$isOwner&&!$isAdmin){
    http_response_code(404);
    $pageTitle='Barang Tidak Ditemukan';
    require __DIR__.'/../includes/header.php';
    require __DIR__.'/../includes/navbar.php';
    echo '<main class="section"><div class="container"><h1>Laporan belum tersedia untuk publik.</h1><a class="btn btn-outline" href="'.e(base_url('pages/cari-barang.php')).'">Kembali ke pencarian</a></div></main>';
    require __DIR__.'/../includes/footer.php';
    exit;
}

$message='';
$error='';

if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['claim'])){
    require_login();
    require_csrf();
    if(!$canSubmit){
        http_response_code(403);
        exit('Pengajuan tidak tersedia untuk laporan ini.');
    }

    $keterangan=trim($_POST['keterangan']??'');
    $fotoName=null;

    if(!$keterangan){
        $error=$isLost?'Jelaskan keterangan penemuan barang (lokasi ditemukan, kondisi, dan kontak Anda).':'Jelaskan bukti kepemilikan Anda.';
    }elseif($isLost&&(empty($_FILES['foto']['name'])||$_FILES['foto']['error']===UPLOAD_ERR_NO_FILE)){
        $error='Foto barang yang ditemukan wajib diunggah sebagai bukti.';
    }else{
        $existing=$pdo->prepare("SELECT id FROM klaim_barang WHERE laporan_id=? AND user_id=? AND status='Menunggu'");
        $existing->execute([$id,$_SESSION['user_id']]);
        if($existing->fetch()){
            $error=$isLost?'Anda sudah memiliki pengajuan penemuan yang menunggu verifikasi.':'Anda sudah memiliki pengajuan klaim yang menunggu proses.';
        }
    }

    if($error===''&&!empty($_FILES['foto']['name'])&&$_FILES['foto']['error']!==UPLOAD_ERR_NO_FILE){
        if($_FILES['foto']['error']!==UPLOAD_ERR_OK){
            $error='Gagal mengunggah foto bukti. Silakan coba lagi.';
        }elseif($_FILES['foto']['size']>3*1024*1024){
            $error='Ukuran foto maksimal 3MB.';
        }else{
            $ext=strtolower(pathinfo($_FILES['foto']['name'],PATHINFO_EXTENSION));
            $allowed=['jpg','jpeg','png','webp'];
            if(!in_array($ext,$allowed,true)||@getimagesize($_FILES['foto']['tmp_name'])===false){
                $error='Format foto harus JPG, JPEG, PNG, atau WEBP.';
            }else{
                $uploadDir=__DIR__.'/../uploads/klaim/';
                if(!is_dir($uploadDir)){
                    mkdir($uploadDir,0755,true);
                }
                $fotoName='bukti_'.time().'_'.bin2hex(random_bytes(4)).'.'.$ext;
                if(!move_uploaded_file($_FILES['foto']['tmp_name'],$uploadDir.$fotoName)){
                    $error='Gagal menyimpan foto ke server.';
                }
            }
        }
    }

    if($error===''){
        $ketSimpan=$isLost?'[Penemuan Barang] '.$keterangan:$keterangan;
        if(table_has_column($pdo,'klaim_barang','foto')){
            $claim=$pdo->prepare("INSERT INTO klaim_barang (laporan_id,user_id,keterangan,foto) VALUES (?,?,?,?)");
            $claim->execute([$id,$_SESSION['user_id'],$ketSimpan,$fotoName]);
        }else{
            $claim=$pdo->prepare("INSERT INTO klaim_barang (laporan_id,user_id,keterangan) VALUES (?,?,?)");
            $claim->execute([$id,$_SESSION['user_id'],$ketSimpan]);
        }

        $message=$isLost?'Pengajuan penemuan barang berhasil dikirim dan menunggu verifikasi.':'Pengajuan klaim berhasil dikirim.';
        create_notification($pdo,(int)$_SESSION['user_id'],$isLost?'Pengajuan penemuan barang Anda berhasil dikirim dan menunggu verifikasi.':'Pengajuan klaim Anda berhasil dikirim dan menunggu verifikasi.');
        create_notification($pdo,(int)$item['user_id'],$isLost?'Ada laporan penemuan baru untuk barang hilang Anda: '.$item['nama_barang'].'.':'Ada pengajuan klaim baru untuk barang: '.$item['nama_barang'].'.');
        foreach($pdo->query("SELECT id FROM users WHERE role='admin'")->fetchAll() as$admin){
            create_notification($pdo,(int)$admin['id'],$isLost?'Ada pengajuan penemuan barang baru yang menunggu verifikasi.':'Ada klaim barang baru yang menunggu verifikasi.');
        }
    }
}

$pageTitle=e($item['nama_barang']).' - CampusFind';
require __DIR__.'/../includes/header.php';
require __DIR__.'/../includes/navbar.php';
?>
<section class="page-header"><div class="container"><h1>Detail Barang</h1></div></section>
<main class="section"><div class="container">
<?php if($message):?><div class="alert alert-success"><?=e($message)?></div><?php endif;?>
<?php if($error):?><div class="alert alert-error"><?=e($error)?></div><?php endif;?>
<a class="muted" href="<?=e(base_url('pages/cari-barang.php'))?>"><i class="fa-solid fa-arrow-left"></i> Kembali ke Pencarian</a>
<div class="detail-grid">
 <div class="detail-photo"><?= $item['foto']?'<img src="'.e(base_url('uploads/barang/'.$item['foto'])).'" alt="'.e($item['nama_barang']).'">':'<div class="detail-photo-placeholder"><i class="fa-solid fa-box-open"></i></div>' ?></div>
 <div class="detail-info"><span class="badge <?=$isLost?'badge-lost':'badge-found'?>"><?=e($item['jenis_laporan'])?></span><h1><?=e($item['nama_barang'])?></h1>
 <p><strong>Kategori:</strong> <?=e($item['nama_kategori']??'-')?></p><p><strong>Merek:</strong> <?=e($item['merek']??'-')?></p><p><strong>Warna:</strong> <?=e($item['warna']??'-')?></p><p><strong>Lokasi:</strong> <?=e($item['lokasi']??'-')?></p><p><strong>Tanggal:</strong> <?=e($item['tanggal_kejadian']??'-')?></p><p><strong>Status:</strong> <?=e($item['status'])?></p><p><strong>Deskripsi:</strong><br><?=nl2br(e($item['deskripsi']??'-'))?></p>
 <p><strong>Pelapor:</strong> <?=e($item['nama'])?><br><small class="muted">Informasi kontak hanya digunakan untuk koordinasi pengembalian.</small></p>
 <?php if($canSubmit): ?>
   <?php if(!empty($_SESSION['user_id'])):?>
     <button class="btn btn-outline" type="button" onclick="const f=document.getElementById('claim-form');f.style.display=f.style.display==='block'?'none':'block';">
       <i class="fa-solid <?=$isLost?'fa-hand-holding-heart':'fa-hand'?>"></i> <?=$isLost?'Ajukan Penemuan Barang':'Ajukan Klaim Barang'?>
     </button>
   <?php else:?>
     <a class="btn btn-outline" href="<?=e(base_url('pages/login.php'))?>"><?=$isLost?'Masuk untuk Mengajukan Penemuan':'Masuk untuk Mengajukan Klaim'?></a>
   <?php endif;?>
 <?php endif;?>
 </div>
</div>

<?php if($canSubmit && !empty($_SESSION['user_id'])): ?>
<form id="claim-form" class="contact-card <?=$error?'':'claim-form-hidden'?>" method="post" enctype="multipart/form-data">
  <input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
  <input type="hidden" name="claim" value="1">
  <div class="form-group">
    <label><?=$isLost?'Keterangan penemuan barang (lokasi ditemukan, ciri barang, & kontak WA)':'Keterangan kepemilikan'?></label>
    <textarea class="form-control" name="keterangan" rows="4" placeholder="<?=$isLost?'Contoh: Ditemukan di meja baca perpustakaan lt. 2, kondisi baik, hubungi WA 0812...':'Jelaskan ciri khusus atau bukti kepemilikan barang Anda...'?>" required><?=e($_POST['keterangan']??'')?></textarea>
  </div>
  <div class="form-group">
    <label><?=$isLost?'Foto barang yang ditemukan (Wajib)':'Foto bukti kepemilikan (Opsional)'?></label>
    <input class="form-control" type="file" name="foto" id="bukti-foto-input" accept="image/jpeg,image/png,image/webp" <?=$isLost?'required':''?>>
    <img id="bukti-foto-preview" class="photo-preview" alt="Preview foto bukti">
  </div>
  <button class="btn btn-purple"><?=$isLost?'Kirim Pengajuan Penemuan':'Kirim Pengajuan Klaim'?></button>
</form>
<script>
document.getElementById('bukti-foto-input')?.addEventListener('change',function(){
  const preview=document.getElementById('bukti-foto-preview');
  const file=this.files&&this.files[0];
  if(file&&preview){
    preview.src=URL.createObjectURL(file);
    preview.style.display='block';
  }else if(preview){
    preview.style.display='none';
  }
});
</script>
<?php endif;?>

<?php if($recommendations):?>
<section class="dashboard-section"><h2>Rekomendasi Barang yang Mungkin Sesuai</h2><p class="muted">Rekomendasi otomatis bukan bukti kepastian. Verifikasi tetap diperlukan.</p><div class="item-grid"><?php foreach($recommendations as$candidate):?><article class="item-card"><div class="item-body"><span class="badge"><?=e($candidate['jenis_laporan'])?></span><h3><?=e($candidate['nama_barang'])?></h3><p class="muted"><?=e($candidate['lokasi']??'-')?> - skor kecocokan <?=e((string)$candidate['_match_score'])?>%</p><a class="btn btn-outline" href="<?=e(base_url('pages/detail-barang.php?id='.$candidate['id']))?>">Lihat Detail</a></div></article><?php endforeach;?></div></section>
<?php endif;?>
</div></main><?php require __DIR__.'/../includes/footer.php'; ?>