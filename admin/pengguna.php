<?php
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../includes/auth-check.php';
require_admin();
$pageTitle='Kelola Pengguna - CampusFind';

if($_SERVER['REQUEST_METHOD']==='POST'){
    require_csrf();
    $id=(int)($_POST['id']??0);
    $action=$_POST['action']??'';
    if($id>0 && $id!==(int)$_SESSION['user_id']){
        if($action==='role'){
            $role=$_POST['role']??'user';
            if(in_array($role,['user','admin'],true)){
                $pdo->prepare("UPDATE users SET role=? WHERE id=?")->execute([$role,$id]);
                flash('success','Peran pengguna diperbarui.');
            }
        }elseif($action==='status' && table_has_column($pdo,'users','status')){
            $status=$_POST['status']??'Aktif';
            if(in_array($status,['Aktif','Nonaktif'],true)){
                $pdo->prepare("UPDATE users SET status=? WHERE id=?")->execute([$status,$id]);
                flash('success','Status akun diperbarui.');
            }
        }
    }
    redirect(base_url('admin/pengguna.php'));
}
$users=$pdo->query("SELECT id,nama,nim,email,role,created_at".(table_has_column($pdo,'users','status')?",status":"")." FROM users ORDER BY created_at DESC")->fetchAll();
require __DIR__.'/../includes/header.php';require __DIR__.'/../includes/navbar.php';
?>
<section class="page-header"><div class="container"><h1>Kelola Pengguna</h1></div></section>
<main class="section"><div class="container">
<?php if($message=flash('success')):?><div class="alert alert-success"><?=e($message)?></div><?php endif;?>
<div class="table-wrap"><table class="table"><thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th>Status</th></tr></thead><tbody>
<?php foreach($users as$user):?><tr><td><?=e($user['nama'])?></td><td><?=e($user['email'])?></td><td><?php if($user['id']!=(int)$_SESSION['user_id']):?><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="role"><input type="hidden" name="id" value="<?=$user['id']?>"><select name="role" class="form-control"><option value="user" <?=$user['role']==='user'?'selected':''?>>User</option><option value="admin" <?=$user['role']==='admin'?'selected':''?>>Admin</option></select><button class="btn btn-small">Simpan</button></form><?php else:?><?=e($user['role'])?><?php endif;?></td><td><?php if(isset($user['status'])&&$user['id']!=(int)$_SESSION['user_id']):?><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?=$user['id']?>"><select name="status" class="form-control"><option <?=($user['status']??'Aktif')==='Aktif'?'selected':''?>>Aktif</option><option <?=($user['status']??'Aktif')==='Nonaktif'?'selected':''?>>Nonaktif</option></select><button class="btn btn-small">Simpan</button></form><?php else:?><?=e($user['status']??'Aktif')?><?php endif;?></td></tr><?php endforeach;?>
</tbody></table></div>
</div></main><?php require __DIR__.'/../includes/footer.php'; ?>
