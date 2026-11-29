<?php require 'includes/header.php';
$o = null; $it = []; $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $s = $pdo->prepare('SELECT o.*,st.status_name,p.payment_status,a.full_name,a.line1,a.city,a.postal_code,a.country
        FROM orders o JOIN order_statuses st USING(status_id) JOIN payments p USING(order_id) JOIN addresses a USING(address_id)
        WHERE o.order_id=? AND o.guest_email=?');
    $s->execute([(int)($_POST['order_id'] ?? 0), trim($_POST['email'] ?? '')]);
    $o = $s->fetch();
    if ($o) {
        $q = $pdo->prepare('SELECT p.title,i.qty,i.unit_price,c.color_name,sz.size_label FROM order_items i
            JOIN product_variants v USING(variant_id) JOIN products p USING(product_id)
            JOIN colors c USING(color_id) JOIN sizes sz USING(size_id) WHERE i.order_id=?');
        $q->execute([$o['order_id']]); $it = $q->fetchAll();
    } else $err = 'We could not find an order with that ID and email. Check both and try again.';
}
$steps = [['Order placed', 'bi-bag-check'], ['Processing', 'bi-box-seam'], ['Shipped', 'bi-truck'], ['Delivered', 'bi-house-check']];
$sid = $o ? (int)$o['status_id'] : 0;
$ended = in_array($sid, [5, 6]);           // 5 Returned, 6 Cancelled
$stage = $ended ? 0 : max(0, $sid - 1);    // 0..3
$sub = 0; foreach ($it as $i) $sub += $i['unit_price'] * $i['qty'];
$total = $o ? $sub - $o['discount_amount'] + $o['shipping_fee'] + $o['tax_amount'] : 0;
?>
<style>
body{background:#0b0d12}
.vt{--card:#12151c;--line:#232733;--ink:#f2f1ec;--muted:#8d93a1;--gold:#c9a96e;--gold-2:#dcbf86;color:var(--ink);max-width:860px;margin:0 auto;overflow-x:clip}
.js .rv{opacity:0;transform:translateY(24px);transition:opacity .65s ease,transform .65s ease;transition-delay:var(--d,0s)}
.js .rv.in{opacity:1;transform:none}
.vt-eyebrow{font-size:.72rem;letter-spacing:.22em;text-transform:uppercase;color:var(--gold)}

/* hero + lookup */
.vt-hero{position:relative;overflow:hidden;isolation:isolate;background:var(--card);border:1px solid var(--line);border-radius:1.25rem;padding:clamp(1.75rem,5vw,3.25rem)}
.vt-hero:before{content:"";position:absolute;z-index:-1;width:380px;height:380px;border-radius:50%;right:-110px;top:-150px;filter:blur(80px);opacity:.26;
 background:radial-gradient(circle,var(--gold),transparent 65%);animation:vglow 9s ease-in-out infinite alternate}
@keyframes vglow{to{transform:translate(-40px,30px) scale(1.15)}}
.vt-hero h1{font-family:Georgia,serif;font-size:clamp(2rem,4.5vw,3.2rem);letter-spacing:-.045em;line-height:1.05;color:#fff;margin:.8rem 0 .6rem}
.vt-hero p{color:var(--muted);margin:0 0 1.75rem;max-width:480px;line-height:1.7}
.vt-form{display:grid;grid-template-columns:minmax(0,.8fr) minmax(0,1.5fr) auto;gap:.6rem}
.vt-field{position:relative}
.vt-field i{position:absolute;left:1rem;top:50%;transform:translateY(-50%);color:var(--muted);pointer-events:none}
.vt-field input{width:100%;height:50px;background:#0b0d12;border:1px solid var(--line);border-radius:.8rem;color:#fff;padding:0 1rem 0 2.7rem;transition:.25s}
.vt-field input::placeholder{color:#626878}
.vt-field input:focus{outline:0;border-color:var(--gold);box-shadow:0 0 0 .2rem rgba(201,169,110,.18)}
.vt-go{height:50px;padding:0 1.6rem;border:0;border-radius:.8rem;background:var(--gold);color:#0b0d12;font-weight:700;display:inline-flex;align-items:center;justify-content:center;gap:.5rem;transition:.25s;cursor:pointer}
.vt-go:hover{background:var(--gold-2);transform:translateY(-2px)}
.vt-hint{margin-top:.9rem;font-size:.8rem;color:#626878}
.vt-err{display:flex;gap:.75rem;align-items:center;margin-top:1.25rem;padding:.9rem 1.1rem;border:1px solid #5a2c2c;background:#241010;color:#eb9a9a;border-radius:.75rem;animation:vshake .4s}
@keyframes vshake{25%{transform:translateX(-6px)}75%{transform:translateX(6px)}}

/* result */
.vt-res{margin-top:1.5rem;display:grid;gap:1.25rem}
.vt-card{background:var(--card);border:1px solid var(--line);border-radius:1.1rem;padding:clamp(1.25rem,3vw,2rem)}
.vt-top{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:1rem}
.vt-top h2{font-family:Georgia,serif;font-size:1.8rem;letter-spacing:-.03em;color:#fff;margin:.3rem 0 0}
.vt-badge{display:inline-flex;align-items:center;gap:.5rem;height:36px;padding:0 1rem;border-radius:99px;font-weight:600;font-size:.82rem;background:rgba(201,169,110,.14);color:var(--gold);border:1px solid rgba(201,169,110,.4)}
.vt-badge.bad{background:rgba(235,106,106,.12);color:#eb8a8a;border-color:rgba(235,106,106,.4)}
.vt-badge i{font-size:.5rem}

/* stepper */
.vt-steps{position:relative;display:grid;grid-template-columns:repeat(4,1fr);margin-top:2.25rem}
.vt-line{position:absolute;top:24px;left:12.5%;right:12.5%;height:3px;background:#1b1f29;border-radius:2px}
.vt-line i{display:block;height:100%;width:0;background:linear-gradient(90deg,var(--gold),var(--gold-2));border-radius:2px;transition:width 1.2s cubic-bezier(.2,.8,.2,1) .3s}
.vt-step{position:relative;text-align:center;z-index:1}
.vt-dot{width:50px;height:50px;margin:0 auto .7rem;border-radius:50%;display:grid;place-items:center;background:#1b1f29;border:2px solid var(--line);color:#626878;font-size:1.2rem;transition:.5s}
.vt-step.done .vt-dot{background:var(--gold);border-color:var(--gold);color:#0b0d12}
.vt-step.now .vt-dot{box-shadow:0 0 0 6px rgba(201,169,110,.2);animation:vpulse 2s ease-in-out infinite}
@keyframes vpulse{50%{box-shadow:0 0 0 12px rgba(201,169,110,0)}}
.vt-step b{display:block;font-size:.82rem;color:#626878;font-weight:600}
.vt-step.done b{color:#fff}
.vt-ended{display:flex;gap:.75rem;align-items:center;margin-top:1.5rem;padding:1rem 1.1rem;border:1px solid #5a2c2c;background:#241010;color:#eb9a9a;border-radius:.8rem}

/* info tiles */
.vt-tiles{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:1rem;margin-top:1.75rem}
.vt-tile{padding:1rem 1.1rem;background:#0f1218;border:1px solid var(--line);border-radius:.8rem;min-width:0}
.vt-tile small{display:block;font-size:.68rem;letter-spacing:.16em;text-transform:uppercase;color:var(--muted);margin-bottom:.35rem}
.vt-tile span{color:#fff;font-size:.92rem;word-break:break-word}
.vt-copy{display:inline-flex;align-items:center;gap:.4rem;margin-left:.4rem;border:0;background:none;color:var(--gold);cursor:pointer;font-size:.9rem;padding:0}
.vt-copy:hover{color:var(--gold-2)}

/* items */
.vt-card h3{font-size:.75rem;letter-spacing:.2em;text-transform:uppercase;color:var(--gold);margin:0 0 1rem}
.vt-item{display:flex;justify-content:space-between;align-items:center;gap:1rem;padding:.9rem 0;border-bottom:1px solid var(--line)}
.vt-item:last-of-type{border-bottom:0}
.vt-item b{color:#fff;font-weight:600}.vt-item small{display:block;color:var(--muted)}
.vt-item .amt{color:#fff;white-space:nowrap}
.vt-sum{margin-top:.75rem;padding-top:1rem;border-top:1px solid var(--line);margin-left:auto;max-width:300px}
.vt-sum div{display:flex;justify-content:space-between;color:var(--muted);font-size:.9rem;padding:.2rem 0}
.vt-sum .tot{color:#fff;font-size:1.15rem;font-weight:700;padding-top:.6rem;margin-top:.4rem;border-top:1px solid var(--line)}
.vt-sum .tot span:last-child{color:var(--gold)}
.vt-help{text-align:center;color:var(--muted);font-size:.85rem}
.vt-help a{color:var(--gold);text-decoration:none}.vt-help a:hover{color:var(--gold-2)}

@media(max-width:640px){.vt-form{grid-template-columns:1fr}.vt-tiles{grid-template-columns:1fr}.vt-step b{font-size:.7rem}.vt-dot{width:42px;height:42px;font-size:1rem}.vt-line{top:20px}}
@media(prefers-reduced-motion:reduce){.vt *,.vt *:before{animation:none!important;transition:none!important}.js .rv{opacity:1;transform:none}}
</style>
<script>document.documentElement.classList.add('js')</script>

<div class="vt">
    <section class="vt-hero rv">
        <span class="vt-eyebrow">Order tracking</span>
        <h1>Where is my order?</h1>
        <p>Enter your order ID and the email you used at checkout to see its latest status.</p>
        <form method="post" class="vt-form" autocomplete="off">
            <div class="vt-field"><i class="bi bi-hash"></i><input name="order_id" type="number" min="1" placeholder="Order ID" value="<?=e($_POST['order_id'] ?? '')?>" required></div>
            <div class="vt-field"><i class="bi bi-envelope"></i><input name="email" type="email" placeholder="Email address" value="<?=e($_POST['email'] ?? '')?>" required></div>
            <button class="vt-go"><i class="bi bi-search"></i> Track</button>
        </form>
        <div class="vt-hint"><i class="bi bi-info-circle"></i> Your order ID is in the confirmation email we sent you.</div>
        <?php if ($err): ?><div class="vt-err"><i class="bi bi-exclamation-circle"></i><?=e($err)?></div><?php endif; ?>
    </section>

    <?php if ($o): ?>
    <div class="vt-res">
        <section class="vt-card rv">
            <div class="vt-top">
                <div><span class="vt-eyebrow">Order</span><h2>#<?=$o['order_id']?></h2></div>
                <span class="vt-badge<?=$ended ? ' bad' : ''?>"><i class="bi bi-circle-fill"></i><?=e($o['status_name'])?></span>
            </div>

            <?php if ($ended): ?>
                <div class="vt-ended"><i class="bi bi-<?=$sid === 6 ? 'x-circle' : 'arrow-counterclockwise'?> fs-5"></i>
                    <span><?=$sid === 6 ? 'This order was cancelled. If you were charged, the payment will not be captured.' : 'This order was returned and refunded where applicable.'?></span></div>
            <?php else: ?>
                <div class="vt-steps">
                    <div class="vt-line"><i data-w="<?=$stage / 3 * 100?>"></i></div>
                    <?php foreach ($steps as $n => [$label, $icon]): ?>
                        <div class="vt-step<?=$n <= $stage ? ' done' : ''?><?=$n === $stage ? ' now' : ''?>">
                            <div class="vt-dot"><i class="bi <?=$n < $stage ? 'bi-check-lg' : $icon?>"></i></div><b><?=$label?></b>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="vt-tiles">
                <div class="vt-tile"><small>Payment</small><span><i class="bi bi-credit-card me-1"></i><?=e(ucwords(str_replace('_', ' ', $o['payment_status'])))?></span></div>
                <div class="vt-tile"><small>Tracking number</small><span>
                    <?php if ($o['tracking_no']): ?><span id="vtn"><?=e($o['tracking_no'])?></span><button type="button" class="vt-copy" id="vtc" aria-label="Copy tracking number"><i class="bi bi-copy"></i></button>
                    <?php else: ?><span style="color:#626878">Not assigned yet</span><?php endif; ?></span></div>
                <div class="vt-tile"><small>Ships to</small><span><?=e($o['full_name'])?><br><?=e($o['line1'] . ', ' . $o['city'] . ' ' . $o['postal_code'] . ', ' . $o['country'])?></span></div>
            </div>
        </section>

        <section class="vt-card rv" style="--d:.1s">
            <h3>Items in this order</h3>
            <?php foreach ($it as $i): ?>
                <div class="vt-item">
                    <div><b><?=e($i['title'])?></b><small><?=e($i['color_name'] . ' / ' . $i['size_label'])?> &middot; Qty <?=$i['qty']?></small></div>
                    <span class="amt"><?=money($i['unit_price'] * $i['qty'])?></span>
                </div>
            <?php endforeach; ?>
            <div class="vt-sum">
                <div><span>Subtotal</span><span><?=money($sub)?></span></div>
                <?php if ($o['discount_amount'] > 0): ?><div><span>Discount</span><span>-<?=money($o['discount_amount'])?></span></div><?php endif; ?>
                <div><span>Shipping</span><span><?=$o['shipping_fee'] > 0 ? money($o['shipping_fee']) : 'Free'?></span></div>
                <div><span>Tax</span><span><?=money($o['tax_amount'])?></span></div>
                <div class="tot"><span>Total</span><span><?=money($total)?></span></div>
            </div>
        </section>

        <p class="vt-help rv" style="--d:.2s">Questions about this order? <a href="page.php?s=faq">Read our FAQ</a> or <a href="page.php?s=return-policy">return policy</a>.</p>
    </div>
    <?php endif; ?>
</div>

<script>
(function () {
    var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (es) {
        es.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); en.target.querySelectorAll('[data-w]').forEach(function (b) { b.style.width = b.dataset.w + '%'; }); io.unobserve(en.target); } });
    }, {threshold: 0.15}) : null;
    document.querySelectorAll('.rv').forEach(function (el) {
        if (io) io.observe(el); else { el.classList.add('in'); el.querySelectorAll('[data-w]').forEach(function (b) { b.style.width = b.dataset.w + '%'; }); }
    });
    var c = document.getElementById('vtc');
    if (c) c.onclick = function () {
        var t = document.getElementById('vtn').textContent;
        (navigator.clipboard ? navigator.clipboard.writeText(t) : Promise.reject()).then(function () {
            c.innerHTML = '<i class="bi bi-check2"></i>'; setTimeout(function () { c.innerHTML = '<i class="bi bi-copy"></i>'; }, 1500);
        }).catch(function () {});
    };
})();
</script>
<?php require 'includes/footer.php'; ?>