<?php require 'includes/header.php';
$id=(int)($_GET['id']??0);
$p=$pdo->prepare('SELECT * FROM products WHERE product_id=? AND is_archived=0'); $p->execute([$id]); $p=$p->fetch(); if(!$p){echo 'Not found';exit;}
if($_SERVER['REQUEST_METHOD']==='POST'){ $v=(int)$_POST['variant']; $q=max(1,(int)$_POST['qty']);
 $_SESSION['cart'][$v]=($_SESSION['cart'][$v]??0)+$q; header('Location: cart.php'); exit; }
$vs=$pdo->prepare('SELECT v.variant_id,v.stock_qty,c.color_name,s.size_label FROM product_variants v JOIN colors c USING(color_id) JOIN sizes s USING(size_id) WHERE product_id=?');
$vs->execute([$id]); $vs=$vs->fetchAll();
$imgs=$pdo->prepare('SELECT url FROM product_images WHERE product_id=? ORDER BY sort_order'); $imgs->execute([$id]); $imgs=$imgs->fetchAll();
$rv=$pdo->prepare('SELECT r.*,u.name FROM reviews r JOIN users u USING(user_id) WHERE product_id=? ORDER BY created_at DESC'); $rv->execute([$id]); $rv=$rv->fetchAll();
?>
<div class="row g-5"><div class="col-md-6"><img class="w-100" src="<?=e($imgs[0]['url']??'https://placehold.co/600x800?text=VALE')?>"></div>
<div class="col-md-6"><h2><?=e($p['title'])?></h2>
<h4><?=money($p['sale_price']?:$p['price'])?> <?php if($p['sale_price']): ?><del class="text-muted fs-6"><?=money($p['price'])?></del><?php endif;?></h4>
<p class="text-muted"><?=nl2br(e($p['description']))?></p>
<form method="post"><label class="form-label">Color / Size</label>
<select name="variant" class="form-select mb-3" required><?php foreach($vs as $v): ?>
<option value="<?=$v['variant_id']?>" <?=$v['stock_qty']<=0?'disabled':''?>><?=e($v['color_name'].' / '.$v['size_label'])?> <?=$v['stock_qty']<=0?'(Out of Stock)':''?></option><?php endforeach;?></select>
<input type="number" name="qty" value="1" min="1" class="form-control mb-3" style="max-width:120px">
<button class="btn btn-dark"><i class="bi bi-bag-plus"></i> Add to Cart</button></form>
<hr><h5>Reviews</h5><?php foreach($rv as $r): ?><div class="mb-2"><strong><?=e($r['name'])?></strong>
<span class="text-warning"><?=str_repeat('<i class="bi bi-star-fill"></i>',$r['rating'])?></span><div><?=e($r['comment'])?></div></div><?php endforeach; if(!$rv) echo '<p class="text-muted">No reviews yet.</p>';?>
</div></div><?php require 'includes/footer.php'; ?>
