<?php
function find_coupon($pdo,$code){ $s=$pdo->prepare('SELECT * FROM coupons WHERE code=? AND is_active=1 AND (expires_at IS NULL OR expires_at>=CURDATE())'); $s->execute([$code]); return $s->fetch(); }
function rate_row($pdo,$table,$country){ $s=$pdo->prepare("SELECT * FROM $table WHERE country IN (?,'*') ORDER BY country='*' LIMIT 1"); $s->execute([$country]); return $s->fetch(); }
function cart_totals($pdo,$country='*'){
 $items=[]; $sub=0;
 if(!empty($_SESSION['cart'])){ $in=implode(',',array_map('intval',array_keys($_SESSION['cart'])));
  foreach($pdo->query("SELECT v.variant_id,p.title,COALESCE(p.sale_price,p.price) price,c.color_name,s.size_label FROM product_variants v JOIN products p USING(product_id) JOIN colors c USING(color_id) JOIN sizes s USING(size_id) WHERE v.variant_id IN($in)") as $r){
   $r['qty']=$_SESSION['cart'][$r['variant_id']]; $sub+=$r['price']*$r['qty']; $items[]=$r; } }
 $disc=0; $free=false; $cp=!empty($_SESSION['coupon'])?find_coupon($pdo,$_SESSION['coupon']):null;
 if($cp){ if($cp['type']==='percent') $disc=round($sub*$cp['value']/100,2); elseif($cp['type']==='fixed') $disc=min($cp['value'],$sub); else $free=true; }
 $z=rate_row($pdo,'shipping_zones',$country); $ship=($free||!$items||$sub-$disc>=$z['free_over'])?0:(float)$z['flat_rate'];
 $tr=rate_row($pdo,'tax_rates',$country); $tax=round(($sub-$disc)*$tr['rate_percent']/100,2);
 return ['items'=>$items,'sub'=>$sub,'disc'=>$disc,'ship'=>$ship,'tax'=>$tax,'total'=>$sub-$disc+$ship+$tax,'coupon_id'=>$cp['coupon_id']??null];
}
