<?php
session_start(); require_once __DIR__.'/config.php';
$pdo = new PDO('mysql:host=localhost;dbname=vale;charset=utf8mb4','root','',
  [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function money($n){ return CURRENCY_LABEL.' '.number_format($n,2); }
function is_admin(){ return isset($_SESSION['uid']) && ($_SESSION['role'] ?? 'customer') !== 'customer'; } // any staff role
function require_admin(){
 global $pdo;
 if(!isset($_SESSION['uid'])){ header('Location: ../login.php'); exit; }
 $s=$pdo->prepare('SELECT r.role_name,u.is_suspended FROM users u JOIN roles r USING(role_id) WHERE u.user_id=?');
 $s->execute([$_SESSION['uid']]); $account=$s->fetch();
 if(!$account || $account['is_suspended']){
  $_SESSION=[]; session_destroy(); header('Location: ../login.php'); exit;
 }
 $_SESSION['role']=$account['role_name'];
}
function can($p){ global $pdo; if(!is_admin()) return false; if($_SESSION['role']==='admin') return true; static $c=null;
 if($c===null){ $s=$pdo->prepare('SELECT permission FROM role_permissions rp JOIN roles r USING(role_id) WHERE r.role_name=?'); $s->execute([$_SESSION['role']]); $c=$s->fetchAll(PDO::FETCH_COLUMN); } return in_array($p,$c); }
function require_perm($p){ require_admin(); if(!can($p)) die('Access denied for your role.'); }
function audit($pdo,$action,$entity,$id){ $pdo->prepare('INSERT INTO audit_logs(user_id,action,entity,entity_id) VALUES(?,?,?,?)')->execute([$_SESSION['uid'],$action,$entity,$id]); }
function social_login($pdo,$prov,$uid,$email,$name){
 $s=$pdo->prepare('SELECT user_id FROM oauth_accounts WHERE provider=? AND provider_uid=?'); $s->execute([$prov,$uid]); $id=$s->fetchColumn();
 if(!$id){ $u=$pdo->prepare('SELECT user_id FROM users WHERE email=?'); $u->execute([$email]); $id=$u->fetchColumn();
  if(!$id){ $pdo->prepare('INSERT INTO users(name,email,role_id) VALUES(?,?,1)')->execute([$name,$email]); $id=$pdo->lastInsertId(); }
  $pdo->prepare('INSERT INTO oauth_accounts(user_id,provider,provider_uid) VALUES(?,?,?)')->execute([$id,$prov,$uid]); }
 $r=$pdo->prepare('SELECT r.role_name,u.is_suspended FROM users u JOIN roles r USING(role_id) WHERE user_id=?'); $r->execute([$id]); $r=$r->fetch();
 if($r['is_suspended']) die('Account suspended.');
 session_regenerate_id(true); $_SESSION['uid']=$id; $_SESSION['role']=$r['role_name']; header('Location: index.php'); exit; }
