<?php
require 'includes/db.php';
// toggle endpoint (used by the heart buttons on every page) - response format unchanged
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    if (!isset($_SESSION['uid'])) { echo json_encode(['login' => 1]); exit; }
    $pid = (int)$_POST['pid'];
    $d = $pdo->prepare('DELETE FROM wishlists WHERE user_id=? AND product_id=?'); $d->execute([$_SESSION['uid'], $pid]); $removed = $d->rowCount();
    if (!$removed) $pdo->prepare('INSERT INTO wishlists VALUES(?,?)')->execute([$_SESSION['uid'], $pid]);
    echo json_encode(['on' => !$removed]); exit;
}
if (!isset($_SESSION['uid'])) { header('Location: login.php'); exit; }
require 'includes/header.php';

$s = $pdo->prepare('SELECT p.*,c.category_name,
    (SELECT url FROM product_images WHERE product_id=p.product_id ORDER BY sort_order,image_id LIMIT 1) img,
    (SELECT COALESCE(SUM(stock_qty),0) FROM product_variants WHERE product_id=p.product_id) stock
    FROM wishlists w JOIN products p USING(product_id) JOIN categories c USING(category_id)
    WHERE w.user_id=? AND p.is_archived=0 ORDER BY p.created_at DESC');
$s->execute([$_SESSION['uid']]);
$items = $s->fetchAll();
$n = count($items);
?>
<style>
body{background:#0b0d12}
.vw{--card:#12151c;--line:#232733;--ink:#f2f1ec;--muted:#8d93a1;--gold:#c9a96e;--gold-2:#dcbf86;color:var(--ink);overflow-x:clip}
.vw a{transition:color .25s,background .25s,border-color .25s,transform .25s}
.js .rv{opacity:0;transform:translateY(24px);transition:opacity .6s ease,transform .6s ease;transition-delay:var(--d,0s)}
.js .rv.in{opacity:1;transform:none}
.vw-eyebrow{font-size:.72rem;letter-spacing:.22em;text-transform:uppercase;color:var(--gold)}

/* hero */
.vw-hero{position:relative;overflow:hidden;isolation:isolate;display:grid;grid-template-columns:1fr auto;align-items:end;gap:1.5rem;
 background:var(--card);border:1px solid var(--line);border-radius:1.25rem;padding:clamp(1.75rem,5vw,3.25rem);margin-bottom:2rem}
.vw-hero:before{content:"";position:absolute;z-index:-1;width:400px;height:400px;border-radius:50%;right:-110px;top:-160px;filter:blur(80px);opacity:.26;
 background:radial-gradient(circle,var(--gold),transparent 65%);animation:vglow 9s ease-in-out infinite alternate}
@keyframes vglow{to{transform:translate(-40px,30px) scale(1.15)}}
.vw-hero h1{font-family:Georgia,serif;font-size:clamp(2.2rem,4.8vw,3.6rem);letter-spacing:-.045em;line-height:1.04;color:#fff;margin:.8rem 0 .6rem}
.vw-hero h1 em{font-style:italic;font-weight:400;color:var(--gold)}
.vw-hero p{color:var(--muted);margin:0;max-width:440px;line-height:1.7}
.vw-count{text-align:right}
.vw-count b{display:block;font:clamp(2.6rem,5vw,4rem) Georgia,serif;color:var(--gold);line-height:1}
.vw-count small{color:var(--muted);letter-spacing:.18em;text-transform:uppercase;font-size:.7rem}

/* grid + cards */
.vw-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:1.5rem}
.vw-card{position:relative;transition:opacity .4s ease,transform .4s ease}
.vw-card.gone{opacity:0;transform:scale(.92);pointer-events:none}
.vw-img{position:relative;display:block;aspect-ratio:3/4;border-radius:.9rem;overflow:hidden;background:var(--card);border:1px solid var(--line)}
.vw-img img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .7s ease,opacity .3s}
.vw-card:hover .vw-img img{transform:scale(1.06)}
.vw-card.out .vw-img img{opacity:.45;filter:grayscale(.6)}
.vw-badge{position:absolute;left:.75rem;top:.75rem;z-index:2;padding:.3rem .75rem;border-radius:99px;font-size:.72rem;font-weight:700;letter-spacing:.05em;background:var(--gold);color:#0b0d12}
.vw-badge.o{background:#1b1f29;color:#eb9a9a;border:1px solid #5a2c2c}
.vw-rm{position:absolute;right:.75rem;top:.75rem;z-index:3;width:40px;height:40px;border-radius:50%;border:1px solid #2b303d;background:rgba(13,15,20,.8);backdrop-filter:blur(6px);
 color:#eb6a6a;font-size:1.05rem;display:grid;place-items:center;cursor:pointer;transition:.25s}
.vw-rm:hover{background:#eb6a6a;border-color:#eb6a6a;color:#fff;transform:scale(1.1)}
.vw-rm:hover i:before{content:"\f5de"} /* bi-x-lg-ish swap: heart-break feel */
.vw-body{padding:.9rem .15rem 0}
.vw-cat{font-size:.68rem;letter-spacing:.18em;text-transform:uppercase;color:var(--muted)}
.vw-name{display:block;color:#fff;text-decoration:none;font-weight:600;margin:.25rem 0 .35rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.vw-name:hover{color:var(--gold)}
.vw-price{display:flex;align-items:baseline;gap:.6rem}
.vw-price b{color:#fff;font:1.15rem Georgia,serif}.vw-price del{color:#6c7280;font-size:.85rem}
.vw-stock{display:flex;align-items:center;gap:.4rem;font-size:.78rem;margin:.45rem 0 .8rem}
.vw-stock i{font-size:.45rem}.vw-stock.ok{color:#6fcf97}.vw-stock.low{color:#e8c98a}.vw-stock.out{color:#eb8a8a}
.vw-go{display:flex;align-items:center;justify-content:center;gap:.5rem;height:46px;border-radius:99px;border:1px solid #2b303d;color:#d6d8de;text-decoration:none;font-weight:600;font-size:.88rem}
.vw-go:hover{background:var(--gold);border-color:var(--gold);color:#0b0d12;transform:translateY(-2px)}
.vw-card.out .vw-go{opacity:.55}

/* empty */
.vw-empty{display:none;text-align:center;padding:clamp(3rem,8vw,6rem) 1rem;background:var(--card);border:1px dashed var(--line);border-radius:1.25rem}
.vw-empty.show{display:block;animation:vfade .5s ease}
@keyframes vfade{from{opacity:0;transform:translateY(12px)}}
.vw-empty i{display:inline-grid;place-items:center;width:84px;height:84px;border-radius:50%;background:#1b1f29;color:var(--gold);font-size:2.2rem;margin-bottom:1.25rem;animation:vfloat 4s ease-in-out infinite}
@keyframes vfloat{50%{transform:translateY(-8px)}}
.vw-empty h2{font-family:Georgia,serif;color:#fff;letter-spacing:-.03em;margin:0 0 .5rem}
.vw-empty p{color:var(--muted);margin:0 0 1.5rem}
.vw-empty a{display:inline-flex;align-items:center;gap:.5rem;height:48px;padding:0 1.6rem;border-radius:99px;background:var(--gold);color:#0b0d12;font-weight:700;text-decoration:none}
.vw-empty a:hover{background:var(--gold-2);transform:translateY(-2px)}

/* undo toast */
.vw-toast{position:fixed;left:50%;bottom:1.5rem;z-index:1060;display:flex;align-items:center;gap:1rem;padding:.8rem 1rem .8rem 1.25rem;background:#1b1f29;border:1px solid #343a4a;
 border-radius:99px;box-shadow:0 14px 40px rgba(0,0,0,.5);color:#d6d8de;font-size:.9rem;transform:translate(-50%,30px);opacity:0;pointer-events:none;transition:.35s}
.vw-toast.show{transform:translate(-50%,0);opacity:1;pointer-events:auto}
.vw-toast button{border:0;background:none;color:var(--gold);font-weight:700;cursor:pointer;padding:.2rem .5rem;border-radius:99px}
.vw-toast button:hover{color:var(--gold-2)}

@media(max-width:991.98px){.vw-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:767.98px){.vw-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:1rem}.vw-hero{grid-template-columns:1fr}.vw-count{text-align:left}}
@media(prefers-reduced-motion:reduce){.vw *,.vw *:before{animation:none!important;transition:none!important}.js .rv{opacity:1;transform:none}}
</style>
<script>document.documentElement.classList.add('js')</script>

<div class="vw">
    <section class="vw-hero rv">
        <div>
            <span class="vw-eyebrow">Saved for later</span>
            <h1>Your <em>wishlist</em></h1>
            <p>The pieces you have your eye on, all in one place.</p>
        </div>
        <div class="vw-count"><b id="vwn"><?=$n?></b><small id="vwl"><?=$n === 1 ? 'saved piece' : 'saved pieces'?></small></div>
    </section>

    <div class="vw-grid" id="vwgrid">
    <?php foreach ($items as $i => $p):
        $price = $p['sale_price'] ?: $p['price']; $off = $p['sale_price'] ? round((1 - $p['sale_price'] / $p['price']) * 100) : 0;
        $st = (int)$p['stock']; $cls = $st <= 0 ? 'out' : ($st <= 5 ? 'low' : 'ok'); ?>
        <article class="vw-card rv<?=$st <= 0 ? ' out' : ''?>" data-id="<?=$p['product_id']?>" style="--d:<?=min($i % 4, 3) * .07?>s">
            <a class="vw-img" href="product.php?id=<?=$p['product_id']?>">
                <?php if ($st <= 0): ?><span class="vw-badge o">Out of stock</span><?php elseif ($off): ?><span class="vw-badge">-<?=$off?>%</span><?php endif; ?>
                <img src="<?=e($p['img'] ?: 'https://placehold.co/600x800?text=VALE')?>" alt="<?=e($p['title'])?>" loading="lazy">
            </a>
            <button type="button" class="vw-rm" aria-label="Remove from wishlist"><i class="bi bi-heart-fill"></i></button>
            <div class="vw-body">
                <span class="vw-cat"><?=e($p['category_name'])?></span>
                <a class="vw-name" href="product.php?id=<?=$p['product_id']?>"><?=e($p['title'])?></a>
                <div class="vw-price"><b><?=money($price)?></b><?php if ($p['sale_price']): ?><del><?=money($p['price'])?></del><?php endif; ?></div>
                <div class="vw-stock <?=$cls?>"><i class="bi bi-circle-fill"></i><?=$st <= 0 ? 'Out of stock' : ($st <= 5 ? 'Only ' . $st . ' left' : 'In stock')?></div>
                <a class="vw-go" href="product.php?id=<?=$p['product_id']?>"><i class="bi bi-sliders"></i> <?=$st <= 0 ? 'View piece' : 'Select options'?></a>
            </div>
        </article>
    <?php endforeach; ?>
    </div>

    <div class="vw-empty<?=$n ? '' : ' show'?>" id="vwempty">
        <i class="bi bi-heart"></i><h2>Nothing saved yet</h2>
        <p>Tap the heart on any piece to keep it here.</p>
        <a href="shop.php">Explore the collection <i class="bi bi-arrow-right"></i></a>
    </div>
</div>

<div class="vw-toast" id="vwtoast" role="status"><span id="vwmsg">Removed from wishlist</span><button type="button" id="vwundo">Undo</button></div>

<script>
(function () {
    var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (es) {
        es.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
    }, {threshold: 0.08}) : null;
    document.querySelectorAll('.rv').forEach(function (el) { io ? io.observe(el) : el.classList.add('in'); });

    var cnt = document.getElementById('vwn'), lab = document.getElementById('vwl'), empty = document.getElementById('vwempty'),
        toast = document.getElementById('vwtoast'), undo = document.getElementById('vwundo'), last = null, timer;
    function toggle(id) {
        return fetch('wishlist.php', {method: 'POST', headers: {'Content-Type': 'application/x-www-form-urlencoded'}, body: 'pid=' + encodeURIComponent(id)})
            .then(function (r) { if (!r.ok) throw 0; return r.json(); });
    }
    function sync() {
        var n = document.querySelectorAll('.vw-card:not(.gone)').length;
        cnt.textContent = n; lab.textContent = n === 1 ? 'saved piece' : 'saved pieces'; empty.classList.toggle('show', n === 0);
    }
    function showToast() { toast.classList.add('show'); clearTimeout(timer); timer = setTimeout(function () { toast.classList.remove('show'); }, 5000); }

    document.querySelectorAll('.vw-rm').forEach(function (b) { b.onclick = function () {
        var card = b.closest('.vw-card'), id = card.dataset.id; b.disabled = true;
        toggle(id).then(function (d) {
            b.disabled = false;
            if (d.login) { location = 'login.php'; return; }
            if (d.on) { toggle(id); return; }             // safety: it was not saved, re-remove
            card.classList.add('gone'); last = card; sync(); showToast();
        }).catch(function () { b.disabled = false; alert('Could not update your wishlist. Please try again.'); });
    }; });

    undo.onclick = function () {
        if (!last) return; var card = last; last = null;
        toggle(card.dataset.id).then(function (d) { if (d.on) { card.classList.remove('gone'); sync(); } });
        toast.classList.remove('show');
    };
})();
</script>
<?php require 'includes/footer.php'; ?>