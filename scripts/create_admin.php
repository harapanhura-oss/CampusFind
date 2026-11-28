<?php
if(PHP_SAPI!=='cli'){
    http_response_code(403);
    exit('Script ini hanya dapat dijalankan melalui PHP CLI.');
}

require_once __DIR__.'/../config/database.php';

$email=getenv('CAMPUSFIND_ADMIN_EMAIL') ?: '';
$password=getenv('CAMPUSFIND_ADMIN_PASSWORD') ?: '';
$name=getenv('CAMPUSFIND_ADMIN_NAME') ?: 'Administrator CampusFind';

if($email==='') echo "Masukkan email admin: ";
if($email==='') $email=trim(fgets(STDIN));
if($password==='') echo "Masukkan password admin baru (minimal 8 karakter): ";
if($password==='') $password=trim(fgets(STDIN));

if(!filter_var($email,FILTER_VALIDATE_EMAIL)){
    fwrite(STDERR,"Email admin tidak valid.\n");exit(1);
}
if(strlen($password)<8){
    fwrite(STDERR,"Password admin minimal 8 karakter.\n");exit(1);
}

$check=$pdo->prepare("SELECT id FROM users WHERE email=?");
$check->execute([$email]);
if($check->fetch()){
    $pdo->prepare("UPDATE users SET role='admin',wajib_ganti_password=1 WHERE email=?")->execute([$email]);
    echo "Akun admin sudah tersedia atau diperbarui menjadi admin: {$email}\n";
    exit(0);
}

$hash=password_hash($password,PASSWORD_DEFAULT);
$columns=$pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
if(in_array('nim',$columns,true)){
    $stmt=$pdo->prepare("INSERT INTO users (nama,nim,email,password,role,wajib_ganti_password) VALUES (?,NULL,?,?,'admin',1)");
    $stmt->execute([$name,$email,$hash]);
}else{
    $stmt=$pdo->prepare("INSERT INTO users (nama,email,password,role) VALUES (?,?,?,'admin')");
    $stmt->execute([$name,$email,$hash]);
}

echo "Akun admin berhasil dibuat: {$email}\n";
echo "Wajib mengganti password setelah login pertama.\n";
