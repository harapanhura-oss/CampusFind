<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth-check.php';
$pageTitle = 'CampusFind - Cari, Laporkan, Temukan';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';

$latest = $pdo->query("SELECT l.*, k.nama_kategori FROM laporan_barang l LEFT JOIN kategori k ON k.id=l.kategori_id WHERE l.status NOT IN ('Menunggu Verifikasi','Ditolak','Diarsipkan') ORDER BY l.created_at DESC LIMIT 6")->fetchAll();
$totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$lost = (int)$pdo->query("SELECT COUNT(*) FROM laporan_barang WHERE jenis_laporan='Kehilangan'")->fetchColumn();
$found = (int)$pdo->query("SELECT COUNT(*) FROM laporan_barang WHERE jenis_laporan='Ditemukan'")->fetchColumn();
$returned = (int)$pdo->query("SELECT COUNT(*) FROM laporan_barang WHERE status='Selesai'")->fetchColumn();
?>
<main class="home-page">
    <section class="hero peach-home-hero">
        <div class="container hero-grid">
            <div class="hero-copy">
                <h1>Temukan Barangmu,<br><span>Kembalikan Senyummu.</span></h1>
                <p>Platform informasi barang hilang dan ditemukan untuk membantu mahasiswa menemukan kembali barang miliknya di lingkungan kampus.</p>
                <div class="hero-actions">
                    <a class="btn" href="<?= e(base_url('pages/cari-barang.php')) ?>"><i class="fa-solid fa-magnifying-glass"></i> Cari Barang</a>
                    <a class="btn btn-outline" href="<?= e(base_url('pages/laporan.php')) ?>"><i class="fa-solid fa-plus"></i> Laporkan Barang</a>
                </div>
                <form class="search-box" action="<?= e(base_url('pages/cari-barang.php')) ?>">
                    <input name="q" placeholder="Cari nama barang atau lokasi..." aria-label="Cari barang">
                    <button type="submit" aria-label="Cari"><i class="fa-solid fa-magnifying-glass"></i></button>
                </form>
            </div>
<<<<<<< HEAD
            <div class="hero-art peach-hero-art">
                <img src="<?= e(base_url('assets/images/hero-search.svg')) ?>" alt="Mahasiswa mencari barang hilang dengan kaca pembesar">
                <span class="floating-object object-one" aria-hidden="true"><i class="fa-solid fa-key"></i></span>
                <span class="floating-object object-two" aria-hidden="true"><i class="fa-solid fa-book-open"></i></span>
                <span class="floating-object object-three" aria-hidden="true"><i class="fa-solid fa-mobile-screen-button"></i></span>
                <span class="floating-object object-four" aria-hidden="true"><i class="fa-solid fa-file-lines"></i></span>
                <span class="home-sparkles" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>
=======
            <div class="hero-art">
                <img src="<?= e(base_url('assets/images/hero-search.svg')) ?>" alt="Mahasiswa mencari barang hilang dengan kaca pembesar">
                <span class="floating-object object-one"><i class="fa-solid fa-key"></i></span>
                <span class="floating-object object-two"><i class="fa-solid fa-book"></i></span>
>>>>>>> dac819d9c4ad5e88e3da0030c7e9c74ac508295b
            </div>
        </div>
    </section>
    <section class="quick"><div class="container quick-grid">
        <a class="quick-card reveal" href="<?= e(base_url('pages/laporan.php')) ?>"><span class="quick-icon"><i class="fa-solid fa-circle-exclamation"></i></span><div><strong>Lapor Barang Hilang</strong><br><small class="muted">Buat laporan kehilangan</small></div></a>
        <a class="quick-card reveal" href="<?= e(base_url('pages/laporan.php')) ?>"><span class="quick-icon"><i class="fa-solid fa-hand-holding-heart"></i></span><div><strong>Lapor Barang Ditemukan</strong><br><small class="muted">Bantu temukan pemilik</small></div></a>
        <a class="quick-card reveal" href="#statistik"><span class="quick-icon"><i class="fa-solid fa-chart-column"></i></span><div><strong>Lihat Statistik</strong><br><small class="muted">Aktivitas portal</small></div></a>
        <a class="quick-card reveal" href="<?= e(base_url('pages/bantuan.php')) ?>"><span class="quick-icon"><i class="fa-solid fa-book-open"></i></span><div><strong>Panduan Penggunaan</strong><br><small class="muted">Pelajari cara memakai</small></div></a>
    </div></section>
    <section class="section"><div class="container">
        <div class="section-head reveal"><div><small class="muted">Pembaruan terkini</small><h2>Barang Terbaru</h2></div><a class="btn btn-outline" href="<?= e(base_url('pages/cari-barang.php')) ?>">Lihat Semua</a></div>
        <?php if (!$latest): ?><div class="alert">Belum ada laporan barang.</div><?php else: ?><div class="item-grid">
        <?php foreach($latest as $item):
            $image = $item['foto'] ? base_url('uploads/barang/' . $item['foto']) : '';
        ?><article class="item-card reveal">
            <div class="item-image"><?= $image ? '<img src="'.e($image).'" alt="'.e($item['nama_barang']).'">' : '<i class="fa-solid fa-box-open"></i>' ?></div>
            <div class="item-body">
                <span class="badge <?= $item['jenis_laporan']==='Kehilangan'?'badge-lost':'badge-found' ?>"><?= e($item['jenis_laporan']) ?></span>
                <h3><?= e($item['nama_barang']) ?></h3>
                <div class="item-meta"><span><i class="fa-solid fa-location-dot"></i> <?= e($item['lokasi'] ?: '-') ?></span><span><i class="fa-solid fa-calendar"></i> <?= e(date('d M Y',strtotime($item['created_at']))) ?></span></div>
                <a class="btn btn-outline" href="<?= e(base_url('pages/detail-barang.php?id='.$item['id'])) ?>">Lihat Detail</a>
            </div>
        </article><?php endforeach; ?></div><?php endif; ?>
    </div></section>
<<<<<<< HEAD
    <section class="section" id="statistik"><div class="container"><div class="section-head reveal"><div><small class="muted">Ringkasan portal</small><h2>Statistik CampusFind</h2></div></div><div class="stats-grid">
        <div class="stat-card reveal"><i class="fa-solid fa-magnifying-glass"></i><strong data-count="<?= (int)$lost ?>">0</strong><span>Barang Hilang</span></div>
        <div class="stat-card reveal"><i class="fa-solid fa-hand-holding"></i><strong data-count="<?= (int)$found ?>">0</strong><span>Barang Ditemukan</span></div>
        <div class="stat-card reveal"><i class="fa-solid fa-circle-check"></i><strong data-count="<?= (int)$returned ?>">0</strong><span>Barang Dikembalikan</span></div>
        <div class="stat-card reveal"><i class="fa-solid fa-users"></i><strong data-count="<?= (int)$totalUsers ?>">0</strong><span>Pengguna Terdaftar</span></div>
=======
    <section class="section" id="statistik"><div class="container"><div class="section-head"><div><small class="muted">Ringkasan portal</small><h2>Statistik CampusFind</h2></div></div><div class="stats-grid">
        <div class="stat-card"><i class="fa-solid fa-magnifying-glass"></i><strong data-count="<?= (int)$lost ?>">0</strong><span>Barang Hilang</span></div>
        <div class="stat-card"><i class="fa-solid fa-hand-holding"></i><strong data-count="<?= (int)$found ?>">0</strong><span>Barang Ditemukan</span></div>
        <div class="stat-card"><i class="fa-solid fa-circle-check"></i><strong data-count="<?= (int)$returned ?>">0</strong><span>Barang Dikembalikan</span></div>
        <div class="stat-card"><i class="fa-solid fa-users"></i><strong data-count="<?= (int)$totalUsers ?>">0</strong><span>Pengguna Terdaftar</span></div>
>>>>>>> dac819d9c4ad5e88e3da0030c7e9c74ac508295b
    </div></div></section>
    <section class="section"><div class="container"><div class="section-head reveal"><div><small class="muted">Tetap aman dan teliti</small><h2>Tips dan Panduan</h2></div></div><div class="tips-grid">
        <div class="tip-card reveal"><strong>Isi informasi lengkap</strong><p class="muted">Cantumkan ciri khusus agar barang mudah dikenali.</p></div>
        <div class="tip-card reveal"><strong>Unggah foto jelas</strong><p class="muted">Foto membantu proses pencarian dan verifikasi.</p></div>
        <div class="tip-card reveal"><strong>Pastikan lokasi sesuai</strong><p class="muted">Sebutkan lokasi spesifik di area kampus.</p></div>
        <div class="tip-card reveal"><strong>Hubungi petugas</strong><p class="muted">Segera laporkan jika barang bernilai tinggi.</p></div>
    </div></div></section>
    <section class="section how-section"><div class="container">
<<<<<<< HEAD
        <div class="section-head reveal"><div><small class="muted">Alur sederhana</small><h2>Cara Kerja CampusFind</h2></div></div>
=======
        <div class="section-head"><div><small class="muted">Alur sederhana</small><h2>Cara Kerja CampusFind</h2></div></div>
>>>>>>> dac819d9c4ad5e88e3da0030c7e9c74ac508295b
        <div class="how-grid">
            <article class="how-step reveal"><span>1</span><h3>Laporkan atau Cari</h3><p>Buat laporan barang hilang atau temukan laporan yang sesuai dengan item Anda.</p></article>
            <article class="how-step reveal"><span>2</span><h3>Ajukan Klaim</h3><p>Sampaikan bukti kepemilikan secara aman melalui formulir klaim pada detail barang.</p></article>
            <article class="how-step reveal"><span>3</span><h3>Verifikasi dan Temukan</h3><p>Petugas memverifikasi laporan dan klaim sebelum koordinasi pengembalian dilakukan.</p></article>
        </div>
    </div></section>
    <div class="container">
        <aside class="cta-banner reveal"><div><h2>Barang Anda belum ditemukan?</h2><p>Buat laporan sekarang agar komunitas kampus dapat membantu pencariannya.</p></div><a class="btn" href="<?= e(base_url('pages/laporan.php')) ?>"><i class="fa-solid fa-plus"></i> Laporkan Barang</a></aside>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
