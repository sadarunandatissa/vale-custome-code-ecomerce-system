<?php
require_once 'includes/db.php';
$id = (int)($_GET['id'] ?? 0);
$p = $pdo->prepare('SELECT p.*,c.category_name,c.category_id,s.section_name,s.section_id FROM products p JOIN categories c USING(category_id) JOIN sections s USING(section_id) WHERE p.product_id=? AND p.is_archived=0');
$p->execute([$id]); $p = $p->fetch();
if (!$p) { require 'includes/header.php'; echo '<div class="text-center text-muted py-5">Product not found.</div>'; require 'includes/footer.php'; exit; }

// add to cart (handled before any HTML so the redirect works)
$cartError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $v = (int)($_POST['variant'] ?? 0); $q = max(1, (int)($_POST['qty'] ?? 1));
    $chk = $pdo->prepare('SELECT stock_qty FROM product_variants WHERE variant_id=? AND product_id=?'); $chk->execute([$v, $id]); $stock = $chk->fetchColumn();
    $inCart = $_SESSION['cart'][$v] ?? 0;
    if ($stock === false || $stock <= 0) $cartError = 'Please choose an available color and size.';
    elseif ($inCart + $q > $stock) $cartError = 'Only ' . $stock . ' left in that option (you already have ' . $inCart . ' in your cart).';
    else { $_SESSION['cart'][$v] = $inCart + $q; header('Location: cart.php'); exit; }
}
require 'includes/header.php';

$vs = $pdo->prepare('SELECT v.variant_id,v.stock_qty,c.color_id,c.color_name,c.hex_code,s.size_id,s.size_label FROM product_variants v JOIN colors c USING(color_id) JOIN sizes s USING(size_id) WHERE v.product_id=? ORDER BY c.color_id,s.size_id');
$vs->execute([$id]); $vs = $vs->fetchAll();
$colors = []; $sizes = []; $map = [];
foreach ($vs as $v) {
    $colors[$v['color_id']] = ['name' => $v['color_name'], 'hex' => $v['hex_code'] ?: '#888'];
    $sizes[$v['size_id']] = $v['size_label'];
    $map[$v['color_id']][$v['size_id']] = ['id' => (int)$v['variant_id'], 'stock' => (int)$v['stock_qty']];
}
$imgs = $pdo->prepare('SELECT url FROM product_images WHERE product_id=? ORDER BY sort_order,image_id'); $imgs->execute([$id]); $imgs = $imgs->fetchAll(PDO::FETCH_COLUMN);
if (!$imgs) $imgs = ['https://placehold.co/600x800?text=VALE'];
$rv = $pdo->prepare('SELECT r.*,u.name FROM reviews r JOIN users u USING(user_id) WHERE product_id=? ORDER BY created_at DESC'); $rv->execute([$id]); $rv = $rv->fetchAll();
$dist = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0]; $sum = 0;
foreach ($rv as $r) { $dist[(int)$r['rating']] = ($dist[(int)$r['rating']] ?? 0) + 1; $sum += $r['rating']; }
$avg = $rv ? round($sum / count($rv), 1) : 0;
$onWish = false;
if (isset($_SESSION['uid'])) { $w = $pdo->prepare('SELECT 1 FROM wishlists WHERE user_id=? AND product_id=?'); $w->execute([$_SESSION['uid'], $id]); $onWish = (bool)$w->fetchColumn(); }
$price = $p['sale_price'] ?: $p['price'];
$off = $p['sale_price'] ? round((1 - $p['sale_price'] / $p['price']) * 100) : 0;
function stars($n) { $o = ''; for ($i = 1; $i <= 5; $i++) $o .= '<i class="bi bi-star' . ($n >= $i ? '-fill' : ($n >= $i - .5 ? '-half' : '')) . '"></i>'; return $o; }
?>
<style>
body{background:#0b0d12}
.vp{--card:#12151c;--line:#232733;--ink:#f2f1ec;--muted:#8d93a1;--gold:#c9a96e;--gold-2:#dcbf86;color:var(--ink);overflow-x:clip}
.vp a{transition:color .25s,background .25s,border-color .25s,transform .25s}
.js .rv{opacity:0;transform:translateY(24px);transition:opacity .65s ease,transform .65s ease;transition-delay:var(--d,0s)}
.js .rv.in{opacity:1;transform:none}
.vp-eyebrow{font-size:.72rem;letter-spacing:.22em;text-transform:uppercase;color:var(--gold)}

/* breadcrumb */
.vp-crumb{display:flex;flex-wrap:wrap;align-items:center;gap:.5rem;font-size:.82rem;color:var(--muted);margin-bottom:1.5rem}
.vp-crumb a{color:var(--muted);text-decoration:none}.vp-crumb a:hover{color:var(--gold)}
.vp-crumb i{font-size:.6rem}

/* layout */
.vp-grid{display:grid;grid-template-columns:minmax(0,1.05fr) minmax(0,.95fr);gap:clamp(1.5rem,4vw,4rem);align-items:start}
.vp-info{position:sticky;top:96px}

/* gallery */
.vp-gal{display:grid;grid-template-columns:76px minmax(0,1fr);gap:1rem}
.vp-thumbs{display:flex;flex-direction:column;gap:.75rem}
.vp-thumb{width:76px;aspect-ratio:3/4;padding:0;border:1px solid var(--line);border-radius:.6rem;overflow:hidden;background:var(--card);cursor:pointer;opacity:.6;transition:.25s}
.vp-thumb img{width:100%;height:100%;object-fit:cover;display:block}
.vp-thumb:hover{opacity:1;transform:translateY(-2px)}.vp-thumb.on{opacity:1;border-color:var(--gold)}
.vp-main{position:relative;aspect-ratio:3/4;border-radius:1rem;overflow:hidden;background:var(--card);border:1px solid var(--line);cursor:zoom-in}
.vp-main img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .35s ease-out,opacity .3s}
.vp-main.zoom img{transform:scale(1.9)}
.vp-main img.fade{opacity:0}
.vp-off{position:absolute;top:1rem;left:1rem;z-index:2;background:var(--gold);color:#0b0d12;font-weight:700;font-size:.78rem;letter-spacing:.06em;padding:.35rem .8rem;border-radius:99px}

/* info */
.vp-info h1{font-family:Georgia,serif;font-size:clamp(2rem,4vw,3rem);letter-spacing:-.04em;line-height:1.05;color:#fff;margin:.6rem 0 1rem}
.vp-rate{display:flex;align-items:center;gap:.6rem;color:var(--gold);font-size:.95rem}
.vp-rate span{color:var(--muted);font-size:.85rem}
.vp-price{display:flex;align-items:baseline;gap:.9rem;margin:1.25rem 0}
.vp-price b{font:2.2rem Georgia,serif;color:#fff;letter-spacing:-.02em}
.vp-price del{color:#6c7280;font-size:1.1rem}
.vp-desc{color:var(--muted);line-height:1.85;margin:0 0 1.5rem}
.vp-label{display:flex;justify-content:space-between;align-items:center;font-size:.75rem;letter-spacing:.18em;text-transform:uppercase;color:#b7bcc8;margin:1.4rem 0 .7rem}
.vp-label em{font-style:normal;color:var(--gold);letter-spacing:.05em;text-transform:none;font-size:.85rem}
.vp-sw{display:flex;flex-wrap:wrap;gap:.7rem}
.vp-swatch{width:38px;height:38px;border-radius:50%;border:2px solid transparent;padding:3px;background:none;cursor:pointer;transition:.25s;position:relative}
.vp-swatch span{display:block;width:100%;height:100%;border-radius:50%;border:1px solid rgba(255,255,255,.25)}
.vp-swatch:hover{transform:scale(1.1)}.vp-swatch.on{border-color:var(--gold)}
.vp-swatch:disabled{opacity:.35;cursor:not-allowed;transform:none}
.vp-swatch:disabled:after{content:"";position:absolute;left:4px;right:4px;top:50%;height:1px;background:#fff;transform:rotate(-45deg)}
.vp-sizes{display:flex;flex-wrap:wrap;gap:.6rem}
.vp-size{min-width:52px;height:46px;padding:0 1rem;border-radius:.7rem;border:1px solid var(--line);background:var(--card);color:#d6d8de;font-weight:600;cursor:pointer;transition:.25s}
.vp-size:hover:not(:disabled){border-color:var(--gold);color:#fff;transform:translateY(-2px)}
.vp-size.on{background:var(--gold);border-color:var(--gold);color:#0b0d12}
.vp-size:disabled{opacity:.35;cursor:not-allowed;text-decoration:line-through}
.vp-stock{display:flex;align-items:center;gap:.5rem;font-size:.85rem;margin-top:1rem;min-height:1.4rem}
.vp-stock i{font-size:.55rem}.vp-stock.ok{color:#6fcf97}.vp-stock.low{color:#e8c98a}.vp-stock.out{color:#eb7a7a}

.vp-buy{display:flex;gap:.75rem;margin-top:1.5rem}
.vp-qty{display:flex;align-items:center;height:54px;border:1px solid var(--line);border-radius:99px;background:var(--card);flex:none}
.vp-qty button{width:46px;height:100%;border:0;background:none;color:#d6d8de;font-size:1.1rem;cursor:pointer;border-radius:99px}
.vp-qty button:hover{color:var(--gold)}
.vp-qty input{width:42px;height:100%;border:0;background:none;color:#fff;text-align:center;font-weight:600;-moz-appearance:textfield}
.vp-qty input::-webkit-outer-spin-button,.vp-qty input::-webkit-inner-spin-button{-webkit-appearance:none}
.vp-qty input:focus{outline:0}
.vp-add{flex:1;height:54px;border:0;border-radius:99px;background:var(--gold);color:#0b0d12;font-weight:700;display:inline-flex;align-items:center;justify-content:center;gap:.6rem;transition:.25s;cursor:pointer}
.vp-add:hover:not(:disabled){background:var(--gold-2);transform:translateY(-2px);box-shadow:0 10px 26px rgba(201,169,110,.25)}
.vp-add:disabled{background:#2a2e3a;color:#6c7280;cursor:not-allowed}
.vp-heart{width:54px;height:54px;flex:none;border-radius:50%;border:1px solid var(--line);background:var(--card);color:#d6d8de;font-size:1.2rem;cursor:pointer;transition:.25s}
.vp-heart:hover{border-color:var(--gold);color:var(--gold);transform:scale(1.08)}
.vp-heart.on{color:#eb6a6a;border-color:#eb6a6a}
.vp-err{margin-top:1rem;padding:.8rem 1rem;border:1px solid #5a2c2c;background:#241010;color:#eb9a9a;border-radius:.75rem;font-size:.9rem}

.vp-perks{display:grid;grid-template-columns:1fr 1fr 1fr;gap:.75rem;margin-top:1.75rem}
.vp-perks div{text-align:center;padding:.9rem .5rem;border:1px solid var(--line);border-radius:.8rem;background:var(--card);font-size:.76rem;color:var(--muted);transition:.3s}
.vp-perks div:hover{border-color:var(--gold);transform:translateY(-3px)}
.vp-perks i{display:block;color:var(--gold);font-size:1.3rem;margin-bottom:.35rem}

/* reviews */
.vp-rev{margin-top:5rem}
.vp-rev h2{font-family:Georgia,serif;font-size:clamp(1.8rem,3.5vw,2.6rem);letter-spacing:-.04em;color:#fff;margin:.5rem 0 1.75rem}
.vp-rgrid{display:grid;grid-template-columns:300px minmax(0,1fr);gap:2rem;align-items:start}
.vp-sum{background:var(--card);border:1px solid var(--line);border-radius:1rem;padding:1.6rem}
.vp-sum .big{font:3.4rem Georgia,serif;color:#fff;line-height:1}
.vp-sum .st{color:var(--gold);margin:.5rem 0 .25rem}.vp-sum small{color:var(--muted)}
.vp-bar{display:flex;align-items:center;gap:.6rem;font-size:.8rem;color:var(--muted);margin-top:.55rem}
.vp-bar div{flex:1;height:6px;background:#1b1f29;border-radius:3px;overflow:hidden}
.vp-bar div i{display:block;height:100%;width:0;background:var(--gold);border-radius:3px;transition:width 1s ease .2s}
.vp-list{display:flex;flex-direction:column;gap:1rem}
.vp-card{display:flex;gap:1rem;padding:1.25rem;background:var(--card);border:1px solid var(--line);border-radius:1rem;transition:.3s}
.vp-card:hover{border-color:#343a4a;transform:translateX(4px)}
.vp-av{flex:none;width:44px;height:44px;border-radius:50%;background:#1b1f29;color:var(--gold);display:grid;place-items:center;font-weight:700}
.vp-card b{color:#fff}.vp-card .st{color:var(--gold);font-size:.85rem;margin:.15rem 0 .4rem}
.vp-card p{margin:0;color:#b7bcc8;line-height:1.7}.vp-card small{color:var(--muted)}
.vp-none{padding:2.5rem 1rem;text-align:center;border:1px dashed var(--line);border-radius:1rem;color:var(--muted)}
.vp-none i{display:block;font-size:2rem;color:var(--gold);margin-bottom:.5rem}

@media(max-width:991.98px){.vp-grid{grid-template-columns:1fr}.vp-info{position:static}.vp-rgrid{grid-template-columns:1fr}}
@media(max-width:575.98px){.vp-gal{grid-template-columns:1fr}.vp-thumbs{flex-direction:row;order:2;overflow-x:auto}.vp-buy{flex-wrap:wrap}.vp-add{flex-basis:100%;order:3}.vp-perks{grid-template-columns:1fr}}
@media(prefers-reduced-motion:reduce){.vp *{transition:none!important;animation:none!important}.js .rv{opacity:1;transform:none}}
</style>
<script>document.documentElement.classList.add('js')</script>

<div class="vp">
<nav class="vp-crumb rv" aria-label="Breadcrumb">
    <a href="index.php">Home</a><i class="bi bi-chevron-right"></i>
    <a href="shop.php">Shop</a><i class="bi bi-chevron-right"></i>
    <a href="shop.php?cat=<?=$p['category_id']?>"><?=e($p['category_name'])?></a><i class="bi bi-chevron-right"></i>
    <span style="color:#d6d8de"><?=e($p['title'])?></span>
</nav>

<div class="vp-grid">
    <!-- gallery -->
    <div class="vp-gal rv">
        <div class="vp-thumbs">
            <?php foreach ($imgs as $i => $u): ?><button type="button" class="vp-thumb<?=$i === 0 ? ' on' : ''?>" data-src="<?=e($u)?>" aria-label="Image <?=$i + 1?>"><img src="<?=e($u)?>" alt=""></button><?php endforeach; ?>
        </div>
        <div class="vp-main" id="vpmain">
            <?php if ($off): ?><span class="vp-off">-<?=$off?>%</span><?php endif; ?>
            <img id="vpimg" src="<?=e($imgs[0])?>" alt="<?=e($p['title'])?>">
        </div>
    </div>

    <!-- info -->
    <div class="vp-info rv" style="--d:.12s">
        <span class="vp-eyebrow"><?=e($p['section_name'])?> &middot; <?=e($p['category_name'])?></span>
        <h1><?=e($p['title'])?></h1>
        <div class="vp-rate"><?= $rv ? stars($avg) : stars(0) ?> <span><?= $rv ? $avg . ' (' . count($rv) . ' review' . (count($rv) > 1 ? 's' : '') . ')' : 'No reviews yet' ?></span></div>
        <div class="vp-price"><b><?=money($price)?></b><?php if ($p['sale_price']): ?><del><?=money($p['price'])?></del><?php endif; ?></div>
        <p class="vp-desc"><?=nl2br(e($p['description']))?></p>

        <form method="post" id="vpform">
            <input type="hidden" name="variant" id="vpvar">
            <div class="vp-label"><span>Color</span><em id="vpcn"></em></div>
            <div class="vp-sw" id="vpsw">
                <?php foreach ($colors as $cid => $c): ?><button type="button" class="vp-swatch" data-c="<?=$cid?>" title="<?=e($c['name'])?>" aria-label="<?=e($c['name'])?>"><span style="background:<?=e($c['hex'])?>"></span></button><?php endforeach; ?>
            </div>
            <div class="vp-label"><span>Size</span><em id="vpsn"></em></div>
            <div class="vp-sizes" id="vpsz">
                <?php foreach ($sizes as $sid => $sl): ?><button type="button" class="vp-size" data-s="<?=$sid?>"><?=e($sl)?></button><?php endforeach; ?>
            </div>
            <div class="vp-stock" id="vpstock"></div>
            <?php if ($cartError): ?><div class="vp-err"><i class="bi bi-exclamation-circle me-1"></i><?=e($cartError)?></div><?php endif; ?>
            <div class="vp-buy">
                <div class="vp-qty"><button type="button" id="vpm" aria-label="Decrease">&minus;</button><input type="number" name="qty" id="vpq" value="1" min="1" aria-label="Quantity"><button type="button" id="vpp" aria-label="Increase">+</button></div>
                <button class="vp-add" id="vpadd"><i class="bi bi-bag-plus"></i><span>Add to Cart</span></button>
                <button type="button" class="vp-heart<?=$onWish ? ' on' : ''?>" id="vpheart" aria-label="Wishlist"><i class="bi bi-heart<?=$onWish ? '-fill' : ''?>"></i></button>
            </div>
        </form>

        <div class="vp-perks">
            <div><i class="bi bi-shield-lock"></i>Secure checkout</div>
            <div><i class="bi bi-truck"></i>Order tracking</div>
            <div><i class="bi bi-arrow-repeat"></i>Easy returns</div>
        </div>
    </div>
</div>

<!-- reviews -->
<section class="vp-rev" id="reviews">
    <span class="vp-eyebrow rv">Customer reviews</span>
    <h2 class="rv">What people say</h2>
    <div class="vp-rgrid">
        <div class="vp-sum rv">
            <div class="big"><?= $rv ? $avg : '-' ?></div>
            <div class="st"><?= stars($avg) ?></div>
            <small><?=count($rv)?> review<?=count($rv) === 1 ? '' : 's'?></small>
            <?php foreach ($dist as $star => $n): $pc = $rv ? round($n / count($rv) * 100) : 0; ?>
                <div class="vp-bar"><span><?=$star?> <i class="bi bi-star-fill" style="color:var(--gold);font-size:.65rem"></i></span><div><i data-w="<?=$pc?>"></i></div><span><?=$n?></span></div>
            <?php endforeach; ?>
        </div>
        <div class="vp-list">
            <?php foreach ($rv as $r): ?>
                <div class="vp-card rv">
                    <div class="vp-av"><?=e(strtoupper(mb_substr($r['name'], 0, 1)))?></div>
                    <div><b><?=e($r['name'])?></b><div class="st"><?= stars((int)$r['rating']) ?></div>
                    <p><?=e($r['comment'])?></p><small><?=e(date('M j, Y', strtotime($r['created_at'])))?></small></div>
                </div>
            <?php endforeach; ?>
            <?php if (!$rv): ?><div class="vp-none rv"><i class="bi bi-chat-square-heart"></i>No reviews yet. Be the first to share your thoughts.</div><?php endif; ?>
        </div>
    </div>
</section>
</div>

<script>
(function () {
    var MAP = <?=json_encode($map)?>, NAMES = <?=json_encode(array_map(function ($c) { return $c['name']; }, $colors))?>, SIZES = <?=json_encode($sizes)?>;
    var $ = function (id) { return document.getElementById(id); };
    var sel = {c: null, s: null}, qty = $('vpq'), add = $('vpadd'), stockEl = $('vpstock');

    // gallery: thumbnails + hover zoom
    var img = $('vpimg'), main = $('vpmain');
    document.querySelectorAll('.vp-thumb').forEach(function (t) { t.onclick = function () {
        document.querySelectorAll('.vp-thumb').forEach(function (x) { x.classList.remove('on'); }); t.classList.add('on');
        img.classList.add('fade'); setTimeout(function () { img.src = t.dataset.src; img.classList.remove('fade'); }, 180); }; });
    if (matchMedia('(hover:hover)').matches) {
        main.onmouseenter = function () { main.classList.add('zoom'); };
        main.onmouseleave = function () { main.classList.remove('zoom'); img.style.transformOrigin = '50% 50%'; };
        main.onmousemove = function (e) { var r = main.getBoundingClientRect(); img.style.transformOrigin = ((e.clientX - r.left) / r.width * 100) + '% ' + ((e.clientY - r.top) / r.height * 100) + '%'; };
    }

    // variant selection
    function total(c) { var t = 0; for (var s in MAP[c]) t += MAP[c][s].stock; return t; }
    function refresh() {
        document.querySelectorAll('.vp-swatch').forEach(function (b) { var c = b.dataset.c; b.disabled = total(c) <= 0; b.classList.toggle('on', c == sel.c); });
        document.querySelectorAll('.vp-size').forEach(function (b) { var v = MAP[sel.c] && MAP[sel.c][b.dataset.s]; b.disabled = !v || v.stock <= 0; b.classList.toggle('on', b.dataset.s == sel.s); });
        $('vpcn').textContent = sel.c ? NAMES[sel.c] : ''; $('vpsn').textContent = sel.s ? SIZES[sel.s] : '';
        var v = sel.c && sel.s && MAP[sel.c][sel.s];
        $('vpvar').value = v ? v.id : '';
        if (!v) { stockEl.className = 'vp-stock'; stockEl.innerHTML = 'Select a color and size'; add.disabled = true; return; }
        qty.max = v.stock; if (+qty.value > v.stock) qty.value = v.stock;
        add.disabled = v.stock <= 0;
        if (v.stock <= 0) { stockEl.className = 'vp-stock out'; stockEl.innerHTML = '<i class="bi bi-circle-fill"></i> Out of stock'; }
        else if (v.stock <= 5) { stockEl.className = 'vp-stock low'; stockEl.innerHTML = '<i class="bi bi-circle-fill"></i> Only ' + v.stock + ' left'; }
        else { stockEl.className = 'vp-stock ok'; stockEl.innerHTML = '<i class="bi bi-circle-fill"></i> In stock'; }
    }
    function pickSize(c) { if (sel.s && MAP[c][sel.s] && MAP[c][sel.s].stock > 0) return; sel.s = null; for (var s in MAP[c]) if (MAP[c][s].stock > 0) { sel.s = s; break; } }
    document.querySelectorAll('.vp-swatch').forEach(function (b) { b.onclick = function () { sel.c = b.dataset.c; pickSize(sel.c); refresh(); }; });
    document.querySelectorAll('.vp-size').forEach(function (b) { b.onclick = function () { sel.s = b.dataset.s; refresh(); }; });
    for (var c in MAP) if (total(c) > 0) { sel.c = c; break; }
    if (sel.c) pickSize(sel.c); else sel.c = Object.keys(MAP)[0] || null;
    refresh();

    // quantity stepper
    $('vpm').onclick = function () { qty.value = Math.max(1, +qty.value - 1); };
    $('vpp').onclick = function () { qty.value = Math.min(+qty.max || 99, +qty.value + 1); };
    $('vpform').onsubmit = function () { if (add.disabled) return false; add.querySelector('span').textContent = 'Adding...'; };

    // wishlist
    $('vpheart').onclick = function () {
        var b = this;
        fetch('wishlist.php', {method: 'POST', headers: {'Content-Type': 'application/x-www-form-urlencoded'}, body: 'pid=<?=$id?>'})
            .then(function (r) { return r.json(); })
            .then(function (d) { if (d.login) { location = 'login.php'; return; } b.classList.toggle('on', d.on); b.firstElementChild.className = d.on ? 'bi bi-heart-fill' : 'bi bi-heart'; })
            .catch(function () { alert('Could not update your wishlist. Please try again.'); });
    };

    // scroll reveal + animated rating bars
    var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (es) {
        es.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); en.target.querySelectorAll('[data-w]').forEach(function (b) { b.style.width = b.dataset.w + '%'; }); io.unobserve(en.target); } });
    }, {threshold: 0.12}) : null;
    document.querySelectorAll('.rv').forEach(function (el, i) { io ? io.observe(el) : (el.classList.add('in'), el.querySelectorAll('[data-w]').forEach(function (b) { b.style.width = b.dataset.w + '%'; })); });
})();
</script>
<?php require 'includes/footer.php'; ?>