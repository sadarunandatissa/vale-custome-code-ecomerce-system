<?php
// Keep older catalog URLs working after the shop moves to its own page.
$shopFilters = array_intersect_key($_GET, array_flip(['browse', 'q', 'cat', 'sec', 'min', 'max']));
if ($shopFilters) {
    unset($shopFilters['browse']);
    $query = http_build_query($shopFilters);
    header('Location: shop.php' . ($query ? '?' . $query : ''));
    exit;
}
require 'includes/header.php';
require 'includes/product_cards.php';

$productSelect = "SELECT p.*,c.category_name,s.section_name,
    (SELECT url FROM product_images WHERE product_id=p.product_id ORDER BY sort_order,image_id LIMIT 1) img,
    (SELECT ROUND(AVG(rating),1) FROM reviews WHERE product_id=p.product_id) rate,
    (SELECT COUNT(*) FROM reviews WHERE product_id=p.product_id) rcount,
    (SELECT COALESCE(SUM(stock_qty),0) FROM product_variants WHERE product_id=p.product_id) stock";
$productFrom = ' FROM products p JOIN categories c USING(category_id) JOIN sections s USING(section_id)';
$newArrivals = $pdo->query($productSelect . $productFrom . ' WHERE p.is_archived=0 ORDER BY p.created_at DESC LIMIT 8')->fetchAll();
$popularProducts = $pdo->query($productSelect . ",
    (SELECT COALESCE(SUM(oi.qty),0)
     FROM order_items oi JOIN product_variants v USING(variant_id)
     JOIN orders o USING(order_id) JOIN order_statuses os USING(status_id)
     WHERE v.product_id=p.product_id AND os.status_name NOT IN ('Cancelled','Returned')) sold_count" .
    $productFrom . " WHERE p.is_archived=0 ORDER BY sold_count DESC,rate DESC,rcount DESC,p.created_at DESC LIMIT 8")->fetchAll();
$categories = $pdo->query("SELECT c.*,s.section_name FROM categories c JOIN sections s USING(section_id)
    WHERE s.section_name IN ('Men','Women') ORDER BY s.section_id,c.category_name")->fetchAll();
$sections = [];
foreach ($categories as $category) {
    if (!isset($sections[$category['section_name']])) {
        $sections[$category['section_name']] = [
            'section_id' => $category['section_id'],
            'categories' => [],
        ];
    }
    $sections[$category['section_name']]['categories'][] = $category;
}
$categoryImages = [];
foreach ($newArrivals as $arrival) {
    if (!empty($arrival['img']) && !isset($categoryImages[$arrival['section_name']])) {
        $categoryImages[$arrival['section_name']] = $arrival['img'];
    }
}
$banners = $pdo->query('SELECT * FROM banners WHERE is_active=1 AND image_url IS NOT NULL AND image_url<>"" ORDER BY banner_id DESC')->fetchAll();

$wishlist = [];
if (isset($_SESSION['uid'])) {
    $st = $pdo->prepare('SELECT product_id FROM wishlists WHERE user_id=?');
    $st->execute([$_SESSION['uid']]);
    $wishlist = $st->fetchAll(PDO::FETCH_COLUMN);
}
?>
<style>
.vale-home{--ink:#25251f;--muted:#77766f;--paper:#f7f5f0;--accent:#b8755a;color:var(--ink)}
.vale-eyebrow{font-size:.72rem;letter-spacing:.2em;text-transform:uppercase;color:var(--muted)}
.vale-hero{display:grid;grid-template-columns:1fr 1fr;min-height:500px;background:var(--paper);overflow:hidden}
.vale-hero-copy{padding:clamp(2rem,6vw,5.5rem);display:flex;flex-direction:column;justify-content:center;align-items:flex-start}
.vale-hero h1{font-family:Georgia,serif;font-size:clamp(3.2rem,6vw,6.2rem);line-height:.98;letter-spacing:-.055em;margin:1.1rem 0}
.vale-hero h1 em{color:var(--accent);font-weight:400}
.vale-hero-copy p{max-width:390px;color:var(--muted);line-height:1.8}
.vale-hero-actions{display:flex;gap:.75rem;flex-wrap:wrap;margin-top:1.25rem}
.vale-hero-art{position:relative;min-height:400px;background:linear-gradient(145deg,#ddd5c8,#9a8b7b);overflow:hidden}
.vale-hero-art:before,.vale-hero-art:after{content:"";position:absolute;border:1px solid rgba(255,255,255,.55);border-radius:50%;width:70%;aspect-ratio:1;right:-5%;top:8%;z-index:1}
.vale-hero-art:after{width:45%;right:8%;top:26%}
.vale-hero-art img{position:absolute;width:100%;height:100%;object-fit:cover;inset:0;mix-blend-mode:multiply}
.vale-hero-stamp{position:absolute;z-index:2;right:8%;bottom:8%;width:110px;height:110px;border:1px solid rgba(255,255,255,.8);border-radius:50%;display:grid;place-items:center;text-align:center;color:#fff;font-size:.68rem;letter-spacing:.12em;text-transform:uppercase;transform:rotate(10deg)}
.vale-section{padding:5rem 0}
.vale-section-heading{display:flex;justify-content:space-between;align-items:end;gap:1rem;margin-bottom:1.75rem}
.vale-section-heading h2,.vale-about h2{font-family:Georgia,serif;font-size:clamp(2.1rem,4vw,3.3rem);letter-spacing:-.04em;margin:0}
.vale-campaign{display:block;position:relative;height:180px;overflow:hidden;background:var(--paper);color:#fff}
.vale-campaign img{width:100%;height:100%;object-fit:cover;filter:brightness(.72);transition:transform .5s ease}
.vale-campaign:hover img{transform:scale(1.03)}
.vale-campaign span{position:absolute;left:1.5rem;bottom:1.25rem;font:1.6rem Georgia,serif}
.vale-category-card{position:relative;min-height:330px;display:flex;flex-direction:column;justify-content:space-between;padding:1.6rem;background:linear-gradient(145deg,#d9d2c7,#837e73);overflow:hidden;color:#fff}
.vale-category-card:after{content:"";position:absolute;width:230px;height:230px;border:1px solid rgba(255,255,255,.5);border-radius:50%;right:-40px;top:15px}
.vale-category-card img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:.38;mix-blend-mode:multiply;transition:transform .5s ease}
.vale-category-card:hover img{transform:scale(1.04)}
.vale-category-card>*:not(img){position:relative;z-index:1}
.vale-category-card h3{font:2.6rem Georgia,serif}
.vale-category-links{display:flex;flex-wrap:wrap;gap:.5rem}
.vale-category-links a{border:1px solid rgba(255,255,255,.65);border-radius:99px;padding:.4rem .7rem;color:#fff;text-decoration:none;font-size:.78rem;backdrop-filter:blur(4px)}
.vale-category-links a:hover{background:#fff;color:var(--ink)}
.vale-about{background:var(--paper);padding:clamp(2rem,6vw,5rem)}
.vale-about-copy{max-width:650px;color:var(--muted);line-height:1.9}
.vale-search{max-width:540px}
.vale-search .form-control,.vale-search .btn{border-radius:0}
@media(max-width:767.98px){.vale-hero{grid-template-columns:1fr}.vale-hero-art{min-height:330px}.vale-section{padding:3.5rem 0}.vale-category-card{min-height:280px}.vale-campaign{height:150px}.vale-section-heading{align-items:flex-start;flex-direction:column}}
@media(prefers-reduced-motion:reduce){.vale-home *{scroll-behavior:auto!important;transition:none!important}}
</style>

<div class="vale-home">
    <section class="vale-hero rounded-3">
        <div class="vale-hero-copy">
            <span class="vale-eyebrow">VALE · Curated silhouettes</span>
            <h1>Make room<br>for <em>your</em> style.</h1>
            <p>Thoughtful everyday pieces for the way you move, work, and unwind. Find the next favorite in your wardrobe.</p>
            <div class="vale-hero-actions">
                <a class="btn btn-dark px-4 py-2" href="shop.php">Explore the collection <i class="bi bi-arrow-up-right ms-1"></i></a>
                <a class="btn btn-outline-dark px-4 py-2" href="#categories">Shop by category</a>
            </div>
            <form class="input-group vale-search mt-4" action="shop.php" method="get">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search"></i></span>
                <input class="form-control border-start-0" name="q" type="search" placeholder="Find your next favorite" aria-label="Search products">
                <button class="btn btn-dark px-3" type="submit">Search</button>
            </form>
        </div>
        <div class="vale-hero-art">
            <?php if (!empty($newArrivals[0]['img'])): ?>
                <img src="<?=e($newArrivals[0]['img'])?>" alt="<?=e($newArrivals[0]['title'])?>">
            <?php endif; ?>
            <div class="vale-hero-stamp">Wear it<br>your way</div>
        </div>
    </section>

    <?php if ($banners): ?>
    <section class="row g-3 mt-2" aria-label="VALE promotions">
        <?php foreach ($banners as $banner): ?>
            <div class="col-md-6"><a class="vale-campaign rounded-2" href="<?=e($banner['link_url'] ?: '#new-arrivals')?>">
                <img src="<?=e($banner['image_url'])?>" alt="">
                <span><?=e($banner['title'] ?: 'Discover VALE')?></span>
            </a></div>
        <?php endforeach; ?>
    </section>
    <?php endif; ?>

    <section class="vale-section" id="new-arrivals">
        <div class="vale-section-heading">
            <div><span class="vale-eyebrow">Just landed</span><h2 class="mt-2">New arrivals</h2></div>
            <a class="link-dark text-decoration-none" href="shop.php">Shop all pieces <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="row g-4"><?php render_product_cards($newArrivals, $wishlist); ?></div>
    </section>

    <section class="vale-section pt-0" id="popular">
        <div class="vale-section-heading">
            <div><span class="vale-eyebrow">Loved by the VALE community</span><h2 class="mt-2">Popular right now</h2></div>
            <a class="link-dark text-decoration-none" href="shop.php">Explore the collection <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="row g-4"><?php render_product_cards($popularProducts, $wishlist); ?></div>
    </section>

    <section class="vale-section pt-0" id="categories">
        <div class="vale-section-heading">
            <div><span class="vale-eyebrow">Find your fit</span><h2 class="mt-2">Shop by category</h2></div>
            <p class="text-muted mb-1">Everyday essentials, considered for you.</p>
        </div>
        <div class="row g-4">
            <?php foreach (['Men', 'Women'] as $sectionName): if (!isset($sections[$sectionName])) continue; $section = $sections[$sectionName]; ?>
                <div class="col-md-6">
                    <article class="vale-category-card rounded-2">
                        <?php if (!empty($categoryImages[$sectionName])): ?><img src="<?=e($categoryImages[$sectionName])?>" alt="" loading="lazy"><?php endif; ?>
                        <div><span class="vale-eyebrow text-white-50">The VALE edit</span><h3 class="mt-2 mb-0"><?=$sectionName?></h3></div>
                        <div class="vale-category-links">
                            <?php foreach ($section['categories'] as $category): ?>
                                <a href="shop.php?cat=<?=$category['category_id']?>"><?=e($category['category_name'])?></a>
                            <?php endforeach; ?>
                            <a href="shop.php?sec=<?=$section['section_id']?>">Shop all <?=$sectionName?></a>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="vale-section pt-0" id="about">
        <div class="vale-about rounded-3">
            <div class="row align-items-center g-4">
                <div class="col-lg-4"><span class="vale-eyebrow">A little about us</span><h2 class="mt-2">Less, but<br>more considered.</h2></div>
                <div class="col-lg-8"><p class="vale-about-copy mb-3">VALE is a clothing destination for pieces that feel as good as they look. We bring together versatile silhouettes, considered details, and everyday comfort—so getting dressed feels more like you.</p>
                    <a href="#categories" class="link-dark text-decoration-none">Find your next favorite <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>
        </div>
    </section>
</div>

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
