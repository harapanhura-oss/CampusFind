<nav class="navbar">
    <div class="container nav-inner">
        <a class="brand" href="<?= e(base_url('index.php')) ?>" aria-label="CampusFind">
            <span class="brand-mark"><i class="fa-solid fa-magnifying-glass"></i></span>
            <span>Campus<span>Find</span></span>
        </a>
        <button class="nav-toggle" type="button" aria-label="Menu" aria-expanded="false">
            <i class="fa-solid fa-bars"></i>
        </button>
        <div class="nav-menu">
            <a href="<?= e(base_url('index.php')) ?>">Beranda</a>
            <a href="<?= e(base_url('pages/laporan.php')) ?>">Laporan</a>
            <a href="<?= e(base_url('pages/cari-barang.php')) ?>">Cari Barang</a>
            <a href="<?= e(base_url('pages/tentang.php')) ?>">Tentang</a>
            <a href="<?= e(base_url('pages/bantuan.php')) ?>">Bantuan</a>
            <?php if (!empty($_SESSION['user_id'])): ?>
                <a class="btn btn-small" href="<?= e(base_url('pages/dashboard.php')) ?>"><i class="fa-solid fa-user"></i> Dashboard</a>
            <?php else: ?>
                <a class="nav-login" href="<?= e(base_url('pages/login.php')) ?>">Masuk</a>
                <a class="btn btn-small" href="<?= e(base_url('pages/register.php')) ?>">Daftar</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
