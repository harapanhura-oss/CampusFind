<?php
require_once __DIR__.'/../config/database.php';require_once __DIR__.'/../includes/functions.php';require_admin();
$pageTitle='Admin - CampusFind';
if(isset($_POST['action'],$_POST['id'])){
 $id=(int)$_POST['id'];
 if($_POST['action']==='status'){
  $status=$_POST['status'];
  if(in_array($status,['Menunggu Verifikasi','Diproses','Selesai'],true)){
    $stmt=$pdo->prepare("UPDATE laporan_barang SET status=? WHERE id=?");$stmt->execute([$status,$id]);
  }
 }
 if($_POST['action']==='klaim'){
  $status=$_POST['status'];
  if(in_array($status,['Menunggu','Disetujui','Ditolak'],true)){
    $stmt=$pdo->prepare("UPDATE klaim_barang SET status=? WHERE id=?");$stmt->execute([$status,$id]);
  }
 }
 flash('success','Perubahan berhasil disimpan.');
 redirect(base_url('admin/dashboard.php'));
}
require __DIR__.'/../includes/header.php';
$users=$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$lost=$pdo->query("SELECT COUNT(*) FROM laporan_barang WHERE jenis_laporan='Kehilangan'")->fetchColumn();
$found=$pdo->query("SELECT COUNT(*) FROM laporan_barang WHERE jenis_laporan='Ditemukan'")->fetchColumn();
$waiting=$pdo->query("SELECT COUNT(*) FROM laporan_barang WHERE status='Menunggu Verifikasi'")->fetchColumn();
$returned=$pdo->query("SELECT COUNT(*) FROM laporan_barang WHERE status='Selesai'")->fetchColumn();
$reports=$pdo->query("SELECT l.*,u.nama,k.nama_kategori FROM laporan_barang l LEFT JOIN users u ON u.id=l.user_id LEFT JOIN kategori k ON k.id=l.kategori_id ORDER BY l.created_at DESC LIMIT 30")->fetchAll();
$claims=$pdo->query("SELECT k.*,l.nama_barang,u.nama FROM klaim_barang k JOIN laporan_barang l ON l.id=k.laporan_id JOIN users u ON u.id=k.user_id ORDER BY k.created_at DESC LIMIT 30")->fetchAll();
?>
<nav class="navbar"><div class="container nav-inner"><a class="brand" href="<?=e(base_url('index.php'))?>"><span class="brand-mark"><i class="fa-solid fa-magnifying-glass"></i></span><span>Campus<span>Find</span></span></a><a class="btn btn-small" href="<?=e(base_url('logout.php'))?>">Logout</a></div></nav>
<main class="dashboard-layout"><aside class="sidebar"><h3>Admin Panel</h3><a href="#"><i class="fa-solid fa-gauge"></i> Dashboard</a><a href="#laporan"><i class="fa-solid fa-file-lines"></i> Data Laporan</a><a href="#klaim"><i class="fa-solid fa-hand"></i> Verifikasi Klaim</a></aside>
<section class="dashboard-main"><h1>Dashboard Admin</h1><p class="muted">Pengelolaan portal CampusFind</p><?php if($message=flash('success')):?><div class="alert alert-success"><?=e($message)?></div><?php endif;?>
<div class="stats-grid" style="margin:20px 0"><div class="stat-card"><strong><?=e($users)?></strong><span>Total Pengguna</span></div><div class="stat-card"><strong><?=e($lost)?></strong><span>Barang Hilang</span></div><div class="stat-card"><strong><?=e($found)?></strong><span>Barang Ditemukan</span></div><div class="stat-card"><strong><?=e($waiting)?></strong><span>Menunggu Verifikasi</span></div></div>
<h2 id="laporan">Kelola Laporan</h2><div class="table-wrap"><table class="table"><thead><tr><th>Pelapor</th><th>Barang</th><th>Jenis</th><th>Status</th><th>Aksi</th></tr></thead><tbody><?php foreach($reports as$r):?><tr><td><?=e($r['nama'])?></td><td><?=e($r['nama_barang'])?></td><td><?=e($r['jenis_laporan'])?></td><td><span class="badge <?=$r['status']==='Selesai'?'badge-found':($r['status']==='Menunggu Verifikasi'?'badge-pending':'badge-found')?>"><?=e($r['status'])?></span></td><td><form method="post"><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?=$r['id']?>"><select name="status" class="form-control" style="width:auto;display:inline"><option>Menunggu Verifikasi</option><option>Diproses</option><option>Selesai</option></select><button class="btn btn-small" style="margin-left:6px">Simpan</button></form></td></tr><?php endforeach;?></tbody></table></div>
<h2 id="klaim" style="margin-top:30px">Verifikasi Klaim</h2><div class="table-wrap"><table class="table"><thead><tr><th>Pengaju</th><th>Barang</th><th>Status</th><th>Aksi</th></tr></thead><tbody><?php foreach($claims as$c):?><tr><td><?=e($c['nama'])?></td><td><?=e($c['nama_barang'])?></td><td><?=e($c['status'])?></td><td><form method="post"><input type="hidden" name="action" value="klaim"><input type="hidden" name="id" value="<?=$c['id']?>"><select name="status" class="form-control" style="width:auto;display:inline"><option>Menunggu</option><option>Disetujui</option><option>Ditolak</option></select><button class="btn btn-small" style="margin-left:6px">Simpan</button></form></td></tr><?php endforeach;?></tbody></table></div>
</section></main><?php require __DIR__.'/../includes/footer.php'; ?>
