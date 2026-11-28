<?php require_once __DIR__.'/db.php'; $cartCount = array_sum($_SESSION['cart'] ?? []); ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>VALE - Curated Silhouettes</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>.brand{letter-spacing:.35em;font-weight:300}.pcard img{aspect-ratio:3/4;object-fit:cover;transition:.3s}
.pcard:hover img{transform:scale(1.03)}</style></head><body>
<nav class="navbar border-bottom bg-white sticky-top"><div class="container">
<a class="navbar-brand brand fs-3" href="index.php">VALE</a>
<div class="ms-auto d-flex gap-3 align-items-center fs-5">
<a class="text-dark" href="shop.php" aria-label="Shop"><i class="bi bi-shop"></i></a>
<a class="text-dark" href="track.php"><i class="bi bi-truck"></i></a><a class="text-dark" href="wishlist.php"><i class="bi bi-heart"></i></a>
<a class="text-dark position-relative" href="cart.php"><i class="bi bi-bag"></i>
<?php if($cartCount): ?><span class="badge rounded-pill bg-dark position-absolute top-0 start-100 translate-middle"><?= $cartCount ?></span><?php endif; ?></a>
<?php if(isset($_SESSION['uid'])): ?>
 <?php if(is_admin()): ?><a class="text-dark" href="admin/index.php"><i class="bi bi-speedometer2"></i></a><?php endif; ?>
 <a class="text-dark" href="logout.php"><i class="bi bi-box-arrow-right"></i></a>
<?php else: ?><a class="text-dark" href="login.php"><i class="bi bi-person"></i></a><?php endif; ?>
</div></div></nav><main class="container py-4">
