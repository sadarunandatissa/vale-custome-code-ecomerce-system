<?php require '../includes/db.php'; require_perm('reports');
if(isset($_POST['order_id'])){ $pdo->prepare('UPDATE orders SET status_id=? WHERE order_id=?')->execute([(int)$_POST['status'],(int)$_POST['order_id']]); audit($pdo,'status change','order',(int)$_POST['order_id']); header('Location: index.php'); exit; }
$kpi=$pdo->query("SELECT COALESCE(SUM(qty*unit_price),0) rev, COUNT(DISTINCT order_id) orders FROM order_items")->fetch();
$aov=$kpi['orders']?$kpi['rev']/$kpi['orders']:0;
$pending=$pdo->query("SELECT COUNT(*) FROM orders WHERE status_id=1")->fetchColumn();
$low=$pdo->query("SELECT p.title,c.color_name,s.size_label,v.stock_qty FROM product_variants v JOIN products p USING(product_id) JOIN colors c USING(color_id) JOIN sizes s USING(size_id) WHERE v.stock_qty<=v.low_stock_threshold ORDER BY v.stock_qty LIMIT 10")->fetchAll();
$top=$pdo->query("SELECT p.title,SUM(oi.qty) sold FROM order_items oi JOIN product_variants v USING(variant_id) JOIN products p USING(product_id) GROUP BY p.product_id,p.title ORDER BY sold DESC LIMIT 5")->fetchAll();
$orders=$pdo->query("SELECT o.order_id,a.full_name,o.status_id,pm.payment_status FROM orders o JOIN addresses a USING(address_id) JOIN payments pm USING(order_id) ORDER BY o.order_id DESC LIMIT 15")->fetchAll();
$sts=$pdo->query('SELECT * FROM order_statuses')->fetchAll(); ?>
<!doctype html><html><head><meta charset="utf-8"><title>VALE Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet"></head>
<body class="bg-light"><nav class="navbar bg-dark navbar-dark px-3"><span class="navbar-brand">VALE Admin</span>
<span><?php include '_links.php'; ?></span></nav>
<div class="container py-4"><div class="row g-3 mb-4">
<?php foreach([['Revenue',money($kpi['rev']),'currency-dollar'],['Orders',$kpi['orders'],'receipt'],['Avg Order Value',money($aov),'graph-up'],['Pending',$pending,'hourglass-split']] as [$l,$v,$i]): ?>
<div class="col-6 col-md-3"><div class="card p-3"><i class="bi bi-<?=$i?> fs-3"></i><div class="text-muted small"><?=$l?></div><div class="fs-4"><?=$v?></div></div></div><?php endforeach;?></div>
<div class="row g-3"><div class="col-md-8"><div class="card p-3"><h6>Orders</h6><table class="table table-sm align-middle">
<?php foreach($orders as $o): ?><tr><td>#<?=$o['order_id']?></td><td><?=e($o['full_name'])?></td><td><?=e($o['payment_status'])?></td>
<td><form method="post" class="d-flex gap-1"><input type="hidden" name="order_id" value="<?=$o['order_id']?>"><select name="status" class="form-select form-select-sm">
<?php foreach($sts as $s) echo '<option value="'.$s['status_id'].'" '.($s['status_id']==$o['status_id']?'selected':'').'>'.e($s['status_name']).'</option>';?></select>
<button class="btn btn-sm btn-dark"><i class="bi bi-check2"></i></button></form></td></tr><?php endforeach;?></table></div></div>
<div class="col-md-4"><div class="card p-3 mb-3"><h6><i class="bi bi-exclamation-triangle"></i> Low stock</h6>
<?php foreach($low as $l) echo '<div class="small">'.e($l['title'].' ('.$l['color_name'].'/'.$l['size_label'].')').' - <b>'.$l['stock_qty'].'</b></div>';?></div>
<div class="card p-3"><h6><i class="bi bi-trophy"></i> Top sellers</h6>
<?php foreach($top as $t) echo '<div class="small">'.e($t['title']).' - '.$t['sold'].' sold</div>';?></div></div></div></div></body></html>
