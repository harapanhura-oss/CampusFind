<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
restore_remembered_session($pdo);
if (!empty($_SESSION['user_id'])) {
    redirect(base_url(($_SESSION['user_role'] ?? '') === 'admin' ? 'admin/dashboard.php' : 'pages/dashboard.php'));
}
$pageTitle='Masuk - CampusFind';
require __DIR__ . '/../includes/header.php';
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    require_csrf();
    $identity=trim($_POST['identity']??''); $password=$_POST['password']??'';
    $columns=$pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
    if (!$identity||!$password) $error='Email/NIM dan password wajib diisi.';
    else {
        $sql=in_array('nim',$columns,true)
            ? "SELECT * FROM users WHERE email=? OR nim=? OR nama=? LIMIT 1"
            : "SELECT * FROM users WHERE email=? OR nama=? LIMIT 1";
        $stmt=$pdo->prepare($sql);
        in_array('nim',$columns,true) ? $stmt->execute([$identity,$identity,$identity]) : $stmt->execute([$identity,$identity]);
        $user=$stmt->fetch();
        if (!$user||!password_verify($password,$user['password'])) $error='Email/NIM atau password salah.';
        elseif (table_has_column($pdo,'users','status') && ($user['status'] ?? 'Aktif') !== 'Aktif') $error='Akun Anda tidak aktif. Hubungi administrator.';
        else {
            session_regenerate_id(true);
            $_SESSION['user_id']=$user['id']; $_SESSION['user_name']=$user['nama']; $_SESSION['user_role']=$user['role'];
            if (!empty($_POST['remember'])) {
                remember_user($pdo, (int)$user['id']);
            }
            $returnTo=$_SESSION['return_to'] ?? '';
            unset($_SESSION['return_to']);
            if (table_has_column($pdo,'users','wajib_ganti_password') && (int)($user['wajib_ganti_password'] ?? 0) === 1) {
                $_SESSION['force_password_change']=1;
                if ($user['role'] === 'admin') {
                    redirect(base_url('pages/profil.php'));
                }
                redirect(base_url('pages/dashboard.php?page=profil'));
            }
            if ($returnTo !== '' && str_starts_with($returnTo, '/CampusFind/')) {
                redirect($returnTo);
            }
            redirect(base_url($user['role']==='admin'?'admin/dashboard.php':'pages/dashboard.php'));
        }
    }
}
?>
<main class="auth-shell auth-page peach-login">
    <aside class="auth-side peach-auth-art">
        <div class="pixel-particles" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span><span></span></div>
        <div class="auth-brand"><span class="brand-mark"><i class="fa-solid fa-magnifying-glass"></i></span><strong>CampusFind</strong></div>
        <h1>Welcome to<br>CampusFind</h1>
        <p>Temukan kembali barang di kampus melalui portal hilang-temu yang aman dan terverifikasi.</p>
        <div class="doodle-scene" aria-hidden="true">
            <span class="lost-object bag"><i class="fa-solid fa-bag-shopping"></i></span>
            <span class="lost-object book"><i class="fa-solid fa-book"></i></span>
            <span class="lost-object key"><i class="fa-solid fa-key"></i></span>
            <span class="lost-object phone"><i class="fa-solid fa-mobile-screen-button"></i></span>
            <div class="doodle-monster"><span class="monster-eye left"></span><span class="monster-eye right"></span><span class="monster-mouth"></span></div>
        </div>
    </aside>
    <div class="auth-form-wrap"><form class="auth-card peach-auth-card" method="post">
        <input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
        <h1>Masuk ke Akun Anda</h1><p class="muted">Gunakan email atau NIM untuk melanjutkan</p>
        <?php if($message=flash('success')): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
        <?php if($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<<<<<<< HEAD
        <div class="form-group"><label for="login-identity">Email atau NIM</label><input class="form-control" id="login-identity" name="identity" value="<?= e($_POST['identity']??'') ?>" autocomplete="username" required></div>
        <div class="form-group"><label for="login-password">Password</label><div class="password-wrap"><input class="form-control" type="password" name="password" id="login-password" autocomplete="current-password" required><button type="button" class="toggle-password" data-target="#login-password" aria-label="Tampilkan password" aria-pressed="false"><i class="fa-solid fa-eye" aria-hidden="true"></i></button></div></div>
        <div class="form-group auth-options"><label><input type="checkbox" name="remember" value="1"> Ingat Saya</label><a href="<?=e(base_url('pages/lupa-password.php'))?>">Lupa Password?</a></div>
        <button class="btn btn-purple auth-submit" type="submit" data-loading-label="Memproses...">Masuk</button>
=======
        <div class="form-group"><label>Email atau NIM</label><input class="form-control" name="identity" value="<?= e($_POST['identity']??'') ?>" required></div>
        <div class="form-group"><label>Password</label><div class="password-wrap"><input class="form-control" type="password" name="password" id="login-password" required><button type="button" class="toggle-password" data-target="#login-password"><i class="fa-solid fa-eye"></i></button></div></div>
        <div class="form-group auth-options"><label><input type="checkbox" name="remember"> Ingat Saya</label><a href="#">Lupa Password?</a></div>
        <button class="btn btn-purple auth-submit">Masuk</button>
>>>>>>> dac819d9c4ad5e88e3da0030c7e9c74ac508295b
        <p class="auth-switch">Belum punya akun? <a href="<?= e(base_url('pages/register.php')) ?>"><strong>Daftar Sekarang</strong></a></p>
    </form></div>
</main>
<script src="<?=e(base_url('assets/js/script.js'))?>"></script>
<script src="<?=e(base_url('assets/js/doodle-animation.js'))?>"></script>
</body>
</html>
