<?php
require_once 'includes/db.php'; require 'includes/pricing.php'; require 'includes/pay.php';
if (empty($_SESSION['cart'])) { header('Location: cart.php'); exit; }
$err = ''; $placed = 0; $placedTotal = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
 try {
  $pdo->beginTransaction(); $t = cart_totals($pdo, trim($_POST['country']));
  $pdo->prepare('INSERT INTO addresses(user_id,full_name,phone,line1,city,postal_code,country) VALUES(?,?,?,?,?,?,?)')
   ->execute([$_SESSION['uid'] ?? null, $_POST['full_name'], $_POST['phone'], $_POST['line1'], $_POST['city'], $_POST['postal'], $_POST['country']]);
  $aid = $pdo->lastInsertId();
  foreach ($t['items'] as $i) { $r = $pdo->prepare('SELECT stock_qty FROM product_variants WHERE variant_id=? FOR UPDATE'); $r->execute([$i['variant_id']]);
   if ($r->fetchColumn() < $i['qty']) throw new Exception($i['title'] . ' is out of stock.'); }
  $pdo->prepare('INSERT INTO orders(user_id,guest_email,address_id,coupon_id,discount_amount,shipping_fee,tax_amount) VALUES(?,?,?,?,?,?,?)')
   ->execute([$_SESSION['uid'] ?? null, $_POST['email'], $aid, $t['coupon_id'], $t['disc'], $t['ship'], $t['tax']]);
  $oid = $pdo->lastInsertId();
  foreach ($t['items'] as $i) { $pdo->prepare('INSERT INTO order_items VALUES(?,?,?,?)')->execute([$oid, $i['variant_id'], $i['qty'], $i['price']]);
   $pdo->prepare('UPDATE product_variants SET stock_qty=stock_qty-? WHERE variant_id=?')->execute([$i['qty'], $i['variant_id']]); }
  $mid = (int)$_POST['method']; $pdo->prepare('INSERT INTO payments(order_id,method_id,amount) VALUES(?,?,?)')->execute([$oid, $mid, $t['total']]);
  $pdo->commit();
  $mn = $pdo->query("SELECT method_name FROM payment_methods WHERE method_id=$mid")->fetchColumn(); $url = null; $online = false;
  if (stripos($mn, 'stripe') !== false) { $online = true;
   $s = stripe('checkout/sessions', ['mode' => 'payment', 'client_reference_id' => $oid, 'customer_email' => $_POST['email'],
    'success_url' => BASE_URL . "/pay_return.php?m=stripe&order=$oid&sid={CHECKOUT_SESSION_ID}", 'cancel_url' => BASE_URL . "/pay_return.php?m=cancel&order=$oid",
    'line_items[0][quantity]' => 1, 'line_items[0][price_data][currency]' => CURRENCY, 'line_items[0][price_data][unit_amount]' => round($t['total'] * 100),
    'line_items[0][price_data][product_data][name]' => "VALE order #$oid"]); $url = $s['url'] ?? null; }
  elseif (stripos($mn, 'paypal') !== false) { $online = true;
   $r = paypal('/v2/checkout/orders', ['intent' => 'CAPTURE', 'purchase_units' => [['amount' => ['currency_code' => strtoupper(CURRENCY), 'value' => number_format($t['total'], 2, '.', '')]]],
    'application_context' => ['return_url' => BASE_URL . "/pay_return.php?m=paypal&order=$oid", 'cancel_url' => BASE_URL . "/pay_return.php?m=cancel&order=$oid"]]);
   foreach ($r['links'] ?? [] as $l) if ($l['rel'] === 'approve') $url = $l['href'];
   if ($url) $pdo->prepare('UPDATE payments SET gateway_ref=? WHERE order_id=?')->execute([$r['id'], $oid]); }
  if ($online && !$url) { cancel_order($pdo, $oid); throw new Exception('Payment provider unavailable. Check API keys in includes/config.php.'); }
  unset($_SESSION['cart'], $_SESSION['coupon']); $_SESSION['pending_order'] = $oid;
  if ($url) { header('Location: ' . $url); exit; }
  send_mail($_POST['email'], "VALE order #$oid received", "Order #$oid placed (Cash on Delivery). Total " . money($t['total']) . ".\nTrack: " . BASE_URL . '/track.php');
  $placed = $oid; $placedTotal = $t['total'];
 } catch (Exception $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); $err = $ex->getMessage(); }
}

// page data
$methods = $pdo->query('SELECT * FROM payment_methods WHERE is_enabled=1')->fetchAll();
$t = $placed ? null : cart_totals($pdo);
$img = [];
if ($t && $t['items']) {
    $in = implode(',', array_map('intval', array_column($t['items'], 'variant_id')));
    foreach ($pdo->query("SELECT v.variant_id,(SELECT url FROM product_images WHERE product_id=v.product_id ORDER BY sort_order,image_id LIMIT 1) u FROM product_variants v WHERE v.variant_id IN($in)") as $r) $img[$r['variant_id']] = $r['u'];
}
$pre = ['email' => '', 'full_name' => ''];
if (isset($_SESSION['uid'])) { $s = $pdo->prepare('SELECT name,email FROM users WHERE user_id=?'); $s->execute([$_SESSION['uid']]); if ($u = $s->fetch()) $pre = ['email' => $u['email'], 'full_name' => $u['name']]; }
function fv($k, $pre) { return e($_POST[$k] ?? ($pre[$k] ?? '')); }
function micon($n) { return stripos($n, 'paypal') !== false ? 'bi-paypal' : (stripos($n, 'cash') !== false ? 'bi-cash-coin' : 'bi-credit-card'); }
function mhint($n) { return stripos($n, 'paypal') !== false ? 'Pay with your PayPal account' : (stripos($n, 'cash') !== false ? 'Pay when your order arrives' : 'Visa, Mastercard and more, securely'); }
$selMethod = (int)($_POST['method'] ?? ($methods[0]['method_id'] ?? 0));
require 'includes/header.php';
?>
<style>
body{background:#0b0d12}
.vo{--card:#12151c;--line:#232733;--ink:#f2f1ec;--muted:#8d93a1;--gold:#c9a96e;--gold-2:#dcbf86;color:var(--ink);overflow-x:clip}
.vo a{transition:color .25s,background .25s,border-color .25s,transform .25s}
.js .rv{opacity:0;transform:translateY(24px);transition:opacity .6s ease,transform .6s ease;transition-delay:var(--d,0s)}
.js .rv.in{opacity:1;transform:none}
.vo-eyebrow{font-size:.72rem;letter-spacing:.22em;text-transform:uppercase;color:var(--gold)}
.vo-head h1{font-family:Georgia,serif;font-size:clamp(2rem,4.5vw,3.2rem);letter-spacing:-.045em;line-height:1.05;color:#fff;margin:.5rem 0 1.25rem}

/* progress */
.vo-prog{display:flex;align-items:center;gap:.75rem;margin-bottom:1.75rem;font-size:.8rem;color:#626878}
.vo-prog span{display:inline-flex;align-items:center;gap:.5rem}
.vo-prog b{width:26px;height:26px;border-radius:50%;display:grid;place-items:center;background:#1b1f29;border:1px solid var(--line);font-size:.72rem}
.vo-prog .on{color:#fff}.vo-prog .on b{background:var(--gold);border-color:var(--gold);color:#0b0d12}
.vo-prog .done b{background:#1b1f29;color:var(--gold);border-color:var(--gold)}
.vo-prog i.l{flex:0 0 36px;height:1px;background:var(--line)}

.vo-grid{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(0,1fr);gap:1.75rem;align-items:start}
.vo-err{display:flex;gap:.75rem;align-items:center;margin-bottom:1rem;padding:.9rem 1.1rem;border:1px solid #5a2c2c;background:#241010;color:#eb9a9a;border-radius:.75rem;animation:vshake .4s}
@keyframes vshake{25%{transform:translateX(-6px)}75%{transform:translateX(6px)}}

/* form cards */
.vo-card{background:var(--card);border:1px solid var(--line);border-radius:1.1rem;padding:clamp(1.25rem,3vw,1.75rem);margin-bottom:1.25rem}
.vo-card h2{display:flex;align-items:center;gap:.75rem;font-size:.75rem;letter-spacing:.2em;text-transform:uppercase;color:var(--gold);margin:0 0 1.25rem}
.vo-card h2 i{width:30px;height:30px;border-radius:50%;display:grid;place-items:center;background:#1b1f29;font-size:.95rem}
.vo-row{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:.8rem}
.vo-f{grid-column:span 6;position:relative}
.vo-f.h{grid-column:span 3}.vo-f.t{grid-column:span 2}
.vo-f input{width:100%;height:54px;background:#0b0d12;border:1px solid var(--line);border-radius:.75rem;color:#fff;padding:1.2rem 1rem .3rem;transition:.25s}
.vo-f label{position:absolute;left:1rem;top:50%;transform:translateY(-50%);color:#626878;font-size:.9rem;pointer-events:none;transition:.2s;transform-origin:left}
.vo-f input:focus,.vo-f input:not(:placeholder-shown){padding-top:1.35rem}
.vo-f input:focus+label,.vo-f input:not(:placeholder-shown)+label{top:.65rem;transform:none;font-size:.68rem;letter-spacing:.08em;text-transform:uppercase;color:var(--gold)}
.vo-f input:focus{outline:0;border-color:var(--gold);box-shadow:0 0 0 .2rem rgba(201,169,110,.18)}
.vo-f input:-webkit-autofill{-webkit-text-fill-color:#fff;box-shadow:0 0 0 40px #0b0d12 inset}

/* payment method cards */
.vo-pay{display:grid;gap:.75rem}
.vo-pm{position:relative;display:flex;align-items:center;gap:1rem;padding:1rem 1.1rem;border:1px solid var(--line);border-radius:.85rem;background:#0f1218;cursor:pointer;transition:.25s}
.vo-pm:hover{border-color:#343a4a;transform:translateY(-2px)}
.vo-pm input{position:absolute;opacity:0;pointer-events:none}
.vo-pm .ic{flex:none;width:46px;height:46px;border-radius:50%;display:grid;place-items:center;background:#1b1f29;color:var(--gold);font-size:1.3rem;transition:.25s}
.vo-pm b{display:block;color:#fff;font-weight:600}.vo-pm small{color:var(--muted)}
.vo-pm .ck{margin-left:auto;width:22px;height:22px;border-radius:50%;border:2px solid #343a4a;display:grid;place-items:center;transition:.25s;color:transparent;font-size:.7rem}
.vo-pm:has(input:checked){border-color:var(--gold);background:rgba(201,169,110,.07)}
.vo-pm:has(input:checked) .ic{background:var(--gold);color:#0b0d12}
.vo-pm:has(input:checked) .ck{background:var(--gold);border-color:var(--gold);color:#0b0d12}
.vo-pm:has(input:focus-visible){box-shadow:0 0 0 .2rem rgba(201,169,110,.3)}

/* summary */
.vo-sum{position:sticky;top:96px;background:var(--card);border:1px solid var(--line);border-radius:1.1rem;padding:1.5rem}
.vo-sum h2{font-size:.75rem;letter-spacing:.2em;text-transform:uppercase;color:var(--gold);margin:0 0 1.1rem}
.vo-items{max-height:300px;overflow-y:auto;margin:0 -.35rem 1rem;padding:0 .35rem}
.vo-it{display:flex;align-items:center;gap:.9rem;padding:.6rem 0}
.vo-th{position:relative;flex:none;width:58px;aspect-ratio:3/4;border-radius:.55rem;overflow:hidden;background:#0f1218;border:1px solid var(--line)}
.vo-th img{width:100%;height:100%;object-fit:cover}
.vo-th em{position:absolute;top:-1px;right:-1px;min-width:20px;height:20px;padding:0 5px;border-radius:0 .5rem 0 .5rem;background:var(--gold);color:#0b0d12;font-size:.7rem;font-weight:700;font-style:normal;display:grid;place-items:center}
.vo-it div{flex:1;min-width:0}.vo-it b{display:block;color:#fff;font-size:.9rem;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.vo-it small{color:var(--muted)}.vo-it .p{color:#d6d8de;font-size:.9rem;white-space:nowrap}
.vo-r{display:flex;justify-content:space-between;color:var(--muted);font-size:.92rem;padding:.4rem 0}
.vo-r span:last-child{color:#d6d8de}.vo-r.d span:last-child{color:#8ad9a8}
.vo-tot{display:flex;justify-content:space-between;align-items:baseline;border-top:1px solid var(--line);margin-top:.7rem;padding-top:1rem;color:#fff;font-weight:600}
.vo-tot span:last-child{font:1.7rem Georgia,serif;color:var(--gold)}
.vo-note{font-size:.75rem;color:#626878;margin:.6rem 0 1.1rem}
.vo-btn{width:100%;height:56px;border:0;border-radius:99px;background:var(--gold);color:#0b0d12;font-weight:700;display:flex;align-items:center;justify-content:center;gap:.6rem;cursor:pointer;transition:.25s}
.vo-btn:hover:not(:disabled){background:var(--gold-2);transform:translateY(-2px);box-shadow:0 10px 26px rgba(201,169,110,.25)}
.vo-btn:disabled{opacity:.75;cursor:wait}
.vo-spin{width:18px;height:18px;border:2px solid rgba(11,13,18,.3);border-top-color:#0b0d12;border-radius:50%;animation:vspin .7s linear infinite;display:none}
.vo-btn.load .vo-spin{display:block}.vo-btn.load .bi{display:none}
@keyframes vspin{to{transform:rotate(360deg)}}
.vo-back{display:block;text-align:center;margin-top:1rem;color:var(--muted);text-decoration:none;font-size:.85rem}.vo-back:hover{color:var(--gold)}
.vo-secure{display:flex;justify-content:center;gap:1rem;margin-top:1rem;color:#626878;font-size:1.3rem}

/* success */
.vo-ok{max-width:560px;margin:2rem auto;text-align:center;background:var(--card);border:1px solid var(--line);border-radius:1.25rem;padding:clamp(2rem,6vw,3.5rem);position:relative;overflow:hidden;isolation:isolate}
.vo-ok:before{content:"";position:absolute;z-index:-1;width:360px;height:360px;border-radius:50%;left:50%;top:-180px;transform:translateX(-50%);filter:blur(80px);opacity:.25;background:radial-gradient(circle,var(--gold),transparent 65%)}
.vo-check{width:86px;height:86px;margin:0 auto 1.5rem;border-radius:50%;background:var(--gold);color:#0b0d12;display:grid;place-items:center;font-size:2.4rem;animation:vpop .7s cubic-bezier(.2,1.4,.3,1)}
@keyframes vpop{0%{transform:scale(0)}100%{transform:scale(1)}}
.vo-ok h1{font-family:Georgia,serif;color:#fff;letter-spacing:-.04em;margin:.5rem 0}
.vo-ok p{color:var(--muted);line-height:1.7}
.vo-id{display:inline-flex;align-items:center;gap:.6rem;margin:1rem 0 1.5rem;padding:.6rem 1.1rem;border:1px dashed #343a4a;border-radius:.75rem;color:#fff;font-weight:700}
.vo-id button{border:0;background:none;color:var(--gold);cursor:pointer}
.vo-acts{display:flex;flex-wrap:wrap;gap:.75rem;justify-content:center}
.vo-acts a{display:inline-flex;align-items:center;gap:.5rem;height:48px;padding:0 1.5rem;border-radius:99px;text-decoration:none;font-weight:600}
.vo-acts .g{background:var(--gold);color:#0b0d12}.vo-acts .g:hover{background:var(--gold-2);transform:translateY(-2px)}
.vo-acts .o{border:1px solid #2f3442;color:#d6d8de}.vo-acts .o:hover{border-color:var(--gold);color:var(--gold)}

@media(max-width:991.98px){.vo-grid{grid-template-columns:1fr}.vo-sum{position:static}}
@media(max-width:575.98px){.vo-f.h,.vo-f.t{grid-column:span 6}.vo-prog i.l{flex-basis:16px}}
@media(prefers-reduced-motion:reduce){.vo *{animation:none!important;transition:none!important}.js .rv{opacity:1;transform:none}}
</style>
<script>document.documentElement.classList.add('js')</script>

<div class="vo">
<?php if ($placed): ?>
    <div class="vo-ok rv">
        <div class="vo-check"><i class="bi bi-check-lg"></i></div>
        <span class="vo-eyebrow">Order confirmed</span>
        <h1>Thank you!</h1>
        <p>Your order has been placed (cash on delivery, <?=money($placedTotal)?>). A confirmation email is on its way.</p>
        <div class="vo-id">Order #<span id="void"><?=$placed?></span><button type="button" id="vocp" aria-label="Copy order ID"><i class="bi bi-copy"></i></button></div>
        <div class="vo-acts"><a class="g" href="track.php"><i class="bi bi-truck"></i> Track order</a><a class="o" href="shop.php">Keep shopping</a></div>
    </div>
<?php else: ?>
    <div class="vo-head rv"><span class="vo-eyebrow">Secure checkout</span><h1>Almost yours.</h1></div>
    <div class="vo-prog rv"><span class="done"><b><i class="bi bi-check-lg"></i></b>Cart</span><i class="l"></i><span class="on"><b>2</b>Details</span><i class="l"></i><span><b>3</b>Confirmation</span></div>

    <form method="post" id="voform">
    <div class="vo-grid">
        <div>
            <?php if ($err): ?><div class="vo-err"><i class="bi bi-exclamation-circle"></i><?=e($err)?></div><?php endif; ?>

            <section class="vo-card rv">
                <h2><i class="bi bi-envelope"></i>Contact</h2>
                <div class="vo-row"><div class="vo-f"><input name="email" id="f-email" type="email" placeholder=" " value="<?=fv('email', $pre)?>" autocomplete="email" required><label for="f-email">Email address</label></div></div>
            </section>

            <section class="vo-card rv" style="--d:.06s">
                <h2><i class="bi bi-geo-alt"></i>Shipping address</h2>
                <div class="vo-row">
                    <div class="vo-f h"><input name="full_name" id="f-name" placeholder=" " value="<?=fv('full_name', $pre)?>" autocomplete="name" required><label for="f-name">Full name</label></div>
                    <div class="vo-f h"><input name="phone" id="f-phone" type="tel" placeholder=" " value="<?=fv('phone', $pre)?>" autocomplete="tel" required><label for="f-phone">Phone</label></div>
                    <div class="vo-f"><input name="line1" id="f-line" placeholder=" " value="<?=fv('line1', $pre)?>" autocomplete="street-address" required><label for="f-line">Address</label></div>
                    <div class="vo-f t"><input name="city" id="f-city" placeholder=" " value="<?=fv('city', $pre)?>" autocomplete="address-level2" required><label for="f-city">City</label></div>
                    <div class="vo-f t"><input name="postal" id="f-post" placeholder=" " value="<?=fv('postal', $pre)?>" autocomplete="postal-code" required><label for="f-post">Postal code</label></div>
                    <div class="vo-f t"><input name="country" id="f-country" placeholder=" " value="<?=fv('country', $pre)?>" autocomplete="country-name" required><label for="f-country">Country</label></div>
                </div>
            </section>

            <section class="vo-card rv" style="--d:.12s">
                <h2><i class="bi bi-credit-card"></i>Payment method</h2>
                <div class="vo-pay">
                    <?php foreach ($methods as $m): ?>
                        <label class="vo-pm"><input type="radio" name="method" value="<?=$m['method_id']?>" <?=$selMethod == $m['method_id'] ? 'checked' : ''?>>
                            <span class="ic"><i class="bi <?=micon($m['method_name'])?>"></i></span>
                            <span><b><?=e($m['method_name'])?></b><small><?=mhint($m['method_name'])?></small></span>
                            <span class="ck"><i class="bi bi-check-lg"></i></span></label>
                    <?php endforeach; ?>
                </div>
            </section>
        </div>

        <aside class="vo-sum rv" style="--d:.15s">
            <h2>Order summary</h2>
            <div class="vo-items">
                <?php foreach ($t['items'] as $i): ?>
                    <div class="vo-it">
                        <div class="vo-th"><img src="<?=e($img[$i['variant_id']] ?: 'https://placehold.co/200x270?text=VALE')?>" alt=""><em><?=$i['qty']?></em></div>
                        <div><b><?=e($i['title'])?></b><small><?=e($i['color_name'] . ' / ' . $i['size_label'])?></small></div>
                        <span class="p"><?=money($i['price'] * $i['qty'])?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="vo-r"><span>Subtotal</span><span><?=money($t['sub'])?></span></div>
            <?php if ($t['disc']): ?><div class="vo-r d"><span>Discount</span><span>-<?=money($t['disc'])?></span></div><?php endif; ?>
            <div class="vo-r"><span>Shipping (est.)</span><span><?=$t['ship'] > 0 ? money($t['ship']) : 'Free'?></span></div>
            <div class="vo-r"><span>Tax (est.)</span><span><?=money($t['tax'])?></span></div>
            <div class="vo-tot"><span>Total</span><span><?=money($t['total'])?></span></div>
            <p class="vo-note">Shipping and tax are finalized from your country when you place the order.</p>
            <button class="vo-btn" id="vobtn" type="submit"><i class="bi bi-lock"></i><span class="vo-spin"></span><span id="vobl">Place order</span></button>
            <a class="vo-back" href="cart.php"><i class="bi bi-arrow-left me-1"></i>Back to cart</a>
            <div class="vo-secure"><i class="bi bi-credit-card"></i><i class="bi bi-paypal"></i><i class="bi bi-cash-coin"></i><i class="bi bi-shield-lock"></i></div>
        </aside>
    </div>
    </form>
<?php endif; ?>
</div>

<script>
(function () {
    var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (es) {
        es.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
    }, {threshold: 0.08}) : null;
    document.querySelectorAll('.rv').forEach(function (el) { io ? io.observe(el) : el.classList.add('in'); });

    // loading state + double-submit guard
    var f = document.getElementById('voform'), b = document.getElementById('vobtn');
    if (f) f.addEventListener('submit', function () {
        if (!f.checkValidity()) return;
        b.classList.add('load'); b.disabled = true; document.getElementById('vobl').textContent = 'Processing...';
        setTimeout(function () { if (b.disabled) { b.disabled = false; b.classList.remove('load'); document.getElementById('vobl').textContent = 'Place order'; } }, 20000);
    });

    // copy order id
    var c = document.getElementById('vocp');
    if (c) c.onclick = function () {
        (navigator.clipboard ? navigator.clipboard.writeText(document.getElementById('void').textContent) : Promise.reject()).then(function () {
            c.innerHTML = '<i class="bi bi-check2"></i>'; setTimeout(function () { c.innerHTML = '<i class="bi bi-copy"></i>'; }, 1500);
        }).catch(function () {});
    };
})();
</script>
<?php require 'includes/footer.php'; ?>