<?php
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../includes/functions.php';
if(!empty($_SESSION['user_id'])){
    redirect(base_url(($_SESSION['user_role']??'')==='admin'?'admin/dashboard.php':'pages/dashboard.php'));
}
$token=$_GET['token']??$_POST['token']??'';
$valid=is_string($token)&&preg_match('/^[a-f0-9]{64}$/',$token);
$tokenHash=$valid?hash('sha256',$token):'';
$check=$pdo->prepare("SELECT id,user_id FROM password_reset_tokens WHERE token_hash=? AND expires_at>UTC_TIMESTAMP() LIMIT 1");
$check->execute([$tokenHash]);
$reset=$check->fetch();
$error='';
$complete=false;

if($_SERVER['REQUEST_METHOD']==='POST'){
    require_csrf();
    $password=$_POST['password']??'';
    $confirm=$_POST['confirm_password']??'';
    if(!$reset){
        $error='Tautan reset tidak valid atau sudah kedaluwarsa. Minta tautan baru.';
    }elseif(strlen($password)<8){
        $error='Password baru minimal 8 karakter.';
    }elseif($password!==$confirm){
        $error='Konfirmasi password tidak sesuai.';
    }else{
        $pdo->beginTransaction();
        try{
            $lock=$pdo->prepare("SELECT id,user_id FROM password_reset_tokens WHERE id=? AND token_hash=? AND expires_at>UTC_TIMESTAMP() FOR UPDATE");
            $lock->execute([(int)$reset['id'],$tokenHash]);
            $locked=$lock->fetch();
            if(!$locked) throw new RuntimeException('Reset token expired or already used.');
            $pdo->prepare("UPDATE users SET password=? WHERE id=?")
                ->execute([password_hash($password,PASSWORD_DEFAULT),(int)$locked['user_id']]);
            $pdo->prepare("DELETE FROM password_reset_tokens WHERE user_id=?")
                ->execute([(int)$locked['user_id']]);
            $pdo->prepare("DELETE FROM remember_tokens WHERE user_id=?")
                ->execute([(int)$locked['user_id']]);
            $pdo->commit();
            $complete=true;
        }catch(Throwable $exception){
            if($pdo->inTransaction())$pdo->rollBack();
            $error='Tautan reset tidak valid atau sudah kedaluwarsa. Minta tautan baru.';
        }
    }
}
$pageTitle='Reset Password - CampusFind';
require __DIR__.'/../includes/header.php';
?>
<main class="auth-shell auth-page peach-login">
    <aside class="auth-side peach-auth-art">
        <div class="pixel-particles" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span><span></span></div>
        <div class="auth-brand"><span class="brand-mark"><i class="fa-solid fa-magnifying-glass"></i></span><strong>CampusFind</strong></div>
        <h1>Buat Password<br>Baru</h1>
        <p>Pilih password baru yang kuat untuk menjaga keamanan akun Anda.</p>
        <div class="doodle-scene" aria-hidden="true"><span class="lost-object key"><i class="fa-solid fa-key"></i></span><span class="lost-object phone"><i class="fa-solid fa-mobile-screen-button"></i></span><div class="doodle-monster"><span class="monster-eye left"></span><span class="monster-eye right"></span><span class="monster-mouth"></span></div></div>
    </aside>
    <div class="auth-form-wrap">
        <div class="auth-card peach-auth-card">
            <?php if($complete):?>
                <h1>Password berhasil diubah</h1>
                <p class="muted">Silakan masuk dengan password baru Anda.</p>
                <a class="btn btn-purple auth-submit" href="<?=e(base_url('pages/login.php'))?>">Kembali ke Login</a>
            <?php elseif($reset):?>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
                    <input type="hidden" name="token" value="<?=e($token)?>">
                    <h1>Atur Password Baru</h1>
                    <p class="muted">Tautan reset hanya dapat digunakan sekali.</p>
                    <?php if($error):?><div class="alert alert-error"><?=e($error)?></div><?php endif;?>
                    <div class="form-group"><label for="new-password">Password baru</label><input class="form-control" id="new-password" type="password" name="password" autocomplete="new-password" minlength="8" required></div>
                    <div class="form-group"><label for="confirm-password">Konfirmasi password</label><input class="form-control" id="confirm-password" type="password" name="confirm_password" autocomplete="new-password" minlength="8" required></div>
                    <button class="btn btn-purple auth-submit" type="submit">Simpan Password Baru</button>
                </form>
            <?php else:?>
                <h1>Tautan tidak berlaku</h1>
                <p class="muted">Tautan reset tidak valid atau kedaluwarsa.</p>
                <a class="btn btn-purple auth-submit" href="<?=e(base_url('pages/lupa-password.php'))?>">Minta Tautan Baru</a>
            <?php endif;?>
        </div>
    </div>
</main>
<script src="<?=e(base_url('assets/js/script.js'))?>"></script>
<script src="<?=e(base_url('assets/js/doodle-animation.js'))?>"></script>
</body>
</html>
