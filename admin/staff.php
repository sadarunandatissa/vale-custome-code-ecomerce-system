<?php require '../includes/db.php'; require_perm('staff'); $perms=['reports','products','orders','promotions','content','settings','staff']; $msg='';
if(isset($_POST['new_role'])){ $pdo->prepare('INSERT IGNORE INTO roles(role_name) VALUES(?)')->execute([strtolower(trim($_POST['new_role']))]); header('Location: staff.php'); exit; }
if(isset($_POST['save_perms'])){ $rid=(int)$_POST['role_id']; $pdo->prepare('DELETE FROM role_permissions WHERE role_id=?')->execute([$rid]);
 foreach($_POST['p']??[] as $p) if(in_array($p,$perms)) $pdo->prepare('INSERT INTO role_permissions VALUES(?,?)')->execute([$rid,$p]); audit($pdo,'save permissions','role',$rid); header('Location: staff.php'); exit; }
if(isset($_POST['s_email'])){ if(strlen($_POST['s_pass'])<8) $msg='Password needs 8+ characters.'; else{ try{
 $pdo->prepare('INSERT INTO users(name,email,password_hash,role_id) VALUES(?,?,?,?)')->execute([$_POST['s_name'],trim($_POST['s_email']),password_hash($_POST['s_pass'],PASSWORD_DEFAULT),(int)$_POST['s_role']]); audit($pdo,'create staff','user',$pdo->lastInsertId()); header('Location: staff.php'); exit;
 }catch(Exception $x){ $msg='Email already exists.'; } } }
$roles=$pdo->query("SELECT * FROM roles WHERE role_name NOT IN ('customer','admin')")->fetchAll(); $allroles=$pdo->query("SELECT * FROM roles WHERE role_name<>'customer'")->fetchAll();
$staff=$pdo->query("SELECT u.name,u.email,r.role_name FROM users u JOIN roles r USING(role_id) WHERE r.role_name<>'customer'")->fetchAll();
$logs=$pdo->query('SELECT l.*,u.name FROM audit_logs l JOIN users u USING(user_id) ORDER BY log_id DESC LIMIT 25')->fetchAll(); include '_head.php'; ?>
<?php if($msg) echo '<div class="alert alert-warning">'.e($msg).'</div>'; ?><h4>Staff accounts</h4>
<form method="post" class="row g-2 mb-3"><div class="col-md-3"><input name="s_name" class="form-control" placeholder="Name" required></div><div class="col-md-3"><input name="s_email" type="email" class="form-control" placeholder="Email" required></div>
<div class="col-md-2"><input name="s_pass" type="password" class="form-control" placeholder="Password" required></div><div class="col-md-2"><select name="s_role" class="form-select"><?php foreach($allroles as $r) echo '<option value="'.$r['role_id'].'">'.e($r['role_name']).'</option>';?></select></div>
<div class="col-md-2"><button class="btn btn-dark w-100"><i class="bi bi-person-plus"></i> Add</button></div></form>
<table class="table bg-white mb-4"><?php foreach($staff as $s) echo '<tr><td>'.e($s['name']).'</td><td>'.e($s['email']).'</td><td><span class="badge bg-dark">'.e($s['role_name']).'</span></td></tr>';?></table>
<h4>Role permissions <small class="text-muted fs-6">(admin always has everything)</small></h4>
<?php foreach($roles as $r): $have=$pdo->prepare('SELECT permission FROM role_permissions WHERE role_id=?'); $have->execute([$r['role_id']]); $have=$have->fetchAll(PDO::FETCH_COLUMN); ?>
<form method="post" class="card p-3 mb-2"><input type="hidden" name="save_perms" value="1"><input type="hidden" name="role_id" value="<?=$r['role_id']?>"><b class="mb-2"><?=e($r['role_name'])?></b><div>
<?php foreach($perms as $p) echo '<label class="me-3"><input type="checkbox" name="p[]" value="'.$p.'" '.(in_array($p,$have)?'checked':'').'> '.$p.'</label>'; ?></div><div><button class="btn btn-sm btn-dark mt-2">Save</button></div></form><?php endforeach; ?>
<form method="post" class="d-flex gap-2 my-3"><input name="new_role" class="form-control" style="max-width:240px" placeholder="New role name"><button class="btn btn-outline-dark">Create role</button></form>
<h4>Audit log</h4><table class="table table-sm bg-white"><?php foreach($logs as $l) echo '<tr><td>'.e($l['logged_at']).'</td><td>'.e($l['name']).'</td><td>'.e($l['action']).'</td><td>'.e($l['entity'].' #'.$l['entity_id']).'</td></tr>';?></table></div></body></html>
