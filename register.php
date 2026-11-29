<?php require_once 'includes/db.php'; $err='';
if($_SERVER['REQUEST_METHOD']==='POST'){ $n=trim($_POST['name']); $m=trim($_POST['email']); $pw=$_POST['password'];
 if(strlen($pw)<8||!filter_var($m,FILTER_VALIDATE_EMAIL)||!$n) $err='Enter a name, valid email and a password of 8+ characters.';
 else{ $c=$pdo->prepare('SELECT 1 FROM users WHERE email=?'); $c->execute([$m]);
  if($c->fetch()) $err='Email already registered.';
  else{ $pdo->prepare('INSERT INTO users(name,email,password_hash,role_id) VALUES(?,?,?,1)')->execute([$n,$m,password_hash($pw,PASSWORD_DEFAULT)]);
   $_SESSION['uid']=$pdo->lastInsertId(); $_SESSION['role']='customer'; header('Location: index.php'); exit; } } } ?>
<?php require 'includes/header.php'; ?>
<div class="mx-auto" style="max-width:380px"><h3>Create account</h3><?php if($err) echo '<div class="alert alert-danger">'.e($err).'</div>'; ?>
<form method="post"><input name="name" class="form-control mb-2" placeholder="Full name" required>
<input name="email" type="email" class="form-control mb-2" placeholder="Email" required>
<input name="password" type="password" class="form-control mb-3" placeholder="Password" required>
<button class="btn btn-dark w-100 mb-2">Sign up</button></form>
<?php include 'includes/social.php'; ?>
<a href="login.php">Already have an account?</a></div><?php require 'includes/footer.php'; ?>
