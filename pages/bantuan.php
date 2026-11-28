<?php
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../includes/auth-check.php';
$pageTitle='Bantuan - CampusFind';require __DIR__.'/../includes/header.php';require __DIR__.'/../includes/navbar.php';
$message='';
if($_SERVER['REQUEST_METHOD']==='POST'){
require_csrf();
$nama=trim($_POST['nama']??'');$email=trim($_POST['email']??'');$pesan=trim($_POST['pesan']??'');
if(!$nama||!filter_var($email,FILTER_VALIDATE_EMAIL)||!$pesan)$message='Nama, email, dan pesan wajib diisi.';
else{$stmt=$pdo->prepare("INSERT INTO pesan_bantuan (nama,email,pesan) VALUES (?,?,?)");$stmt->execute([$nama,$email,$pesan]);$message='Pesan Anda berhasil dikirim.';}
}
$faqs=[
'Bagaimana cara melaporkan barang hilang?'=>'Masuk ke akun Anda, buka halaman Laporan, pilih Barang Hilang, lalu lengkapi formulir.',
'Bagaimana cara mencari barang?'=>'Gunakan halaman Cari Barang lalu masukkan kata kunci atau filter kategori, status, lokasi, dan tanggal.',
'Bagaimana cara melaporkan barang yang ditemukan?'=>'Masuk ke akun, buka Laporan, pilih Barang Ditemukan, dan unggah informasi serta foto barang.',
'Bagaimana cara menghubungi pemilik barang?'=>'Gunakan informasi kontak atau mekanisme klaim pada halaman detail barang.',
'Bagaimana proses pengambilan barang?'=>'Koordinasikan penyerahan dengan petugas atau pelapor setelah klaim disetujui.',
'Bagaimana jika barang yang dilaporkan sudah ditemukan?'=>'Buka laporan Anda dan ubah status menjadi Selesai jika sudah dikonfirmasi administrator.',
'Bagaimana cara mengubah informasi laporan?'=>'Pengguna dapat mengedit laporan miliknya dari dashboard selama laporan belum diproses.'
];
?>
<section class="page-header"><div class="container"><h1>Pusat Bantuan</h1><p>Temukan jawaban atau kirimkan pertanyaan kepada pengelola.</p></div></section>
<<<<<<< HEAD
<main class="section"><div class="container"><div class="detail-grid"><div><h2>FAQ</h2><?php foreach($faqs as$q=>$a):?><div class="faq-item <?=$q===array_key_first($faqs)?'open':''?>"><button class="faq-question" type="button"><?=e($q)?><i class="fa-solid fa-chevron-down"></i></button><div class="faq-answer"><?=e($a)?></div></div><?php endforeach;?></div><div><div class="contact-card"><h2>Kontak Pengelola</h2><p><i class="fa-solid fa-envelope"></i> bantuan@campusfind.id</p><p><i class="fa-solid fa-phone"></i> (021) 555-0144</p><p><i class="fa-solid fa-location-dot"></i> Gedung Kemahasiswaan Kampus</p></div><form class="contact-card help-form" method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><h3>Kirim Pesan</h3><?php if($message):?><div class="alert alert-success"><?=e($message)?></div><?php endif;?><div class="form-group"><label>Nama</label><input class="form-control" name="nama" required></div><div class="form-group"><label>Email</label><input class="form-control" type="email" name="email" required></div><div class="form-group"><label>Pesan</label><textarea class="form-control" name="pesan" rows="4" required></textarea></div><button class="btn btn-purple">Kirim Pesan</button></form></div></div></div></main><?php require __DIR__.'/../includes/footer.php'; ?>
=======
<main class="section"><div class="container"><div class="detail-grid"><div><h2>FAQ</h2><?php foreach($faqs as$q=>$a):?><div class="faq-item <?=$q===array_key_first($faqs)?'open':''?>"><button class="faq-question" type="button"><?=e($q)?><i class="fa-solid fa-chevron-down"></i></button><div class="faq-answer"><?=e($a)?></div></div><?php endforeach;?></div><div><div class="contact-card"><h2>Kontak Pengelola</h2><p><i class="fa-solid fa-envelope"></i> bantuan@campusfind.id</p><p><i class="fa-solid fa-phone"></i> (021) 555-0144</p><p><i class="fa-solid fa-location-dot"></i> Gedung Kemahasiswaan Kampus</p></div><form class="contact-card help-form" method="post"><h3>Kirim Pesan</h3><?php if($message):?><div class="alert alert-success"><?=e($message)?></div><?php endif;?><div class="form-group"><label>Nama</label><input class="form-control" name="nama" required></div><div class="form-group"><label>Email</label><input class="form-control" type="email" name="email" required></div><div class="form-group"><label>Pesan</label><textarea class="form-control" name="pesan" rows="4" required></textarea></div><button class="btn btn-purple">Kirim Pesan</button></form></div></div></div></main><?php require __DIR__.'/../includes/footer.php'; ?>
>>>>>>> dac819d9c4ad5e88e3da0030c7e9c74ac508295b
