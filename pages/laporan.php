<?php
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../includes/auth-check.php';
$pageTitle='Buat Laporan - CampusFind';
require __DIR__.'/../includes/header.php'; require __DIR__.'/../includes/navbar.php';
$categories=$pdo->query("SELECT * FROM kategori ORDER BY nama_kategori")->fetchAll();
$error='';
$editId=(int)($_GET['id']??0);
$editData=null;
if($editId){
    $editStmt=$pdo->prepare("SELECT * FROM laporan_barang WHERE id=? AND user_id=? AND status='Menunggu Verifikasi'");
    $editStmt->execute([$editId,$_SESSION['user_id']]);
    $editData=$editStmt->fetch();
    if(!$editData){$error='Laporan tidak dapat diedit karena bukan milik Anda atau sudah diproses.';$editId=0;}
}
if ($_SERVER['REQUEST_METHOD']==='POST') {
    require_csrf();
    $jenis=$_POST['jenis_laporan']??'Kehilangan';
    $nama=trim($_POST['nama_barang']??''); $kategori=(int)($_POST['kategori_id']??0); $merek=trim($_POST['merek']??'');
    $warna=trim($_POST['warna']??''); $tanggal=$_POST['tanggal_kejadian']??''; $lokasi=trim($_POST['lokasi']??''); $deskripsi=trim($_POST['deskripsi']??'');
    if (!$nama||!$kategori||!$tanggal||!$lokasi||!$deskripsi) $error='Nama barang, kategori, tanggal, lokasi, dan deskripsi wajib diisi.';
    else {
        $foto='';
        if (!empty($_FILES['foto']['name'])) {
            $allowed=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
            $info=getimagesize($_FILES['foto']['tmp_name']);
            $type=$info['mime']??$_FILES['foto']['type'];
            if (!isset($allowed[$type])) $error='Foto harus berformat JPG, PNG, atau WEBP.';
            elseif ($_FILES['foto']['size']>5*1024*1024) $error='Ukuran foto maksimal 5 MB.';
            else {
                $dir=__DIR__.'/../uploads/barang'; if(!is_dir($dir))mkdir($dir,0777,true);
                $foto=uniqid('barang_',true).'.'.$allowed[$type];
                if(!move_uploaded_file($_FILES['foto']['tmp_name'],$dir.'/'.$foto))$error='Foto gagal diunggah.';
            }
        }
        if(!$error){
            if($editId){
                $columns=$pdo->query("SHOW COLUMNS FROM laporan_barang")->fetchAll(PDO::FETCH_COLUMN);
                if(in_array('merek',$columns,true)){
                    $stmt=$pdo->prepare("UPDATE laporan_barang SET kategori_id=?,jenis_laporan=?,nama_barang=?,merek=?,warna=?,deskripsi=?,lokasi=?,tanggal_kejadian=?,foto=COALESCE(NULLIF(?,''),foto) WHERE id=? AND user_id=? AND status='Menunggu Verifikasi'");
                    $stmt->execute([$kategori,$jenis,$nama,$merek,$warna,$deskripsi,$lokasi,$tanggal,$foto,$editId,$_SESSION['user_id']]);
                }else{
                    $stmt=$pdo->prepare("UPDATE laporan_barang SET kategori_id=?,jenis_laporan=?,nama_barang=?,deskripsi=?,lokasi=?,tanggal_kejadian=?,foto=COALESCE(NULLIF(?,''),foto) WHERE id=? AND user_id=? AND status='Menunggu Verifikasi'");
                    $stmt->execute([$kategori,$jenis,$nama,$deskripsi,$lokasi,$tanggal,$foto,$editId,$_SESSION['user_id']]);
                }
                $id=$editId; flash('success','Perubahan laporan berhasil disimpan.');
            }else{
            $columns=$pdo->query("SHOW COLUMNS FROM laporan_barang")->fetchAll(PDO::FETCH_COLUMN);
            if(in_array('merek',$columns,true)){
                $stmt=$pdo->prepare("INSERT INTO laporan_barang (user_id,kategori_id,jenis_laporan,nama_barang,merek,warna,deskripsi,lokasi,tanggal_kejadian,foto,status) VALUES (?,?,?,?,?,?,?,?,?,?, 'Menunggu Verifikasi')");
                $stmt->execute([$_SESSION['user_id'],$kategori,$jenis,$nama,$merek,$warna,$deskripsi,$lokasi,$tanggal,$foto]);
            }else{
                $stmt=$pdo->prepare("INSERT INTO laporan_barang (user_id,kategori_id,jenis_laporan,nama_barang,deskripsi,lokasi,tanggal_kejadian,foto,status) VALUES (?,?,?,?,?,?,?,?, 'Menunggu Verifikasi')");
                $stmt->execute([$_SESSION['user_id'],$kategori,$jenis,$nama,$deskripsi,$lokasi,$tanggal,$foto]);
            }
            $id=$pdo->lastInsertId(); flash('success','Laporan berhasil dikirim dan menunggu verifikasi.');
            create_notification($pdo, (int)$_SESSION['user_id'], 'Laporan Anda berhasil dikirim dan menunggu verifikasi.');
            $adminRows=$pdo->query("SELECT id FROM users WHERE role='admin'")->fetchAll();
            foreach($adminRows as$admin){
                create_notification($pdo, (int)$admin['id'], 'Ada laporan barang baru yang menunggu verifikasi.');
            }
            }
            redirect(base_url('pages/detail-barang.php?id='.$id));
        }
    }
}
?>
<section class="page-header"><div class="container"><h1>Buat Laporan Barang</h1><p>Laporkan kehilangan atau temuan barang di lingkungan kampus.</p></div></section>
<main class="section"><div class="container">
    <?php if($error):?><div class="alert alert-error"><?=e($error)?></div><?php endif;?>
    <div class="report-layout">
    <div>
    <div class="tabs"><button class="tab active" data-tab="hilang">Barang Hilang</button><button class="tab" data-tab="ditemukan">Barang Ditemukan</button></div>
    <form class="contact-card" method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
        <input type="hidden" name="edit_id" value="<?= $editId ?>">
        <input type="hidden" name="jenis_laporan" id="jenis_laporan" value="Kehilangan">
        <div class="tab-panel active" id="hilang"><div class="form-grid">
            <div class="form-group"><label>Nama Barang</label><input class="form-control" name="nama_barang" value="<?=e($editData['nama_barang']??'')?>" required></div>
            <div class="form-group"><label>Kategori</label><select class="form-control" name="kategori_id" required><option value="">Pilih kategori</option><?php foreach($categories as$c):?><option value="<?=$c['id']?>" <?=($editData['kategori_id']??0)==$c['id']?'selected':''?>><?=e($c['nama_kategori'])?></option><?php endforeach;?></select></div>
            <div class="form-group"><label>Merek Barang</label><input class="form-control" name="merek" value="<?=e($editData['merek']??'')?>"></div>
            <div class="form-group"><label>Warna</label><input class="form-control" name="warna" value="<?=e($editData['warna']??'')?>"></div>
            <div class="form-group"><label>Tanggal Kehilangan</label><input class="form-control" type="date" name="tanggal_kejadian" value="<?=e($editData['tanggal_kejadian']??'')?>" required></div>
            <div class="form-group"><label>Lokasi Terakhir Terlihat</label><input class="form-control" name="lokasi" value="<?=e($editData['lokasi']??'')?>" required></div>
        </div></div>
        <div class="tab-panel" id="ditemukan"><div class="form-grid">
            <div class="form-group"><label>Nama Barang</label><input class="form-control" name="nama_barang" value="<?=e($editData['nama_barang']??'')?>" required></div>
            <div class="form-group"><label>Kategori</label><select class="form-control" name="kategori_id" required><option value="">Pilih kategori</option><?php foreach($categories as$c):?><option value="<?=$c['id']?>" <?=($editData['kategori_id']??0)==$c['id']?'selected':''?>><?=e($c['nama_kategori'])?></option><?php endforeach;?></select></div>
            <div class="form-group"><label>Merek Barang</label><input class="form-control" name="merek" value="<?=e($editData['merek']??'')?>"></div>
            <div class="form-group"><label>Warna</label><input class="form-control" name="warna" value="<?=e($editData['warna']??'')?>"></div>
            <div class="form-group"><label>Tanggal Ditemukan</label><input class="form-control" type="date" name="tanggal_kejadian" value="<?=e($editData['tanggal_kejadian']??'')?>" required></div>
            <div class="form-group"><label>Lokasi Ditemukan</label><input class="form-control" name="lokasi" value="<?=e($editData['lokasi']??'')?>" required></div>
        </div></div>
        <div class="form-group"><label>Deskripsi atau Ciri Khusus</label><textarea class="form-control" name="deskripsi" rows="4" required><?=e($editData['deskripsi']??'')?></textarea></div>
        <div class="form-group"><label>Foto Barang</label><input class="form-control" type="file" name="foto" accept=".jpg,.jpeg,.png,.webp" data-preview="#photo-preview"><img id="photo-preview" class="photo-preview"></div>
        <button class="btn btn-purple"><i class="fa-solid fa-paper-plane"></i> Kirim Laporan</button>
    </form>
    </div>
    <aside class="report-tips"><h3><i class="fa-solid fa-circle-info"></i> Tips Melapor</h3><ul><li>Gunakan nama dan ciri barang yang spesifik.</li><li>Unggah foto dengan pencahayaan yang jelas.</li><li>Pastikan lokasi dan tanggal sesuai kejadian.</li><li>Jangan memublikasikan data rahasia barang berharga.</li></ul></aside>
    </div>
</div></main>
<script>
document.querySelectorAll('.tab').forEach(t=>t.addEventListener('click',()=>{
  document.getElementById('jenis_laporan').value=t.dataset.tab==='hilang'?'Kehilangan':'Ditemukan';
  document.querySelectorAll('.tab-panel').forEach(panel=>{
    const active=panel.id===t.dataset.tab;
    panel.querySelectorAll('input,select').forEach(field=>field.disabled=!active);
  });
}));
document.querySelectorAll('.tab-panel:not(.active)').forEach(panel=>{
  panel.querySelectorAll('input,select').forEach(field=>field.disabled=true);
});
<?php if(($editData['jenis_laporan']??'')==='Ditemukan'): ?>
document.querySelector('[data-tab="ditemukan"]')?.click();
<?php endif; ?>
</script>
<?php require __DIR__.'/../includes/footer.php'; ?>
