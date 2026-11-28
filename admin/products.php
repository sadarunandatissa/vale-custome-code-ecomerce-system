<?php require '../includes/db.php'; require_perm('products');
if($_SERVER['REQUEST_METHOD']==='POST'){
 $pdo->prepare('INSERT INTO products(category_id,title,description,price,sale_price,badge) VALUES(?,?,?,?,?,?)')
  ->execute([(int)$_POST['category_id'],$_POST['title'],$_POST['description'],$_POST['price'],$_POST['sale_price']?:null,$_POST['badge']?:null]);
 $pid=$pdo->lastInsertId();
 if($_POST['image']) $pdo->prepare('INSERT INTO product_images(product_id,url) VALUES(?,?)')->execute([$pid,$_POST['image']]);
 foreach($pdo->query('SELECT color_id FROM colors')->fetchAll() as $c) foreach($pdo->query('SELECT size_id FROM sizes')->fetchAll() as $s)
  $pdo->prepare('INSERT INTO product_variants(product_id,color_id,size_id,sku,stock_qty) VALUES(?,?,?,?,?)')->execute([$pid,$c['color_id'],$s['size_id'],"P$pid-{$c['color_id']}-{$s['size_id']}",(int)$_POST['stock']]);
 audit($pdo,'create','product',$pid); header('Location: products.php'); exit; }
if(isset($_GET['archive'])){ $pdo->prepare('UPDATE products SET is_archived=1 WHERE product_id=?')->execute([(int)$_GET['archive']]); audit($pdo,'archive','product',(int)$_GET['archive']); header('Location: products.php'); exit; }
$cats=$pdo->query('SELECT * FROM categories')->fetchAll(); $ps=$pdo->query('SELECT * FROM products WHERE is_archived=0 ORDER BY product_id DESC')->fetchAll(); ?>
<!doctype html><html><head><meta charset="utf-8"><title>Products</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet"></head><body class="bg-light"><div class="container py-4">
<a href="index.php"><i class="bi bi-arrow-left"></i> Dashboard</a><h4 class="my-3">Add product</h4>
<form method="post" class="row g-2 mb-4"><div class="col-md-4"><input name="title" class="form-control" placeholder="Title" required></div>
<div class="col-md-4"><select name="category_id" class="form-select"><?php foreach($cats as $c) echo '<option value="'.$c['category_id'].'">'.e($c['category_name']).'</option>';?></select></div>
<div class="col-md-2"><input name="price" type="number" step="0.01" class="form-control" placeholder="Price" required></div>
<div class="col-md-2"><input name="sale_price" type="number" step="0.01" class="form-control" placeholder="Sale price"></div>
<div class="col-md-4"><input name="image" class="form-control" placeholder="Image URL"></div>
<div class="col-md-2"><input name="stock" type="number" value="10" class="form-control"></div>
<div class="col-md-2"><select name="badge" class="form-select"><option value="">No badge</option><option>New</option><option>Sale</option><option>Best Seller</option></select></div>
<div class="col-12"><textarea name="description" class="form-control" placeholder="Description"></textarea></div>
<div class="col-12"><button class="btn btn-dark"><i class="bi bi-plus-lg"></i> Add</button></div></form>
<table class="table bg-white"><?php foreach($ps as $p): ?><tr><td><?=e($p['title'])?></td><td><?=money($p['price'])?></td>
<td class="text-end"><a class="text-danger" onclick="return confirm('Archive?')" href="?archive=<?=$p['product_id']?>"><i class="bi bi-archive"></i></a></td></tr><?php endforeach;?></table></div></body></html>
