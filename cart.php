<?php
require_once 'includes/db.php';
require 'includes/pricing.php';
$msg = ''; $ok = '';

// stock lookup helper (limits quantities to what is available)
function vstock($pdo, $vid) { $s = $pdo->prepare('SELECT stock_qty FROM product_variants WHERE variant_id=?'); $s->execute([$vid]); return (int)$s->fetchColumn(); }

if (isset($_GET['remove'])) { unset($_SESSION['cart'][(int)$_GET['remove']]); header('Location: cart.php'); exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($_POST['qty'] ?? [] as $vid => $q) {
        $vid = (int)$vid; $q = (int)$q;
        if ($q <= 0) { unset($_SESSION['cart'][$vid]); continue; }
        $st = vstock($pdo, $vid);
        if ($q > $st) { $q = $st; $msg = 'Some quantities were reduced to the stock we have available.'; }
        if ($q > 0) $_SESSION['cart'][$vid] = $q; else unset($_SESSION['cart'][$vid]);
    }
    if (isset($_POST['code'])) {
        $c = trim($_POST['code']); unset($_SESSION['coupon']);
        if ($c !== '') { if (find_coupon($pdo, $c)) { $_SESSION['coupon'] = $c; $ok = 'Discount code applied.'; } else $msg = 'That code is invalid or has expired.'; }
    }
}
$t = cart_totals($pdo);

// product image + stock per cart line
$extra = [];
if ($t['items']) {
    $in = implode(',', array_map('intval', array_column($t['items'], 'variant_id')));
    foreach ($pdo->query("SELECT v.variant_id,v.product_id,v.stock_qty,(SELECT url FROM product_images WHERE product_id=v.product_id ORDER BY sort_order,image_id LIMIT 1) img FROM product_variants v WHERE v.variant_id IN($in)") as $r) $extra[$r['variant_id']] = $r;
}
$zone = rate_row($pdo, 'shipping_zones', '*'); $freeOver = (float)($zone['free_over'] ?? 0);
$left = max(0, $freeOver - ($t['sub'] - $t['disc'])); $pct = $freeOver > 0 ? min(100, ($t['sub'] - $t['disc']) / $freeOver * 100) : 100;
$count = array_sum(array_column($t['items'], 'qty'));
require 'includes/header.php';
?>
<style>
body{background:#0b0d12}
.vc{--card:#12151c;--line:#232733;--ink:#f2f1ec;--muted:#8d93a1;--gold:#c9a96e;--gold-2:#dcbf86;color:var(--ink);overflow-x:clip}
.vc a{transition:color .25s,background .25s,border-color .25s,transform .25s}
.js .rv{opacity:0;transform:translateY(24px);transition:opacity .6s ease,transform .6s ease;transition-delay:var(--d,0s)}
.js .rv.in{opacity:1;transform:none}
.vc-eyebrow{font-size:.72rem;letter-spacing:.22em;text-transform:uppercase;color:var(--gold)}
.vc-title{display:flex;align-items:flex-end;justify-content:space-between;gap:1rem;margin-bottom:1.75rem}
.vc-title h1{font-family:Georgia,serif;font-size:clamp(2rem,4.5vw,3.2rem);letter-spacing:-.045em;line-height:1.05;color:#fff;margin:.5rem 0 0}
.vc-title a{color:var(--muted);text-decoration:none;font-size:.88rem;white-space:nowrap}.vc-title a:hover{color:var(--gold)}

.vc-grid{display:grid;grid-template-columns:minmax(0,1.7fr) minmax(0,1fr);gap:1.75rem;align-items:start}
.vc-flash{display:flex;gap:.75rem;align-items:center;padding:.85rem 1.1rem;border-radius:.75rem;margin-bottom:1rem;font-size:.9rem}
.vc-flash.bad{border:1px solid #5a4a2c;background:#241d10;color:#e8c98a}.vc-flash.good{border:1px solid #2c5a3d;background:#10241a;color:#8ad9a8}

/* free-shipping meter */
.vc-ship{background:var(--card);border:1px solid var(--line);border-radius:1rem;padding:1.1rem 1.25rem;margin-bottom:1rem}
.vc-ship p{margin:0 0 .65rem;font-size:.88rem;color:#d6d8de;display:flex;align-items:center;gap:.5rem}
.vc-ship p i{color:var(--gold)}.vc-ship b{color:var(--gold)}
.vc-meter{height:6px;background:#1b1f29;border-radius:3px;overflow:hidden}
.vc-meter i{display:block;height:100%;width:0;background:linear-gradient(90deg,var(--gold),var(--gold-2));border-radius:3px;transition:width 1s cubic-bezier(.2,.8,.2,1) .2s}

/* line items */
.vc-list{display:flex;flex-direction:column;gap:1rem}
.vc-item{display:grid;grid-template-columns:96px minmax(0,1fr) auto;gap:1.1rem;align-items:center;padding:1rem;background:var(--card);border:1px solid var(--line);border-radius:1rem;transition:border-color .3s,transform .3s}
.vc-item:hover{border-color:#343a4a}
.vc-item.gone{opacity:0;transform:translateX(30px);transition:.35s}
.vc-img{width:96px;aspect-ratio:3/4;border-radius:.7rem;overflow:hidden;background:#0f1218;display:block}
.vc-img img{width:100%;height:100%;object-fit:cover;transition:transform .5s}
.vc-item:hover .vc-img img{transform:scale(1.06)}
.vc-name{color:#fff;text-decoration:none;font-weight:600;display:block;margin-bottom:.2rem}.vc-name:hover{color:var(--gold)}
.vc-meta{color:var(--muted);font-size:.85rem}
.vc-unit{color:#b7bcc8;font-size:.88rem;margin-top:.35rem}
.vc-low{display:inline-block;margin-top:.35rem;font-size:.75rem;color:#e8c98a}
.vc-side{display:flex;flex-direction:column;align-items:flex-end;gap:.75rem}
.vc-line{font:1.25rem Georgia,serif;color:#fff;white-space:nowrap}
.vc-qty{display:flex;align-items:center;height:40px;border:1px solid var(--line);border-radius:99px;background:#0b0d12}
.vc-qty button{width:36px;height:100%;border:0;background:none;color:#d6d8de;cursor:pointer;border-radius:99px}
.vc-qty button:hover{color:var(--gold)}
.vc-qty input{width:36px;height:100%;border:0;background:none;color:#fff;text-align:center;font-weight:600;-moz-appearance:textfield}
.vc-qty input::-webkit-outer-spin-button,.vc-qty input::-webkit-inner-spin-button{-webkit-appearance:none}
.vc-qty input:focus{outline:0}
.vc-rm{color:var(--muted);text-decoration:none;font-size:.8rem;display:inline-flex;align-items:center;gap:.35rem}.vc-rm:hover{color:#eb7a7a}

/* summary */
.vc-sum{position:sticky;top:96px;background:var(--card);border:1px solid var(--line);border-radius:1.1rem;padding:1.5rem}
.vc-sum h2{font-size:.75rem;letter-spacing:.2em;text-transform:uppercase;color:var(--gold);margin:0 0 1.1rem}
.vc-code{display:flex;gap:.5rem;margin-bottom:1.25rem}
.vc-code .f{position:relative;flex:1;min-width:0}
.vc-code .f i{position:absolute;left:.95rem;top:50%;transform:translateY(-50%);color:var(--muted)}
.vc-code input{width:100%;height:46px;background:#0b0d12;border:1px solid var(--line);border-radius:.75rem;color:#fff;padding:0 .9rem 0 2.5rem;text-transform:uppercase;transition:.25s}
.vc-code input::placeholder{color:#626878;text-transform:none}
.vc-code input:focus{outline:0;border-color:var(--gold);box-shadow:0 0 0 .2rem rgba(201,169,110,.18)}
.vc-apply{height:46px;padding:0 1.1rem;border:1px solid #2f3442;border-radius:.75rem;background:none;color:#d6d8de;font-weight:600;cursor:pointer;transition:.25s}
.vc-apply:hover{border-color:var(--gold);color:var(--gold)}
.vc-row{display:flex;justify-content:space-between;color:var(--muted);font-size:.92rem;padding:.4rem 0}
.vc-row span:last-child{color:#d6d8de}.vc-row.disc span:last-child{color:#8ad9a8}
.vc-total{display:flex;justify-content:space-between;align-items:baseline;border-top:1px solid var(--line);margin-top:.7rem;padding-top:1rem;color:#fff;font-weight:600}
.vc-total span:last-child{font:1.7rem Georgia,serif;color:var(--gold)}
.vc-note{font-size:.75rem;color:#626878;margin:.6rem 0 1.1rem}
.vc-pay{display:flex;align-items:center;justify-content:center;gap:.6rem;height:54px;border-radius:99px;background:var(--gold);color:#0b0d12!important;font-weight:700;text-decoration:none;transition:.25s}
.vc-pay:hover{background:var(--gold-2);transform:translateY(-2px);box-shadow:0 10px 26px rgba(201,169,110,.25)}
.vc-secure{display:flex;justify-content:center;gap:1rem;margin-top:1rem;color:#626878;font-size:1.3rem}
.vc-secure i:hover{color:var(--gold)}

/* empty */
.vc-empty{text-align:center;padding:clamp(3rem,8vw,6rem) 1rem;background:var(--card);border:1px dashed var(--line);border-radius:1.25rem}
.vc-empty i{display:inline-grid;place-items:center;width:84px;height:84px;border-radius:50%;background:#1b1f29;color:var(--gold);font-size:2.2rem;margin-bottom:1.25rem;animation:vfloat 4s ease-in-out infinite}
@keyframes vfloat{50%{transform:translateY(-8px)}}
.vc-empty h2{font-family:Georgia,serif;color:#fff;letter-spacing:-.03em;margin:0 0 .5rem}
.vc-empty p{color:var(--muted);margin:0 0 1.5rem}
.vc-empty a{display:inline-flex;align-items:center;gap:.5rem;height:48px;padding:0 1.6rem;border-radius:99px;background:var(--gold);color:#0b0d12;font-weight:700;text-decoration:none}
.vc-empty a:hover{background:var(--gold-2);transform:translateY(-2px)}

@media(max-width:991.98px){.vc-grid{grid-template-columns:1fr}.vc-sum{position:static}}
@media(max-width:575.98px){.vc-item{grid-template-columns:76px minmax(0,1fr);}.vc-img{width:76px}.vc-side{grid-column:1/-1;flex-direction:row;justify-content:space-between;align-items:center}.vc-title{flex-direction:column;align-items:flex-start}}
@media(prefers-reduced-motion:reduce){.vc *{animation:none!important;transition:none!important}.js .rv{opacity:1;transform:none}}
</style>
<script>document.documentElement.classList.add('js')</script>

<div class="vc">
<?php if (!$t['items']): ?>
    <div class="vc-empty rv"><i class="bi bi-bag"></i><h2>Your cart is empty</h2><p>Nothing here yet. Find a piece you love.</p><a href="shop.php">Explore the collection <i class="bi bi-arrow-right"></i></a></div>
<?php else: ?>
    <div class="vc-title rv">
        <div><span class="vc-eyebrow">Shopping cart</span><h1>Your bag <span style="color:var(--gold);font-size:.5em;vertical-align:middle">(<?=$count?>)</span></h1></div>
        <a href="shop.php"><i class="bi bi-arrow-left me-1"></i>Continue shopping</a>
    </div>

    <form method="post" id="vcform">
    <div class="vc-grid">
        <div>
            <?php if ($msg): ?><div class="vc-flash bad"><i class="bi bi-exclamation-triangle"></i><?=e($msg)?></div><?php endif; ?>
            <?php if ($ok): ?><div class="vc-flash good"><i class="bi bi-check-circle"></i><?=e($ok)?></div><?php endif; ?>

            <?php if ($freeOver > 0): ?>
            <div class="vc-ship rv"><p><i class="bi bi-truck"></i><?= $left > 0 ? 'Add <b>' . money($left) . '</b> more for free shipping' : '<b>You have unlocked free shipping</b>' ?></p>
                <div class="vc-meter"><i data-w="<?=round($pct)?>"></i></div></div>
            <?php endif; ?>

            <div class="vc-list">
            <?php foreach ($t['items'] as $n => $i): $x = $extra[$i['variant_id']] ?? ['img' => null, 'stock_qty' => 99, 'product_id' => 0]; ?>
                <div class="vc-item rv" style="--d:<?=min($n, 5) * .06?>s">
                    <a class="vc-img" href="product.php?id=<?=(int)$x['product_id']?>"><img src="<?=e($x['img'] ?: 'https://placehold.co/300x400?text=VALE')?>" alt=""></a>
                    <div>
                        <a class="vc-name" href="product.php?id=<?=(int)$x['product_id']?>"><?=e($i['title'])?></a>
                        <div class="vc-meta"><?=e($i['color_name'] . ' / ' . $i['size_label'])?></div>
                        <div class="vc-unit"><?=money($i['price'])?> each</div>
                        <?php if ($x['stock_qty'] <= 5): ?><span class="vc-low"><i class="bi bi-exclamation-circle"></i> Only <?=(int)$x['stock_qty']?> left</span><?php endif; ?>
                    </div>
                    <div class="vc-side">
                        <div class="vc-line"><?=money($i['price'] * $i['qty'])?></div>
                        <div class="vc-qty"><button type="button" data-d="-1" aria-label="Decrease">&minus;</button>
                            <input type="number" name="qty[<?=$i['variant_id']?>]" value="<?=$i['qty']?>" min="1" max="<?=(int)$x['stock_qty']?>" aria-label="Quantity">
                            <button type="button" data-d="1" aria-label="Increase">+</button></div>
                        <a class="vc-rm" href="?remove=<?=$i['variant_id']?>"><i class="bi bi-trash"></i> Remove</a>
                    </div>
                </div>
            <?php endforeach; ?>
            </div>
        </div>

        <aside class="vc-sum rv" style="--d:.15s">
            <h2>Order summary</h2>
            <div class="vc-code"><div class="f"><i class="bi bi-tag"></i><input name="code" value="<?=e($_SESSION['coupon'] ?? '')?>" placeholder="Discount code" aria-label="Discount code"></div>
                <button class="vc-apply" type="submit">Apply</button></div>
            <div class="vc-row"><span>Subtotal</span><span><?=money($t['sub'])?></span></div>
            <?php if ($t['disc']): ?><div class="vc-row disc"><span>Discount</span><span>-<?=money($t['disc'])?></span></div><?php endif; ?>
            <div class="vc-row"><span>Shipping (est.)</span><span><?=$t['ship'] > 0 ? money($t['ship']) : 'Free'?></span></div>
            <div class="vc-row"><span>Tax (est.)</span><span><?=money($t['tax'])?></span></div>
            <div class="vc-total"><span>Total</span><span><?=money($t['total'])?></span></div>
            <p class="vc-note">Shipping and tax are finalized at checkout from your country.</p>
            <a class="vc-pay" href="checkout.php"><i class="bi bi-lock"></i> Checkout securely</a>
            <div class="vc-secure"><i class="bi bi-credit-card" title="Card"></i><i class="bi bi-paypal" title="PayPal"></i><i class="bi bi-cash-coin" title="Cash on delivery"></i><i class="bi bi-shield-lock" title="Secure"></i></div>
        </aside>
    </div>
    </form>
<?php endif; ?>
</div>

<script>
(function () {
    var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (es) {
        es.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); en.target.querySelectorAll('[data-w]').forEach(function (b) { b.style.width = b.dataset.w + '%'; }); io.unobserve(en.target); } });
    }, {threshold: 0.1}) : null;
    document.querySelectorAll('.rv').forEach(function (el) {
        if (io) io.observe(el); else { el.classList.add('in'); el.querySelectorAll('[data-w]').forEach(function (b) { b.style.width = b.dataset.w + '%'; }); }
    });

    // quantity steppers update the cart automatically
    var form = document.getElementById('vcform'), timer;
    function save() { clearTimeout(timer); timer = setTimeout(function () { form.submit(); }, 450); }
    document.querySelectorAll('.vc-qty').forEach(function (box) {
        var inp = box.querySelector('input');
        box.querySelectorAll('button').forEach(function (b) { b.onclick = function () {
            var max = +inp.max || 99, v = +inp.value + (+b.dataset.d);
            inp.value = Math.max(1, Math.min(max, v)); save();
        }; });
        inp.onchange = function () { var max = +inp.max || 99; inp.value = Math.max(1, Math.min(max, +inp.value || 1)); save(); };
    });
    // smooth slide-out on remove
    document.querySelectorAll('.vc-rm').forEach(function (a) { a.onclick = function (e) {
        e.preventDefault(); a.closest('.vc-item').classList.add('gone'); setTimeout(function () { location = a.href; }, 300); }; });
})();
</script>
<?php require 'includes/footer.php'; ?>