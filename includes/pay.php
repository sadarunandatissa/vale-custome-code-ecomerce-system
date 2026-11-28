<?php // Gateways via plain cURL REST (no SDK needed)
function curl_json($url,$o=[]){ $ch=curl_init($url); curl_setopt_array($ch,$o+[CURLOPT_RETURNTRANSFER=>1,CURLOPT_TIMEOUT=>30]); $r=curl_exec($ch); curl_close($ch); return json_decode((string)$r,true)?:[]; }
function stripe($path,$post=null){ $o=[CURLOPT_USERPWD=>STRIPE_SECRET.':']; if($post!==null) $o[CURLOPT_POSTFIELDS]=http_build_query($post); return curl_json("https://api.stripe.com/v1/$path",$o); }
function paypal_token(){ $r=curl_json(PAYPAL_API.'/v1/oauth2/token',[CURLOPT_USERPWD=>PAYPAL_CLIENT.':'.PAYPAL_SECRET,CURLOPT_POSTFIELDS=>'grant_type=client_credentials']); return $r['access_token']??''; }
function paypal($path,$body=null){ $o=[CURLOPT_HTTPHEADER=>['Authorization: Bearer '.paypal_token(),'Content-Type: application/json']]; if($body!==null) $o[CURLOPT_POSTFIELDS]=json_encode($body); return curl_json(PAYPAL_API.$path,$o); }
function send_mail($to,$sub,$body){ @mail($to,$sub,$body,'From: '.MAIL_FROM); } // XAMPP: set SMTP in php.ini/sendmail.ini, or swap for PHPMailer
function mark_paid($pdo,$oid,$ref){
 $pdo->prepare("UPDATE payments SET payment_status='paid',gateway_ref=? WHERE order_id=?")->execute([$ref,$oid]);
 $pdo->prepare('UPDATE orders SET status_id=2 WHERE order_id=? AND status_id=1')->execute([$oid]);
 $r=$pdo->prepare('SELECT o.guest_email,p.amount FROM orders o JOIN payments p USING(order_id) WHERE o.order_id=?'); $r->execute([$oid]); $r=$r->fetch();
 send_mail($r['guest_email'],"VALE order #$oid confirmed","Thank you! We received your payment of ".money($r['amount'])." for order #$oid.\nTrack it: ".BASE_URL."/track.php"); }
function cancel_order($pdo,$oid){
 $pdo->prepare('UPDATE product_variants v JOIN order_items i USING(variant_id) SET v.stock_qty=v.stock_qty+i.qty WHERE i.order_id=?')->execute([$oid]);
 $pdo->prepare('UPDATE orders SET status_id=6 WHERE order_id=?')->execute([$oid]); }
