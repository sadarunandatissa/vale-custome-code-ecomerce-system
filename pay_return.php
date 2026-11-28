<?php require 'includes/db.php'; require 'includes/pay.php';
$oid=(int)($_GET['order']??0); $m=$_GET['m']??''; $ok=false;
if($oid && ($_SESSION['pending_order']??0)===$oid){
 $p=$pdo->prepare('SELECT * FROM payments WHERE order_id=?'); $p->execute([$oid]); $p=$p->fetch();
 if($p['payment_status']!=='pending') $ok=true;
 elseif($m==='stripe'){ $s=stripe('checkout/sessions/'.urlencode($_GET['sid']??''));
  if(($s['payment_status']??'')==='paid' && ($s['client_reference_id']??'')==$oid && ($s['amount_total']??0)==round($p['amount']*100)){ mark_paid($pdo,$oid,$s['payment_intent']); $ok=true; } }
 elseif($m==='paypal' && ($_GET['token']??'')===$p['gateway_ref']){
  $r=paypal('/v2/checkout/orders/'.urlencode($p['gateway_ref']).'/capture',(object)[]);
  if(($r['status']??'')==='COMPLETED'){ mark_paid($pdo,$oid,$r['purchase_units'][0]['payments']['captures'][0]['id']); $ok=true; } }
 elseif($m==='cancel'){ cancel_order($pdo,$oid); }
}
require 'includes/header.php';
echo $ok?'<div class="alert alert-success"><i class="bi bi-check-circle"></i> Payment received. Order #'.$oid.' is confirmed. A receipt was emailed.</div>'
 :'<div class="alert alert-warning"><i class="bi bi-x-circle"></i> Payment was not completed. Your order was cancelled; you can try again.</div>';
require 'includes/footer.php';
