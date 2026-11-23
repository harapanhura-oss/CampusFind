<?php
require_once __DIR__.'/../config/database.php';
$pageTitle='Cari Barang - CampusFind';
require __DIR__.'/../includes/header.php'; require __DIR__.'/../includes/navbar.php';
$q=trim($_GET['q']??''); $kategori=(int)($_GET['kategori']??0); $status=$_GET['status']??''; $lokasi=trim($_GET['lokasi']??'');
$tanggal=$_GET['tanggal']??''; $sort=$_GET['sort']??'terbaru';
$page=max(1,(int)($_GET['page']??1)); $perPage=9; $offset=($page-1)*$perPage;
$where=["l.status <> 'Menunggu Verifikasi'"]; $params=[];
if($q){$where[]='(l.nama_barang LIKE ? OR l.deskripsi LIKE ? OR l.lokasi LIKE ?)';$s="%$q%";$params=[$s,$s,$s];}
if($kategori){$where[]='l.kategori_id=?';$params[]=$kategori;}
if($status){$where[]='l.jenis_laporan=?';$params[]=$status;}
if($lokasi){$where[]='l.lokasi LIKE ?';$params[]="%$lokasi%";}
if($tanggal){$where[]='l.tanggal_kejadian=?';$params[]=$tanggal;}
$whereSql=implode(' AND ',$where);
$count=$pdo->prepare("SELECT COUNT(*) FROM laporan_barang l WHERE $whereSql");$count->execute($params);$total=$count->fetchColumn();
$pages=max(1,(int)ceil($total/$perPage));
$page=min($page,$pages); $offset=($page-1)*$perPage;
$order=$sort==='terlama'?'l.created_at ASC':'l.created_at DESC';
$params[]=$perPage;$params[]=$offset;
$stmt=$pdo->prepare("SELECT l.*,k.nama_kategori FROM laporan_barang l LEFT JOIN kategori k ON k.id=l.kategori_id WHERE $whereSql ORDER BY $order LIMIT ? OFFSET ?");
$stmt->execute($params);$items=$stmt->fetchAll();
$categories=$pdo->query("SELECT * FROM kategori ORDER BY nama_kategori")->fetchAll();
$queryKeep=['q'=>$q,'kategori'=>$kategori,'status'=>$status,'lokasi'=>$lokasi,'tanggal'=>$tanggal,'sort'=>$sort];
?>
<section class="page-header"><div class="container"><h1>Cari Barang</h1><p>Temukan laporan barang hilang dan ditemukan di kampus.</p><form class="search-box" style="margin-top:18px" action="<?=e(base_url('pages/cari-barang.php'))?>"><input name="q" value="<?=e($q)?>" placeholder="Cari nama barang, lokasi, atau deskripsi..." aria-label="Cari barang"><button type="submit" aria-label="Cari"><i class="fa-solid fa-magnifying-glass"></i></button></form></div></section>
<main class="section"><div class="container">
<form class="filter-bar">
<input class="form-control" name="q" value="<?=e($q)?>" placeholder="Nama barang atau lokasi">
<select class="form-control" name="kategori"><option value="">Semua kategori</option><?php foreach($categories as$c):?><option value="<?=$c['id']?>" <?=$kategori==$c['id']?'selected':''?>><?=e($c['nama_kategori'])?></option><?php endforeach;?></select>
<select class="form-control" name="status"><option value="">Semua status</option><option <?=$status==='Kehilangan'?'selected':''?>>Kehilangan</option><option <?=$status==='Ditemukan'?'selected':''?>>Ditemukan</option></select>
<input class="form-control" name="lokasi" value="<?=e($lokasi)?>" placeholder="Lokasi">
<input class="form-control" type="date" name="tanggal" value="<?=e($tanggal)?>" aria-label="Tanggal kejadian">
<select class="form-control" name="sort"><option value="terbaru" <?=$sort==='terbaru'?'selected':''?>>Terbaru</option><option value="terlama" <?=$sort==='terlama'?'selected':''?>>Terlama</option></select>
<button class="btn btn-purple"><i class="fa-solid fa-filter"></i> Cari</button>
</form>
<?php if(!$items):?><div class="contact-card" style="text-align:center;padding:60px"><i class="fa-solid fa-box-open" style="font-size:60px;color:var(--violet)"></i><h3>Barang yang Anda cari belum ditemukan.</h3><a class="btn btn-outline" href="<?=e(base_url('pages/cari-barang.php'))?>">Hapus Filter</a></div>
<?php else:?><div class="item-grid"><?php foreach($items as$item):?><article class="item-card">
<div class="item-image"><?= $item['foto']?'<img src="'.e(base_url('uploads/barang/'.$item['foto'])).'" alt="'.e($item['nama_barang']).'">':'<i class="fa-solid fa-box-open"></i>' ?></div>
<div class="item-body"><span class="badge <?=$item['jenis_laporan']==='Kehilangan'?'badge-lost':'badge-found'?>"><?=e($item['jenis_laporan'])?></span><h3><?=e($item['nama_barang'])?></h3><div class="item-meta"><span><?=e($item['nama_kategori']??'-')?></span><span><i class="fa-solid fa-location-dot"></i> <?=e($item['lokasi']??'-')?></span></div><a class="btn btn-outline" href="<?=e(base_url('pages/detail-barang.php?id='.$item['id']))?>">Lihat Detail</a></div>
</article><?php endforeach;?></div><?php endif;?>
<div class="pagination">
<?php if($page>1):$previous=$queryKeep;$previous['page']=$page-1?><a href="?<?=http_build_query($previous)?>" aria-label="Halaman sebelumnya"><i class="fa-solid fa-chevron-left"></i></a><?php endif;?>
<?php for($i=1;$i<=$pages;$i++):$paramsUrl=$queryKeep;$paramsUrl['page']=$i?><a class="<?=$i==$page?'active':''?>" href="?<?=http_build_query($paramsUrl)?>"><?=$i?></a><?php endfor;?>
<?php if($page<$pages):$next=$queryKeep;$next['page']=$page+1?><a href="?<?=http_build_query($next)?>" aria-label="Halaman berikutnya"><i class="fa-solid fa-chevron-right"></i></a><?php endif;?>
</div>
</div></main>
<?php require __DIR__.'/../includes/footer.php'; ?>
