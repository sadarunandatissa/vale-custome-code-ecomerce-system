<?php require 'includes/db.php';
if($_SERVER['REQUEST_METHOD']==='POST'){ header('Content-Type: application/json');
 if(!isset($_SESSION['uid'])){ echo json_encode(['login'=>1]); exit; }
 $pid=(int)$_POST['pid']; $d=$pdo->prepare('DELETE FROM wishlists WHERE user_id=? AND product_id=?'); $d->execute([$_SESSION['uid'],$pid]); $removed=$d->rowCount();
 if(!$removed) $pdo->prepare('INSERT INTO wishlists VALUES(?,?)')->execute([$_SESSION['uid'],$pid]);
 echo json_encode(['on'=>!$removed]); exit; }
if(!isset($_SESSION['uid'])){ header('Location: login.php'); exit; }
require 'includes/header.php';
$s=$pdo->prepare('SELECT p.*,(SELECT url FROM product_images WHERE product_id=p.product_id LIMIT 1) img FROM wishlists w JOIN products p USING(product_id) WHERE w.user_id=?'); $s->execute([$_SESSION['uid']]); ?>
<h3 class="mb-4"><i class="bi bi-heart"></i> Wishlist</h3><div class="row g-4">
<?php foreach($s as $p): ?><div class="col-6 col-md-3"><a href="product.php?id=<?=$p['product_id']?>" class="text-decoration-none text-dark">
<img class="w-100" style="aspect-ratio:3/4;object-fit:cover" src="<?=e($p['img']?:'https://placehold.co/600x800?text=VALE')?>"><h6 class="mt-2"><?=e($p['title'])?></h6><?=money($p['sale_price']?:$p['price'])?></a></div><?php endforeach; ?></div>
<?php require 'includes/footer.php'; ?>
