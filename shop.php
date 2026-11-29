<?php
require 'includes/header.php';
require 'includes/product_cards.php';

$q = trim($_GET['q'] ?? '');
$cat = (int)($_GET['cat'] ?? 0);
$sec = (int)($_GET['sec'] ?? 0);
$minInput = trim($_GET['min'] ?? '');
$maxInput = trim($_GET['max'] ?? '');
$sort = $_GET['sort'] ?? 'new';
$orders = ['new' => 'p.created_at DESC', 'low' => 'COALESCE(p.sale_price,p.price) ASC', 'high' => 'COALESCE(p.sale_price,p.price) DESC'];
if (!isset($orders[$sort])) $sort = 'new';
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
$sectionList = $pdo->query('SELECT * FROM sections ORDER BY section_id')->fetchAll();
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
    $st = $pdo->prepare($sql . ' ORDER BY ' . $orders[$sort]);
    $st->execute($args);
    $products = $st->fetchAll();
}

$wishlist = [];
if (isset($_SESSION['uid'])) {
    $st = $pdo->prepare('SELECT product_id FROM wishlists WHERE user_id=?');
    $st->execute([$_SESSION['uid']]);
    $wishlist = $st->fetchAll(PDO::FETCH_COLUMN);
}

// helper: current filters as a URL, with some keys changed/removed
function shop_url(array $change = []) {
    $p = array_filter(array_merge($_GET, $change), function ($v) { return $v !== '' && $v !== null && $v !== '0' && $v !== 0; });
    return 'shop.php' . ($p ? '?' . http_build_query($p) : '') . '#shop-results';
}
$catName = ''; foreach ($categories as $c) if ($c['category_id'] == $cat) $catName = $c['category_name'];
$secName = ''; foreach ($sectionList as $s) if ($s['section_id'] == $sec) $secName = $s['section_name'];
$chips = [];
if ($q !== '') $chips[] = ['Search: ' . $q, shop_url(['q' => ''])];
if ($secName) $chips[] = [$secName, shop_url(['sec' => ''])];
if ($catName) $chips[] = [$catName, shop_url(['cat' => ''])];
if ($minInput !== '') $chips[] = ['Min ' . $minInput, shop_url(['min' => ''])];
if ($maxInput !== '') $chips[] = ['Max ' . $maxInput, shop_url(['max' => ''])];
?>
<style>
body{background:#0b0d12}
.vs{--card:#12151c;--line:#232733;--ink:#f2f1ec;--muted:#8d93a1;--gold:#c9a96e;--gold-2:#dcbf86;color:var(--ink);overflow-x:clip}
.vs a{transition:color .25s,background .25s,border-color .25s,transform .25s}
.vs-eyebrow{display:inline-block;font-size:.72rem;letter-spacing:.22em;text-transform:uppercase;color:var(--gold)}
.js .rv{opacity:0;transform:translateY(26px);transition:opacity .65s ease,transform .65s ease;transition-delay:var(--d,0s)}
.js .rv.in{opacity:1;transform:none}

/* hero */
.vs-hero{position:relative;overflow:hidden;isolation:isolate;background:var(--card);border:1px solid var(--line);border-radius:1.25rem;
 padding:clamp(1.75rem,5vw,3.75rem);display:grid;grid-template-columns:1fr auto;align-items:end;gap:1.5rem}
.vs-hero:before{content:"";position:absolute;z-index:-1;width:440px;height:440px;border-radius:50%;right:-120px;top:-180px;filter:blur(80px);opacity:.28;
 background:radial-gradient(circle,var(--gold),transparent 65%);animation:vglow 9s ease-in-out infinite alternate}
@keyframes vglow{to{transform:translate(-40px,30px) scale(1.15)}}
.vs-hero h1{font-family:Georgia,serif;font-size:clamp(2.4rem,5vw,4.2rem);letter-spacing:-.045em;line-height:1.02;color:#fff;margin:.9rem 0 .8rem}
.vs-hero h1 .ln{display:block;overflow:hidden;padding-bottom:.08em}
.vs-hero h1 .ln>span{display:block;transform:translateY(110%);animation:vline .85s cubic-bezier(.2,.8,.2,1) forwards}
@keyframes vline{to{transform:none}}
.vs-hero p{color:var(--muted);margin:0;max-width:460px;line-height:1.75}
.vs-count{text-align:right}
.vs-count b{display:block;font:clamp(2.6rem,5vw,4rem) Georgia,serif;color:var(--gold);line-height:1}
.vs-count small{color:var(--muted);letter-spacing:.18em;text-transform:uppercase;font-size:.7rem}

/* section tabs + filter bar */
.vs-tabs{display:flex;flex-wrap:wrap;gap:.5rem;margin:1.75rem 0 1rem}
.vs-tab{height:40px;padding:0 1.15rem;display:inline-flex;align-items:center;border:1px solid var(--line);border-radius:99px;color:#b7bcc8;text-decoration:none;font-size:.85rem;background:var(--card)}
.vs-tab:hover{border-color:var(--gold);color:#fff;transform:translateY(-2px)}
.vs-tab.on{background:var(--gold);border-color:var(--gold);color:#0b0d12;font-weight:600}
.vs-bar{display:grid;grid-template-columns:minmax(0,2fr) minmax(0,1.6fr) minmax(0,.9fr) minmax(0,.9fr) minmax(0,1.2fr) 48px;gap:.6rem;
 padding:.9rem;background:var(--card);border:1px solid var(--line);border-radius:1rem}
.vs-field{position:relative;display:flex;align-items:center}
.vs-field>i{position:absolute;left:1rem;color:var(--muted);pointer-events:none}
.vs-bar input,.vs-bar select{width:100%;height:46px;background:#0b0d12;border:1px solid var(--line);border-radius:.7rem;color:#fff;padding:0 1rem;font-size:.9rem;transition:.25s}
.vs-field>i+input{padding-left:2.6rem}
.vs-bar select{appearance:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' fill='none' stroke='%238d93a1' stroke-width='2'%3E%3Cpath d='M1 1l5 5 5-5'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 1rem center;padding-right:2.4rem}
.vs-bar input::placeholder{color:#626878}
.vs-bar input:focus,.vs-bar select:focus{outline:0;border-color:var(--gold);box-shadow:0 0 0 .2rem rgba(201,169,110,.18)}
.vs-bar option{background:#12151c}
.vs-go{height:46px;width:48px;border:0;border-radius:.7rem;background:var(--gold);color:#0b0d12;display:inline-flex;align-items:center;justify-content:center;font-size:1.05rem;transition:.25s}
.vs-go:hover{background:var(--gold-2);transform:translateY(-2px)}

/* chips + result head */
.vs-chips{display:flex;flex-wrap:wrap;gap:.5rem;margin-top:1rem}
.vs-chip{display:inline-flex;align-items:center;gap:.5rem;height:34px;padding:0 .9rem;border-radius:99px;background:#1b1f29;border:1px solid var(--line);color:#d6d8de;text-decoration:none;font-size:.8rem}
.vs-chip:hover{border-color:var(--gold);color:var(--gold)}
.vs-head{display:flex;justify-content:space-between;align-items:center;gap:1rem;margin:2rem 0 1.5rem}
.vs-head h2{font-family:Georgia,serif;font-size:1.7rem;letter-spacing:-.03em;color:#fff;margin:0}
.vs-head a{color:var(--muted);text-decoration:none;font-size:.85rem}.vs-head a:hover{color:var(--gold)}
.vs-warn{display:flex;gap:.75rem;align-items:center;margin-top:1rem;padding:.9rem 1.1rem;border:1px solid #5a4a2c;background:#241d10;color:#e8c98a;border-radius:.75rem}
.vs-empty{text-align:center;padding:4rem 1rem;border:1px dashed var(--line);border-radius:1rem;color:var(--muted)}
.vs-empty i{display:block;font-size:2.4rem;color:var(--gold);margin-bottom:.75rem}
.vs-empty a{display:inline-flex;margin-top:1rem;height:44px;padding:0 1.4rem;align-items:center;border-radius:99px;background:var(--gold);color:#0b0d12;font-weight:600;text-decoration:none}

/* product cards (markup from product_cards.php) */
.vs .pcard h6,.vs .pcard strong{color:#fff}
.vs .pcard .bg-light{background:var(--card)!important;border-radius:.75rem}
.vs .pcard img{border-radius:.75rem}
.vs .pcard del,.vs .pcard .text-muted{color:#6c7280!important}
.vs .pcard .btn-outline-dark{color:#d6d8de;border-color:#2b303d;border-radius:99px}
.vs .pcard .btn-outline-dark:hover{background:var(--gold);border-color:var(--gold);color:#0b0d12}
.vs .pcard .btn-light{background:rgba(13,15,20,.78);color:#fff;border:1px solid #2b303d;backdrop-filter:blur(6px);transition:.25s}
.vs .pcard .btn-light:hover{background:var(--gold);color:#0b0d12;transform:scale(1.1)}
.vs .pcard .badge.bg-dark{background:var(--gold)!important;color:#0b0d12}

@media(max-width:991.98px){.vs-bar{grid-template-columns:1fr 1fr}.vs-bar .vs-field:first-child{grid-column:1/-1}.vs-go{width:100%;grid-column:1/-1}}
@media(max-width:575.98px){.vs-hero{grid-template-columns:1fr}.vs-count{text-align:left}.vs-bar{grid-template-columns:1fr}.vs-head{flex-direction:column;align-items:flex-start}}
@media(prefers-reduced-motion:reduce){.vs *,.vs *:before{animation:none!important;transition:none!important}.js .rv{opacity:1;transform:none}.vs-hero h1 .ln>span{transform:none}}

#qv .modal-content{background:#12151c;color:#f2f1ec;border:1px solid #232733;border-radius:1rem}
#qv .text-muted{color:#8d93a1!important}
#qv .btn-dark{background:#c9a96e;border-color:#c9a96e;color:#0b0d12;font-weight:600}
#qv .btn-dark:hover{background:#dcbf86;border-color:#dcbf86}
</style>
<script>document.documentElement.classList.add('js')</script>

<div class="vs">
<section class="vs-hero">
    <div>
        <span class="vs-eyebrow">The VALE collection</span>
        <h1><span class="ln"><span>Find your next</span></span><span class="ln"><span>favorite.</span></span></h1>
        <p>Considered pieces for every day, every plan, and every version of you.</p>
    </div>
    <div class="vs-count"><b data-count="<?=count($products)?>"><?=count($products)?></b><small>pieces to explore</small></div>
</section>

<div class="vs-tabs rv">
    <a class="vs-tab<?=!$sec ? ' on' : ''?>" href="<?=e(shop_url(['sec' => '', 'cat' => '']))?>">All</a>
    <?php foreach ($sectionList as $s): ?>
        <a class="vs-tab<?=$sec == $s['section_id'] ? ' on' : ''?>" href="<?=e(shop_url(['sec' => $s['section_id'], 'cat' => '']))?>"><?=e($s['section_name'])?></a>
    <?php endforeach; ?>
</div>

<section id="shop-results">
    <form class="vs-bar rv" action="shop.php#shop-results" method="get">
        <?php if ($sec): ?><input type="hidden" name="sec" value="<?=$sec?>"><?php endif; ?>
        <div class="vs-field"><i class="bi bi-search"></i><input name="q" value="<?=e($q)?>" placeholder="Search products" aria-label="Search products" autocomplete="off"></div>
        <div class="vs-field"><select name="cat" aria-label="Choose a category">
            <option value="0">All categories</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?=$category['category_id']?>" <?=$cat == $category['category_id'] ? 'selected' : ''?>><?=e($category['section_name'].' / '.$category['category_name'])?></option>
            <?php endforeach; ?>
        </select></div>
        <div class="vs-field"><input name="min" type="number" min="0" step="0.01" value="<?=e($minInput)?>" placeholder="Min price" aria-label="Minimum price"></div>
        <div class="vs-field"><input name="max" type="number" min="0" step="0.01" value="<?=e($maxInput)?>" placeholder="Max price" aria-label="Maximum price"></div>
        <div class="vs-field"><select name="sort" aria-label="Sort by">
            <option value="new" <?=$sort === 'new' ? 'selected' : ''?>>Newest first</option>
            <option value="low" <?=$sort === 'low' ? 'selected' : ''?>>Price: low to high</option>
            <option value="high" <?=$sort === 'high' ? 'selected' : ''?>>Price: high to low</option>
        </select></div>
        <button class="vs-go" aria-label="Apply filters"><i class="bi bi-funnel"></i></button>
    </form>

    <?php if ($chips): ?><div class="vs-chips">
        <?php foreach ($chips as [$label, $url]): ?><a class="vs-chip" href="<?=e($url)?>"><?=e($label)?> <i class="bi bi-x-lg"></i></a><?php endforeach; ?>
    </div><?php endif; ?>
    <?php if ($filterError): ?><div class="vs-warn"><i class="bi bi-exclamation-triangle"></i><?=e($filterError)?></div><?php endif; ?>

    <div class="vs-head">
        <h2><?= $q ? 'Search results' : 'All pieces' ?></h2>
        <a href="shop.php"><i class="bi bi-arrow-counterclockwise me-1"></i>Clear filters</a>
    </div>

    <div class="row g-4" id="vs-grid">
        <?php if ($products): render_product_cards($products, $wishlist); elseif (!$filterError): ?>
            <div class="col-12"><div class="vs-empty"><i class="bi bi-bag-x"></i>No products match those filters.<br><a href="shop.php">Browse everything</a></div></div>
        <?php endif; ?>
    </div>
</section>
</div>

<div class="modal fade" id="qv" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content p-3" id="qvb"></div></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    document.querySelectorAll('#vs-grid > [class*="col"]').forEach(function (el, i) {
        el.classList.add('rv'); el.style.setProperty('--d', (i % 4) * 0.07 + 's');
    });
    var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (es) {
        es.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
    }, {threshold: 0.1, rootMargin: '0px 0px -30px 0px'}) : null;
    document.querySelectorAll('.rv').forEach(function (el) { io ? io.observe(el) : el.classList.add('in'); });

    // count-up for the hero number
    var n = document.querySelector('[data-count]');
    if (n && !matchMedia('(prefers-reduced-motion:reduce)').matches) {
        var to = +n.dataset.count, t0 = null;
        (function step(t) { if (!t0) t0 = t; var p = Math.min((t - t0) / 800, 1); n.textContent = Math.round(to * (1 - Math.pow(1 - p, 3))); if (p < 1) requestAnimationFrame(step); })(performance.now());
    }
    // changing a dropdown applies it right away
    document.querySelectorAll('.vs-bar select').forEach(function (s) { s.addEventListener('change', function () { s.form.submit(); }); });
})();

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