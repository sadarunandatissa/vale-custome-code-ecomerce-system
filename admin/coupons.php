<?php require '../includes/db.php'; require_perm('promotions');
if(isset($_POST['code'])){ $pdo->prepare('INSERT INTO coupons(code,type,value,expires_at) VALUES(?,?,?,?)')->execute([strtoupper(trim($_POST['code'])),$_POST['type'],(float)$_POST['value'],$_POST['expires']?:null]); audit($pdo,'create','coupon',$pdo->lastInsertId()); header('Location: coupons.php'); exit; }
if(isset($_GET['toggle'])){ $pdo->prepare('UPDATE coupons SET is_active=1-is_active WHERE coupon_id=?')->execute([(int)$_GET['toggle']]); header('Location: coupons.php'); exit; }
if(isset($_GET['del'])){ try{ $pdo->prepare('DELETE FROM coupons WHERE coupon_id=?')->execute([(int)$_GET['del']]); }catch(Exception $x){} header('Location: coupons.php'); exit; }
$cs=$pdo->query('SELECT * FROM coupons ORDER BY coupon_id DESC')->fetchAll(); include '_head.php'; ?>
<h4 class="mb-3">Coupons and flash sales</h4>
<form method="post" class="row g-2 mb-4"><div class="col-md-3"><input name="code" class="form-control" placeholder="CODE" required></div>
<div class="col-md-3"><select name="type" class="form-select"><option value="percent">Percent off</option><option value="fixed">Fixed amount</option><option value="free_shipping">Free shipping</option></select></div>
<div class="col-md-2"><input name="value" type="number" step="0.01" class="form-control" placeholder="Value"></div>
<div class="col-md-2"><input name="expires" type="date" class="form-control" title="Expiry (set a short window for a flash sale)"></div>
<div class="col-md-2"><button class="btn btn-dark w-100"><i class="bi bi-plus-lg"></i> Add</button></div></form>
<table class="table bg-white"><?php foreach($cs as $c): ?><tr><td><b><?=e($c['code'])?></b></td><td><?=e($c['type'])?> <?=e($c['value'])?></td><td><?=e($c['expires_at']?:'No expiry')?></td>
<td><a href="?toggle=<?=$c['coupon_id']?>" class="badge bg-<?=$c['is_active']?'success':'secondary'?> text-decoration-none"><?=$c['is_active']?'Active':'Off'?></a></td>
<td><a class="text-danger" href="?del=<?=$c['coupon_id']?>"><i class="bi bi-trash"></i></a></td></tr><?php endforeach;?></table></div></body></html>
