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
$categoryImages = [
    'Men' => 'uploads/menoutfits.jpg',
    'Women' => 'uploads/woemnourfits.jpg',
];
$banners = $pdo->query('SELECT * FROM banners WHERE is_active=1 AND image_url IS NOT NULL AND image_url<>"" ORDER BY banner_id DESC')->fetchAll();

$wishlist = [];
if (isset($_SESSION['uid'])) {
    $st = $pdo->prepare('SELECT product_id FROM wishlists WHERE user_id=?');
    $st->execute([$_SESSION['uid']]);
    $wishlist = $st->fetchAll(PDO::FETCH_COLUMN);
}
?>
<style>
body{background:#0b0d12}
.vale-home{--bg:#0b0d12;--card:#12151c;--line:#232733;--ink:#f2f1ec;--muted:#8d93a1;--gold:#c9a96e;--gold-2:#dcbf86;color:var(--ink);overflow-x:clip}
.vale-home a{transition:color .25s,background .25s,border-color .25s,transform .25s}
.vale-eyebrow{display:inline-block;font-size:.72rem;letter-spacing:.22em;text-transform:uppercase;color:var(--gold)}

/* ---------- scroll reveal ---------- */
.js .rv{opacity:0;transform:translateY(28px);transition:opacity .7s ease,transform .7s ease;transition-delay:var(--d,0s)}
.js .rv.in{opacity:1;transform:none}

/* ---------- hero ---------- */
.vale-hero{position:relative;display:grid;grid-template-columns:1.05fr .95fr;align-items:center;gap:clamp(1.5rem,4vw,4rem);
 min-height:560px;padding:clamp(1.75rem,5vw,4.5rem);background:var(--card);border:1px solid var(--line);border-radius:1.25rem;overflow:hidden;isolation:isolate}
.vale-glow{position:absolute;z-index:-1;width:520px;height:520px;border-radius:50%;filter:blur(90px);opacity:.28;background:radial-gradient(circle,var(--gold),transparent 65%);
 top:-160px;right:-120px;animation:vglow 9s ease-in-out infinite alternate}
.vale-glow.b{left:-180px;bottom:-240px;top:auto;right:auto;opacity:.14;animation-delay:-4s}
@keyframes vglow{to{transform:translate(-40px,30px) scale(1.15)}}
.vale-hero-copy{display:flex;flex-direction:column;align-items:flex-start}
.vale-hero h1{font-family:Georgia,serif;font-size:clamp(2.9rem,6vw,5.6rem);line-height:1;letter-spacing:-.05em;margin:1.2rem 0 1.4rem;color:#fff}
.vale-hero h1 .ln{display:block;overflow:hidden;padding-bottom:.08em}
.vale-hero h1 .ln>span{display:block;transform:translateY(110%);animation:vline .9s cubic-bezier(.2,.8,.2,1) forwards}
.vale-hero h1 .ln:nth-child(2)>span{animation-delay:.12s}
@keyframes vline{to{transform:none}}
.vale-hero h1 em{font-style:italic;font-weight:400;color:var(--gold)}
.vale-hero-copy p{max-width:420px;color:var(--muted);line-height:1.8;margin:0}
.vale-hero-actions{display:flex;flex-wrap:wrap;gap:.75rem;margin:1.75rem 0 0}
.vale-btn{display:inline-flex;align-items:center;gap:.5rem;height:48px;padding:0 1.6rem;border-radius:99px;font-weight:600;font-size:.92rem;text-decoration:none;border:1px solid transparent}
.vale-btn.gold{background:var(--gold);color:#0b0d12}.vale-btn.gold:hover{background:var(--gold-2);transform:translateY(-2px)}
.vale-btn.ghost{border-color:#2f3442;color:var(--ink)}.vale-btn.ghost:hover{border-color:var(--gold);color:var(--gold);transform:translateY(-2px)}
.vale-search{display:flex;align-items:center;width:100%;max-width:460px;height:50px;margin-top:1.75rem;background:#0b0d12;border:1px solid var(--line);border-radius:99px;padding:0 .35rem 0 1.1rem;transition:.25s}
.vale-search:focus-within{border-color:var(--gold);box-shadow:0 0 0 .2rem rgba(201,169,110,.18)}
.vale-search i{color:var(--muted)}
.vale-search input{flex:1;min-width:0;background:none;border:0;outline:0;color:#fff;padding:0 .75rem;height:100%}
.vale-search button{height:38px;padding:0 1.2rem;border:0;border-radius:99px;background:var(--gold);color:#0b0d12;font-weight:600}
.vale-search button:hover{background:var(--gold-2)}

.vale-hero-art{position:relative;perspective:900px;display:flex;justify-content:center}
.vale-art-card{position:relative;width:min(100%,430px);aspect-ratio:4/5;border-radius:1rem;overflow:hidden;background:linear-gradient(150deg,#2a2e3a,#14171f);
 border:1px solid var(--line);box-shadow:0 30px 70px rgba(0,0,0,.55);transform:rotateX(var(--rx,0deg)) rotateY(var(--ry,0deg));transition:transform .25s ease-out}
.vale-art-card img{width:100%;height:100%;object-fit:cover;transition:transform .8s ease}
.vale-art-card:hover img{transform:scale(1.05)}
.vale-art-card:after{content:"";position:absolute;inset:0;background:linear-gradient(to top,rgba(11,13,18,.55),transparent 45%)}
.vale-ring{position:absolute;border:1px dashed rgba(201,169,110,.35);border-radius:50%;pointer-events:none;animation:vspin 40s linear infinite}
.vale-ring.r1{width:78%;aspect-ratio:1;top:-8%;right:-10%}.vale-ring.r2{width:52%;aspect-ratio:1;bottom:-6%;left:2%;animation-direction:reverse}
@keyframes vspin{to{transform:rotate(360deg)}}
.vale-stamp{position:absolute;z-index:3;right:2%;bottom:6%;width:112px;height:112px;border-radius:50%;display:grid;place-items:center;text-align:center;
 background:var(--gold);color:#0b0d12;font-size:.66rem;font-weight:700;letter-spacing:.14em;text-transform:uppercase;line-height:1.5;animation:vfloat 5s ease-in-out infinite}
@keyframes vfloat{50%{transform:translateY(-12px) rotate(8deg)}}

/* ---------- marquee ---------- */
.vale-marquee{margin:1.5rem 0 0;border-block:1px solid var(--line);overflow:hidden;white-space:nowrap}
.vale-track{display:inline-flex;animation:vmarq 30s linear infinite}
.vale-marquee:hover .vale-track{animation-play-state:paused}
.vale-track span{display:inline-flex;align-items:center;gap:2.2rem;padding:1rem 1.1rem 1rem 0;font:1.25rem Georgia,serif;color:#a9aebb}
.vale-track span:after{content:"";width:6px;height:6px;border-radius:50%;background:var(--gold)}
@keyframes vmarq{to{transform:translateX(-50%)}}

/* ---------- trust strip ---------- */
.vale-trust{display:grid;grid-template-columns:repeat(3,1fr);gap:1rem;margin-top:1.5rem}
.vale-trust>div{display:flex;align-items:center;gap:1rem;padding:1.1rem 1.25rem;background:var(--card);border:1px solid var(--line);border-radius:.9rem;transition:.3s}
.vale-trust>div:hover{border-color:var(--gold);transform:translateY(-4px)}
.vale-trust i{flex:none;width:46px;height:46px;border-radius:50%;display:grid;place-items:center;background:#1b1f29;color:var(--gold);font-size:1.2rem}
.vale-trust b{display:block;color:#fff;font-size:.92rem}.vale-trust small{color:var(--muted)}

/* ---------- sections ---------- */
.vale-section{padding:5rem 0 0}
.vale-section-heading{display:flex;justify-content:space-between;align-items:flex-end;gap:1rem;margin-bottom:2rem}
.vale-section-heading h2{font-family:Georgia,serif;font-size:clamp(2rem,4vw,3.1rem);letter-spacing:-.04em;color:#fff;margin:.5rem 0 0;line-height:1.05}
.vale-more{color:var(--muted);text-decoration:none;white-space:nowrap;display:inline-flex;align-items:center;gap:.4rem}
.vale-more:hover{color:var(--gold)}.vale-more:hover i{transform:translateX(4px)}.vale-more i{transition:transform .25s}
.vale-note{color:var(--muted);margin:0}

/* promo banners */
.vale-campaign{position:relative;display:block;height:190px;overflow:hidden;border-radius:1rem;border:1px solid var(--line);color:#fff;text-decoration:none}
.vale-campaign img{width:100%;height:100%;object-fit:cover;filter:brightness(.6);transition:transform .6s ease,filter .4s}
.vale-campaign:hover img{transform:scale(1.06);filter:brightness(.75)}
.vale-campaign span{position:absolute;left:1.5rem;bottom:1.25rem;font:1.6rem Georgia,serif}

/* product cards (markup comes from product_cards.php) */
.vale-home .pcard h6,.vale-home .pcard strong{color:#fff}
.vale-home .pcard .bg-light{background:var(--card)!important;border-radius:.75rem}
.vale-home .pcard img{border-radius:.75rem}
.vale-home .pcard del,.vale-home .pcard .text-muted{color:#6c7280!important}
.vale-home .pcard .btn-outline-dark{color:#d6d8de;border-color:#2b303d;border-radius:99px}
.vale-home .pcard .btn-outline-dark:hover{background:var(--gold);border-color:var(--gold);color:#0b0d12}
.vale-home .pcard .btn-light{background:rgba(13,15,20,.78);color:#fff;border:1px solid #2b303d;backdrop-filter:blur(6px);transition:.25s}
.vale-home .pcard .btn-light:hover{background:var(--gold);color:#0b0d12;transform:scale(1.1)}
.vale-home .pcard .badge.bg-dark{background:var(--gold)!important;color:#0b0d12}

/* category cards */
.vcat{display:flex;flex-direction:column;height:100%;background:var(--card);border:1px solid var(--line);border-radius:1rem;overflow:hidden;transition:border-color .3s}
.vcat:hover,.vcat:focus-within{border-color:#3a4152}
.vcat-hero{position:relative;display:block;aspect-ratio:16/10;overflow:hidden;color:#fff;text-decoration:none;background:linear-gradient(150deg,#232733,#12151c)}
.vcat-hero img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:.7;transition:transform .8s cubic-bezier(.2,.7,.2,1),opacity .4s}
.vcat-hero:hover img{transform:scale(1.05);opacity:.85}
.vcat-hero:after{content:"";position:absolute;inset:0;background:linear-gradient(to top,rgba(11,13,18,.9),rgba(11,13,18,.05) 65%)}
.vcat-title{position:absolute;z-index:1;left:1.5rem;bottom:1.25rem}
.vcat-title small{display:block;font-size:.72rem;letter-spacing:.22em;text-transform:uppercase;color:var(--gold)}
.vcat-title b{display:block;font:400 clamp(2.4rem,4.5vw,3.4rem)/1.05 Georgia,serif;letter-spacing:-.04em;margin-top:.3rem}
.vcat-go{position:absolute;z-index:1;right:1.25rem;bottom:1.4rem;display:inline-flex;align-items:center;gap:.4rem;height:36px;padding:0 1rem;border:1px solid rgba(255,255,255,.35);border-radius:99px;font-size:.8rem;font-weight:600;backdrop-filter:blur(6px);transition:background .25s,border-color .25s,color .25s}
.vcat-hero:hover .vcat-go,.vcat-hero:focus-visible .vcat-go{background:var(--gold);border-color:var(--gold);color:#0b0d12}
.vcat-list{list-style:none;margin:0;padding:.35rem 1.5rem .6rem;display:grid;grid-template-columns:1fr 1fr;column-gap:2rem}
.vcat-list a{display:flex;align-items:center;justify-content:space-between;gap:.75rem;padding:.95rem 0;border-bottom:1px solid var(--line);color:#d6d8de;text-decoration:none;font-size:.92rem}
.vcat-list a i{color:var(--muted);font-size:.9rem;transition:transform .25s,color .25s}
.vcat-list a:hover,.vcat-list a:focus-visible{color:var(--gold)}
.vcat-list a:hover i,.vcat-list a:focus-visible i{color:var(--gold);transform:translateX(4px)}
.vcat-hero:focus-visible,.vcat-list a:focus-visible{outline:2px solid var(--gold);outline-offset:-2px}
@media(max-width:575.98px){.vcat-list{grid-template-columns:1fr}.vcat-hero{aspect-ratio:4/3}}

/* about */
.vale-about{position:relative;overflow:hidden;background:var(--card);border:1px solid var(--line);border-radius:1.25rem;padding:clamp(2rem,6vw,4.5rem)}
.vale-about:before{content:"";position:absolute;width:380px;height:380px;border-radius:50%;right:-120px;top:-140px;background:radial-gradient(circle,rgba(201,169,110,.2),transparent 65%)}
.vale-about>.row{position:relative}
.vale-about h2{font-family:Georgia,serif;font-size:clamp(2rem,4vw,3rem);letter-spacing:-.04em;color:#fff;margin:.5rem 0 0;line-height:1.1}
.vale-about-copy{max-width:620px;color:var(--muted);line-height:1.9;margin:0 0 1.25rem}
.vale-end{padding-bottom:1rem}

@media(max-width:991.98px){.vale-hero{grid-template-columns:1fr;min-height:0}.vale-hero-art{order:-1}.vale-art-card{width:min(100%,340px)}.vale-trust{grid-template-columns:1fr}}
@media(max-width:767.98px){.vale-section{padding-top:3.5rem}.vale-section-heading{flex-direction:column;align-items:flex-start}.vale-campaign{height:150px}.vale-stamp{width:92px;height:92px;font-size:.58rem}}
@media(prefers-reduced-motion:reduce){.vale-home *,.vale-home *:before,.vale-home *:after{animation:none!important;transition:none!important}.js .rv{opacity:1;transform:none}.vale-hero h1 .ln>span{transform:none}}

/* quick-view modal (lives outside .vale-home) */
#qv .modal-content{background:#12151c;color:#f2f1ec;border:1px solid #232733;border-radius:1rem}
#qv .text-muted{color:#8d93a1!important}
#qv .btn-dark{background:#c9a96e;border-color:#c9a96e;color:#0b0d12;font-weight:600}
#qv .btn-dark:hover{background:#dcbf86;border-color:#dcbf86}
</style>
<script>document.documentElement.classList.add('js')</script>

<div class="vale-home">
    <section class="vale-hero" id="vhero">
        <span class="vale-glow"></span><span class="vale-glow b"></span>
        <div class="vale-hero-copy">
            <span class="vale-eyebrow">VALE &middot; Curated silhouettes</span>
            <h1><span class="ln"><span>Make room</span></span><span class="ln"><span>for <em>your</em> style.</span></span></h1>
            <p>Thoughtful everyday pieces for the way you move, work, and unwind. Find the next favorite in your wardrobe.</p>
            <div class="vale-hero-actions">
                <a class="vale-btn gold" href="shop.php">Explore the collection <i class="bi bi-arrow-up-right"></i></a>
                <a class="vale-btn ghost" href="#categories">Shop by category</a>
            </div>
            <form class="vale-search" action="shop.php" method="get">
                <i class="bi bi-search"></i>
                <input name="q" type="search" placeholder="Find your next favorite" aria-label="Search products" autocomplete="off">
                <button type="submit">Search</button>
            </form>
        </div>
        <div class="vale-hero-art">
            <span class="vale-ring r1"></span><span class="vale-ring r2"></span>
            <div class="vale-art-card" id="vart">
                <?php if (!empty($newArrivals[0]['img'])): ?>
                    <img src="<?=e($newArrivals[0]['img'])?>" alt="<?=e($newArrivals[0]['title'])?>">
                <?php endif; ?>
            </div>
            <div class="vale-stamp">Wear it<br>your way</div>
        </div>
    </section>

    <div class="vale-marquee rv" aria-hidden="true"><div class="vale-track">
        <?php for ($i = 0; $i < 2; $i++): foreach (['New arrivals', 'Mens wear', 'Women swear', 'Shoes', 'Curated silhouettes', 'Everyday essentials'] as $word) echo '<span>' . $word . '</span>'; endfor; ?>
    </div></div>

    <div class="vale-trust">
        <div class="rv"><i class="bi bi-shield-lock"></i><span><b>Secure checkout</b><small>Protected payment gateways</small></span></div>
        <div class="rv" style="--d:.1s"><i class="bi bi-truck"></i><span><b>Track every order</b><small>Status updates from pending to delivered</small></span></div>
        <div class="rv" style="--d:.2s"><i class="bi bi-credit-card"></i><span><b>Pay your way</b><small>Card, PayPal or cash on delivery</small></span></div>
    </div>

    <?php if ($banners): ?>
    <section class="row g-3 mt-2" aria-label="VALE promotions">
        <?php foreach ($banners as $banner): ?>
            <div class="col-md-6 rv"><a class="vale-campaign" href="<?=e($banner['link_url'] ?: '#new-arrivals')?>">
                <img src="<?=e($banner['image_url'])?>" alt="">
                <span><?=e($banner['title'] ?: 'Discover VALE')?></span>
            </a></div>
        <?php endforeach; ?>
    </section>
    <?php endif; ?>

    <section class="vale-section" id="new-arrivals">
        <div class="vale-section-heading rv">
            <div><span class="vale-eyebrow">Just landed</span><h2>New arrivals</h2></div>
            <a class="vale-more" href="shop.php">Shop all pieces <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="row g-4"><?php render_product_cards($newArrivals, $wishlist); ?></div>
    </section>

    <section class="vale-section" id="popular">
        <div class="vale-section-heading rv">
            <div><span class="vale-eyebrow">Loved by the VALE community</span><h2>Popular right now</h2></div>
            <a class="vale-more" href="shop.php">Explore the collection <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="row g-4"><?php render_product_cards($popularProducts, $wishlist); ?></div>
    </section>

    <section class="vale-section" id="categories">
        <div class="vale-section-heading rv">
            <div><span class="vale-eyebrow">Find your fit</span><h2>Shop by category</h2></div>
            <p class="vale-note">Everyday essentials, considered for you.</p>
        </div>
        <div class="row g-4">
            <?php foreach (['Men', 'Women'] as $sectionName): if (!isset($sections[$sectionName])) continue; $section = $sections[$sectionName]; ?>
                <div class="col-md-6">
                    <article class="vcat">
                        <a class="vcat-hero" href="shop.php?sec=<?=(int)$section['section_id']?>" aria-label="Shop all <?=e($sectionName)?>">
                            <?php if (!empty($categoryImages[$sectionName])): ?><img src="<?=e($categoryImages[$sectionName])?>" alt="" loading="lazy"><?php endif; ?>
                            <span class="vcat-title"><small>The VALE edit</small><b><?=e($sectionName)?></b></span>
                            <span class="vcat-go">Shop all <i class="bi bi-arrow-up-right"></i></span>
                        </a>
                        <ul class="vcat-list">
                            <?php foreach ($section['categories'] as $category): ?>
                                <li><a href="shop.php?cat=<?=(int)$category['category_id']?>"><span><?=e($category['category_name'])?></span><i class="bi bi-arrow-right"></i></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="vale-section vale-end" id="about">
        <div class="vale-about rv">
            <div class="row align-items-center g-4">
                <div class="col-lg-4"><span class="vale-eyebrow">A little about us</span><h2>Less, but<br>more considered.</h2></div>
                <div class="col-lg-8"><p class="vale-about-copy">VALE is a clothing destination for pieces that feel as good as they look. We bring together versatile silhouettes, considered details, and everyday comfort, so getting dressed feels more like you.</p>
                    <a class="vale-more" href="#categories">Find your next favorite <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>
        </div>
    </section>
</div>

<div class="modal fade" id="qv" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content p-3" id="qvb"></div></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    // staggered reveal for product/category grid columns
    document.querySelectorAll('.vale-home .row > [class*="col"]:not(.rv)').forEach(function (el, i) {
        el.classList.add('rv'); el.style.setProperty('--d', (i % 4) * 0.08 + 's');
    });
    var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (entries) {
        entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
    }, {threshold: 0.12, rootMargin: '0px 0px -40px 0px'}) : null;
    document.querySelectorAll('.rv').forEach(function (el) { io ? io.observe(el) : el.classList.add('in'); });

    // hero image tilt follows the pointer
    var hero = document.getElementById('vhero'), art = document.getElementById('vart');
    if (hero && art && matchMedia('(hover:hover) and (prefers-reduced-motion:no-preference)').matches) {
        hero.addEventListener('mousemove', function (e) {
            var r = hero.getBoundingClientRect(), x = (e.clientX - r.left) / r.width - .5, y = (e.clientY - r.top) / r.height - .5;
            art.style.setProperty('--ry', (x * 10) + 'deg'); art.style.setProperty('--rx', (-y * 10) + 'deg');
        });
        hero.addEventListener('mouseleave', function () { art.style.setProperty('--ry', '0deg'); art.style.setProperty('--rx', '0deg'); });
    }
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