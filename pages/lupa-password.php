<?php
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../includes/functions.php';
if(!empty($_SESSION['user_id'])){
    redirect(base_url(($_SESSION['user_role']??'')==='admin'?'admin/dashboard.php':'pages/dashboard.php'));
}
$pageTitle='Lupa Password - CampusFind';
$notice='';

if($_SERVER['REQUEST_METHOD']==='POST'){
    require_csrf();
    $email=trim($_POST['email']??'');
    $ip=$_SERVER['REMOTE_ADDR']??'unknown';
    $ipHash=hash('sha256',$ip);

    $pdo->exec("DELETE FROM password_reset_limits WHERE requested_at < NOW() - INTERVAL 2 DAY");
    $limit=$pdo->prepare("SELECT COUNT(*) FROM password_reset_limits WHERE ip_hash=? AND requested_at >= NOW() - INTERVAL 1 HOUR");
    $limit->execute([$ipHash]);
    $requests=(int)$limit->fetchColumn();
    $pdo->prepare("INSERT INTO password_reset_limits (ip_hash) VALUES (?)")->execute([$ipHash]);

    if($requests<5&&filter_var($email,FILTER_VALIDATE_EMAIL)){
        $find=$pdo->prepare("SELECT id,email FROM users WHERE email=? LIMIT 1");
        $find->execute([$email]);
        $user=$find->fetch();
        if($user){
            $token=bin2hex(random_bytes(32));
            $tokenHash=hash('sha256',$token);
            $pdo->prepare("DELETE FROM password_reset_tokens WHERE user_id=?")->execute([(int)$user['id']]);
            $expires=time()+30*60;
            $pdo->prepare("INSERT INTO password_reset_tokens (user_id,token_hash,expires_at) VALUES (?,?,?)")
                ->execute([(int)$user['id'],$tokenHash,gmdate('Y-m-d H:i:s',$expires)]);

            $from=getenv('CAMPUSFIND_MAIL_FROM')?:'';
            $appUrl=rtrim(getenv('CAMPUSFIND_APP_URL')?:'http://localhost/CampusFind','/');
            if(filter_var($from,FILTER_VALIDATE_EMAIL)){
                $link=$appUrl.'/pages/reset-password.php?token='.rawurlencode($token);
                $subject='=?UTF-8?B?'.base64_encode('Reset password CampusFind').'?=';
                $body="Kami menerima permintaan reset password untuk akun CampusFind Anda.\n\n".
                    "Buka tautan berikut dalam 30 menit untuk menetapkan password baru:\n{$link}\n\n".
                    "Jika Anda tidak meminta reset, abaikan email ini.";
                $headers="From: CampusFind <{$from}>\r\n".
                    "Content-Type: text/plain; charset=UTF-8\r\n".
                    "X-Mailer: PHP/".phpversion();
                if(!mail($user['email'],$subject,$body,$headers)){
                    $pdo->prepare("DELETE FROM password_reset_tokens WHERE user_id=? AND token_hash=?")
                        ->execute([(int)$user['id'],$tokenHash]);
                    error_log('CampusFind password reset email could not be sent.');
                }
            }else{
                $pdo->prepare("DELETE FROM password_reset_tokens WHERE user_id=? AND token_hash=?")
                    ->execute([(int)$user['id'],$tokenHash]);
                error_log('CampusFind password reset email sender is not configured.');
            }
        }
    }
    $notice='Jika alamat email cocok dengan akun aktif dan layanan email tersedia, tautan reset akan dikirim.';
}
require __DIR__.'/../includes/header.php';
?>
<main class="auth-shell auth-page peach-login">
    <aside class="auth-side peach-auth-art">
        <div class="pixel-particles" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span><span></span></div>
        <div class="auth-brand"><span class="brand-mark"><i class="fa-solid fa-magnifying-glass"></i></span><strong>CampusFind</strong></div>
        <h1>Pulihkan<br>Akun Anda</h1>
        <p>Masukkan email akun CampusFind. Kami akan mengirim tautan pemulihan jika email terdaftar.</p>
        <div class="doodle-scene" aria-hidden="true"><span class="lost-object key"><i class="fa-solid fa-key"></i></span><span class="lost-object book"><i class="fa-solid fa-file-lines"></i></span><div class="doodle-monster"><span class="monster-eye left"></span><span class="monster-eye right"></span><span class="monster-mouth"></span></div></div>
    </aside>
    <div class="auth-form-wrap">
        <form class="auth-card peach-auth-card" method="post">
            <input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
            <h1>Lupa Password?</h1>
            <p class="muted">Kami akan mengirim tautan reset yang berlaku selama 30 menit.</p>
            <?php if($notice):?><div class="alert alert-success"><?=e($notice)?></div><?php endif;?>
            <div class="form-group"><label for="reset-email">Email akun</label><input class="form-control" id="reset-email" type="email" name="email" autocomplete="email" required></div>
            <button class="btn btn-purple auth-submit" type="submit">Kirim Tautan Reset</button>
            <p class="auth-switch"><a href="<?=e(base_url('pages/login.php'))?>">Kembali ke Login</a></p>
        </form>
    </div>
</main>
<script src="<?=e(base_url('assets/js/script.js'))?>"></script>
<script src="<?=e(base_url('assets/js/doodle-animation.js'))?>"></script>
</body>
</html>
