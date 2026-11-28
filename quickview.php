<?php require 'includes/db.php'; $s=$pdo->prepare('SELECT p.*,(SELECT url FROM product_images WHERE product_id=p.product_id LIMIT 1) img FROM products p WHERE product_id=? AND is_archived=0'); $s->execute([(int)$_GET['id']]); $p=$s->fetch(); if(!$p) exit; ?>
<div class="row g-3"><div class="col-5"><img class="w-100" src="<?=e($p['img']?:'https://placehold.co/600x800?text=VALE')?>"></div>
<div class="col-7"><h4><?=e($p['title'])?></h4><h5><?=money($p['sale_price']?:$p['price'])?></h5><p class="text-muted"><?=e($p['description'])?></p>
<a class="btn btn-dark" href="product.php?id=<?=$p['product_id']?>"><i class="bi bi-sliders"></i> Select Options</a></div></div>
