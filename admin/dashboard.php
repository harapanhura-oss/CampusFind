<?php
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../includes/functions.php';
require_admin();
$pageTitle='Admin - CampusFind';

// Pastikan kolom status, foto, dan alasan pada tabel klaim_barang tersedia & bertipe VARCHAR(50)
if (!table_has_column($pdo, 'klaim_barang', 'status')) {
    try {
        $pdo->exec("ALTER TABLE klaim_barang ADD COLUMN status VARCHAR(50) NOT NULL DEFAULT 'Menunggu'");
    } catch (PDOException $e) {}
} else {
    try {
        $pdo->exec("ALTER TABLE klaim_barang MODIFY status VARCHAR(50) NOT NULL DEFAULT 'Menunggu'");
    } catch (PDOException $e) {}
}
if (!table_has_column($pdo, 'klaim_barang', 'foto')) {
    try {
        $pdo->exec("ALTER TABLE klaim_barang ADD COLUMN foto VARCHAR(255) NULL AFTER keterangan");
    } catch (PDOException $e) {}
}
if (!table_has_column($pdo, 'klaim_barang', 'alasan')) {
    try {
        $pdo->exec("ALTER TABLE klaim_barang ADD COLUMN alasan TEXT NULL AFTER status");
    } catch (PDOException $e) {}
}

if(isset($_POST['action'],$_POST['id'])){
    require_csrf();
    $id=(int)$_POST['id'];
    
    if($_POST['action']==='status'){
        $status=$_POST['status']??'';
        if(in_array($status,['Menunggu Verifikasi','Terverifikasi','Diproses','Selesai','Ditolak','Diarsipkan'],true)){
            $stmt=$pdo->prepare("UPDATE laporan_barang SET status=? WHERE id=?");
            $stmt->execute([$status,$id]);
            $alasan=trim($_POST['alasan']??'');
            
            if(table_has_column($pdo,'riwayat_status','laporan_id')){
                $pdo->prepare("INSERT INTO riwayat_status (laporan_id,status,alasan,admin_id) VALUES (?,?,?,?)")
                    ->execute([$id,$status,$alasan!==''?$alasan:null,(int)$_SESSION['user_id']]);
            }
            
            $owner=$pdo->prepare("SELECT user_id,nama_barang FROM laporan_barang WHERE id=?");
            $owner->execute([$id]);
            $report=$owner->fetch();
            
            if($report){
                create_notification($pdo,(int)$report['user_id'],'Status laporan '.$report['nama_barang'].' diperbarui menjadi '.$status.'.');
            }
        }
        flash('success','Status laporan berhasil diperbarui.');
    }

    if($_POST['action']==='hapus_laporan'){
        $pdo->prepare("DELETE FROM laporan_barang WHERE id=?")->execute([$id]);
        flash('success','Laporan berhasil dihapus.');
    }
    
    if($_POST['action']==='klaim'){
        $status=$_POST['status']??'';
        if(in_array($status,['Menunggu','Menunggu Verifikasi','Disetujui','Ditolak','Dalam Proses Pengembalian','Selesai'],true)){
            $alasan=trim($_POST['alasan']??'');
            if(table_has_column($pdo,'klaim_barang','alasan')){
                $stmt=$pdo->prepare("UPDATE klaim_barang SET status=?,alasan=? WHERE id=?");
                $stmt->execute([$status,$alasan!==''?$alasan:null,$id]);
            }else{
                $stmt=$pdo->prepare("UPDATE klaim_barang SET status=? WHERE id=?");
                $stmt->execute([$status,$id]);
            }
            
            if($status==='Disetujui'){
                $lap=$pdo->prepare("SELECT laporan_id FROM klaim_barang WHERE id=?");
                $lap->execute([$id]);
                $laporanId=(int)$lap->fetchColumn();
                if($laporanId>0){
                    $pdo->prepare("UPDATE laporan_barang SET status='Diproses' WHERE id=?")->execute([$laporanId]);
                }
            }
            
            $claimOwner=$pdo->prepare("SELECT k.user_id,l.nama_barang FROM klaim_barang k JOIN laporan_barang l ON l.id=k.laporan_id WHERE k.id=?");
            $claimOwner->execute([$id]);
            $claim=$claimOwner->fetch();
            
            if($claim){
                create_notification($pdo,(int)$claim['user_id'],'Status pengajuan untuk '.$claim['nama_barang'].' diperbarui menjadi '.$status.'.');
            }
        }
        flash('success','Status klaim/penemuan berhasil diperbarui.');
    }

    redirect(base_url('admin/dashboard.php'));
}

require __DIR__.'/../includes/header.php';

$users=$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$lost=$pdo->query("SELECT COUNT(*) FROM laporan_barang WHERE jenis_laporan='Kehilangan'")->fetchColumn();
$found=$pdo->query("SELECT COUNT(*) FROM laporan_barang WHERE jenis_laporan='Ditemukan'")->fetchColumn();
$waiting=$pdo->query("SELECT COUNT(*) FROM laporan_barang WHERE status='Menunggu Verifikasi'")->fetchColumn();
$returned=$pdo->query("SELECT COUNT(*) FROM laporan_barang WHERE status='Selesai'")->fetchColumn();
$verified=$pdo->query("SELECT COUNT(*) FROM laporan_barang WHERE status='Terverifikasi'")->fetchColumn();
$rejected=$pdo->query("SELECT COUNT(*) FROM laporan_barang WHERE status='Ditolak'")->fetchColumn();
$totalReports=$pdo->query("SELECT COUNT(*) FROM laporan_barang")->fetchColumn();
$totalClaims=$pdo->query("SELECT COUNT(*) FROM klaim_barang")->fetchColumn();
$waitingClaims=$pdo->query("SELECT COUNT(*) FROM klaim_barang WHERE status='Menunggu'")->fetchColumn();
$reports=$pdo->query("SELECT l.*,u.nama,k.nama_kategori FROM laporan_barang l LEFT JOIN users u ON u.id=l.user_id LEFT JOIN kategori k ON k.id=l.kategori_id ORDER BY l.created_at DESC LIMIT 30")->fetchAll();
$claims=$pdo->query("SELECT k.*,l.nama_barang,l.jenis_laporan,u.nama FROM klaim_barang k JOIN laporan_barang l ON l.id=k.laporan_id JOIN users u ON u.id=k.user_id ORDER BY k.created_at DESC LIMIT 30")->fetchAll();
?>

<nav class="navbar">
    <div class="container nav-inner">
        <a class="brand" href="<?=e(base_url('index.php'))?>">
            <span class="brand-mark"><i class="fa-solid fa-magnifying-glass"></i></span>
            <span>Campus<span>Find</span></span>
        </a>
        <a class="btn btn-small" href="<?=e(base_url('logout.php'))?>">Logout</a>
    </div>
</nav>

<main class="dashboard-layout">
    <aside class="sidebar">
        <h3>Admin Panel</h3>
        <a href="<?=e(base_url('admin/dashboard.php'))?>"><i class="fa-solid fa-gauge"></i> Dashboard</a>
        
        <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
            <a href="<?=e(base_url('admin/manajemen_laporan.php'))?>"><i class="fa-solid fa-file-pen"></i> Manajemen Laporan</a>
        <?php endif; ?>
        
        <a href="<?=e(base_url('admin/dashboard.php?page=laporan'))?>#laporan"><i class="fa-solid fa-file-lines"></i> Kelola Laporan</a>
        <a href="<?=e(base_url('admin/dashboard.php?page=verifikasi'))?>#laporan"><i class="fa-solid fa-check"></i> Verifikasi Laporan</a>
        <a href="<?=e(base_url('admin/dashboard.php?page=klaim'))?>#klaim"><i class="fa-solid fa-hand"></i> Kelola Klaim</a>
        <a href="<?=e(base_url('admin/kategori.php'))?>"><i class="fa-solid fa-tags"></i> Kategori Barang</a>
        <a href="<?=e(base_url('admin/pengguna.php'))?>"><i class="fa-solid fa-users"></i> Kelola Pengguna</a>
        <a href="<?=e(base_url('admin/dashboard.php?page=statistik'))?>"><i class="fa-solid fa-chart-column"></i> Statistik</a>
        <a href="<?=e(base_url('admin/dashboard.php?page=riwayat'))?>"><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Aktivitas</a>
        <a href="<?=e(base_url('pages/profil.php'))?>"><i class="fa-solid fa-user-shield"></i> Profil Admin</a>
    </aside>

    <section class="dashboard-main">
        <h1>Dashboard Admin</h1>
        <p class="muted">Pengelolaan portal CampusFind</p>
        
        <?php if($message=flash('success')):?>
            <div class="alert alert-success"><?=e($message)?></div>
        <?php endif;?>

        <div class="stats-grid dashboard-stats">
            <div class="stat-card"><strong><?=e($totalReports)?></strong><span>Total Laporan</span></div>
            <div class="stat-card"><strong><?=e($lost)?></strong><span>Barang Hilang</span></div>
            <div class="stat-card"><strong><?=e($found)?></strong><span>Barang Ditemukan</span></div>
            <div class="stat-card"><strong><?=e($waiting)?></strong><span>Menunggu Verifikasi</span></div>
            <div class="stat-card"><strong><?=e($verified)?></strong><span>Terverifikasi</span></div>
            <div class="stat-card"><strong><?=e($rejected)?></strong><span>Ditolak</span></div>
            <div class="stat-card"><strong><?=e($totalClaims)?></strong><span>Total Klaim</span></div>
            <div class="stat-card"><strong><?=e($waitingClaims)?></strong><span>Klaim Menunggu</span></div>
            <div class="stat-card"><strong><?=e($returned)?></strong><span>Barang Selesai</span></div>
            <div class="stat-card"><strong><?=e($users)?></strong><span>Total Pengguna</span></div>
        </div>

        <div class="section-head" style="margin-bottom: 14px;">
            <h2 id="laporan">Kelola Laporan</h2>
            <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                <a class="btn btn-small" href="<?=e(base_url('admin/manajemen_laporan.php'))?>"><i class="fa-solid fa-plus"></i> Tambah / Edit Laporan (CRUD)</a>
            <?php endif; ?>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Pelapor</th>
                        <th>Barang</th>
                        <th>Jenis</th>
                        <th>Kategori</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($reports as $r):
                        $rStatus = $r['status'] ?? 'Menunggu Verifikasi';
                    ?>
                        <tr>
                            <td><?=e($r['nama']??'-')?></td>
                            <td><?=e($r['nama_barang']??'-')?></td>
                            <td><?=e($r['jenis_laporan']??'-')?></td>
                            <td><?=e($r['nama_kategori']??'-')?></td>
                            <td><?=e(date('d M Y',strtotime($r['tanggal_kejadian']??$r['created_at'])))?></td>
                            <td>
                                <span class="badge <?=$rStatus==='Selesai'?'badge-found':($rStatus==='Menunggu Verifikasi'?'badge-pending':'badge-found')?>">
                                    <?=e($rStatus)?>
                                </span>
                            </td>
                            <td>
                                <div class="table-actions">
                                    <a href="<?=e(base_url('pages/detail-barang.php?id='.$r['id']))?>">Detail</a>
                                    <a href="<?=e(base_url('admin/manajemen_laporan.php?edit_id='.$r['id']))?>">Edit</a>
                                    <form class="table-form" method="post">
                                        <input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
                                        <input type="hidden" name="action" value="status">
                                        <input type="hidden" name="id" value="<?=$r['id']?>">
                                        <select name="status" class="form-control">
                                            <?php foreach(['Menunggu Verifikasi','Terverifikasi','Diproses','Selesai','Ditolak','Diarsipkan'] as $status):?>
                                                <option <?=$rStatus===$status?'selected':''?>><?=e($status)?></option>
                                            <?php endforeach;?>
                                        </select>
                                        <input class="form-control" name="alasan" placeholder="Alasan penolakan (jika ditolak)" value="">
                                        <button class="btn btn-small">Simpan</button>
                                    </form>
                                    <form method="post" style="display:inline" onsubmit="return confirm('Hapus laporan ini secara permanen?')">
                                        <input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
                                        <input type="hidden" name="action" value="hapus_laporan">
                                        <input type="hidden" name="id" value="<?=$r['id']?>">
                                        <button class="btn btn-small btn-outline" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach;?>
                </tbody>
            </table>
        </div>

        <section class="dashboard-section">
            <h2 id="klaim">Verifikasi Klaim & Penemuan</h2>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Pengaju</th>
                            <th>Barang</th>
                            <th>Keterangan</th>
                            <th>Foto Bukti</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($claims as $c):
                            $cStatus = $c['status'] ?? 'Menunggu';
                        ?>
                            <tr>
                                <td><?=e($c['nama']??'-')?></td>
                                <td>
                                    <?=e($c['nama_barang']??'-')?><br>
                                    <span class="badge <?=($c['jenis_laporan']??'')==='Kehilangan'?'badge-lost':'badge-found'?>">
                                        <?=($c['jenis_laporan']??'')==='Kehilangan'?'Penemuan':'Klaim'?>
                                    </span>
                                </td>
                                <td><?=nl2br(e($c['keterangan']??'-'))?></td>
                                <td>
                                    <?php if(!empty($c['foto'])):?>
                                        <a href="<?=e(base_url('uploads/klaim/'.$c['foto']))?>" target="_blank">
                                            <img src="<?=e(base_url('uploads/klaim/'.$c['foto']))?>" alt="Bukti" style="width:64px;height:48px;object-fit:cover;border-radius:6px;">
                                        </a>
                                    <?php else:?>
                                        <span class="muted">-</span>
                                    <?php endif;?>
                                </td>
                                <td>
                                    <span class="badge <?=($cStatus==='Selesai'||$cStatus==='Disetujui')?'badge-found':($cStatus==='Ditolak'?'badge-lost':'badge-pending')?>">
                                        <?=e($cStatus)?>
                                    </span>
                                    <?php if(!empty($c['alasan'])):?>
                                        <div style="margin-top:4px;font-size:12px;"><?=e($c['alasan'])?></div>
                                    <?php endif;?>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a href="<?=e(base_url('pages/detail-barang.php?id='.$c['laporan_id']))?>">Detail</a>
                                        <form class="table-form" method="post">
                                            <input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
                                            <input type="hidden" name="action" value="klaim">
                                            <input type="hidden" name="id" value="<?=$c['id']?>">
                                            <select name="status" class="form-control">
                                                <?php foreach(['Menunggu','Menunggu Verifikasi','Disetujui','Ditolak','Dalam Proses Pengembalian','Selesai'] as $status):?>
                                                    <option <?=$cStatus===$status?'selected':''?>><?=e($status)?></option>
                                                <?php endforeach;?>
                                            </select>
                                            <input class="form-control" name="alasan" placeholder="Keputusan / alasan">
                                            <button class="btn btn-small">Simpan</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach;?>
                    </tbody>
                </table>
            </div>
        </section>
    </section>
</main>
<?php require __DIR__.'/../includes/footer.php'; ?>