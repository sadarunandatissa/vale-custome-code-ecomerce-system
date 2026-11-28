<?php
require 'includes/header.php';
require 'includes/product_cards.php';

$q = trim($_GET['q'] ?? '');
$cat = (int)($_GET['cat'] ?? 0);
$sec = (int)($_GET['sec'] ?? 0);
$minInput = trim($_GET['min'] ?? '');
$maxInput = trim($_GET['max'] ?? '');
$filterError = '';

if (($minInput !== '' && !is_numeric($minInput)) || ($maxInput !== '' && !is_numeric($maxInput))) {
    $filterError = 'Enter a valid price range.';
}
$min = $minInput !== '' && is_numeric($minInput) ? max(0, (float)$minInput) : 0;
$max = $maxInput !== '' && is_numeric($maxInput) ? max(0, (float)$maxInput) : 100000;
if (!$filterError && $max < $min) {
    $filterError = 'Maximum price must be greater than or equal to minimum price.';
}

$categories = $pdo->query("SELECT c.*,s.section_name FROM categories c JOIN sections s USING(section_id)
    WHERE s.section_name IN ('Men','Women') ORDER BY s.section_id,c.category_name")->fetchAll();
$productSelect = "SELECT p.*,c.category_name,s.section_name,
    (SELECT url FROM product_images WHERE product_id=p.product_id ORDER BY sort_order,image_id LIMIT 1) img,
    (SELECT ROUND(AVG(rating),1) FROM reviews WHERE product_id=p.product_id) rate,
    (SELECT COUNT(*) FROM reviews WHERE product_id=p.product_id) rcount,
    (SELECT COALESCE(SUM(stock_qty),0) FROM product_variants WHERE product_id=p.product_id) stock";
$productFrom = ' FROM products p JOIN categories c USING(category_id) JOIN sections s USING(section_id)';
$sql = $productSelect . $productFrom . ' WHERE p.is_archived=0 AND p.title LIKE :q AND COALESCE(p.sale_price,p.price) BETWEEN :mn AND :mx';
$args = [':q' => "%$q%", ':mn' => $min, ':mx' => $max];
if ($cat) {
    $sql .= ' AND p.category_id=:c';
    $args[':c'] = $cat;
}
if ($sec) {
    $sql .= ' AND c.section_id=:s';
    $args[':s'] = $sec;
}
$products = [];
if (!$filterError) {
    $st = $pdo->prepare($sql . ' ORDER BY p.created_at DESC');
    $st->execute($args);
    $products = $st->fetchAll();
}

$wishlist = [];
if (isset($_SESSION['uid'])) {
    $st = $pdo->prepare('SELECT product_id FROM wishlists WHERE user_id=?');
    $st->execute([$_SESSION['uid']]);
    $wishlist = $st->fetchAll(PDO::FETCH_COLUMN);
}
?>
<style>
.vale-shop-hero{background:#f7f5f0;padding:clamp(2rem,5vw,4rem);margin-bottom:2rem}
.vale-shop-hero h1{font:clamp(2.5rem,5vw,4rem) Georgia,serif;letter-spacing:-.04em}
.vale-shop-label{font-size:.72rem;letter-spacing:.2em;text-transform:uppercase;color:#77766f}
.vale-shop-filters .form-control,.vale-shop-filters .form-select,.vale-shop-filters .btn{min-height:44px;border-radius:0}
.vale-shop-filters .form-control:focus,.vale-shop-filters .form-select:focus{box-shadow:none;border-color:#25251f}
</style>

<section class="vale-shop-hero rounded-3">
    <span class="vale-shop-label">The VALE collection</span>
    <div class="row align-items-end g-3">
        <div class="col-lg-7"><h1 class="mt-2 mb-2">Find your next favorite.</h1><p class="text-muted mb-0">Considered pieces for every day, every plan, and every version of you.</p></div>
        <div class="col-lg-5 text-lg-end"><span class="vale-shop-label"><?=count($products)?> pieces to explore</span></div>
    </div>
</section>

<section id="shop-results">
    <form class="row g-2 vale-shop-filters mb-4" action="shop.php#shop-results" method="get">
        <?php if ($sec): ?><input type="hidden" name="sec" value="<?=$sec?>"><?php endif; ?>
        <div class="col-md-4"><input name="q" value="<?=e($q)?>" class="form-control" placeholder="Search products" aria-label="Search products"></div>
        <div class="col-md-3"><select name="cat" class="form-select" aria-label="Choose a category">
            <option value="0">All categories</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?=$category['category_id']?>" <?=$cat == $category['category_id'] ? 'selected' : ''?>><?=e($category['section_name'].' / '.$category['category_name'])?></option>
            <?php endforeach; ?>
        </select></div>
        <div class="col-md-2"><input name="min" type="number" min="0" step="0.01" value="<?=e($minInput)?>" class="form-control" placeholder="Min price (LKR)" aria-label="Minimum price"></div>
        <div class="col-md-2"><input name="max" type="number" min="0" step="0.01" value="<?=e($maxInput)?>" class="form-control" placeholder="Max price (LKR)" aria-label="Maximum price"></div>
        <div class="col-md-1"><button class="btn btn-dark w-100" aria-label="Apply filters"><i class="bi bi-funnel"></i></button></div>
    </form>

    <?php if ($filterError): ?><div class="alert alert-warning"><?=e($filterError)?></div><?php endif; ?>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 mb-0"><?= $q ? 'Search results' : 'All pieces' ?></h2>
        <a class="small text-muted text-decoration-none" href="shop.php">Clear filters</a>
    </div>
    <div class="row g-4">
        <?php if ($products): render_product_cards($products, $wishlist); elseif (!$filterError): ?>
            <div class="col-12"><p class="text-muted">No products match those filters. Try another search.</p></div>
        <?php endif; ?>
    </div>
</section>

<div class="modal fade" id="qv" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content p-3" id="qvb"></div></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function quick(id) {
    const modalElement = document.getElementById('qv');
    document.getElementById('qvb').innerHTML = '<div class="py-5 text-center text-muted">Loading product…</div>';
    bootstrap.Modal.getOrCreateInstance(modalElement).show();
    fetch('quickview.php?id=' + encodeURIComponent(id))
        .then(response => {
            if (!response.ok) throw new Error('Quick view is unavailable.');
            return response.text();
        })
        .then(html => { document.getElementById('qvb').innerHTML = html; })
        .catch(() => { document.getElementById('qvb').innerHTML = '<p class="text-danger mb-0">Could not load this product. Please try again.</p>'; });
}
function wish(id, button) {
    fetch('wishlist.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'pid=' + encodeURIComponent(id)
    })
        .then(response => {
            if (!response.ok) throw new Error('Wishlist update failed.');
            return response.json();
        })
        .then(data => {
            if (data.login) { location = 'login.php'; return; }
            button.firstElementChild.className = data.on ? 'bi bi-heart-fill text-danger' : 'bi bi-heart';
        })
        .catch(() => { window.alert('Could not update your wishlist. Please try again.'); });
}
</script>
<?php require 'includes/footer.php'; ?>
