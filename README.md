# CampusFind
Platform informasi interaktif yang membantu pencarian dan pengembalian barang hilang di sekitar area kampus.

## Menjalankan proyek
1. Jalankan Apache dan MySQL melalui XAMPP.
2. Buat database dan impor `database/campusfind.sql` melalui phpMyAdmin.
3. Letakkan folder project di `htdocs/CampusFind`.
4. Akses `http://localhost/CampusFind/`.

Konfigurasi database dapat diubah melalui environment variable atau langsung di `config/database.php`.

Untuk memperbarui database lama secara aman, impor
`database/migration_security_crud.sql` sekali setelah import database awal.

Seluruh halaman dilindungi login. Registrasi hanya membuat akun pengguna.

Buat akun administrator awal melalui PHP CLI setelah migration database dijalankan:

```bash
set CAMPUSFIND_ADMIN_EMAIL=admin@example.edu
set CAMPUSFIND_ADMIN_PASSWORD=PasswordKuatMinimal8Karakter
set CAMPUSFIND_ADMIN_NAME=Administrator CampusFind
php scripts/create_admin.php
```

Alternatif interaktif:

```bash
php scripts/create_admin.php
```

Script mencegah duplikasi dan mewajibkan pengguna admin mengganti password setelah login pertama.

Script seeder yang sama juga tersedia sebagai
`database/seed_admin.php` dan dapat dijalankan dengan:

```bash
php database/seed_admin.php
```

### Password reset dan "Ingat Saya"

Setelah membuat backup database, jalankan `database/migration_security_crud.sql`
untuk seluruh perubahan schema. Untuk hanya menerapkan tambahan foto profil dan
fitur login ini ke database yang sudah memakai migration utama, gunakan
`database/migration_login_security.sql`. Keduanya menambahkan tabel token reset,
batas permintaan reset, dan persistent-login token. Jalankan salah satu migration,
bukan keduanya. "Ingat Saya" menyimpan selector serta hash token di database;
password tidak disimpan pada cookie.

Untuk mengaktifkan reset email, atur environment:

```text
CAMPUSFIND_MAIL_FROM=no-reply@example.edu
CAMPUSFIND_APP_URL=https://campusfind.example.edu
```

PHP `mail()` harus dikonfigurasi untuk mengirim melalui SMTP/relay pada `php.ini`
atau layanan mail server. Untuk XAMPP Windows, atur `SMTP`, `smtp_port`, dan
`sendmail_from` pada `php.ini`, kemudian restart Apache. Tautan reset hanya
diaktifkan bila sender email valid; halaman selalu menampilkan respons netral
agar tidak mengungkapkan apakah alamat terdaftar.
