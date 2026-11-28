<?php
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../includes/auth-check.php';
require_role('user');

$uid=(int)$_SESSION['user_id'];
$page=$_GET['page']??'dashboard';
$allowed=['dashboard','buat-laporan','cari-barang','klaim','riwayat'];
if(!in_array($page,$allowed,true)) $page='dashboard';
$error='';
$success='';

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
                        $laporanId=(int)$pdo->lastInsertId();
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
        $lap=$pdo->prepare("SELECT id,status,jenis_laporan,user_id FROM laporan_barang WHERE id=?");
        $lap->execute([$laporanId]);$laporan=$lap->fetch();
        if(!$laporan||$laporan['jenis_laporan']!=='Ditemukan'||$laporan['status']==='Selesai'||(int)$laporan['user_id']===$uid){
            $error='Pengajuan klaim tidak tersedia untuk laporan ini.';
        }elseif($keterangan===''){
            $error='Keterangan kepemilikan wajib diisi.';
        }else{
            $existing=$pdo->prepare("SELECT id FROM klaim_barang WHERE laporan_id=? AND user_id=?");
            $existing->execute([$laporanId,$uid]);
            if($existing->fetch()){$error='Anda sudah mengajukan klaim untuk barang ini.';}
            else{
                $pdo->prepare("INSERT INTO klaim_barang (laporan_id,user_id,keterangan,status) VALUES (?,?,?,'Menunggu')")->execute([$laporanId,$uid,$keterangan]);
                create_notification($pdo,$uid,'Pengajuan klaim berhasil dikirim.');
                foreach($pdo->query("SELECT id FROM users WHERE role='admin'")->fetchAll() as$admin){
                    create_notification($pdo,(int)$admin['id'],'Ada klaim baru yang menunggu verifikasi.');
                }
                $success='Pengajuan klaim berhasil dikirim.';
            }
        }
    }
}

$stmt=$pdo->prepare("SELECT COUNT(*) FROM laporan_barang WHERE user_id=? AND jenis_laporan='Kehilangan'");$stmt->execute([$uid]);$lostCount=(int)$stmt->fetchColumn();
$stmt=$pdo->prepare("SELECT COUNT(*) FROM laporan_barang WHERE user_id=? AND jenis_laporan='Ditemukan'");$stmt->execute([$uid]);$foundCount=(int)$stmt->fetchColumn();
$stmt=$pdo->prepare("SELECT COUNT(*) FROM laporan_barang WHERE user_id=? AND status='Menunggu Verifikasi'");$stmt->execute([$uid]);$waitingCount=(int)$stmt->fetchColumn();
$stmt=$pdo->prepare("SELECT COUNT(*) FROM laporan_barang WHERE user_id=? AND status='Terverifikasi'");$stmt->execute([$uid]);$verifiedCount=(int)$stmt->fetchColumn();
$stmt=$pdo->prepare("SELECT COUNT(*) FROM laporan_barang WHERE user_id=? AND status='Selesai'");$stmt->execute([$uid]);$doneCount=(int)$stmt->fetchColumn();
$stmt=$pdo->prepare("SELECT COUNT(*) FROM klaim_barang WHERE user_id=?");$stmt->execute([$uid]);$claimCount=(int)$stmt->fetchColumn();

$titles=['dashboard'=>'Dashboard','buat-laporan'=>'Buat Laporan','cari-barang'=>'Cari Barang','klaim'=>'Klaim Barang','riwayat'=>'Riwayat Aktivitas'];
$pageTitle=$titles[$page].' - CampusFind';
require __DIR__.'/../includes/header.php';
?>
<nav class="navbar"><div class="container nav-inner"><a class="brand" href="<?=e(base_url('index.php'))?>"><span class="brand-mark"><i class="fa-solid fa-magnifying-glass"></i></span><span>Campus<span>Find</span></span></a><a class="btn btn-small" href="<?=e(base_url('logout.php'))?>">Logout</a></div></nav>
<main class="dashboard-layout">
<aside class="sidebar"><h3>Hai, <?=e($_SESSION['user_name'])?></h3>
<a class="<?=$page==='dashboard'?'active':''?>" href="?page=dashboard"><i class="fa-solid fa-gauge"></i> Dashboard</a>
<a class="<?=$page==='buat-laporan'?'active':''?>" href="?page=buat-laporan"><i class="fa-solid fa-plus"></i> Buat Laporan</a>
<a class="<?=$page==='cari-barang'?'active':''?>" href="?page=cari-barang"><i class="fa-solid fa-magnifying-glass"></i> Cari Barang</a>
<a class="<?=$page==='klaim'?'active':''?>" href="?page=klaim"><i class="fa-solid fa-hand"></i> Klaim Barang</a>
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
<div class="stat-card"><strong><?=e($claimCount)?></strong><span>Pengajuan Klaim</span></div>
</div>
<div class="hero-actions"><a class="btn" href="?page=buat-laporan">Buat Laporan Baru</a><a class="btn btn-outline" href="?page=cari-barang">Cari Barang</a><a class="btn btn-outline" href="?page=klaim">Lihat Klaim</a><a class="btn btn-outline" href="?page=riwayat">Lihat Riwayat</a></div>
<?php
$stmt=$pdo->prepare("SELECT l.*,k.nama_kategori FROM laporan_barang l LEFT JOIN kategori k ON k.id=l.kategori_id WHERE l.user_id=? ORDER BY l.created_at DESC LIMIT 10");
$stmt->execute([$uid]);$reports=$stmt->fetchAll();
?>
<<<<<<< HEAD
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
$found=$pdo->query("SELECT l.*,k.nama_kategori FROM laporan_barang l LEFT JOIN kategori k ON k.id=l.kategori_id WHERE l.jenis_laporan='Ditemukan' AND l.status NOT IN ('Menunggu Verifikasi','Ditolak','Diarsipkan','Selesai') AND l.user_id<>".$uid." ORDER BY l.created_at DESC")->fetchAll();
$claims=$pdo->prepare("SELECT k.*,l.nama_barang,l.status AS laporan_status FROM klaim_barang k JOIN laporan_barang l ON l.id=k.laporan_id WHERE k.user_id=? ORDER BY k.created_at DESC");$claims->execute([$uid]);$claims=$claims->fetchAll();
?>
<h2>Ajukan Klaim Baru</h2><div class="item-grid"><?php foreach($found as$f):?><article class="item-card"><div class="item-body"><h3><?=e($f['nama_barang'])?></h3><p><?=e($f['lokasi']??'-')?></p><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="klaim"><input type="hidden" name="laporan_id" value="<?=$f['id']?>"><div class="form-group"><textarea class="form-control" name="keterangan" rows="3" placeholder="Bukti kepemilikan" required></textarea></div><button class="btn btn-small">Ajukan Klaim</button></form></div></article><?php endforeach;if(!$found):?><div class="alert">Belum ada barang temuan yang dapat diklaim.</div><?php endif;?></div>
<h2>Riwayat Klaim Saya</h2><div class="table-wrap"><table class="table"><thead><tr><th>Barang</th><th>Status Klaim</th><th>Tanggal</th><th>Aksi</th></tr></thead><tbody><?php foreach($claims as$c):?><tr><td><?=e($c['nama_barang'])?></td><td><?=e($c['status'])?></td><td><?=e(date('d M Y',strtotime($c['created_at'])))?></td><td><a href="<?=e(base_url('pages/detail-barang.php?id='.$c['laporan_id']))?>">Detail</a></td></tr><?php endforeach;if(!$claims):?><tr><td colspan="4">Belum ada klaim.</td></tr><?php endif;?></tbody></table></div>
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
=======
<div class="stats-grid dashboard-stats"><div class="stat-card"><i class="fa-solid fa-magnifying-glass"></i><strong><?=e($lostCount)?></strong><span>Laporan Hilang</span></div><div class="stat-card"><i class="fa-solid fa-hand-holding"></i><strong><?=e($foundCount)?></strong><span>Laporan Ditemukan</span></div><div class="stat-card"><i class="fa-solid fa-hand"></i><strong><?=e($claimCount)?></strong><span>Pengajuan Klaim</span></div></div>
<h2>Laporan Terbaru</h2><div class="table-wrap"><table class="table"><thead><tr><th>Barang</th><th>Jenis</th><th>Status</th><th>Tanggal</th><th>Aksi</th></tr></thead><tbody>
<?php if(!$rows):?><tr><td colspan="5">Belum ada laporan.</td></tr><?php endif;?><?php foreach($rows as$row):?><tr><td><?=e($row['nama_barang'])?></td><td><?=e($row['jenis_laporan'])?></td><td><span class="badge <?=str_starts_with($row['status'],'Menunggu')?'badge-pending':($row['status']==='Selesai'?'badge-found':'badge-pending')?>"><?=e($row['status'])?></span></td><td><?=e(date('d M Y',strtotime($row['created_at'])))?></td><td><a class="muted" href="<?=e(base_url('pages/detail-barang.php?id='.$row['id']))?>">Detail</a><?php if($row['status']==='Menunggu Verifikasi'):?> <a class="muted" href="<?=e(base_url('pages/laporan.php?id='.$row['id']))?>">Edit</a> <a class="muted" href="?action=hapus&id=<?=$row['id']?>" onclick="return confirm('Hapus laporan ini?')">Hapus</a><?php endif;?></td></tr><?php endforeach;?>
</tbody></table></div>
<section class="dashboard-section"><h2 id="klaim">Riwayat Klaim</h2><div class="table-wrap"><table class="table"><thead><tr><th>Barang</th><th>Status Klaim</th><th>Tanggal</th></tr></thead><tbody><?php if(!$claimsList):?><tr><td colspan="3">Belum ada pengajuan klaim.</td></tr><?php endif;?><?php foreach($claimsList as$claim):?><tr><td><?=e($claim['nama_barang'])?></td><td><?=e($claim['status'])?></td><td><?=e(date('d M Y',strtotime($claim['created_at'])))?></td></tr><?php endforeach;?></tbody></table></div></section>
</section></main><?php require __DIR__.'/../includes/footer.php'; ?>
>>>>>>> dac819d9c4ad5e88e3da0030c7e9c74ac508295b
