<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
if (!empty($_SESSION['user_id'])) {
    redirect(base_url(($_SESSION['user_role'] ?? '') === 'admin' ? 'admin/dashboard.php' : 'pages/dashboard.php'));
}
$pageTitle='Daftar - CampusFind';
require __DIR__ . '/../includes/header.php';
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    require_csrf();
    $nama=trim($_POST['nama']??''); $nim=trim($_POST['nim']??''); $email=trim($_POST['email']??'');
    $password=$_POST['password']??''; $confirm=$_POST['confirm_password']??''; $prodi=trim($_POST['prodi']??'');
    $fakultas=trim($_POST['fakultas']??''); $telepon=trim($_POST['telepon']??'');
    if (!$nama||!$nim||!$email||!$password||!$confirm||!$prodi||!$fakultas||!$telepon) $error='Semua bidang wajib diisi.';
    elseif (!filter_var($email,FILTER_VALIDATE_EMAIL)) $error='Format email tidak valid.';
    elseif (strlen($password)<6) $error='Password minimal 6 karakter.';
    elseif ($password!==$confirm) $error='Konfirmasi password tidak sesuai.';
    elseif (!preg_match('/^[0-9+\-\s]{8,20}$/',$telepon)) $error='Format nomor telepon tidak sesuai.';
    elseif (!isset($_POST['agreement'])) $error='Setujui syarat dan ketentuan untuk melanjutkan.';
    else {
        $exists=$pdo->prepare("SELECT id FROM users WHERE email=?");
        $exists->execute([$email]);
        $emailExists=(bool)$exists->fetch();
        $nimExists=false;
        $columns=$pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
        if (in_array('nim',$columns,true)) {
            $stmt=$pdo->prepare("SELECT id FROM users WHERE nim=?"); $stmt->execute([$nim]); $nimExists=(bool)$stmt->fetch();
        }
        if ($emailExists&&$nimExists) $error='NIM dan email sudah terdaftar.';
        elseif ($emailExists) $error='Email sudah digunakan oleh akun lain.';
        elseif ($nimExists) $error='NIM sudah terdaftar.';
        else {
            $hash=password_hash($password,PASSWORD_DEFAULT);
            try {
                $pdo->beginTransaction();
                if (in_array('nim',$columns,true)) {
                    $stmt=$pdo->prepare("INSERT INTO users (nama,nim,email,password,prodi,fakultas,telepon,role) VALUES (?,?,?,?,?,?,?, 'user')");
                    $stmt->execute([$nama,$nim,$email,$hash,$prodi,$fakultas,$telepon]);
                } else {
                    $stmt=$pdo->prepare("INSERT INTO users (nama,email,password,role) VALUES (?, ?, ?, 'user')");
                    $stmt->execute([$nama,$email,$hash]);
                }
                $pdo->commit();
                flash('success','Pendaftaran berhasil. Silakan masuk.');
                redirect(base_url('pages/login.php'));
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error='Pendaftaran gagal karena data sudah digunakan atau database tidak dapat menyimpan akun.';
            }
        }
    }
}
?>
<<<<<<< HEAD
<main class="auth-shell auth-page peach-login">
    <aside class="auth-side peach-auth-art">
        <div class="pixel-particles" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span><span></span></div>
        <div class="auth-brand"><span class="brand-mark"><i class="fa-solid fa-magnifying-glass"></i></span><strong>CampusFind</strong></div>
        <h1>Bergabung dengan<br>CampusFind</h1>
        <p>Bantu temukan barang dan kembalikan senyuman dalam komunitas kampus.</p>
        <div class="doodle-scene" aria-hidden="true"><span class="lost-object bag"><i class="fa-solid fa-bag-shopping"></i></span><span class="lost-object book"><i class="fa-solid fa-book"></i></span><div class="doodle-monster"><span class="monster-eye left"></span><span class="monster-eye right"></span><span class="monster-mouth"></span></div></div>
    </aside>
    <div class="auth-form-wrap"><form class="auth-card register-card peach-auth-card" method="post">
        <input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
=======
<main class="auth-shell">
    <aside class="auth-side"><i class="fa-solid fa-graduation-cap"></i><h1>CampusFind</h1><p>Bergabunglah dengan komunitas kampus yang saling membantu.</p></aside>
    <div class="auth-form-wrap"><form class="auth-card register-card" method="post">
>>>>>>> dac819d9c4ad5e88e3da0030c7e9c74ac508295b
        <h1>Buat Akun Baru</h1><p class="muted">Lengkapi data diri Anda</p>
        <?php if($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
        <div class="form-grid">
            <div class="form-group"><label>Nama Lengkap</label><input class="form-control" name="nama" value="<?= e($_POST['nama']??'') ?>" required></div>
            <div class="form-group"><label>NIM</label><input class="form-control" name="nim" value="<?= e($_POST['nim']??'') ?>" required></div>
        </div>
        <div class="form-group"><label>Email Aktif</label><input class="form-control" type="email" name="email" value="<?= e($_POST['email']??'') ?>" required></div>
        <div class="form-grid">
            <div class="form-group"><label>Password</label><div class="password-wrap"><input class="form-control" type="password" name="password" id="register-password" required><button type="button" class="toggle-password" data-target="#register-password"><i class="fa-solid fa-eye"></i></button></div></div>
            <div class="form-group"><label>Konfirmasi Password</label><input class="form-control" type="password" name="confirm_password" required></div>
        </div>
        <div class="form-grid">
            <div class="form-group"><label>Program Studi</label><input class="form-control" name="prodi" value="<?= e($_POST['prodi']??'') ?>" required></div>
            <div class="form-group"><label>Fakultas</label><input class="form-control" name="fakultas" value="<?= e($_POST['fakultas']??'') ?>" required></div>
        </div>
        <div class="form-group"><label>Nomor Telepon</label><input class="form-control" name="telepon" value="<?= e($_POST['telepon']??'') ?>" required></div>
        <div class="form-group"><label><input type="checkbox" name="agreement"> Saya menyetujui syarat dan ketentuan</label></div>
        <button class="btn btn-purple auth-submit">Daftar Sekarang</button>
        <p class="auth-switch">Sudah punya akun? <a href="<?= e(base_url('pages/login.php')) ?>"><strong>Masuk</strong></a></p>
    </form></div>
</main>
<script src="<?=e(base_url('assets/js/script.js'))?>"></script>
<script src="<?=e(base_url('assets/js/doodle-animation.js'))?>"></script>
</body>
</html>
