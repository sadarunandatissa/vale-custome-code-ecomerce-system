<?php require '../includes/db.php'; require_perm('orders'); require '../includes/pay.php'; $msg='';
if(isset($_POST['status'])){ $oid=(int)$_POST['order_id']; $sid=(int)$_POST['status']; $trk=trim($_POST['tracking']);
 $pdo->prepare('UPDATE orders SET status_id=?,tracking_no=? WHERE order_id=?')->execute([$sid,$trk?:null,$oid]); audit($pdo,'status change','order',$oid);
 if(in_array($sid,[3,4])){ $to=$pdo->query("SELECT guest_email FROM orders WHERE order_id=$oid")->fetchColumn();
  send_mail($to,"VALE order #$oid update","Your order is now ".($sid==3?'shipped':'delivered').($trk?". Tracking no: $trk":'').".\nTrack: ".BASE_URL.'/track.php'); }
 header('Location: orders.php'); exit; }
if(isset($_POST['refund'])){ $oid=(int)$_POST['order_id']; $amt=round((float)$_POST['amount'],2);
 $p=$pdo->prepare('SELECT p.*,m.method_name,o.guest_email FROM payments p JOIN payment_methods m USING(method_id) JOIN orders o USING(order_id) WHERE p.order_id=?'); $p->execute([$oid]); $p=$p->fetch();
 $done=(float)$pdo->query('SELECT COALESCE(SUM(amount),0) FROM refunds WHERE payment_id='.(int)$p['payment_id'])->fetchColumn();
 if(!in_array($p['payment_status'],['paid','partial_refund'])||$amt<=0||$amt>$p['amount']-$done+0.001) $msg='Invalid refund amount or payment not paid.';
 else{ $ok=true;
  if(stripos($p['method_name'],'stripe')!==false){ $r=stripe('refunds',['payment_intent'=>$p['gateway_ref'],'amount'=>round($amt*100)]); $ok=isset($r['id']); }
  elseif(stripos($p['method_name'],'paypal')!==false){ $r=paypal('/v2/payments/captures/'.$p['gateway_ref'].'/refund',['amount'=>['value'=>number_format($amt,2,'.',''),'currency_code'=>strtoupper(CURRENCY)]]); $ok=isset($r['id']); }
  if(!$ok) $msg='Gateway refused the refund.';
  else{ $pdo->prepare('INSERT INTO refunds(payment_id,amount,reason) VALUES(?,?,?)')->execute([$p['payment_id'],$amt,$_POST['reason']]);
   $full=($done+$amt)>=$p['amount']-0.001; $pdo->prepare('UPDATE payments SET payment_status=? WHERE payment_id=?')->execute([$full?'refunded':'partial_refund',$p['payment_id']]);
   if($full) $pdo->prepare('UPDATE orders SET status_id=5 WHERE order_id=?')->execute([$oid]);
   audit($pdo,'refund '.$amt,'order',$oid); send_mail($p['guest_email'],"VALE refund for order #$oid","We refunded ".money($amt)." to your original payment method."); $msg='Refund issued.'; } } }
$rows=$pdo->query("SELECT o.order_id,o.status_id,o.tracking_no,a.full_name,p.amount,p.payment_status,m.method_name FROM orders o JOIN addresses a USING(address_id) JOIN payments p USING(order_id) JOIN payment_methods m USING(method_id) ORDER BY o.order_id DESC LIMIT 50")->fetchAll();
$sts=$pdo->query('SELECT * FROM order_statuses')->fetchAll(); include '_head.php'; ?>
<h4 class="mb-3">Orders</h4><?php if($msg) echo '<div class="alert alert-info">'.e($msg).'</div>'; ?>
<table class="table table-sm bg-white align-middle"><tr><th>#</th><th>Customer</th><th>Payment</th><th>Status / tracking</th><th>Refund</th></tr>
<?php foreach($rows as $o): ?><tr><td><?=$o['order_id']?></td><td><?=e($o['full_name'])?></td><td><?=money($o['amount'])?> <span class="badge bg-secondary"><?=e($o['payment_status'])?></span><div class="small text-muted"><?=e($o['method_name'])?></div></td>
<td><form method="post" class="d-flex gap-1"><input type="hidden" name="order_id" value="<?=$o['order_id']?>"><select name="status" class="form-select form-select-sm">
<?php foreach($sts as $s) echo '<option value="'.$s['status_id'].'" '.($s['status_id']==$o['status_id']?'selected':'').'>'.e($s['status_name']).'</option>';?></select>
<input name="tracking" value="<?=e($o['tracking_no'])?>" class="form-control form-control-sm" placeholder="Tracking no"><button class="btn btn-sm btn-dark"><i class="bi bi-check2"></i></button></form></td>
<td><?php if(in_array($o['payment_status'],['paid','partial_refund'])&&can('orders')): ?><form method="post" class="d-flex gap-1"><input type="hidden" name="order_id" value="<?=$o['order_id']?>"><input type="hidden" name="refund" value="1">
<input name="amount" type="number" step="0.01" class="form-control form-control-sm" style="width:90px" placeholder="Amount"><input name="reason" class="form-control form-control-sm" placeholder="Reason">
<button class="btn btn-sm btn-outline-danger" onclick="return confirm('Issue refund?')"><i class="bi bi-arrow-counterclockwise"></i></button></form><?php endif; ?></td></tr><?php endforeach; ?></table></div></body></html>
