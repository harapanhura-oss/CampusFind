<?php
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../includes/auth-check.php';
$pageTitle='Profil - CampusFind';
$error='';
$uid=(int)$_SESSION['user_id'];

if($_SERVER['REQUEST_METHOD']==='POST'){
    require_csrf();
    $nama=trim($_POST['nama']??'');
    $email=trim($_POST['email']??'');
    $nim=trim($_POST['nim']??'');
    $prodi=trim($_POST['prodi']??'');
    $fakultas=trim($_POST['fakultas']??'');
    $telepon=trim($_POST['telepon']??'');
    $password=$_POST['password']??'';
    $confirm=$_POST['confirm_password']??'';
    if($nama===''||!filter_var($email,FILTER_VALIDATE_EMAIL)){
        $error='Nama dan email aktif wajib diisi dengan benar.';
    }elseif($password!==''&&(strlen($password)<6||$password!==$confirm)){
        $error='Password baru minimal 6 karakter dan konfirmasi harus sesuai.';
    }else{
        $fotoProfil='';
        if(!empty($_FILES['foto']['name'])){
            $allowed=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
            $info=@getimagesize($_FILES['foto']['tmp_name']);
            $mime=$info['mime']??($_FILES['foto']['type']??'');
            if(!isset($allowed[$mime])){$error='Foto profil harus berformat JPG, PNG, atau WEBP.';}
            elseif($_FILES['foto']['size']>3*1024*1024){$error='Ukuran foto profil maksimal 3 MB.';}
            else{
                $dir=__DIR__.'/../uploads/profil';
                if(!is_dir($dir))mkdir($dir,0777,true);
                $fotoProfil='profil_'.$uid.'_'.uniqid('',true).'.'.$allowed[$mime];
                if(!move_uploaded_file($_FILES['foto']['tmp_name'],$dir.'/'.$fotoProfil))$error='Foto profil gagal diunggah.';
            }
        }
        if($error===''){
        $exists=$pdo->prepare("SELECT id FROM users WHERE email=? AND id<>?");
        $exists->execute([$email,$uid]);
        if($exists->fetch()){$error='Email sudah digunakan oleh akun lain.';}
        else{
            if($password===''){
                $stmt=$pdo->prepare("UPDATE users SET nama=?,nim=?,email=?,prodi=?,fakultas=?,telepon=?,foto_profil=COALESCE(NULLIF(?,''),foto_profil) WHERE id=?");
                $stmt->execute([$nama,$nim,$email,$prodi,$fakultas,$telepon,$fotoProfil,$uid]);
            }else{
                $stmt=$pdo->prepare("UPDATE users SET nama=?,nim=?,email=?,password=?,prodi=?,fakultas=?,telepon=?,foto_profil=COALESCE(NULLIF(?,''),foto_profil) WHERE id=?");
                $stmt->execute([$nama,$nim,$email,password_hash($password,PASSWORD_DEFAULT),$prodi,$fakultas,$telepon,$fotoProfil,$uid]);
                if(table_has_column($pdo,'users','wajib_ganti_password')){
                    $pdo->prepare("UPDATE users SET wajib_ganti_password=0 WHERE id=?")->execute([$uid]);
                    unset($_SESSION['force_password_change']);
                }
            }
            $_SESSION['user_name']=$nama;
            flash('success','Profil berhasil diperbarui.');
            redirect(base_url('pages/profil.php'));
        }
    }
}
}

$stmt=$pdo->prepare("SELECT * FROM users WHERE id=?");
$stmt->execute([$uid]);$user=$stmt->fetch();
require __DIR__.'/../includes/header.php';
?>
<nav class="navbar"><div class="container nav-inner"><a class="brand" href="<?=e(base_url('index.php'))?>"><span class="brand-mark"><i class="fa-solid fa-magnifying-glass"></i></span><span>Campus<span>Find</span></span></a><a class="btn btn-small" href="<?=e(base_url('logout.php'))?>">Logout</a></div></nav>
<main class="dashboard-layout">
<aside class="sidebar">
<h3><?=e($user['nama'])?></h3>
<?php if(($_SESSION['user_role']??'')==='admin'):?>
<a href="<?=e(base_url('admin/dashboard.php'))?>"><i class="fa-solid fa-gauge"></i> Dashboard</a>
<a href="<?=e(base_url('admin/dashboard.php?page=laporan'))?>"><i class="fa-solid fa-file-lines"></i> Kelola Laporan</a>
<a href="<?=e(base_url('admin/dashboard.php?page=verifikasi'))?>"><i class="fa-solid fa-check"></i> Verifikasi Laporan</a>
<a href="<?=e(base_url('admin/dashboard.php?page=klaim'))?>"><i class="fa-solid fa-hand"></i> Kelola Klaim</a>
<a href="<?=e(base_url('admin/kategori.php'))?>"><i class="fa-solid fa-tags"></i> Kategori Barang</a>
<a href="<?=e(base_url('admin/pengguna.php'))?>"><i class="fa-solid fa-users"></i> Kelola Pengguna</a>
<a href="<?=e(base_url('admin/dashboard.php?page=statistik'))?>"><i class="fa-solid fa-chart-column"></i> Statistik</a>
<a href="<?=e(base_url('admin/dashboard.php?page=riwayat'))?>"><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Aktivitas</a>
<?php else:?>
<a href="<?=e(base_url('pages/dashboard.php'))?>"><i class="fa-solid fa-gauge"></i> Dashboard</a>
<a href="<?=e(base_url('pages/dashboard.php?page=buat-laporan'))?>"><i class="fa-solid fa-plus"></i> Buat Laporan</a>
<a href="<?=e(base_url('pages/dashboard.php?page=cari-barang'))?>"><i class="fa-solid fa-magnifying-glass"></i> Cari Barang</a>
<a href="<?=e(base_url('pages/dashboard.php?page=klaim'))?>"><i class="fa-solid fa-hand"></i> Klaim Barang</a>
<a href="<?=e(base_url('pages/dashboard.php?page=riwayat'))?>"><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Aktivitas</a>
<?php endif;?>
<a class="active" href="<?=e(base_url('pages/profil.php'))?>"><i class="fa-solid fa-user"></i> Profil Saya</a>
</aside>
<section class="dashboard-main">
<h1>Profil <?=e(($_SESSION['user_role']??'')==='admin'?'Admin':'Saya')?></h1>
<?php if($message=flash('success')):?><div class="alert alert-success"><?=e($message)?></div><?php endif;?>
<?php if($error):?><div class="alert alert-error"><?=e($error)?></div><?php endif;?>
<form class="contact-card" method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
<?php if(table_has_column($pdo,'users','foto_profil')):?><div class="form-group"><label>Foto Profil</label><?php if(!empty($user['foto_profil'])):?><img src="<?=e(base_url('uploads/profil/'.$user['foto_profil']))?>" alt="Foto profil" style="width:96px;height:96px;border-radius:18px;object-fit:cover;display:block;margin-bottom:10px"><?php endif;?><input class="form-control" type="file" name="foto" accept=".jpg,.jpeg,.png,.webp"></div><?php endif;?>
<div class="form-grid"><div class="form-group"><label>Nama Lengkap</label><input class="form-control" name="nama" value="<?=e($user['nama'])?>" required></div><div class="form-group"><label>NIM / Identitas</label><input class="form-control" name="nim" value="<?=e($user['nim']??'')?>"></div></div>
<div class="form-group"><label>Email</label><input class="form-control" type="email" name="email" value="<?=e($user['email'])?>" required></div>
<div class="form-grid"><div class="form-group"><label>Program Studi</label><input class="form-control" name="prodi" value="<?=e($user['prodi']??'')?>"></div><div class="form-group"><label>Fakultas</label><input class="form-control" name="fakultas" value="<?=e($user['fakultas']??'')?>"></div></div>
<div class="form-group"><label>Nomor Telepon</label><input class="form-control" name="telepon" value="<?=e($user['telepon']??'')?>"></div>
<div class="form-grid"><div class="form-group"><label>Password Baru</label><input class="form-control" type="password" name="password"></div><div class="form-group"><label>Konfirmasi Password</label><input class="form-control" type="password" name="confirm_password"></div></div>
<div class="profile-meta"><span><strong>Role:</strong> <?=e($user['role'])?></span><span><strong>Terdaftar:</strong> <?=e(date('d M Y',strtotime($user['created_at'])))?></span></div>
<button class="btn">Simpan Profil</button>
</form>
</section></main>
<?php require __DIR__.'/../includes/footer.php'; ?>
