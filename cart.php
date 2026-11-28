<?php require 'includes/header.php'; require 'includes/pricing.php'; $msg='';
if(isset($_GET['remove'])) unset($_SESSION['cart'][(int)$_GET['remove']]);
if($_SERVER['REQUEST_METHOD']==='POST'){
 foreach($_POST['qty']??[] as $vid=>$q){ if((int)$q>0) $_SESSION['cart'][(int)$vid]=(int)$q; else unset($_SESSION['cart'][(int)$vid]); }
 if(isset($_POST['code'])){ $c=trim($_POST['code']); unset($_SESSION['coupon']); if($c!==''){ if(find_coupon($pdo,$c)) $_SESSION['coupon']=$c; else $msg='Invalid or expired code.'; } } }
$t=cart_totals($pdo); ?>
<h3 class="mb-4"><i class="bi bi-bag"></i> Your Cart</h3>
<?php if(!$t['items']): ?><p class="text-muted">Your cart is empty.</p><?php else: ?>
<form method="post"><table class="table align-middle"><tr><th>Item</th><th>Price</th><th style="width:110px">Qty</th><th>Total</th><th></th></tr>
<?php foreach($t['items'] as $i): ?>
<tr><td><?=e($i['title'])?><div class="small text-muted"><?=e($i['color_name'].' / '.$i['size_label'])?></div></td><td><?=money($i['price'])?></td>
<td><input type="number" name="qty[<?=$i['variant_id']?>]" value="<?=$i['qty']?>" min="0" class="form-control form-control-sm"></td>
<td><?=money($i['price']*$i['qty'])?></td><td><a class="text-danger" href="?remove=<?=$i['variant_id']?>"><i class="bi bi-trash"></i></a></td></tr><?php endforeach;?></table>
<div class="row"><div class="col-md-5"><div class="input-group"><span class="input-group-text"><i class="bi bi-tag"></i></span>
<input name="code" value="<?=e($_SESSION['coupon']??'')?>" class="form-control" placeholder="Discount code"><button class="btn btn-outline-dark">Apply</button></div>
<?php if($msg) echo '<div class="text-danger small mt-1">'.e($msg).'</div>'; ?></div>
<div class="col-md-7 text-end"><p>Subtotal: <?=money($t['sub'])?><br><?php if($t['disc']) echo 'Discount: -'.money($t['disc']).'<br>'; ?>
Shipping estimate: <?=money($t['ship'])?><br>Tax estimate: <?=money($t['tax'])?><br><strong>Total: <?=money($t['total'])?></strong></p>
<button class="btn btn-outline-dark"><i class="bi bi-arrow-repeat"></i> Update</button>
<a href="checkout.php" class="btn btn-dark"><i class="bi bi-credit-card"></i> Checkout</a></div></div></form><?php endif; require 'includes/footer.php'; ?>
