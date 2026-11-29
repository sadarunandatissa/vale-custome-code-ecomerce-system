<?php require_once 'includes/db.php'; $err='';
if($_SERVER['REQUEST_METHOD']==='POST'){ $s=$pdo->prepare('SELECT u.*,r.role_name FROM users u JOIN roles r USING(role_id) WHERE email=?'); $s->execute([trim($_POST['email'])]); $u=$s->fetch();
 if($u && !$u['is_suspended'] && $u['password_hash'] && password_verify($_POST['password'],$u['password_hash'])){
  session_regenerate_id(true); $_SESSION['uid']=$u['user_id']; $_SESSION['role']=$u['role_name']; header('Location: '.($u['role_name']=='customer'?'index.php':($u['role_name']=='admin'?'admin/index.php':'admin/orders.php'))); exit; }
 $err='Invalid credentials or suspended account.'; } ?>
<?php require 'includes/header.php'; ?>
<div class="mx-auto" style="max-width:380px"><h3>Sign in</h3><?php if($err) echo '<div class="alert alert-danger">'.e($err).'</div>'; ?>
<form method="post"><input name="email" type="email" class="form-control mb-2" placeholder="Email" required>
<input name="password" type="password" class="form-control mb-3" placeholder="Password" required>
<button class="btn btn-dark w-100 mb-2">Sign in</button></form>
<?php include 'includes/social.php'; ?>
<a href="register.php">Create an account</a> | <a href="checkout.php">Guest checkout</a></div><?php require 'includes/footer.php'; ?>
