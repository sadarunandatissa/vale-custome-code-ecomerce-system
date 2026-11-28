<?php require 'includes/header.php'; $o=null;
if($_SERVER['REQUEST_METHOD']==='POST'){ $s=$pdo->prepare('SELECT o.*,st.status_name,p.payment_status FROM orders o JOIN order_statuses st USING(status_id) JOIN payments p USING(order_id) WHERE o.order_id=? AND o.guest_email=?');
 $s->execute([(int)$_POST['order_id'],trim($_POST['email'])]); $o=$s->fetch();
 if($o){ $it=$pdo->prepare('SELECT p.title,i.qty,i.unit_price FROM order_items i JOIN product_variants v USING(variant_id) JOIN products p USING(product_id) WHERE i.order_id=?'); $it->execute([$o['order_id']]); $it=$it->fetchAll(); } } ?>
<div class="mx-auto" style="max-width:480px"><h3><i class="bi bi-truck"></i> Track your order</h3>
<form method="post" class="row g-2 mb-3"><div class="col-4"><input name="order_id" class="form-control" placeholder="Order ID" required></div>
<div class="col-5"><input name="email" type="email" class="form-control" placeholder="Email" required></div><div class="col-3"><button class="btn btn-dark w-100">Track</button></div></form>
<?php if($_SERVER['REQUEST_METHOD']==='POST'): if(!$o): echo '<div class="alert alert-warning">No matching order.</div>'; else: ?>
<div class="card p-3"><h5>Order #<?=$o['order_id']?> <span class="badge bg-dark"><?=e($o['status_name'])?></span></h5>
<div class="small text-muted">Payment: <?=e($o['payment_status'])?><?=$o['tracking_no']?' | Tracking no: '.e($o['tracking_no']):''?></div><hr>
<?php foreach($it as $i) echo '<div>'.e($i['title']).' x '.$i['qty'].' - '.money($i['unit_price']*$i['qty']).'</div>'; ?></div><?php endif; endif; ?></div>
<?php require 'includes/footer.php'; ?>
