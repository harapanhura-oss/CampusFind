<?php
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../includes/auth-check.php';
require_admin();
$pageTitle='Kelola Kategori - CampusFind';
$error='';

if($_SERVER['REQUEST_METHOD']==='POST'){
    require_csrf();
    $action=$_POST['action']??'';
    if($action==='tambah'){
        $nama=trim($_POST['nama_kategori']??'');
        if($nama==='') $error='Nama kategori wajib diisi.';
        else{
            $stmt=$pdo->prepare("SELECT id FROM kategori WHERE nama_kategori=?");
            $stmt->execute([$nama]);
            if($stmt->fetch()) $error='Kategori sudah ada.';
            else{$pdo->prepare("INSERT INTO kategori (nama_kategori) VALUES (?)")->execute([$nama]);flash('success','Kategori berhasil ditambahkan.');redirect(base_url('admin/kategori.php'));}
        }
    }elseif($action==='edit'){
        $id=(int)($_POST['id']??0);$nama=trim($_POST['nama_kategori']??'');
        if($id<=0||$nama==='') $error='Data kategori tidak valid.';
        else{$pdo->prepare("UPDATE kategori SET nama_kategori=? WHERE id=?")->execute([$nama,$id]);flash('success','Kategori berhasil diperbarui.');redirect(base_url('admin/kategori.php'));}
    }elseif($action==='hapus'){
        $id=(int)($_POST['id']??0);
        $used=$pdo->prepare("SELECT COUNT(*) FROM laporan_barang WHERE kategori_id=?");
        $used->execute([$id]);
        if($used->fetchColumn()>0) $error='Kategori tidak dapat dihapus karena masih digunakan laporan.';
        else{$pdo->prepare("DELETE FROM kategori WHERE id=?")->execute([$id]);flash('success','Kategori berhasil dihapus.');redirect(base_url('admin/kategori.php'));}
    }
}
$categories=$pdo->query("SELECT * FROM kategori ORDER BY nama_kategori")->fetchAll();
require __DIR__.'/../includes/header.php';require __DIR__.'/../includes/navbar.php';
?>
<section class="page-header"><div class="container"><h1>Kelola Kategori</h1></div></section>
<main class="section"><div class="container">
<?php if($message=flash('success')):?><div class="alert alert-success"><?=e($message)?></div><?php endif;?>
<?php if($error):?><div class="alert alert-error"><?=e($error)?></div><?php endif;?>
<form class="contact-card" method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="tambah"><div class="form-group"><label>Nama kategori baru</label><input class="form-control" name="nama_kategori" required></div><button class="btn">Tambah</button></form>
<div class="table-wrap"><table class="table"><thead><tr><th>Kategori</th><th>Aksi</th></tr></thead><tbody>
<?php foreach($categories as$c):?><tr><td><?=e($c['nama_kategori'])?></td><td><form method="post" style="display:inline"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="edit"><input type="hidden" name="id" value="<?=$c['id']?>"><input class="form-control" name="nama_kategori" value="<?=e($c['nama_kategori'])?>" required><button class="btn btn-small">Edit</button></form> <form method="post" style="display:inline" onsubmit="return confirm('Hapus kategori ini?')"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="hapus"><input type="hidden" name="id" value="<?=$c['id']?>"><button class="btn btn-small btn-outline" type="submit">Hapus</button></form></td></tr><?php endforeach;?>
</tbody></table></div>
</div></main><?php require __DIR__.'/../includes/footer.php'; ?>
