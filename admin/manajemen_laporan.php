<?php
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../includes/auth-check.php';
require_admin();
$pageTitle = 'Manajemen Laporan CRUD - CampusFind';
$error = '';

// Proses Delete (Hapus Permanen)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'hapus') {
    require_csrf();
    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0) {
        $pdo->prepare("DELETE FROM laporan_barang WHERE id=?")->execute([$id]);
        flash('success', 'Laporan berhasil dihapus secara permanen.');
        redirect(base_url('admin/manajemen_laporan.php'));
    }
}

// Proses Create (Tambah) & Update (Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && in_array($_POST['action'], ['tambah', 'edit'])) {
    require_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $user_id = (int)($_POST['user_id'] ?? $_SESSION['user_id']);
    $kategori_id = (int)($_POST['kategori_id'] ?? 0) ?: null;
    $jenis = $_POST['jenis_laporan'] ?? 'Kehilangan';
    $nama = trim($_POST['nama_barang'] ?? '');
    $lokasi = trim($_POST['lokasi'] ?? '');
    $status = $_POST['status'] ?? 'Menunggu Verifikasi';

    if ($nama === '') {
        $error = 'Nama barang wajib diisi.';
    } else {
        if ($_POST['action'] === 'tambah') {
            $stmt = $pdo->prepare("INSERT INTO laporan_barang (user_id, kategori_id, jenis_laporan, nama_barang, lokasi, status) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $kategori_id, $jenis, $nama, $lokasi, $status]);
            flash('success', 'Laporan baru berhasil ditambahkan secara manual.');
        } else {
            // Update spesifik untuk field yang relevan agar data lain (foto, tanggal) tidak hilang
            $stmt = $pdo->prepare("UPDATE laporan_barang SET user_id=?, kategori_id=?, jenis_laporan=?, nama_barang=?, lokasi=?, status=? WHERE id=?");
            $stmt->execute([$user_id, $kategori_id, $jenis, $nama, $lokasi, $status, $id]);
            flash('success', 'Detail laporan berhasil diperbarui.');
        }
        redirect(base_url('admin/manajemen_laporan.php'));
    }
}

// Cek Mode Edit via GET Parameter
$editData = null;
if (!empty($_GET['edit_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM laporan_barang WHERE id=?");
    $stmt->execute([(int)$_GET['edit_id']]);
    $editData = $stmt->fetch();
}

// Fetch Master Data
$reports = $pdo->query("SELECT l.*, u.nama as pelapor, k.nama_kategori FROM laporan_barang l LEFT JOIN users u ON u.id=l.user_id LEFT JOIN kategori k ON k.id=l.kategori_id ORDER BY l.created_at DESC")->fetchAll();
$categories = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori")->fetchAll();
$users = $pdo->query("SELECT id, nama FROM users ORDER BY nama")->fetchAll();

require __DIR__.'/../includes/header.php';
require __DIR__.'/../includes/navbar.php';
?>
<section class="page-header">
    <div class="container">
        <h1>Manajemen Laporan (Full CRUD)</h1>
    </div>
</section>

<main class="section">
    <div class="container">
        <?php if($message=flash('success')):?>
            <div class="alert alert-success"><?=e($message)?></div>
        <?php endif;?>
        <?php if($error):?>
            <div class="alert alert-error"><?=e($error)?></div>
        <?php endif;?>

        <!-- Form Create & Update -->
        <div class="contact-card" style="margin-bottom: 2rem;">
            <h3><?= $editData ? 'Edit Data Laporan' : 'Tambah Laporan Baru' ?></h3>
            <form method="post" style="display: grid; gap: 1rem; grid-template-columns: 1fr 1fr;">
                <input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
                <input type="hidden" name="action" value="<?= $editData ? 'edit' : 'tambah' ?>">
                <?php if($editData): ?><input type="hidden" name="id" value="<?=$editData['id']?>"><?php endif; ?>

                <div class="form-group">
                    <label>Nama Pelapor (User)</label>
                    <select name="user_id" class="form-control" required>
                        <?php foreach($users as $u): ?>
                            <option value="<?=$u['id']?>" <?= ($editData['user_id']??'') == $u['id'] ? 'selected' : '' ?>><?=e($u['nama'])?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Kategori Barang</label>
                    <select name="kategori_id" class="form-control">
                        <option value="">-- Tanpa Kategori --</option>
                        <?php foreach($categories as $c): ?>
                            <option value="<?=$c['id']?>" <?= ($editData['kategori_id']??'') == $c['id'] ? 'selected' : '' ?>><?=e($c['nama_kategori'])?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Jenis Laporan</label>
                    <select name="jenis_laporan" class="form-control">
                        <option <?= ($editData['jenis_laporan']??'') === 'Kehilangan' ? 'selected' : '' ?>>Kehilangan</option>
                        <option <?= ($editData['jenis_laporan']??'') === 'Ditemukan' ? 'selected' : '' ?>>Ditemukan</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Status Laporan</label>
                    <select name="status" class="form-control">
                        <?php foreach(['Menunggu Verifikasi','Diproses','Selesai','Ditolak','Diarsipkan'] as $st): ?>
                            <option <?= ($editData['status']??'') === $st ? 'selected' : '' ?>><?=e($st)?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="grid-column: 1 / -1;">
                    <label>Nama Barang</label>
                    <input class="form-control" name="nama_barang" value="<?=e($editData['nama_barang']??'')?>" placeholder="Contoh: Dompet Hitam Kulit" required>
                </div>
                <div class="form-group" style="grid-column: 1 / -1;">
                    <label>Lokasi (Kejadian / Ditemukan)</label>
                    <input class="form-control" name="lokasi" value="<?=e($editData['lokasi']??'')?>" placeholder="Contoh: Perpustakaan Lantai 2">
                </div>
                <div style="grid-column: 1 / -1; display: flex; gap: 10px; margin-top: 10px;">
                    <button class="btn" type="submit"><i class="fa-solid fa-save"></i> Simpan Data</button>
                    <?php if($editData): ?>
                        <a href="<?=e(base_url('admin/manajemen_laporan.php'))?>" class="btn btn-outline">Batal Edit</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Tabel Data (Read & Delete) -->
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Barang</th>
                        <th>Pelapor</th>
                        <th>Jenis</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($reports as $r): ?>
                    <tr>
                        <td><?=e($r['nama_barang'])?></td>
                        <td><?=e($r['pelapor'])?></td>
                        <td><span class="badge <?= $r['jenis_laporan']==='Kehilangan'?'badge-lost':'badge-found' ?>"><?=e($r['jenis_laporan'])?></span></td>
                        <td><?=e($r['status'])?></td>
                        <td>
                            <a href="?edit_id=<?=$r['id']?>" class="btn btn-small">Edit</a>
                            <form method="post" style="display:inline" onsubmit="return confirm('Hapus permanen laporan ini? Tindakan ini tidak dapat dibatalkan.')">
                                <input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
                                <input type="hidden" name="action" value="hapus">
                                <input type="hidden" name="id" value="<?=$r['id']?>">
                                <button class="btn btn-small btn-outline" type="submit">Hapus</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
<?php require __DIR__.'/../includes/footer.php'; ?>