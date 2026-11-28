<?php require 'includes/header.php'; require 'includes/pricing.php'; require 'includes/pay.php';
if(empty($_SESSION['cart'])){ header('Location: cart.php'); exit; }
$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  $pdo->beginTransaction(); $t=cart_totals($pdo,trim($_POST['country']));
  $pdo->prepare('INSERT INTO addresses(user_id,full_name,phone,line1,city,postal_code,country) VALUES(?,?,?,?,?,?,?)')
   ->execute([$_SESSION['uid']??null,$_POST['full_name'],$_POST['phone'],$_POST['line1'],$_POST['city'],$_POST['postal'],$_POST['country']]);
  $aid=$pdo->lastInsertId();
  foreach($t['items'] as $i){ $r=$pdo->prepare('SELECT stock_qty FROM product_variants WHERE variant_id=? FOR UPDATE'); $r->execute([$i['variant_id']]);
   if($r->fetchColumn()<$i['qty']) throw new Exception($i['title'].' is out of stock.'); }
  $pdo->prepare('INSERT INTO orders(user_id,guest_email,address_id,coupon_id,discount_amount,shipping_fee,tax_amount) VALUES(?,?,?,?,?,?,?)')
   ->execute([$_SESSION['uid']??null,$_POST['email'],$aid,$t['coupon_id'],$t['disc'],$t['ship'],$t['tax']]);
  $oid=$pdo->lastInsertId();
  foreach($t['items'] as $i){ $pdo->prepare('INSERT INTO order_items VALUES(?,?,?,?)')->execute([$oid,$i['variant_id'],$i['qty'],$i['price']]);
   $pdo->prepare('UPDATE product_variants SET stock_qty=stock_qty-? WHERE variant_id=?')->execute([$i['qty'],$i['variant_id']]); }
  $mid=(int)$_POST['method']; $pdo->prepare('INSERT INTO payments(order_id,method_id,amount) VALUES(?,?,?)')->execute([$oid,$mid,$t['total']]);
  $pdo->commit();
  $mn=$pdo->query("SELECT method_name FROM payment_methods WHERE method_id=$mid")->fetchColumn(); $url=null; $online=false;
  if(stripos($mn,'stripe')!==false){ $online=true;
   $s=stripe('checkout/sessions',['mode'=>'payment','client_reference_id'=>$oid,'customer_email'=>$_POST['email'],
    'success_url'=>BASE_URL."/pay_return.php?m=stripe&order=$oid&sid={CHECKOUT_SESSION_ID}",'cancel_url'=>BASE_URL."/pay_return.php?m=cancel&order=$oid",
    'line_items[0][quantity]'=>1,'line_items[0][price_data][currency]'=>CURRENCY,'line_items[0][price_data][unit_amount]'=>round($t['total']*100),
    'line_items[0][price_data][product_data][name]'=>"VALE order #$oid"]); $url=$s['url']??null; }
  elseif(stripos($mn,'paypal')!==false){ $online=true;
   $r=paypal('/v2/checkout/orders',['intent'=>'CAPTURE','purchase_units'=>[['amount'=>['currency_code'=>strtoupper(CURRENCY),'value'=>number_format($t['total'],2,'.','')]]],
    'application_context'=>['return_url'=>BASE_URL."/pay_return.php?m=paypal&order=$oid",'cancel_url'=>BASE_URL."/pay_return.php?m=cancel&order=$oid"]]);
   foreach($r['links']??[] as $l) if($l['rel']==='approve') $url=$l['href'];
   if($url) $pdo->prepare('UPDATE payments SET gateway_ref=? WHERE order_id=?')->execute([$r['id'],$oid]); }
  if($online && !$url){ cancel_order($pdo,$oid); throw new Exception('Payment provider unavailable. Check API keys in includes/config.php.'); }
  unset($_SESSION['cart'],$_SESSION['coupon']); $_SESSION['pending_order']=$oid;
  if($url){ header('Location: '.$url); exit; }
  send_mail($_POST['email'],"VALE order #$oid received","Order #$oid placed (Cash on Delivery). Total ".money($t['total']).".\nTrack: ".BASE_URL.'/track.php');
  echo '<div class="alert alert-success mt-4"><i class="bi bi-check-circle"></i> Order #'.$oid.' placed. Track it with your order ID and email.</div>'; require 'includes/footer.php'; exit;
 }catch(Exception $ex){ if($pdo->inTransaction()) $pdo->rollBack(); $err=$ex->getMessage(); } }
$methods=$pdo->query('SELECT * FROM payment_methods WHERE is_enabled=1')->fetchAll(); $t=cart_totals($pdo); ?>
<h3 class="mb-3"><i class="bi bi-credit-card"></i> Checkout</h3><?php if($err) echo '<div class="alert alert-danger">'.e($err).'</div>'; ?>
<p class="text-muted">Items <?=money($t['sub'])?><?=$t['disc']?' - discount '.money($t['disc']):''?>. Shipping and tax are finalized from your country.</p>
<form method="post" class="row g-2" style="max-width:600px">
<div class="col-12"><input name="email" type="email" class="form-control" placeholder="Email" required></div>
<div class="col-6"><input name="full_name" class="form-control" placeholder="Full name" required></div>
<div class="col-6"><input name="phone" class="form-control" placeholder="Phone" required></div>
<div class="col-12"><input name="line1" class="form-control" placeholder="Address" required></div>
<div class="col-4"><input name="city" class="form-control" placeholder="City" required></div>
<div class="col-4"><input name="postal" class="form-control" placeholder="Postal code" required></div>
<div class="col-4"><input name="country" class="form-control" placeholder="Country" required></div>
<div class="col-12"><select name="method" class="form-select"><?php foreach($methods as $m) echo '<option value="'.$m['method_id'].'">'.e($m['method_name']).'</option>';?></select></div>
<div class="col-12"><button class="btn btn-dark w-100"><i class="bi bi-lock"></i> Place order</button></div></form>
<?php require 'includes/footer.php'; ?>
