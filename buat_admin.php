<?php
require_once __DIR__ . '/config/database.php';

$nama     = 'Administrator CampusFind';
$email    = 'admin@campusfind.id';
$password = 'admin12345';
$hash     = password_hash($password, PASSWORD_DEFAULT);

$columns = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);

$fields = ['nama' => $nama, 'email' => $email, 'password' => $hash, 'role' => 'admin'];
if (in_array('status', $columns, true)) {
    $fields['status'] = 'Aktif';
}
if (in_array('wajib_ganti_password', $columns, true)) {
    $fields['wajib_ganti_password'] = 0;
}

$check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$check->execute([$email]);

if ($check->fetch()) {
    $set = [];
    foreach ($fields as $col => $val) {
        if ($col !== 'email') $set[] = "$col = :$col";
    }
    $sql = "UPDATE users SET " . implode(', ', $set) . " WHERE email = :email";
    $pdo->prepare($sql)->execute($fields);
} else {
    $cols = implode(', ', array_keys($fields));
    $vals = ':' . implode(', :', array_keys($fields));
    $sql = "INSERT INTO users ($cols) VALUES ($vals)";
    $pdo->prepare($sql)->execute($fields);
}

echo "Berhasil! Silakan login dengan:<br>";
echo "Email: <b>{$email}</b><br>";
echo "Password: <b>{$password}</b><br><br>";
echo "<a href='pages/login.php'>Ke Halaman Login</a>";