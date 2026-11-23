<?php
require_once __DIR__ . '/../config/database.php';
$pageTitle='Masuk - CampusFind';
require __DIR__ . '/../includes/header.php';
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $identity=trim($_POST['identity']??''); $password=$_POST['password']??'';
    $columns=$pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
    if (!$identity||!$password) $error='Email/NIM dan password wajib diisi.';
    else {
        $sql=in_array('nim',$columns,true)
            ? "SELECT * FROM users WHERE email=? OR nim=? LIMIT 1"
            : "SELECT * FROM users WHERE email=? LIMIT 1";
        $stmt=$pdo->prepare($sql);
        in_array('nim',$columns,true) ? $stmt->execute([$identity,$identity]) : $stmt->execute([$identity]);
        $user=$stmt->fetch();
        if (!$user||!password_verify($password,$user['password'])) $error='Email/NIM atau password salah.';
        else {
            session_regenerate_id(true);
            $_SESSION['user_id']=$user['id']; $_SESSION['user_name']=$user['nama']; $_SESSION['user_role']=$user['role'];
            if (!empty($_POST['remember'])) setcookie('campusfind_remember',$user['id'],time()+2592000,'/');
            redirect(base_url($user['role']==='admin'?'admin/dashboard.php':'pages/dashboard.php'));
        }
    }
}
require __DIR__ . '/../includes/navbar.php';
?>
<main class="auth-shell">
    <aside class="auth-side"><i class="fa-solid fa-magnifying-glass-location"></i><h1>CampusFind</h1><p>Portal informasi barang hilang dan ditemukan untuk civitas kampus.</p></aside>
    <div class="auth-form-wrap"><form class="auth-card" method="post">
        <h1>Masuk ke Akun Anda</h1><p class="muted">Gunakan email atau NIM untuk melanjutkan</p>
        <?php if($message=flash('success')): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
        <?php if($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
        <div class="form-group"><label>Email atau NIM</label><input class="form-control" name="identity" value="<?= e($_POST['identity']??'') ?>" required></div>
        <div class="form-group"><label>Password</label><div class="password-wrap"><input class="form-control" type="password" name="password" id="login-password" required><button type="button" class="toggle-password" data-target="#login-password"><i class="fa-solid fa-eye"></i></button></div></div>
        <div class="form-group" style="display:flex;justify-content:space-between"><label><input type="checkbox" name="remember"> Ingat Saya</label><a href="#">Lupa Password?</a></div>
        <button class="btn btn-purple" style="width:100%">Masuk</button>
        <p style="text-align:center">Belum punya akun? <a href="<?= e(base_url('pages/register.php')) ?>"><strong>Daftar Sekarang</strong></a></p>
    </form></div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
