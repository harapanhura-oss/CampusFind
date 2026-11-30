<?php
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../includes/auth-check.php';
require_once __DIR__.'/../includes/functions.php';
require_role('user');

$uid=(int)$_SESSION['user_id'];
$page=$_GET['page']??'dashboard';
$allowed=['dashboard','buat-laporan','cari-barang','klaim','riwayat'];
if(!in_array($page,$allowed,true)) $page='dashboard';
$error='';
$success='';

// Pastikan kolom pendukung pada tabel klaim_barang tersedia
if(!table_has_column($pdo,'klaim_barang','status')){
    try{$pdo->exec("ALTER TABLE klaim_barang ADD COLUMN status VARCHAR(50) NOT NULL DEFAULT 'Menunggu'");}catch(Throwable $e){}
}else{
    try{$pdo->exec("ALTER TABLE klaim_barang MODIFY status VARCHAR(50) NOT NULL DEFAULT 'Menunggu'");}catch(Throwable $e){}
}
if(!table_has_column($pdo,'klaim_barang','foto')){
    try{$pdo->exec("ALTER TABLE klaim_barang ADD COLUMN foto VARCHAR(255) NULL AFTER keterangan");}catch(Throwable $e){}
}
if(!table_has_column($pdo,'klaim_barang','alasan')){
    try{$pdo->exec("ALTER TABLE klaim_barang ADD COLUMN alasan TEXT NULL AFTER status");}catch(Throwable $e){}
}

if($_SERVER['REQUEST_METHOD']==='POST'){
    require_csrf();
    $action=$_POST['action']??'';

    if($action==='laporan'){
        $editId=(int)($_POST['edit_id']??0);
        $jenis=trim($_POST['jenis_laporan']??'');
        $nama=trim($_POST['nama_barang']??'');
        $kategori=(int)($_POST['kategori_id']??0);
        $merek=trim($_POST['merek']??'');
        $warna=trim($_POST['warna']??'');
        $deskripsi=trim($_POST['deskripsi']??'');
        $lokasi=trim($_POST['lokasi']??'');
        $tanggal=$_POST['tanggal_kejadian']??'';
        if(!in_array($jenis,['Kehilangan','Ditemukan'],true)||$nama===''||$kategori<=0||$deskripsi===''||$lokasi===''||$tanggal===''){
            $error='Lengkapi seluruh data laporan dengan benar.';
        }else{
            $foto='';
            if(!empty($_FILES['foto']['name'])){
                if($_FILES['foto']['size']>5*1024*1024){$error='Ukuran foto maksimal 5 MB.';}
                else{
                    $info=@getimagesize($_FILES['foto']['tmp_name']);
                    $allowedTypes=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
                    $mime=$info['mime']??'';
                    if(!isset($allowedTypes[$mime])){$error='Foto harus berformat JPG, PNG, atau WEBP.';}
                    else{
                        $dir=__DIR__.'/../uploads/barang';
                        if(!is_dir($dir))mkdir($dir,0777,true);
                        $foto=uniqid('barang_',true).'.'.$allowedTypes[$mime];
                        if(!move_uploaded_file($_FILES['foto']['tmp_name'],$dir.'/'.$foto))$error='Foto gagal diunggah.';
                    }
                }
            }
            if($error===''){
                try{
                    if($editId>0){
                        $check=$pdo->prepare("SELECT id,foto FROM laporan_barang WHERE id=? AND user_id=? AND status='Menunggu Verifikasi'");
                        $check->execute([$editId,$uid]);$old=$check->fetch();
                        if(!$old) throw new RuntimeException('Laporan tidak dapat diedit.');
                        $stmt=$pdo->prepare("UPDATE laporan_barang SET kategori_id=?,jenis_laporan=?,nama_barang=?,merek=?,warna=?,deskripsi=?,lokasi=?,tanggal_kejadian=?,foto=COALESCE(NULLIF(?,''),foto) WHERE id=? AND user_id=? AND status='Menunggu Verifikasi'");
                        $stmt->execute([$kategori,$jenis,$nama,$merek,$warna,$deskripsi,$lokasi,$tanggal,$foto,$editId,$uid]);
                        if($foto&&$old['foto']&&$old['foto']!==$foto)@unlink(__DIR__.'/../uploads/barang/'.$old['foto']);
                        $success='Laporan berhasil diperbarui.';
                    }else{
                        $stmt=$pdo->prepare("INSERT INTO laporan_barang (user_id,kategori_id,jenis_laporan,nama_barang,merek,warna,deskripsi,lokasi,tanggal_kejadian,foto,status) VALUES (?,?,?,?,?,?,?,?,?,?,'Menunggu Verifikasi')");
                        $stmt->execute([$uid,$kategori,$jenis,$nama,$merek,$warna,$deskripsi,$lokasi,$tanggal,$foto]);
                        create_notification($pdo,$uid,'Laporan berhasil dikirim dan menunggu verifikasi.');
                        foreach($pdo->query("SELECT id FROM users WHERE role='admin'")->fetchAll() as$admin){
                            create_notification($pdo,(int)$admin['id'],'Ada laporan baru yang menunggu verifikasi.');
                        }
                        $success='Laporan berhasil dikirim dan menunggu verifikasi.';
                    }
                }catch(Throwable $e){$error='Laporan gagal disimpan.';}
            }
        }
    }elseif($action==='hapus'){
        $id=(int)($_POST['id']??0);
        $stmt=$pdo->prepare("SELECT foto FROM laporan_barang WHERE id=? AND user_id=? AND status='Menunggu Verifikasi'");
        $stmt->execute([$id,$uid]);$row=$stmt->fetch();
        if($row){
            $pdo->prepare("DELETE FROM laporan_barang WHERE id=? AND user_id=?")->execute([$id,$uid]);
            if($row['foto'])@unlink(__DIR__.'/../uploads/barang/'.$row['foto']);
            $success='Laporan berhasil dihapus.';
        }else{$error='Laporan tidak dapat dihapus.';}
    }elseif($action==='klaim'){
        $laporanId=(int)($_POST['laporan_id']??0);
        $keterangan=trim($_POST['keterangan']??'');
        $lap=$pdo->prepare("SELECT id,status,jenis_laporan,user_id,nama_barang FROM laporan_barang WHERE id=?");
        $lap->execute([$laporanId]);$laporan=$lap->fetch();
        $isLostItem=($laporan['jenis_laporan']??'')==='Kehilangan';

        if(!$laporan||in_array($laporan['status'],['Selesai','Ditolak','Diarsipkan','Menunggu Verifikasi'],true)||(int)$laporan['user_id']===$uid){
            $error='Pengajuan tidak tersedia untuk laporan ini.';
        }elseif($keterangan===''){
            $error=$isLostItem?'Keterangan penemuan barang wajib diisi.':'Keterangan kepemilikan wajib diisi.';
        }elseif($isLostItem&&(empty($_FILES['foto']['name'])||$_FILES['foto']['error']===UPLOAD_ERR_NO_FILE)){
            $error='Foto barang yang ditemukan wajib dilampirkan sebagai bukti.';
        }else{
            $existing=$pdo->prepare("SELECT id FROM klaim_barang WHERE laporan_id=? AND user_id=? AND status IN ('Menunggu','Menunggu Verifikasi')");
            $existing->execute([$laporanId,$uid]);
            if($existing->fetch()){$error='Anda sudah memiliki pengajuan yang sedang diproses untuk barang ini.';}
            else{
                $fotoBukti=null;
                if(!empty($_FILES['foto']['name'])&&$_FILES['foto']['error']!==UPLOAD_ERR_NO_FILE){
                    if($_FILES['foto']['size']>3*1024*1024){$error='Ukuran foto maksimal 3 MB.';}
                    else{
                        $info=@getimagesize($_FILES['foto']['tmp_name']);
                        $allowedTypes=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
                        $mime=$info['mime']??'';
                        if(!isset($allowedTypes[$mime])){$error='Foto bukti harus berformat JPG, PNG, atau WEBP.';}
                        else{
                            $dir=__DIR__.'/../uploads/klaim';
                            if(!is_dir($dir))mkdir($dir,0755,true);
                            $fotoBukti='bukti_'.time().'_'.bin2hex(random_bytes(4)).'.'.$allowedTypes[$mime];
                            if(!move_uploaded_file($_FILES['foto']['tmp_name'],$dir.'/'.$fotoBukti))$error='Foto bukti gagal diunggah.';
                        }
                    }
                }
                if($error===''){
                    $ketSimpan=$isLostItem?'[Penemuan Barang] '.$keterangan:$keterangan;
                    $pdo->prepare("INSERT INTO klaim_barang (laporan_id,user_id,keterangan,foto,status) VALUES (?,?,?,?,'Menunggu')")->execute([$laporanId,$uid,$ketSimpan,$fotoBukti]);
                    create_notification($pdo,$uid,$isLostItem?'Pengajuan penemuan barang berhasil dikirim.':'Pengajuan klaim berhasil dikirim.');
                    create_notification($pdo,(int)$laporan['user_id'],($isLostItem?'Ada pengajuan penemuan baru untuk barang: ':'Ada pengajuan klaim baru untuk barang: ').$laporan['nama_barang'].'.');
                    foreach($pdo->query("SELECT id FROM users WHERE role='admin'")->fetchAll() as$admin){
                        create_notification($pdo,(int)$admin['id'],$isLostItem?'Ada pengajuan penemuan barang baru yang menunggu verifikasi.':'Ada klaim baru yang menunggu verifikasi.');
                    }
                    $success=$isLostItem?'Pengajuan penemuan barang berhasil dikirim.':'Pengajuan klaim berhasil dikirim.';
                }
            }
        }
    }elseif($action==='konfirmasi_kembali'){
        $klaimId=(int)($_POST['klaim_id']??0);
        $catatanKembali=trim($_POST['catatan_kembali']??'');
        $cek=$pdo->prepare("SELECT k.*,l.user_id AS pemilik_id,l.nama_barang FROM klaim_barang k JOIN laporan_barang l ON l.id=k.laporan_id WHERE k.id=? AND (k.user_id=? OR l.user_id=?)");
        $cek->execute([$klaimId,$uid,$uid]);
        $row=$cek->fetch();

        if($row&&in_array($row['status']??'',['Disetujui','Dalam Proses Pengembalian'],true)){
            $fotoBukti=$row['foto']??null;
            if(!empty($_FILES['foto_kembali']['name'])&&$_FILES['foto_kembali']['error']===UPLOAD_ERR_OK){
                $info=@getimagesize($_FILES['foto_kembali']['tmp_name']);
                $allowedTypes=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
                $mime=$info['mime']??'';
                if(isset($allowedTypes[$mime])&&$_FILES['foto_kembali']['size']<=3*1024*1024){
                    $dir=__DIR__.'/../uploads/klaim';
                    if(!is_dir($dir))mkdir($dir,0755,true);
                    $newFile='selesai_'.time().'_'.bin2hex(random_bytes(4)).'.'.$allowedTypes[$mime];
                    if(move_uploaded_file($_FILES['foto_kembali']['tmp_name'],$dir.'/'.$newFile)){
                        $fotoBukti=$newFile;
                    }
                }
            }
            $infoKonfirmasi='Diverifikasi selesai oleh '.($_SESSION['user_name']??'User').' pada '.date('d M Y H:i').($catatanKembali!==''?' — Catatan: '.$catatanKembali:'');
            $pdo->prepare("UPDATE klaim_barang SET status='Selesai',alasan=?,foto=? WHERE id=?")->execute([$infoKonfirmasi,$fotoBukti,$klaimId]);
            $pdo->prepare("UPDATE laporan_barang SET status='Selesai' WHERE id=?")->execute([(int)$row['laporan_id']]);

            if(table_has_column($pdo,'riwayat_status','laporan_id')){
                $pdo->prepare("INSERT INTO riwayat_status (laporan_id,status,alasan,admin_id) VALUES (?,'Selesai',?,?)")->execute([(int)$row['laporan_id'],$infoKonfirmasi,$uid]);
            }

            $targetUser=($uid===(int)$row['user_id'])?(int)$row['pemilik_id']:(int)$row['user_id'];
            if($targetUser>0){
                create_notification($pdo,$targetUser,'Pengembalian barang "'.$row['nama_barang'].'" telah diverifikasi Selesai.');
            }
            foreach($pdo->query("SELECT id FROM users WHERE role='admin'")->fetchAll() as$admin){
                create_notification($pdo,(int)$admin['id'],'User memverifikasi pengembalian barang "'.$row['nama_barang'].'" telah Selesai.');
            }
            $success='Pengembalian barang berhasil diverifikasi dan status diperbarui menjadi Selesai.';
        }else{
            $error='Pengajuan belum disetujui admin atau tidak dapat dikonfirmasi.';
        }
    }elseif($action==='ajukan_ulang'){
        $klaimId=(int)($_POST['klaim_id']??0);
        $ketBaru=trim($_POST['keterangan_ulang']??'');
        $cek=$pdo->prepare("SELECT * FROM klaim_barang WHERE id=? AND user_id=? AND status='Ditolak'");
        $cek->execute([$klaimId,$uid]);
        $row=$cek->fetch();

        if($row&&$ketBaru!==''){
            $fotoBaru=$row['foto']??null;
            if(!empty($_FILES['foto_ulang']['name'])&&$_FILES['foto_ulang']['error']===UPLOAD_ERR_OK){
                $info=@getimagesize($_FILES['foto_ulang']['tmp_name']);
                $allowedTypes=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
                $mime=$info['mime']??'';
                if(isset($allowedTypes[$mime])&&$_FILES['foto_ulang']['size']<=3*1024*1024){
                    $dir=__DIR__.'/../uploads/klaim';
                    if(!is_dir($dir))mkdir($dir,0755,true);
                    $newFile='ulang_'.time().'_'.bin2hex(random_bytes(4)).'.'.$allowedTypes[$mime];
                    if(move_uploaded_file($_FILES['foto_ulang']['tmp_name'],$dir.'/'.$newFile)){
                        $fotoBaru=$newFile;
                    }
                }
            }
            $pdo->prepare("UPDATE klaim_barang SET keterangan=?,foto=?,status='Menunggu Verifikasi',alasan=NULL WHERE id=?")->execute([$ketBaru,$fotoBaru,$klaimId]);
            foreach($pdo->query("SELECT id FROM users WHERE role='admin'")->fetchAll() as$admin){
                create_notification($pdo,(int)$admin['id'],'Ada pengajuan ulang klaim/penemuan barang yang menunggu verifikasi.');
            }
            $success='Pengajuan ulang berhasil dikirim dan menunggu verifikasi admin.';
        }else{
            $error='Keterangan pengajuan ulang wajib diisi.';
        }
    }elseif($action==='batalkan_klaim'){
        $klaimId=(int)($_POST['klaim_id']??0);
        $pdo->prepare("DELETE FROM klaim_barang WHERE id=? AND user_id=? AND status IN ('Menunggu','Menunggu Verifikasi')")->execute([$klaimId,$uid]);
        $success='Pengajuan berhasil dibatalkan.';
    }
}

$stmt=$pdo->prepare("SELECT COUNT(*) FROM laporan_barang WHERE user_id=? AND jenis_laporan='Kehilangan'");$stmt->execute([$uid]);$lostCount=(int)$stmt->fetchColumn();
$stmt=$pdo->prepare("SELECT COUNT(*) FROM laporan_barang WHERE user_id=? AND jenis_laporan='Ditemukan'");$stmt->execute([$uid]);$foundCount=(int)$stmt->fetchColumn();
$stmt=$pdo->prepare("SELECT COUNT(*) FROM laporan_barang WHERE user_id=? AND status='Menunggu Verifikasi'");$stmt->execute([$uid]);$waitingCount=(int)$stmt->fetchColumn();
$stmt=$pdo->prepare("SELECT COUNT(*) FROM laporan_barang WHERE user_id=? AND status IN ('Terverifikasi','Diproses')");$stmt->execute([$uid]);$verifiedCount=(int)$stmt->fetchColumn();
$stmt=$pdo->prepare("SELECT COUNT(*) FROM laporan_barang WHERE user_id=? AND status='Selesai'");$stmt->execute([$uid]);$doneCount=(int)$stmt->fetchColumn();
$stmt=$pdo->prepare("SELECT COUNT(*) FROM klaim_barang WHERE user_id=?");$stmt->execute([$uid]);$claimCount=(int)$stmt->fetchColumn();

// Query pengajuan klaim/penemuan oleh user ini & pengajuan masuk pada laporan user ini
$hasTelepon=table_has_column($pdo,'users','telepon');
$telPelaporCol=$hasTelepon?'u.telepon AS telepon_pelapor,':"'' AS telepon_pelapor,";
$telPengajuCol=$hasTelepon?'u.telepon AS telepon_pengaju,':"'' AS telepon_pengaju,";

$myClaimsStmt=$pdo->prepare("SELECT k.*,l.nama_barang,l.jenis_laporan,l.status AS laporan_status,u.nama AS nama_pelapor,{$telPelaporCol}u.email AS email_pelapor FROM klaim_barang k JOIN laporan_barang l ON l.id=k.laporan_id JOIN users u ON u.id=l.user_id WHERE k.user_id=? ORDER BY k.created_at DESC");
$myClaimsStmt->execute([$uid]);
$myClaims=$myClaimsStmt->fetchAll();

$incomingStmt=$pdo->prepare("SELECT k.*,l.nama_barang,l.jenis_laporan,u.nama AS nama_pengaju,{$telPengajuCol}u.email AS email_pengaju FROM klaim_barang k JOIN laporan_barang l ON l.id=k.laporan_id JOIN users u ON u.id=k.user_id WHERE l.user_id=? ORDER BY k.created_at DESC");
$incomingStmt->execute([$uid]);
$incomingClaims=$incomingStmt->fetchAll();

$titles=['dashboard'=>'Dashboard','buat-laporan'=>'Buat Laporan','cari-barang'=>'Cari Barang','klaim'=>'Klaim & Penemuan','riwayat'=>'Riwayat Aktivitas'];
$pageTitle=$titles[$page].' - CampusFind';
require __DIR__.'/../includes/header.php';
?>
<nav class="navbar"><div class="container nav-inner"><a class="brand" href="<?=e(base_url('index.php'))?>"><span class="brand-mark"><i class="fa-solid fa-magnifying-glass"></i></span><span>Campus<span>Find</span></span></a><a class="btn btn-small" href="<?=e(base_url('logout.php'))?>">Logout</a></div></nav>
<main class="dashboard-layout">
<aside class="sidebar"><h3>Hai, <?=e($_SESSION['user_name'])?></h3>
<a class="<?=$page==='dashboard'?'active':''?>" href="?page=dashboard"><i class="fa-solid fa-gauge"></i> Dashboard</a>
<a class="<?=$page==='buat-laporan'?'active':''?>" href="?page=buat-laporan"><i class="fa-solid fa-plus"></i> Buat Laporan</a>
<a class="<?=$page==='cari-barang'?'active':''?>" href="?page=cari-barang"><i class="fa-solid fa-magnifying-glass"></i> Cari Barang</a>
<a class="<?=$page==='klaim'?'active':''?>" href="?page=klaim"><i class="fa-solid fa-hand"></i> Klaim & Penemuan</a>
<a class="<?=$page==='riwayat'?'active':''?>" href="?page=riwayat"><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Aktivitas</a>
<a href="<?=e(base_url('pages/profil.php'))?>"><i class="fa-solid fa-user"></i> Profil Saya</a>
</aside>
<section class="dashboard-main">
<h1><?=e($titles[$page])?></h1>
<?php if($error):?><div class="alert alert-error"><?=e($error)?></div><?php endif;?>
<?php if($success):?><div class="alert alert-success"><?=e($success)?></div><?php endif;?>

<?php if($page==='dashboard'): ?>
<div class="stats-grid dashboard-stats">
<div class="stat-card"><strong><?=e($lostCount)?></strong><span>Barang Hilang</span></div>
<div class="stat-card"><strong><?=e($foundCount)?></strong><span>Barang Ditemukan</span></div>
<div class="stat-card"><strong><?=e($waitingCount)?></strong><span>Menunggu Verifikasi</span></div>
<div class="stat-card"><strong><?=e($verifiedCount)?></strong><span>Terverifikasi</span></div>
<div class="stat-card"><strong><?=e($doneCount)?></strong><span>Selesai</span></div>
<div class="stat-card"><strong><?=e($claimCount)?></strong><span>Pengajuan Klaim / Temu</span></div>
</div>
<div class="hero-actions"><a class="btn" href="?page=buat-laporan">Buat Laporan Baru</a><a class="btn btn-outline" href="?page=cari-barang">Cari Barang</a><a class="btn btn-outline" href="?page=klaim">Lihat Klaim & Penemuan</a><a class="btn btn-outline" href="?page=riwayat">Lihat Riwayat</a></div>

<?php if($myClaims): ?>
<h2>Pengajuan Penemuan & Klaim Saya</h2>
<div class="table-wrap"><table class="table"><thead><tr><th>Barang</th><th>Tipe</th><th>Keterangan & Bukti</th><th>Status Admin</th><th>Tindak Lanjut</th></tr></thead><tbody>
<?php foreach($myClaims as$c):
  $isTemu=($c['jenis_laporan']??'')==='Kehilangan';
  $st=$c['status']??'Menunggu';
?>
<tr>
  <td><strong><?=e($c['nama_barang'])?></strong><br><small class="muted">Pelapor: <?=e($c['nama_pelapor'])?></small><br><a href="<?=e(base_url('pages/detail-barang.php?id='.$c['laporan_id']))?>"><small>Detail</small></a></td>
  <td><span class="badge <?=$isTemu?'badge-found':'badge-pending'?>"><?=$isTemu?'Penemuan':'Klaim'?></span></td>
  <td>
    <?=nl2br(e($c['keterangan']??'-'))?>
    <?php if(!empty($c['foto'])):?><div style="margin-top:6px;"><a href="<?=e(base_url('uploads/klaim/'.$c['foto']))?>" target="_blank"><img src="<?=e(base_url('uploads/klaim/'.$c['foto']))?>" alt="Bukti" style="width:60px;height:45px;object-fit:cover;border-radius:6px;"></a></div><?php endif;?>
    <?php if(!empty($c['alasan'])):?><div style="margin-top:4px;font-size:12px;"><strong>Catatan:</strong> <?=e($c['alasan'])?></div><?php endif;?>
  </td>
  <td><span class="badge <?=($st==='Selesai'||$st==='Disetujui')?'badge-found':($st==='Ditolak'?'badge-lost':'badge-pending')?>"><?=e($st)?></span></td>
  <td>
    <?php if(in_array($st,['Disetujui','Dalam Proses Pengembalian'],true)):?>
      <div style="font-size:12px;margin-bottom:6px;">Kontak: <strong><?=e(($c['telepon_pelapor']?:$c['email_pelapor'])??'-')?></strong></div>
      <button type="button" class="btn btn-small" onclick="const f=document.getElementById('dash-kembali-<?=$c['id']?>');f.style.display=f.style.display==='block'?'none':'block';"><i class="fa-solid fa-circle-check"></i> Verifikasi Barang Sudah Dikembalikan</button>
      <form id="dash-kembali-<?=$c['id']?>" method="post" enctype="multipart/form-data" style="display:none;margin-top:8px;">
        <input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
        <input type="hidden" name="action" value="konfirmasi_kembali">
        <input type="hidden" name="klaim_id" value="<?=$c['id']?>">
        <input class="form-control" name="catatan_kembali" placeholder="Catatan serah terima..." style="margin-bottom:6px;" required>
        <input class="form-control" type="file" name="foto_kembali" accept=".jpg,.jpeg,.png,.webp" style="margin-bottom:6px;">
        <button class="btn btn-small" type="submit">Konfirmasi Selesai</button>
      </form>
    <?php elseif($st==='Ditolak'):?>
      <button type="button" class="btn btn-small btn-outline" onclick="const f=document.getElementById('dash-ulang-<?=$c['id']?>');f.style.display=f.style.display==='block'?'none':'block';">Ajukan Ulang</button>
      <form id="dash-ulang-<?=$c['id']?>" method="post" enctype="multipart/form-data" style="display:none;margin-top:8px;">
        <input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
        <input type="hidden" name="action" value="ajukan_ulang">
        <input type="hidden" name="klaim_id" value="<?=$c['id']?>">
        <textarea class="form-control" name="keterangan_ulang" rows="2" style="margin-bottom:6px;" required><?=e($c['keterangan']??'')?></textarea>
        <input class="form-control" type="file" name="foto_ulang" accept=".jpg,.jpeg,.png,.webp" style="margin-bottom:6px;">
        <button class="btn btn-small" type="submit">Kirim Ulang</button>
      </form>
    <?php elseif($st==='Selesai'):?>
      <span class="muted">Terverifikasi Selesai</span>
    <?php else:?>
      <form method="post" onsubmit="return confirm('Batalkan pengajuan ini?')"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="batalkan_klaim"><input type="hidden" name="klaim_id" value="<?=$c['id']?>"><button class="btn btn-small btn-outline" type="submit">Batalkan</button></form>
    <?php endif;?>
  </td>
</tr>
<?php endforeach;?>
</tbody></table></div>
<?php endif; ?>

<?php if($incomingClaims): ?>
<h2>Penemuan / Klaim Masuk pada Laporan Saya</h2>
<div class="table-wrap"><table class="table"><thead><tr><th>Barang Saya</th><th>Pengaju</th><th>Keterangan & Bukti</th><th>Status</th><th>Konfirmasi Penerimaan</th></tr></thead><tbody>
<?php foreach($incomingClaims as$inc):
  $incSt=$inc['status']??'Menunggu';
?>
<tr>
  <td><?=e($inc['nama_barang'])?></td>
  <td><?=e($inc['nama_pengaju'])?><?php if(in_array($incSt,['Disetujui','Dalam Proses Pengembalian'],true)):?><br><small>Kontak: <?=e(($inc['telepon_pengaju']?:$inc['email_pengaju'])??'-')?></small><?php endif;?></td>
  <td><?=nl2br(e($inc['keterangan']??'-'))?><?php if(!empty($inc['foto'])):?><div style="margin-top:6px;"><a href="<?=e(base_url('uploads/klaim/'.$inc['foto']))?>" target="_blank"><img src="<?=e(base_url('uploads/klaim/'.$inc['foto']))?>" alt="Bukti" style="width:60px;height:45px;object-fit:cover;border-radius:6px;"></a></div><?php endif;?></td>
  <td><?=e($incSt)?></td>
  <td>
    <?php if(in_array($incSt,['Disetujui','Dalam Proses Pengembalian'],true)):?>
      <form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="konfirmasi_kembali"><input type="hidden" name="klaim_id" value="<?=$inc['id']?>"><input type="hidden" name="catatan_kembali" value="Dikonfirmasi diterima kembali oleh pemilik barang"><button class="btn btn-small" type="submit">Konfirmasi Barang Diterima</button></form>
    <?php elseif($incSt==='Selesai'):?>
      <span class="muted">Barang Sudah Dikembalikan</span>
    <?php else:?>
      <span class="muted">Menunggu Verifikasi Admin</span>
    <?php endif;?>
  </td>
</tr>
<?php endforeach;?>
</tbody></table></div>
<?php endif; ?>

<?php
$stmt=$pdo->prepare("SELECT l.*,k.nama_kategori FROM laporan_barang l LEFT JOIN kategori k ON k.id=l.kategori_id WHERE l.user_id=? ORDER BY l.created_at DESC LIMIT 10");
$stmt->execute([$uid]);$reports=$stmt->fetchAll();
?>
<h2>Laporan Terbaru</h2><div class="table-wrap"><table class="table"><thead><tr><th>Nama Barang</th><th>Jenis</th><th>Kategori</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
<?php if(!$reports):?><tr><td colspan="6">Belum ada laporan.</td></tr><?php else: foreach($reports as$r):?>
<tr><td><?=e($r['nama_barang'])?></td><td><?=e($r['jenis_laporan'])?></td><td><?=e($r['nama_kategori']??'-')?></td><td><?=e(date('d M Y',strtotime($r['tanggal_kejadian']??$r['created_at'])))?></td><td><?=e($r['status'])?></td><td><a href="<?=e(base_url('pages/detail-barang.php?id='.$r['id']))?>">Detail</a><?php if($r['status']==='Menunggu Verifikasi'):?> | <a href="?page=buat-laporan&edit=<?=$r['id']?>">Edit</a> <form method="post" style="display:inline" onsubmit="return confirm('Hapus laporan ini?')"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="hapus"><input type="hidden" name="id" value="<?=$r['id']?>"><button type="submit" class="muted" style="border:0;background:none">Hapus</button></form><?php endif;?></td></tr>
<?php endforeach;endif;?>
</tbody></table></div>
<?php endif; ?>

<?php if($page==='buat-laporan'): ?>
<?php
$categories=$pdo->query("SELECT * FROM kategori ORDER BY nama_kategori")->fetchAll();
$editId=(int)($_GET['edit']??0);$edit=null;
if($editId){$s=$pdo->prepare("SELECT * FROM laporan_barang WHERE id=? AND user_id=? AND status='Menunggu Verifikasi'");$s->execute([$editId,$uid]);$edit=$s->fetch();}
?>
<form class="contact-card" method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="laporan"><input type="hidden" name="edit_id" value="<?=$edit?$edit['id']:0?>">
<div class="form-grid"><div class="form-group"><label>Jenis Laporan</label><select class="form-control" name="jenis_laporan" required><option value="Kehilangan" <?=($edit['jenis_laporan']??'')==='Kehilangan'||!$edit?'selected':''?>>Barang Hilang</option><option value="Ditemukan" <?=($edit['jenis_laporan']??'')==='Ditemukan'?'selected':''?>>Barang Ditemukan</option></select></div><div class="form-group"><label>Kategori</label><select class="form-control" name="kategori_id" required><option value="">Pilih kategori</option><?php foreach($categories as$c):?><option value="<?=$c['id']?>" <?=($edit['kategori_id']??0)===$c['id']?'selected':''?>><?=e($c['nama_kategori'])?></option><?php endforeach;?></select></div></div>
<div class="form-grid"><div class="form-group"><label>Nama Barang</label><input class="form-control" name="nama_barang" value="<?=e($edit['nama_barang']??'')?>" required></div><div class="form-group"><label>Merek</label><input class="form-control" name="merek" value="<?=e($edit['merek']??'')?>"></div></div>
<div class="form-grid"><div class="form-group"><label>Warna</label><input class="form-control" name="warna" value="<?=e($edit['warna']??'')?>"></div><div class="form-group"><label>Tanggal Kejadian</label><input class="form-control" type="date" name="tanggal_kejadian" value="<?=e($edit['tanggal_kejadian']??'')?>" required></div></div>
<div class="form-group"><label>Lokasi Kejadian</label><input class="form-control" name="lokasi" value="<?=e($edit['lokasi']??'')?>" required></div>
<div class="form-group"><label>Deskripsi / Ciri Khusus</label><textarea class="form-control" name="deskripsi" rows="5" required><?=e($edit['deskripsi']??'')?></textarea></div>
<div class="form-group"><label>Foto Barang</label><input class="form-control" type="file" name="foto" accept=".jpg,.jpeg,.png,.webp"></div>
<button class="btn"><?=$edit?'Simpan Perubahan':'Kirim Laporan'?></button>
</form>
<?php endif;?>

<?php if($page==='cari-barang'): ?>
<?php
$q=trim($_GET['q']??'');$jenis=$_GET['jenis']??'';$kategori=(int)($_GET['kategori']??0);$lokasi=trim($_GET['lokasi']??'');$tanggal=$_GET['tanggal']??'';$status=trim($_GET['status']??'');
$where=["l.status NOT IN ('Menunggu Verifikasi','Ditolak','Diarsipkan')"];$params=[];
if($q){$where[]="(l.nama_barang LIKE ? OR l.deskripsi LIKE ?)";$params[]="%$q%";$params[]="%$q%";}
if($jenis){$where[]="l.jenis_laporan=?";$params[]=$jenis;}
if($kategori){$where[]="l.kategori_id=?";$params[]=$kategori;}
if($lokasi){$where[]="l.lokasi LIKE ?";$params[]="%$lokasi%";}
if($tanggal){$where[]="l.tanggal_kejadian=?";$params[]=$tanggal;}
if($status){$where[]="l.status=?";$params[]=$status;}
$sql="SELECT l.*,k.nama_kategori FROM laporan_barang l LEFT JOIN kategori k ON k.id=l.kategori_id WHERE ".implode(' AND ',$where)." ORDER BY l.created_at DESC";
$stmt=$pdo->prepare($sql);$stmt->execute($params);$items=$stmt->fetchAll();$categories=$pdo->query("SELECT * FROM kategori ORDER BY nama_kategori")->fetchAll();
?>
<form class="filter-bar" method="get"><input type="hidden" name="page" value="cari-barang"><input class="form-control" name="q" value="<?=e($q)?>" placeholder="Nama barang"><select class="form-control" name="jenis"><option value="">Semua Barang</option><option value="Kehilangan" <?=$jenis==='Kehilangan'?'selected':''?>>Barang Hilang</option><option value="Ditemukan" <?=$jenis==='Ditemukan'?'selected':''?>>Barang Ditemukan</option></select><select class="form-control" name="kategori"><option value="">Semua kategori</option><?php foreach($categories as$c):?><option value="<?=$c['id']?>" <?=$kategori==$c['id']?'selected':''?>><?=e($c['nama_kategori'])?></option><?php endforeach;?></select><input class="form-control" name="lokasi" value="<?=e($lokasi)?>" placeholder="Lokasi"><input class="form-control" type="date" name="tanggal" value="<?=e($tanggal)?>"><select class="form-control" name="status"><option value="">Semua status</option><?php foreach(['Terverifikasi','Diproses','Selesai'] as$s):?><option <?=$status==$s?'selected':''?>><?=$s?></option><?php endforeach;?></select><button class="btn">Cari</button></form>
<div class="item-grid"><?php if(!$items):?><div class="alert">Barang tidak ditemukan.</div><?php endif;?><?php foreach($items as$item):?><article class="item-card"><div class="item-image"><?=$item['foto']?'<img src="'.e(base_url('uploads/barang/'.$item['foto'])).'" alt="'.e($item['nama_barang']).'">':'<i class="fa-solid fa-box-open"></i>'?></div><div class="item-body"><span class="badge"><?=$item['jenis_laporan']==='Kehilangan'?'Barang Hilang':'Barang Ditemukan'?></span><h3><?=e($item['nama_barang'])?></h3><div class="item-meta"><span><?=e($item['nama_kategori']??'-')?></span><span><?=e($item['lokasi']??'-')?></span></div><a class="btn btn-outline" href="<?=e(base_url('pages/detail-barang.php?id='.$item['id']))?>">Detail</a></div></article><?php endforeach;?></div>
<?php endif;?>

<?php if($page==='klaim'): ?>
<?php
$openItems=$pdo->query("SELECT l.*,k.nama_kategori FROM laporan_barang l LEFT JOIN kategori k ON k.id=l.kategori_id WHERE l.status NOT IN ('Menunggu Verifikasi','Ditolak','Diarsipkan','Selesai') AND l.user_id<>".$uid." ORDER BY l.created_at DESC")->fetchAll();
?>
<h2>Ajukan Klaim / Penemuan Barang</h2>
<div class="item-grid">
<?php foreach($openItems as$f):
  $isLostCard=($f['jenis_laporan']==='Kehilangan');
?>
<article class="item-card"><div class="item-body">
  <span class="badge <?=$isLostCard?'badge-lost':'badge-found'?>"><?=$isLostCard?'Barang Hilang':'Barang Ditemukan'?></span>
  <h3><?=e($f['nama_barang'])?></h3>
  <p><?=e($f['lokasi']??'-')?></p>
  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
    <input type="hidden" name="action" value="klaim">
    <input type="hidden" name="laporan_id" value="<?=$f['id']?>">
    <div class="form-group"><textarea class="form-control" name="keterangan" rows="3" placeholder="<?=$isLostCard?'Keterangan penemuan & kontak WA':'Bukti kepemilikan'?>" required></textarea></div>
    <div class="form-group"><small><?=$isLostCard?'Foto Barang Ditemukan (Wajib):':'Foto Bukti (Opsional):'?></small><input class="form-control" type="file" name="foto" accept=".jpg,.jpeg,.png,.webp" <?=$isLostCard?'required':''?>></div>
    <button class="btn btn-small"><?=$isLostCard?'Ajukan Penemuan':'Ajukan Klaim'?></button>
  </form>
</div></article>
<?php endforeach;if(!$openItems):?><div class="alert">Belum ada laporan barang yang dapat diklaim atau dilaporkan penemuannya.</div><?php endif;?>
</div>

<h2>Riwayat & Tindak Lanjut Pengajuan Saya</h2>
<div class="table-wrap"><table class="table"><thead><tr><th>Barang</th><th>Tipe</th><th>Keterangan & Bukti</th><th>Status</th><th>Tindak Lanjut</th></tr></thead><tbody>
<?php foreach($myClaims as$c):
  $isTemu=($c['jenis_laporan']??'')==='Kehilangan';
  $st=$c['status']??'Menunggu';
?>
<tr>
  <td><?=e($c['nama_barang'])?><br><a href="<?=e(base_url('pages/detail-barang.php?id='.$c['laporan_id']))?>"><small>Detail</small></a></td>
  <td><?=$isTemu?'Penemuan':'Klaim'?></td>
  <td><?=nl2br(e($c['keterangan']??'-'))?><?php if(!empty($c['foto'])):?><div style="margin-top:4px;"><a href="<?=e(base_url('uploads/klaim/'.$c['foto']))?>" target="_blank">Lihat Foto Bukti</a></div><?php endif;?><?php if(!empty($c['alasan'])):?><div style="font-size:12px;">Catatan: <?=e($c['alasan'])?></div><?php endif;?></td>
  <td><?=e($st)?></td>
  <td>
    <?php if(in_array($st,['Disetujui','Dalam Proses Pengembalian'],true)):?>
      <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
        <input type="hidden" name="action" value="konfirmasi_kembali">
        <input type="hidden" name="klaim_id" value="<?=$c['id']?>">
        <input class="form-control" name="catatan_kembali" placeholder="Catatan serah terima..." style="margin-bottom:6px;" required>
        <input class="form-control" type="file" name="foto_kembali" accept=".jpg,.jpeg,.png,.webp" style="margin-bottom:6px;">
        <button class="btn btn-small" type="submit">Verifikasi Barang Sudah Dikembalikan</button>
      </form>
    <?php elseif($st==='Ditolak'):?>
      <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
        <input type="hidden" name="action" value="ajukan_ulang">
        <input type="hidden" name="klaim_id" value="<?=$c['id']?>">
        <textarea class="form-control" name="keterangan_ulang" rows="2" style="margin-bottom:6px;" required><?=e($c['keterangan']??'')?></textarea>
        <input class="form-control" type="file" name="foto_ulang" accept=".jpg,.jpeg,.png,.webp" style="margin-bottom:6px;">
        <button class="btn btn-small btn-outline" type="submit">Ajukan Ulang</button>
      </form>
    <?php elseif($st==='Selesai'):?>
      <span class="muted">Terverifikasi Selesai</span>
    <?php else:?>
      <form method="post" onsubmit="return confirm('Batalkan pengajuan ini?')"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="batalkan_klaim"><input type="hidden" name="klaim_id" value="<?=$c['id']?>"><button class="btn btn-small btn-outline" type="submit">Batalkan</button></form>
    <?php endif;?>
  </td>
</tr>
<?php endforeach;if(!$myClaims):?><tr><td colspan="5">Belum ada pengajuan klaim atau penemuan.</td></tr><?php endif;?>
</tbody></table></div>
<?php endif;?>

<?php if($page==='riwayat'): ?>
<?php
$activities=[];
if(table_has_column($pdo,'notifikasi','id')){$n=$pdo->prepare("SELECT 'Notifikasi' AS jenis,pesan AS keterangan,created_at FROM notifikasi WHERE user_id=? ORDER BY created_at DESC");$n->execute([$uid]);$activities=$n->fetchAll();}
?>
<div class="table-wrap"><table class="table"><thead><tr><th>Jenis</th><th>Keterangan</th><th>Waktu</th></tr></thead><tbody><?php foreach($activities as$a):?><tr><td><?=e($a['jenis'])?></td><td><?=e($a['keterangan'])?></td><td><?=e(date('d M Y H:i',strtotime($a['created_at'])))?></td></tr><?php endforeach;if(!$activities):?><tr><td colspan="3">Belum ada aktivitas.</td></tr><?php endif;?></tbody></table></div>
<?php endif;?>

</section></main>
<?php require __DIR__.'/../includes/footer.php'; ?>