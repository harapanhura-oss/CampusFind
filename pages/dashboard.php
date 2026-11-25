<?php
require_once __DIR__.'/../config/database.php';require_once __DIR__.'/../includes/auth-check.php';
$pageTitle='Dashboard - CampusFind';
$action=$_GET['action']??'';
if($action==='hapus'&&isset($_GET['id'])){
 $id=(int)$_GET['id'];$check=$pdo->prepare("SELECT status,foto FROM laporan_barang WHERE id=? AND user_id=?");$check->execute([$id,$_SESSION['user_id']]);$row=$check->fetch();
 if($row&&$row['status']==='Menunggu Verifikasi'){
  if($row['foto']){@unlink(__DIR__.'/../uploads/barang/'.$row['foto']);}
  $del=$pdo->prepare("DELETE FROM laporan_barang WHERE id=? AND user_id=?");$del->execute([$id,$_SESSION['user_id']]);flash('success','Laporan berhasil dihapus.');
 }
 redirect(base_url('pages/dashboard.php'));
}
require __DIR__.'/../includes/header.php';
?>
<nav class="navbar"><div class="container nav-inner"><a class="brand" href="<?=e(base_url('index.php'))?>"><span class="brand-mark"><i class="fa-solid fa-magnifying-glass"></i></span><span>Campus<span>Find</span></span></a><a class="btn btn-small" href="<?=e(base_url('logout.php'))?>"><i class="fa-solid fa-right-from-bracket"></i> Logout</a></div></nav>
<main class="dashboard-layout">
<aside class="sidebar"><h3>Hai, <?=e($_SESSION['user_name'])?></h3><a href="<?=e(base_url('pages/dashboard.php'))?>"><i class="fa-solid fa-gauge"></i> Dashboard</a><a href="<?=e(base_url('pages/laporan.php'))?>"><i class="fa-solid fa-plus"></i> Buat Laporan</a><a href="<?=e(base_url('pages/cari-barang.php'))?>"><i class="fa-solid fa-magnifying-glass"></i> Cari Barang</a><a href="#klaim"><i class="fa-solid fa-hand"></i> Klaim Barang</a></aside>
<section class="dashboard-main">
<?php if($message=flash('success')):?><div class="alert alert-success"><?=e($message)?></div><?php endif;?>
<h1>Dashboard</h1><p class="muted">Ringkasan aktivitas Anda</p>
<?php
$uid=$_SESSION['user_id'];
$lost=$pdo->prepare("SELECT COUNT(*) FROM laporan_barang WHERE user_id=? AND jenis_laporan='Kehilangan'");$lost->execute([$uid]);$lostCount=$lost->fetchColumn();
$found=$pdo->prepare("SELECT COUNT(*) FROM laporan_barang WHERE user_id=? AND jenis_laporan='Ditemukan'");$found->execute([$uid]);$foundCount=$found->fetchColumn();
$claims=$pdo->prepare("SELECT COUNT(*) FROM klaim_barang WHERE user_id=?");$claims->execute([$uid]);$claimCount=$claims->fetchColumn();
$reports=$pdo->prepare("SELECT * FROM laporan_barang WHERE user_id=? ORDER BY created_at DESC");$reports->execute([$uid]);$rows=$reports->fetchAll();
$claimRows=$pdo->prepare("SELECT k.*,l.nama_barang FROM klaim_barang k JOIN laporan_barang l ON l.id=k.laporan_id WHERE k.user_id=? ORDER BY k.created_at DESC");$claimRows->execute([$uid]);$claimsList=$claimRows->fetchAll();
?>
<div class="stats-grid dashboard-stats"><div class="stat-card"><i class="fa-solid fa-magnifying-glass"></i><strong><?=e($lostCount)?></strong><span>Laporan Hilang</span></div><div class="stat-card"><i class="fa-solid fa-hand-holding"></i><strong><?=e($foundCount)?></strong><span>Laporan Ditemukan</span></div><div class="stat-card"><i class="fa-solid fa-hand"></i><strong><?=e($claimCount)?></strong><span>Pengajuan Klaim</span></div></div>
<h2>Laporan Terbaru</h2><div class="table-wrap"><table class="table"><thead><tr><th>Barang</th><th>Jenis</th><th>Status</th><th>Tanggal</th><th>Aksi</th></tr></thead><tbody>
<?php if(!$rows):?><tr><td colspan="5">Belum ada laporan.</td></tr><?php endif;?><?php foreach($rows as$row):?><tr><td><?=e($row['nama_barang'])?></td><td><?=e($row['jenis_laporan'])?></td><td><span class="badge <?=str_starts_with($row['status'],'Menunggu')?'badge-pending':($row['status']==='Selesai'?'badge-found':'badge-pending')?>"><?=e($row['status'])?></span></td><td><?=e(date('d M Y',strtotime($row['created_at'])))?></td><td><a class="muted" href="<?=e(base_url('pages/detail-barang.php?id='.$row['id']))?>">Detail</a><?php if($row['status']==='Menunggu Verifikasi'):?> <a class="muted" href="<?=e(base_url('pages/laporan.php?id='.$row['id']))?>">Edit</a> <a class="muted" href="?action=hapus&id=<?=$row['id']?>" onclick="return confirm('Hapus laporan ini?')">Hapus</a><?php endif;?></td></tr><?php endforeach;?>
</tbody></table></div>
<section class="dashboard-section"><h2 id="klaim">Riwayat Klaim</h2><div class="table-wrap"><table class="table"><thead><tr><th>Barang</th><th>Status Klaim</th><th>Tanggal</th></tr></thead><tbody><?php if(!$claimsList):?><tr><td colspan="3">Belum ada pengajuan klaim.</td></tr><?php endif;?><?php foreach($claimsList as$claim):?><tr><td><?=e($claim['nama_barang'])?></td><td><?=e($claim['status'])?></td><td><?=e(date('d M Y',strtotime($claim['created_at'])))?></td></tr><?php endforeach;?></tbody></table></div></section>
</section></main><?php require __DIR__.'/../includes/footer.php'; ?>
