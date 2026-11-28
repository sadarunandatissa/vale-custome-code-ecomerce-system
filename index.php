<?php require 'includes/header.php';
$q=trim($_GET['q']??''); $cat=(int)($_GET['cat']??0); $sec=(int)($_GET['sec']??0);
$min=(float)($_GET['min']??0); $max=(float)($_GET['max']??100000);
$sql="SELECT p.*, c.category_name, (SELECT url FROM product_images WHERE product_id=p.product_id ORDER BY sort_order LIMIT 1) img,
 (SELECT ROUND(AVG(rating),1) FROM reviews WHERE product_id=p.product_id) rate,(SELECT COUNT(*) FROM reviews WHERE product_id=p.product_id) rcount,
 (SELECT COALESCE(SUM(stock_qty),0) FROM product_variants WHERE product_id=p.product_id) stock
 FROM products p JOIN categories c USING(category_id) WHERE p.is_archived=0 AND p.title LIKE :q AND COALESCE(p.sale_price,p.price) BETWEEN :mn AND :mx";
$args=[':q'=>"%$q%",':mn'=>$min,':mx'=>$max];
if($cat){$sql.=' AND p.category_id=:c';$args[':c']=$cat;} if($sec){$sql.=' AND c.section_id=:s';$args[':s']=$sec;}
$st=$pdo->prepare($sql.' ORDER BY p.created_at DESC'); $st->execute($args); $products=$st->fetchAll();
$cats=$pdo->query('SELECT c.*,s.section_name FROM categories c JOIN sections s USING(section_id) ORDER BY s.section_id')->fetchAll();
?>
<?php $wl=isset($_SESSION['uid'])?$pdo->query('SELECT product_id FROM wishlists WHERE user_id='.(int)$_SESSION['uid'])->fetchAll(PDO::FETCH_COLUMN):[];
foreach($pdo->query('SELECT * FROM banners WHERE is_active=1') as $b): ?>
<a href="<?=e($b['link_url'])?>" class="d-block mb-3 position-relative"><img class="w-100 rounded" style="max-height:260px;object-fit:cover" src="<?=e($b['image_url'])?>"><span class="position-absolute bottom-0 start-0 m-3 badge bg-dark fs-6"><?=e($b['title'])?></span></a>
<?php endforeach; ?>
<form class="row g-2 mb-4"><div class="col-md-4"><div class="input-group"><span class="input-group-text"><i class="bi bi-search"></i></span>
<input name="q" value="<?=e($q)?>" class="form-control" placeholder="Search products"></div></div>
<div class="col-md-3"><select name="cat" class="form-select"><option value="0">All categories</option>
<?php foreach($cats as $c): ?><option value="<?=$c['category_id']?>" <?=$cat==$c['category_id']?'selected':''?>><?=e($c['section_name'].' / '.$c['category_name'])?></option><?php endforeach;?></select></div>
<div class="col-md-2"><input name="min" type="number" class="form-control" placeholder="Min price"></div>
<div class="col-md-2"><input name="max" type="number" class="form-control" placeholder="Max price"></div>
<div class="col-md-1"><button class="btn btn-dark w-100"><i class="bi bi-funnel"></i></button></div></form>
<div class="row g-4">
<?php foreach($products as $p): $out=$p['stock']<=0; $badge=$out?'Out of Stock':$p['badge']; ?>
<div class="col-6 col-md-3"><div class="pcard position-relative">
 <?php if($badge): ?><span class="badge bg-dark position-absolute m-2" style="z-index:2"><?=e($badge)?></span><?php endif; ?>
 <a href="product.php?id=<?=$p['product_id']?>" class="d-block overflow-hidden bg-light">
 <img class="w-100" src="<?=e($p['img']?:'https://placehold.co/600x800?text=VALE')?>" alt="<?=e($p['title'])?>"></a>
 <div class="position-absolute top-0 end-0 m-2 d-flex flex-column gap-1" style="z-index:2">
 <button type="button" class="btn btn-light btn-sm rounded-circle" onclick="wish(<?=$p['product_id']?>,this)"><i class="bi bi-heart<?=in_array($p['product_id'],$wl)?'-fill text-danger':''?>"></i></button>
 <button type="button" class="btn btn-light btn-sm rounded-circle" onclick="quick(<?=$p['product_id']?>)"><i class="bi bi-eye"></i></button></div>
 <h6 class="mt-2 mb-1 text-truncate"><?=e($p['title'])?></h6>
 <div><?php if($p['sale_price']): ?><strong><?=money($p['sale_price'])?></strong> <del class="text-muted small"><?=money($p['price'])?></del>
 <?php else: ?><strong><?=money($p['price'])?></strong><?php endif;?></div>
 <div class="small text-warning"><i class="bi bi-star-fill"></i> <?=$p['rate']?:'-'?> <span class="text-muted">(<?=$p['rcount']?>)</span></div>
 <a href="product.php?id=<?=$p['product_id']?>" class="btn btn-outline-dark btn-sm w-100 mt-2 <?=$out?'disabled':''?>">
 <i class="bi bi-sliders"></i> Select Options</a></div></div>
<?php endforeach; if(!$products) echo '<p class="text-muted">No products found.</p>'; ?>
</div><div class="modal fade" id="qv"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content p-3" id="qvb"></div></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function quick(id){fetch('quickview.php?id='+id).then(r=>r.text()).then(h=>{document.getElementById('qvb').innerHTML=h;new bootstrap.Modal('#qv').show();});}
function wish(id,b){fetch('wishlist.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'pid='+id}).then(r=>r.json()).then(d=>{
 if(d.login){location='login.php';return;} b.firstElementChild.className=d.on?'bi bi-heart-fill text-danger':'bi bi-heart';});}
</script>
<?php require 'includes/footer.php'; ?>
