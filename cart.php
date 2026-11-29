<?php
require_once 'includes/db.php';
require 'includes/pricing.php';

function vstock($pdo, $vid) { $s = $pdo->prepare('SELECT stock_qty FROM product_variants WHERE variant_id=?'); $s->execute([$vid]); return (int)$s->fetchColumn(); }
function back($msg = '', $type = 'good') { if ($msg) { $_SESSION['cart_flash'] = $msg; $_SESSION['cart_flash_type'] = $type; } header('Location: cart.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // remove one line (with undo)
    if (isset($_POST['remove'])) {
        $vid = (int)$_POST['remove'];
        if (isset($_SESSION['cart'][$vid])) {
            $s = $pdo->prepare('SELECT p.title FROM product_variants v JOIN products p USING(product_id) WHERE v.variant_id=?'); $s->execute([$vid]);
            $_SESSION['cart_undo'] = ['vid' => $vid, 'qty' => $_SESSION['cart'][$vid]];
            unset($_SESSION['cart'][$vid]);
            back(($s->fetchColumn() ?: 'Item') . ' was removed from your bag.', 'undo');
        }
        back();
    }
    if (isset($_POST['undo'])) {
        $u = $_SESSION['cart_undo'] ?? null; unset($_SESSION['cart_undo']);
        if ($u && vstock($pdo, $u['vid']) > 0) { $_SESSION['cart'][$u['vid']] = min($u['qty'], vstock($pdo, $u['vid'])); back('Item restored to your bag.'); }
        back();
    }
    unset($_SESSION['cart_undo']);

    // move to wishlist
    if (isset($_POST['save'])) {
        $vid = (int)$_POST['save'];
        if (!isset($_SESSION['uid'])) { header('Location: login.php'); exit; }
        $s = $pdo->prepare('SELECT product_id FROM product_variants WHERE variant_id=?'); $s->execute([$vid]); $pid = (int)$s->fetchColumn();
        if ($pid) { $pdo->prepare('INSERT IGNORE INTO wishlists(user_id,product_id) VALUES(?,?)')->execute([$_SESSION['uid'], $pid]); unset($_SESSION['cart'][$vid]); back('Saved to your wishlist.'); }
        back();
    }
    if (isset($_POST['clear'])) { unset($_SESSION['cart'], $_SESSION['coupon']); back('Your bag is now empty.'); }

    // discount code
    if (isset($_POST['coupon_clear'])) { unset($_SESSION['coupon']); back('Discount code removed.'); }
    if (isset($_POST['code'])) {
        $c = strtoupper(trim($_POST['code'])); unset($_SESSION['coupon']);
        if ($c === '') back();
        if (find_coupon($pdo, $c)) { $_SESSION['coupon'] = $c; back('Discount code ' . $c . ' applied.'); }
        back('That code is invalid or has expired.', 'bad');
    }

    // quantity updates
    if (isset($_POST['qty'])) {
        $note = '';
        foreach ($_POST['qty'] as $vid => $q) {
            $vid = (int)$vid; $q = (int)$q;
            if ($q <= 0) { unset($_SESSION['cart'][$vid]); continue; }
            $st = vstock($pdo, $vid);
            if ($q > $st) { $q = $st; $note = 'Some quantities were reduced to the stock we have available.'; }
            if ($q > 0) $_SESSION['cart'][$vid] = $q; else unset($_SESSION['cart'][$vid]);
        }
        back($note, 'warn');
    }
    back();
}

$flash = $_SESSION['cart_flash'] ?? ''; $flashType = $_SESSION['cart_flash_type'] ?? 'good'; unset($_SESSION['cart_flash'], $_SESSION['cart_flash_type']);
$canUndo = $flashType === 'undo' && !empty($_SESSION['cart_undo']);
$t = cart_totals($pdo);

// image, colour swatch and live stock for each line
$extra = [];
if ($t['items']) {
    $in = implode(',', array_map('intval', array_column($t['items'], 'variant_id')));
    foreach ($pdo->query("SELECT v.variant_id,v.product_id,v.stock_qty,c.hex_code,(SELECT url FROM product_images WHERE product_id=v.product_id ORDER BY sort_order,image_id LIMIT 1) img
        FROM product_variants v JOIN colors c USING(color_id) WHERE v.variant_id IN($in)") as $r) $extra[$r['variant_id']] = $r;
}
$zone = rate_row($pdo, 'shipping_zones', '*'); $freeOver = (float)($zone['free_over'] ?? 0);
$net = $t['sub'] - $t['disc']; $left = max(0, $freeOver - $net); $pct = $freeOver > 0 ? min(100, $net / $freeOver * 100) : 100;
$count = array_sum(array_column($t['items'], 'qty'));

// "Complete the look": pieces from the same categories that are not already in the bag
$recs = [];
if ($t['items']) {
    $pids = array_unique(array_map('intval', array_column($extra, 'product_id')));
    $pin = implode(',', $pids ?: [0]);
    $cin = implode(',', array_map('intval', $pdo->query("SELECT DISTINCT category_id FROM products WHERE product_id IN($pin)")->fetchAll(PDO::FETCH_COLUMN)) ?: [0]);
    $recs = $pdo->query("SELECT p.product_id,p.title,p.price,p.sale_price,(SELECT url FROM product_images WHERE product_id=p.product_id ORDER BY sort_order,image_id LIMIT 1) img
        FROM products p WHERE p.is_archived=0 AND p.product_id NOT IN($pin)
        AND (SELECT COALESCE(SUM(stock_qty),0) FROM product_variants WHERE product_id=p.product_id)>0
        ORDER BY (p.category_id IN($cin)) DESC, p.created_at DESC LIMIT 4")->fetchAll();
}
require 'includes/header.php';
?>
<style>
body{background:#0b0d12}
.vc{--card:#12151c;--line:#232733;--ink:#f2f1ec;--muted:#8d93a1;--gold:#c9a96e;--gold-2:#dcbf86;color:var(--ink);overflow-x:clip}
.vc a,.vc button{transition:color .25s,background .25s,border-color .25s,transform .25s,opacity .25s}
.js .rv{opacity:0;transform:translateY(22px);transition:opacity .6s ease,transform .6s ease;transition-delay:var(--d,0s)}
.js .rv.in{opacity:1;transform:none}
.vc-eyebrow{font-size:.72rem;letter-spacing:.22em;text-transform:uppercase;color:var(--gold)}

/* heading + progress */
.vc-top{display:flex;justify-content:space-between;align-items:flex-end;gap:1rem;flex-wrap:wrap;margin-bottom:1.25rem}
.vc-top h1{font-family:Georgia,serif;font-size:clamp(2rem,4.5vw,3.2rem);letter-spacing:-.045em;line-height:1.05;color:#fff;margin:.5rem 0 0}
.vc-top h1 em{font-style:italic;font-weight:400;color:var(--gold)}
.vc-prog{display:flex;align-items:center;gap:.7rem;font-size:.8rem;color:#626878}
.vc-prog span{display:inline-flex;align-items:center;gap:.5rem}
.vc-prog b{width:26px;height:26px;border-radius:50%;display:grid;place-items:center;background:#1b1f29;border:1px solid var(--line);font-size:.72rem}
.vc-prog .on{color:#fff}.vc-prog .on b{background:var(--gold);border-color:var(--gold);color:#0b0d12}
.vc-prog i{flex:0 0 28px;height:1px;background:var(--line)}

.vc-flash{display:flex;align-items:center;gap:.75rem;padding:.85rem 1.1rem;border-radius:.8rem;margin-bottom:1rem;font-size:.9rem;animation:vdrop .35s ease}
.vc-flash.good{border:1px solid #2c5a3d;background:#10241a;color:#8ad9a8}.vc-flash.bad{border:1px solid #5a2c2c;background:#241010;color:#eb9a9a;animation:vshake .4s}
.vc-flash.warn{border:1px solid #5a4a2c;background:#241d10;color:#e8c98a}.vc-flash.undo{border:1px solid #343a4a;background:#1b1f29;color:#d6d8de}
.vc-flash button{margin-left:auto;border:0;background:none;color:var(--gold);font-weight:700;cursor:pointer;padding:.2rem .6rem;border-radius:99px}.vc-flash button:hover{color:var(--gold-2)}
@keyframes vdrop{from{opacity:0;transform:translateY(-8px)}}@keyframes vshake{25%{transform:translateX(-6px)}75%{transform:translateX(6px)}}

.vc-grid{display:grid;grid-template-columns:minmax(0,1.75fr) minmax(0,1fr);gap:1.75rem;align-items:start}

/* free shipping */
.vc-ship{background:var(--card);border:1px solid var(--line);border-radius:1rem;padding:1.1rem 1.3rem;margin-bottom:1rem}
.vc-ship p{margin:0 0 .75rem;font-size:.88rem;color:#d6d8de;display:flex;align-items:center;gap:.6rem}
.vc-ship p i{color:var(--gold);font-size:1.1rem}.vc-ship b{color:var(--gold)}
.vc-meter{position:relative;height:6px;background:#1b1f29;border-radius:3px}
.vc-meter i{display:block;height:100%;width:0;background:linear-gradient(90deg,var(--gold),var(--gold-2));border-radius:3px;transition:width 1s cubic-bezier(.2,.8,.2,1) .2s}
.vc-meter:after{content:"";position:absolute;right:-1px;top:50%;width:14px;height:14px;transform:translateY(-50%);border-radius:50%;background:#1b1f29;border:2px solid #343a4a}
.vc-ship.done .vc-meter:after{background:var(--gold);border-color:var(--gold)}

/* bag card with ledger rows */
.vc-bag{background:var(--card);border:1px solid var(--line);border-radius:1.1rem;overflow:hidden}
.vc-bh{display:flex;justify-content:space-between;align-items:center;padding:1rem 1.4rem;border-bottom:1px solid var(--line);font-size:.72rem;letter-spacing:.18em;text-transform:uppercase;color:var(--gold)}
.vc-clear{border:0;background:none;color:var(--muted);font-size:.78rem;letter-spacing:0;text-transform:none;cursor:pointer;display:inline-flex;align-items:center;gap:.4rem}.vc-clear:hover{color:#eb7a7a}
.vc-row{display:grid;grid-template-columns:104px minmax(0,1fr) 130px 110px;gap:1.25rem;align-items:center;padding:1.2rem 1.4rem;border-bottom:1px solid var(--line);transition:background .25s,opacity .35s,transform .35s}
.vc-row:last-child{border-bottom:0}.vc-row:hover{background:#151922}
.vc-row.gone{opacity:0;transform:translateX(28px)}
.vc-img{width:104px;aspect-ratio:3/4;border-radius:.7rem;overflow:hidden;background:#0f1218;display:block;border:1px solid var(--line)}
.vc-img img{width:100%;height:100%;object-fit:cover;transition:transform .5s}.vc-row:hover .vc-img img{transform:scale(1.06)}
.vc-name{color:#fff;text-decoration:none;font-weight:600;display:block;margin-bottom:.45rem}.vc-name:hover{color:var(--gold)}
.vc-var{display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;color:var(--muted);font-size:.84rem}
.vc-dot{width:14px;height:14px;border-radius:50%;border:1px solid rgba(255,255,255,.25);display:inline-block}
.vc-sz{padding:.12rem .6rem;border:1px solid var(--line);border-radius:99px;font-size:.76rem;color:#d6d8de}
.vc-unit{color:#b7bcc8;font-size:.86rem;margin-top:.55rem}.vc-low{display:inline-flex;align-items:center;gap:.35rem;margin-top:.4rem;font-size:.76rem;color:#e8c98a}
.vc-links{display:flex;gap:1rem;margin-top:.7rem}
.vc-links button{border:0;background:none;padding:0;color:var(--muted);font-size:.8rem;cursor:pointer;display:inline-flex;align-items:center;gap:.35rem}
.vc-links button:hover{color:var(--gold)}.vc-links .rm:hover{color:#eb7a7a}
.vc-qty{display:flex;align-items:center;justify-content:center;height:42px;border:1px solid var(--line);border-radius:99px;background:#0b0d12}
.vc-qty button{width:38px;height:100%;border:0;background:none;color:#d6d8de;cursor:pointer;border-radius:99px}.vc-qty button:hover{color:var(--gold)}
.vc-qty input{width:36px;height:100%;border:0;background:none;color:#fff;text-align:center;font-weight:600;-moz-appearance:textfield}
.vc-qty input::-webkit-outer-spin-button,.vc-qty input::-webkit-inner-spin-button{-webkit-appearance:none}.vc-qty input:focus{outline:0}
.vc-line{text-align:right;font:1.2rem Georgia,serif;color:#fff;white-space:nowrap}

/* summary */
.vc-sum{position:sticky;top:96px;position:sticky;overflow:hidden;isolation:isolate;background:var(--card);border:1px solid var(--line);border-radius:1.1rem;padding:1.5rem}
.vc-sum:before{content:"";position:absolute;z-index:-1;width:260px;height:260px;border-radius:50%;right:-90px;top:-110px;background:radial-gradient(circle,rgba(201,169,110,.2),transparent 65%)}
.vc-sum h2{font-size:.75rem;letter-spacing:.2em;text-transform:uppercase;color:var(--gold);margin:0 0 1.1rem}
.vc-code{display:flex;gap:.5rem}
.vc-code .f{position:relative;flex:1;min-width:0}.vc-code .f i{position:absolute;left:.95rem;top:50%;transform:translateY(-50%);color:var(--muted)}
.vc-code input{width:100%;height:46px;background:#0b0d12;border:1px solid var(--line);border-radius:.75rem;color:#fff;padding:0 .9rem 0 2.5rem;text-transform:uppercase;transition:.25s}
.vc-code input::placeholder{color:#626878;text-transform:none}
.vc-code input:focus{outline:0;border-color:var(--gold);box-shadow:0 0 0 .2rem rgba(201,169,110,.18)}
.vc-apply{height:46px;padding:0 1.1rem;border:1px solid #2f3442;border-radius:.75rem;background:none;color:#d6d8de;font-weight:600;cursor:pointer}.vc-apply:hover{border-color:var(--gold);color:var(--gold)}
.vc-chip{display:flex;align-items:center;gap:.6rem;padding:.65rem .9rem;border:1px dashed rgba(201,169,110,.5);border-radius:.75rem;background:rgba(201,169,110,.07);color:#fff;font-weight:700;letter-spacing:.08em}
.vc-chip i{color:var(--gold)}.vc-chip button{margin-left:auto;border:0;background:none;color:var(--muted);cursor:pointer;font-size:.8rem;font-weight:500;letter-spacing:0}.vc-chip button:hover{color:#eb7a7a}
.vc-lines{margin:1.25rem 0 0}
.vc-l{display:flex;justify-content:space-between;color:var(--muted);font-size:.92rem;padding:.4rem 0}.vc-l span:last-child{color:#d6d8de}.vc-l.d span:last-child{color:#8ad9a8}
.vc-total{display:flex;justify-content:space-between;align-items:baseline;border-top:1px solid var(--line);margin-top:.7rem;padding-top:1rem;color:#fff;font-weight:600}
.vc-total span:last-child{font:1.8rem Georgia,serif;color:var(--gold)}
.vc-note{font-size:.75rem;color:#626878;margin:.6rem 0 1.1rem}
.vc-pay{display:flex;align-items:center;justify-content:center;gap:.6rem;height:54px;border-radius:99px;background:var(--gold);color:#0b0d12!important;font-weight:700;text-decoration:none}
.vc-pay:hover{background:var(--gold-2);transform:translateY(-2px);box-shadow:0 10px 26px rgba(201,169,110,.25)}
.vc-secure{display:flex;justify-content:center;gap:1rem;margin-top:1rem;color:#626878;font-size:1.3rem}.vc-secure i:hover{color:var(--gold)}
.vc-cont{display:block;text-align:center;margin-top:1rem;color:var(--muted);text-decoration:none;font-size:.85rem}.vc-cont:hover{color:var(--gold)}

/* recommendations */
.vc-rec{margin-top:4rem}
.vc-rec h2{font-family:Georgia,serif;font-size:clamp(1.6rem,3vw,2.3rem);letter-spacing:-.04em;color:#fff;margin:.5rem 0 1.5rem}
.vc-rg{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:1.25rem}
.vc-rc{display:block;text-decoration:none;color:inherit}
.vc-ri{aspect-ratio:3/4;border-radius:.9rem;overflow:hidden;background:var(--card);border:1px solid var(--line)}
.vc-ri img{width:100%;height:100%;object-fit:cover;transition:transform .7s}.vc-rc:hover .vc-ri img{transform:scale(1.06)}
.vc-rn{color:#fff;font-weight:600;margin:.75rem 0 .15rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.vc-rc:hover .vc-rn{color:var(--gold)}
.vc-rp{color:#b7bcc8;font-size:.9rem}.vc-rp del{color:#6c7280;margin-left:.4rem;font-size:.8rem}

/* empty */
.vc-empty{text-align:center;padding:clamp(3rem,8vw,6rem) 1rem;background:var(--card);border:1px dashed var(--line);border-radius:1.25rem}
.vc-empty i.ic{display:inline-grid;place-items:center;width:84px;height:84px;border-radius:50%;background:#1b1f29;color:var(--gold);font-size:2.2rem;margin-bottom:1.25rem;animation:vfloat 4s ease-in-out infinite}
@keyframes vfloat{50%{transform:translateY(-8px)}}
.vc-empty h2{font-family:Georgia,serif;color:#fff;letter-spacing:-.03em;margin:0 0 .5rem}.vc-empty p{color:var(--muted);margin:0 0 1.5rem}
.vc-empty a.go{display:inline-flex;align-items:center;gap:.5rem;height:48px;padding:0 1.6rem;border-radius:99px;background:var(--gold);color:#0b0d12;font-weight:700;text-decoration:none}.vc-empty a.go:hover{background:var(--gold-2);transform:translateY(-2px)}

/* phone checkout bar */
.vc-bar{display:none}
@media(max-width:991.98px){
 .vc-grid{grid-template-columns:1fr}.vc-sum{position:static}.vc-rg{grid-template-columns:repeat(2,minmax(0,1fr))}.vc{padding-bottom:5.5rem}
 .vc-bar{position:fixed;left:0;right:0;bottom:0;z-index:1035;display:flex;align-items:center;gap:1rem;padding:.8rem 1rem;background:rgba(13,15,20,.95);backdrop-filter:blur(10px);border-top:1px solid var(--line)}
 .vc-bar div{flex:1;line-height:1.2}.vc-bar small{display:block;color:var(--muted);font-size:.72rem}.vc-bar b{font:1.3rem Georgia,serif;color:var(--gold)}
 .vc-bar a{display:inline-flex;align-items:center;gap:.5rem;height:48px;padding:0 1.5rem;border-radius:99px;background:var(--gold);color:#0b0d12;font-weight:700;text-decoration:none}
}
@media(max-width:640px){
 .vc-row{grid-template-columns:84px minmax(0,1fr);gap:.9rem 1rem}.vc-img{width:84px}
 .vc-qty{grid-column:1/2;justify-self:start;width:130px}.vc-line{grid-column:2/3;align-self:center}
 .vc-prog{display:none}
}
@media(prefers-reduced-motion:reduce){.vc *{animation:none!important;transition:none!important}.js .rv{opacity:1;transform:none}}
</style>
<script>document.documentElement.classList.add('js')</script>

<div class="vc">
<form id="vact" method="post"></form>
<form id="vqty" method="post"></form>
<form id="vcode" method="post"></form>

<?php if (!$t['items']): ?>
    <?php if ($flash): ?><div class="vc-flash <?=e($flashType === 'undo' ? 'good' : $flashType)?>" role="status"><i class="bi bi-check-circle"></i><span><?=e($flash)?></span>
        <?php if ($canUndo): ?><button form="vact" name="undo" value="1" type="submit">Undo</button><?php endif; ?></div><?php endif; ?>
    <div class="vc-empty rv"><i class="ic bi bi-bag"></i><h2>Your bag is empty</h2><p>Nothing here yet. Find a piece you love.</p><a class="go" href="shop.php">Explore the collection <i class="bi bi-arrow-right"></i></a></div>
<?php else: ?>
    <div class="vc-top rv">
        <div><span class="vc-eyebrow">Shopping bag</span><h1>Your bag, <em><?=$count?> piece<?=$count === 1 ? '' : 's'?></em>.</h1></div>
        <div class="vc-prog"><span class="on"><b>1</b>Bag</span><i></i><span><b>2</b>Details</span><i></i><span><b>3</b>Confirmation</span></div>
    </div>

    <?php if ($flash): ?><div class="vc-flash <?=e($flashType)?>" role="status"><i class="bi bi-<?=$flashType === 'bad' ? 'exclamation-circle' : ($flashType === 'warn' ? 'exclamation-triangle' : 'check-circle')?>"></i><span><?=e($flash)?></span>
        <?php if ($canUndo): ?><button form="vact" name="undo" value="1" type="submit">Undo</button><?php endif; ?></div><?php endif; ?>

    <div class="vc-grid">
        <div>
            <?php if ($freeOver > 0): ?>
            <div class="vc-ship rv<?=$left <= 0 ? ' done' : ''?>"><p><i class="bi bi-truck"></i><?= $left > 0 ? 'Add <b>' . money($left) . '</b> more for free shipping' : '<b>You have unlocked free shipping</b>' ?></p>
                <div class="vc-meter"><i data-w="<?=round($pct)?>"></i></div></div>
            <?php endif; ?>

            <div class="vc-bag rv">
                <div class="vc-bh"><span>Items</span><button class="vc-clear" type="submit" form="vact" name="clear" value="1" onclick="return confirm('Remove everything from your bag?')"><i class="bi bi-x-circle"></i> Clear bag</button></div>
                <?php foreach ($t['items'] as $i): $x = $extra[$i['variant_id']] ?? ['img' => null, 'stock_qty' => 99, 'product_id' => 0, 'hex_code' => '#888']; ?>
                    <div class="vc-row">
                        <a class="vc-img" href="product.php?id=<?=(int)$x['product_id']?>"><img src="<?=e($x['img'] ?: 'https://placehold.co/300x400?text=VALE')?>" alt=""></a>
                        <div>
                            <a class="vc-name" href="product.php?id=<?=(int)$x['product_id']?>"><?=e($i['title'])?></a>
                            <div class="vc-var"><span class="vc-dot" style="background:<?=e($x['hex_code'] ?: '#888')?>"></span><?=e($i['color_name'])?><span class="vc-sz"><?=e($i['size_label'])?></span></div>
                            <div class="vc-unit"><?=money($i['price'])?> each</div>
                            <?php if ($x['stock_qty'] <= 5): ?><span class="vc-low"><i class="bi bi-exclamation-circle"></i>Only <?=(int)$x['stock_qty']?> left</span><?php endif; ?>
                            <div class="vc-links">
                                <button type="submit" form="vact" name="save" value="<?=$i['variant_id']?>"><i class="bi bi-heart"></i> Save for later</button>
                                <button type="submit" form="vact" name="remove" value="<?=$i['variant_id']?>" class="rm"><i class="bi bi-trash"></i> Remove</button>
                            </div>
                        </div>
                        <div class="vc-qty"><button type="button" data-d="-1" aria-label="Decrease">&minus;</button>
                            <input form="vqty" type="number" name="qty[<?=$i['variant_id']?>]" value="<?=$i['qty']?>" min="1" max="<?=(int)$x['stock_qty']?>" aria-label="Quantity of <?=e($i['title'])?>">
                            <button type="button" data-d="1" aria-label="Increase">+</button></div>
                        <div class="vc-line"><?=money($i['price'] * $i['qty'])?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <aside class="vc-sum rv" style="--d:.12s">
            <h2>Order summary</h2>
            <?php if (!empty($_SESSION['coupon']) && $t['coupon_id']): ?>
                <div class="vc-chip"><i class="bi bi-tag-fill"></i><?=e($_SESSION['coupon'])?><button type="submit" form="vcode" name="coupon_clear" value="1">Remove</button></div>
            <?php else: ?>
                <div class="vc-code"><div class="f"><i class="bi bi-tag"></i><input form="vcode" name="code" placeholder="Discount code" aria-label="Discount code" autocomplete="off"></div>
                    <button class="vc-apply" type="submit" form="vcode">Apply</button></div>
            <?php endif; ?>
            <div class="vc-lines">
                <div class="vc-l"><span>Subtotal</span><span><?=money($t['sub'])?></span></div>
                <?php if ($t['disc']): ?><div class="vc-l d"><span>Discount</span><span>-<?=money($t['disc'])?></span></div><?php endif; ?>
                <div class="vc-l"><span>Shipping (est.)</span><span><?=$t['ship'] > 0 ? money($t['ship']) : 'Free'?></span></div>
                <div class="vc-l"><span>Tax (est.)</span><span><?=money($t['tax'])?></span></div>
            </div>
            <div class="vc-total"><span>Total</span><span><?=money($t['total'])?></span></div>
            <p class="vc-note">Shipping and tax are finalized at checkout from your country.</p>
            <a class="vc-pay" href="checkout.php"><i class="bi bi-lock"></i> Checkout securely</a>
            <div class="vc-secure"><i class="bi bi-credit-card" title="Card"></i><i class="bi bi-paypal" title="PayPal"></i><i class="bi bi-cash-coin" title="Cash on delivery"></i><i class="bi bi-shield-lock" title="Secure"></i></div>
            <a class="vc-cont" href="shop.php"><i class="bi bi-arrow-left me-1"></i>Continue shopping</a>
        </aside>
    </div>

    <?php if ($recs): ?>
    <section class="vc-rec">
        <span class="vc-eyebrow rv">You may also like</span><h2 class="rv">Complete the look</h2>
        <div class="vc-rg">
            <?php foreach ($recs as $n => $r): ?>
                <a class="vc-rc rv" style="--d:<?=$n * .07?>s" href="product.php?id=<?=$r['product_id']?>">
                    <div class="vc-ri"><img src="<?=e($r['img'] ?: 'https://placehold.co/600x800?text=VALE')?>" alt="<?=e($r['title'])?>" loading="lazy"></div>
                    <div class="vc-rn"><?=e($r['title'])?></div>
                    <div class="vc-rp"><?=money($r['sale_price'] ?: $r['price'])?><?php if ($r['sale_price']): ?><del><?=money($r['price'])?></del><?php endif; ?></div>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <div class="vc-bar"><div><small>Total</small><b><?=money($t['total'])?></b></div><a href="checkout.php"><i class="bi bi-lock"></i> Checkout</a></div>
<?php endif; ?>
</div>

<script>
(function () {
    var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (es) {
        es.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); en.target.querySelectorAll('[data-w]').forEach(function (b) { b.style.width = b.dataset.w + '%'; }); io.unobserve(en.target); } });
    }, {threshold: 0.08}) : null;
    document.querySelectorAll('.rv').forEach(function (el) {
        if (io) io.observe(el); else { el.classList.add('in'); el.querySelectorAll('[data-w]').forEach(function (b) { b.style.width = b.dataset.w + '%'; }); }
    });

    // keep the scroll position after any bag action
    try { var y = sessionStorage.getItem('vcY'); if (y) { scrollTo(0, +y); sessionStorage.removeItem('vcY'); } } catch (e) {}
    document.querySelectorAll('#vact,#vqty,#vcode').forEach(function (f) { f.addEventListener('submit', function () { try { sessionStorage.setItem('vcY', scrollY); } catch (e) {} }); });

    // quantity steppers save automatically
    var form = document.getElementById('vqty'), timer;
    function save() { clearTimeout(timer); timer = setTimeout(function () { try { sessionStorage.setItem('vcY', scrollY); } catch (e) {} form.submit(); }, 450); }
    document.querySelectorAll('.vc-qty').forEach(function (box) {
        var inp = box.querySelector('input');
        box.querySelectorAll('button').forEach(function (b) { b.onclick = function () {
            var max = +inp.max || 99; inp.value = Math.max(1, Math.min(max, +inp.value + (+b.dataset.d))); save(); }; });
        inp.onchange = function () { var max = +inp.max || 99; inp.value = Math.max(1, Math.min(max, +inp.value || 1)); save(); };
    });
    // slide a row out when it is removed
    document.querySelectorAll('.vc-links .rm').forEach(function (b) { b.addEventListener('click', function () { b.closest('.vc-row').classList.add('gone'); }); });
})();
</script>
<?php require 'includes/footer.php'; ?>