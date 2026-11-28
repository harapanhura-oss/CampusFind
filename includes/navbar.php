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
            <?php if (!empty($_SESSION['user_id'])): ?>
                <?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?>
                    <a href="<?= e(base_url('pages/cari-barang.php')) ?>">Cari Barang</a>
                    <a href="<?= e(base_url('admin/dashboard.php')) ?>">Dashboard Admin</a>
                    <a href="<?= e(base_url('pages/profil.php')) ?>">Profil Admin</a>
                <?php else: ?>
                    <a href="<?= e(base_url('pages/cari-barang.php')) ?>">Cari Barang</a>
                    <a href="<?= e(base_url('pages/tentang.php')) ?>">Tentang</a>
                    <a href="<?= e(base_url('pages/bantuan.php')) ?>">Bantuan</a>
                    <a href="<?= e(base_url('pages/profil.php')) ?>">Profil</a>
                <?php endif; ?>
                <a class="nav-login" href="<?= e(base_url('logout.php')) ?>">Logout</a>
            <?php else: ?>
                <a class="nav-login" href="<?= e(base_url('pages/login.php')) ?>">Masuk</a>
                <a class="btn btn-small" href="<?= e(base_url('pages/register.php')) ?>">Daftar</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
