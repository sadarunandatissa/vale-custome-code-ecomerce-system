<?php
require '../includes/db.php'; require_perm('orders'); require '../includes/pay.php';
$msg = $_SESSION['flash'] ?? ''; $msgType = $_SESSION['flash_type'] ?? 'good'; unset($_SESSION['flash'], $_SESSION['flash_type']);

if (isset($_POST['status'])) {
    $oid = (int)$_POST['order_id']; $sid = (int)$_POST['status']; $trk = trim($_POST['tracking']);
    $pdo->prepare('UPDATE orders SET status_id=?,tracking_no=? WHERE order_id=?')->execute([$sid, $trk ?: null, $oid]); audit($pdo, 'status change', 'order', $oid);
    if (in_array($sid, [3, 4])) {
        $to = $pdo->query("SELECT guest_email FROM orders WHERE order_id=$oid")->fetchColumn();
        send_mail($to, "VALE order #$oid update", "Your order is now " . ($sid == 3 ? 'shipped' : 'delivered') . ($trk ? ". Tracking no: $trk" : '') . ".\nTrack: " . BASE_URL . '/track.php');
    }
    $_SESSION['flash'] = "Order #$oid updated."; $_SESSION['flash_type'] = 'good';
    header('Location: orders.php'); exit;
}
if (isset($_POST['refund'])) {
    $oid = (int)$_POST['order_id']; $amt = round((float)$_POST['amount'], 2);
    $p = $pdo->prepare('SELECT p.*,m.method_name,o.guest_email FROM payments p JOIN payment_methods m USING(method_id) JOIN orders o USING(order_id) WHERE p.order_id=?'); $p->execute([$oid]); $p = $p->fetch();
    if (!$p) { $msg = 'That order has no payment to refund.'; $msgType = 'bad'; }
    else {
        $done = (float)$pdo->query('SELECT COALESCE(SUM(amount),0) FROM refunds WHERE payment_id=' . (int)$p['payment_id'])->fetchColumn();
        if (!in_array($p['payment_status'], ['paid', 'partial_refund']) || $amt <= 0 || $amt > $p['amount'] - $done + 0.001) { $msg = 'Invalid refund amount or payment not paid.'; $msgType = 'bad'; }
        else {
            $ok = true;
            if (stripos($p['method_name'], 'stripe') !== false) { $r = stripe('refunds', ['payment_intent' => $p['gateway_ref'], 'amount' => round($amt * 100)]); $ok = isset($r['id']); }
            elseif (stripos($p['method_name'], 'paypal') !== false) { $r = paypal('/v2/payments/captures/' . $p['gateway_ref'] . '/refund', ['amount' => ['value' => number_format($amt, 2, '.', ''), 'currency_code' => strtoupper(CURRENCY)]]); $ok = isset($r['id']); }
            if (!$ok) { $msg = 'Gateway refused the refund.'; $msgType = 'bad'; }
            else {
                $pdo->prepare('INSERT INTO refunds(payment_id,amount,reason) VALUES(?,?,?)')->execute([$p['payment_id'], $amt, $_POST['reason']]);
                $full = ($done + $amt) >= $p['amount'] - 0.001; $pdo->prepare('UPDATE payments SET payment_status=? WHERE payment_id=?')->execute([$full ? 'refunded' : 'partial_refund', $p['payment_id']]);
                if ($full) $pdo->prepare('UPDATE orders SET status_id=5 WHERE order_id=?')->execute([$oid]);
                audit($pdo, 'refund ' . $amt, 'order', $oid); send_mail($p['guest_email'], "VALE refund for order #$oid", "We refunded " . money($amt) . " to your original payment method.");
                $_SESSION['flash'] = 'Refund of ' . money($amt) . " issued for order #$oid."; $_SESSION['flash_type'] = 'good';
                header('Location: orders.php'); exit;
            }
        }
    }
}
$rows = $pdo->query("SELECT o.order_id,o.status_id,o.tracking_no,o.created_at,a.full_name,p.amount,p.payment_status,m.method_name,
    (SELECT COALESCE(SUM(amount),0) FROM refunds WHERE payment_id=p.payment_id) refunded
    FROM orders o JOIN addresses a USING(address_id) JOIN payments p USING(order_id) JOIN payment_methods m USING(method_id) ORDER BY o.order_id DESC LIMIT 50")->fetchAll();
$sts = $pdo->query('SELECT * FROM order_statuses')->fetchAll();
$statusName = []; foreach ($sts as $s) $statusName[$s['status_id']] = $s['status_name'];
$counts = []; foreach ($rows as $r) $counts[$r['status_id']] = ($counts[$r['status_id']] ?? 0) + 1;
$pillClass = [1 => 'amber', 2 => 'blue', 3 => 'violet', 4 => 'green', 5 => 'grey', 6 => 'red'];
$payClass = ['paid' => 'green', 'pending' => 'amber', 'refunded' => 'grey', 'partial_refund' => 'grey'];
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Orders - VALE Admin</title><link rel="icon" href="../uploads/Vale_%20Curated%20Silhouettes.png">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
body{background:#0b0d12;color:#f2f1ec}
.va{--card:#12151c;--line:#232733;--muted:#8d93a1;--gold:#c9a96e;--gold-2:#dcbf86;max-width:1240px;margin:0 auto;padding:1.75rem 1rem 3rem;overflow-x:clip}
.js .rv{opacity:0;transform:translateY(20px);transition:opacity .6s ease,transform .6s ease;transition-delay:var(--d,0s)}
.js .rv.in{opacity:1;transform:none}

/* top bar */
.va-nav{position:sticky;top:0;z-index:50;display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;padding:.85rem 1.25rem;background:rgba(13,15,20,.92);backdrop-filter:blur(10px);border-bottom:1px solid var(--line)}
.va-brand{display:inline-flex;align-items:center;gap:.8rem;color:#fff;letter-spacing:.4em;font-weight:300;font-size:1.25rem;text-decoration:none}
.va-brand img{height:38px;width:auto;max-width:160px;object-fit:contain}
.va-brand small{letter-spacing:.2em;font-size:.62rem;color:var(--gold);margin-left:.7rem;text-transform:uppercase}
.va-links{display:flex;flex-wrap:wrap;align-items:center;gap:.25rem}
.va-links a{color:#b7bcc8!important;text-decoration:none;font-size:.85rem;padding:.45rem .8rem;border-radius:99px;margin:0!important;transition:.25s}
.va-links a:hover{color:#fff!important;background:#1b1f29}.va-links a i{color:var(--gold)}
.va-out{color:#8d93a1!important}.va-out:hover{color:#eb8a8a!important}

.va-head{display:flex;justify-content:space-between;align-items:flex-end;gap:1rem;flex-wrap:wrap;margin-bottom:1.5rem}
.va-eyebrow{font-size:.72rem;letter-spacing:.22em;text-transform:uppercase;color:var(--gold)}
.va-head h1{font-family:Georgia,serif;font-size:clamp(1.9rem,4vw,2.8rem);letter-spacing:-.04em;color:#fff;margin:.4rem 0 0;line-height:1.05}
.va-head h1 em{font-style:italic;font-weight:400;color:var(--gold)}
.va-sub{color:var(--muted);font-size:.9rem}

.va-flash{display:flex;gap:.75rem;align-items:center;margin-bottom:1.25rem;padding:.95rem 1.15rem;border-radius:.85rem;font-size:.92rem;animation:vdrop .35s ease}
.va-flash.good{border:1px solid #2c5a3d;background:#10241a;color:#8ad9a8}.va-flash.bad{border:1px solid #5a2c2c;background:#241010;color:#eb9a9a}
@keyframes vdrop{from{opacity:0;transform:translateY(-8px)}}

.va-panel{background:var(--card);border:1px solid var(--line);border-radius:1.1rem;padding:clamp(1.15rem,3vw,1.5rem)}
.va-bar{display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap;margin-bottom:1.1rem}
.va-tabs{display:flex;flex-wrap:wrap;gap:.4rem}
.va-tab{display:inline-flex;align-items:center;gap:.5rem;height:36px;padding:0 .95rem;border-radius:99px;border:1px solid var(--line);background:none;color:#b7bcc8;font-size:.8rem;cursor:pointer;transition:.25s}
.va-tab:hover{border-color:var(--gold);color:#fff}.va-tab.on{background:var(--gold);border-color:var(--gold);color:#0b0d12;font-weight:600}
.va-tab em{font-style:normal;font-size:.7rem;padding:.05rem .45rem;border-radius:99px;background:rgba(255,255,255,.08)}.va-tab.on em{background:rgba(11,13,18,.18)}
.va-search{position:relative;flex:1;max-width:300px;min-width:180px}
.va-search i{position:absolute;left:1rem;top:50%;transform:translateY(-50%);color:var(--muted)}
.va-search input{width:100%;height:40px;background:#0b0d12;border:1px solid var(--line);border-radius:99px;color:#fff;padding:0 1rem 0 2.6rem;transition:.25s}
.va-search input:focus{outline:0;border-color:var(--gold);box-shadow:0 0 0 .2rem rgba(201,169,110,.18)}.va-search input::placeholder{color:#626878}

.va-scroll{overflow-x:auto}
.va-table{width:100%;min-width:900px;border-collapse:collapse}
.va-table th{font-size:.68rem;letter-spacing:.16em;text-transform:uppercase;color:var(--muted);font-weight:600;padding:.5rem .7rem;text-align:left;border-bottom:1px solid var(--line)}
.va-table td{padding:.9rem .7rem;border-bottom:1px solid var(--line);color:#e6e7eb;font-size:.9rem;vertical-align:middle}
.va-table tr:last-child td{border-bottom:0}
.va-table tbody tr{transition:background .2s}.va-table tbody tr:hover{background:#151922}.va-table tr.hide{display:none}
.o-id{color:#fff;font-weight:700}.o-sub{display:block;color:var(--muted);font-size:.76rem;margin-top:.15rem}
.o-amt{color:#fff;font:1.05rem Georgia,serif}
.pill{display:inline-flex;align-items:center;gap:.4rem;height:26px;padding:0 .75rem;border-radius:99px;font-size:.72rem;font-weight:600;white-space:nowrap;margin-top:.35rem}
.pill:before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
.pill.amber{background:rgba(232,201,138,.12);color:#e8c98a}.pill.blue{background:rgba(110,160,232,.12);color:#8db4ee}
.pill.violet{background:rgba(170,130,232,.12);color:#c0a2f0}.pill.green{background:rgba(111,207,151,.12);color:#6fcf97}
.pill.grey{background:rgba(141,147,161,.14);color:#aab0bd}.pill.red{background:rgba(235,106,106,.12);color:#eb8a8a}

.o-upd{display:flex;gap:.4rem;align-items:center}
.o-upd select,.o-upd input{height:38px;background:#0b0d12;border:1px solid var(--line);border-radius:.6rem;color:#fff;padding:0 .7rem;font-size:.82rem;transition:.25s}
.o-upd select{min-width:125px}.o-upd input{width:130px}
.o-upd select:focus,.o-upd input:focus{outline:0;border-color:var(--gold);box-shadow:0 0 0 .18rem rgba(201,169,110,.18)}
.o-upd input::placeholder{color:#4d5362}.o-upd option{background:#12151c}
.ib{width:38px;height:38px;border-radius:.6rem;border:1px solid var(--line);background:none;color:#626878;display:grid;place-items:center;cursor:pointer;transition:.25s;flex:none}
.ib.ready{background:var(--gold);border-color:var(--gold);color:#0b0d12}.ib.ready:hover{background:var(--gold-2)}
.ib.rf{border-radius:99px;color:#eb8a8a;border-color:#4a2a2a;width:auto;padding:0 .9rem;gap:.4rem;display:inline-flex;align-items:center;font-size:.78rem;font-weight:600;height:36px}
.ib.rf:hover{background:#eb6a6a;border-color:#eb6a6a;color:#fff}
.o-none{color:#4d5362;font-size:.8rem}
.va-none{text-align:center;color:var(--muted);padding:2.5rem 0;font-size:.9rem}.va-none i{display:block;font-size:1.8rem;color:var(--gold);margin-bottom:.4rem}

/* refund dialog */
.dlg{border:1px solid #343a4a;border-radius:1.1rem;background:#12151c;color:#f2f1ec;padding:1.75rem;max-width:440px;width:calc(100% - 2rem)}
.dlg::backdrop{background:rgba(5,6,9,.7);backdrop-filter:blur(3px)}
.dlg[open]{animation:vpop .25s ease}@keyframes vpop{from{opacity:0;transform:scale(.95)}}
.dlg i.big{display:grid;place-items:center;width:56px;height:56px;border-radius:50%;background:rgba(235,106,106,.12);color:#eb8a8a;font-size:1.5rem;margin-bottom:1rem}
.dlg h3{font-family:Georgia,serif;font-size:1.5rem;letter-spacing:-.03em;color:#fff;margin:0 0 .4rem}
.dlg p{color:var(--muted);line-height:1.6;margin:0 0 1.1rem;font-size:.9rem}
.dlg label{display:block;font-size:.66rem;letter-spacing:.12em;text-transform:uppercase;color:var(--gold);margin:.9rem 0 .4rem}
.dlg input{width:100%;height:50px;background:#0b0d12;border:1px solid var(--line);border-radius:.75rem;color:#fff;padding:0 1rem;transition:.25s}
.dlg input:focus{outline:0;border-color:var(--gold);box-shadow:0 0 0 .2rem rgba(201,169,110,.18)}.dlg input::placeholder{color:#4d5362}
.dlg .full{border:0;background:none;color:var(--gold);font-size:.8rem;cursor:pointer;padding:0;margin-top:.45rem}.dlg .full:hover{color:var(--gold-2)}
.dlg .acts{display:flex;gap:.6rem;justify-content:flex-end;margin-top:1.4rem}
.btn-o{display:inline-flex;align-items:center;gap:.5rem;height:46px;padding:0 1.4rem;border:1px solid #2f3442;border-radius:99px;color:#d6d8de;background:none;font-weight:600;cursor:pointer;transition:.25s}
.btn-o:hover{border-color:var(--gold);color:var(--gold)}
.btn-r{display:inline-flex;align-items:center;gap:.5rem;height:46px;padding:0 1.4rem;border:0;border-radius:99px;background:#eb6a6a;color:#fff;font-weight:700;cursor:pointer;transition:.25s}
.btn-r:hover:not(:disabled){background:#f07f7f}.btn-r:disabled{opacity:.7;cursor:wait}

@media(prefers-reduced-motion:reduce){.va *,.dlg{transition:none!important;animation:none!important}.js .rv{opacity:1;transform:none}}
</style>
<script>document.documentElement.classList.add('js')</script>
</head><body>

<nav class="va-nav">
  <a class="va-brand" href="index.php"><img src="../uploads/Vale_%20Curated%20Silhouettes.png" alt="VALE"><small>Admin</small></a>
  <div class="va-links"><?php include '_links.php'; ?><a class="va-out" href="../logout.php" aria-label="Sign out"><i class="bi bi-box-arrow-right"></i></a></div>
</nav>

<div class="va">
  <div class="va-head rv">
    <div><span class="va-eyebrow">Fulfilment</span><h1>Manage <em>orders</em>.</h1></div>
    <span class="va-sub">Latest <?=count($rows)?> order<?=count($rows) === 1 ? '' : 's'?></span>
  </div>

  <?php if ($msg): ?><div class="va-flash <?=$msgType?>" role="status"><i class="bi bi-<?=$msgType === 'good' ? 'check-circle' : 'exclamation-circle'?> fs-5"></i><span><?=e($msg)?></span></div><?php endif; ?>

  <section class="va-panel rv">
    <div class="va-bar">
      <div class="va-tabs" id="tabs">
        <button class="va-tab on" data-s="all">All <em><?=count($rows)?></em></button>
        <?php foreach ($sts as $s): ?><button class="va-tab" data-s="<?=$s['status_id']?>"><?=e($s['status_name'])?> <em><?=$counts[$s['status_id']] ?? 0?></em></button><?php endforeach; ?>
      </div>
      <div class="va-search"><i class="bi bi-search"></i><input type="search" id="q" placeholder="Order number or customer" aria-label="Search orders"></div>
    </div>

    <div class="va-scroll"><table class="va-table">
      <thead><tr><th>Order</th><th>Customer</th><th>Payment</th><th>Status and tracking</th><th class="text-end">Refund</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $o): $left = round($o['amount'] - $o['refunded'], 2); $canRefund = in_array($o['payment_status'], ['paid', 'partial_refund']) && can('orders') && $left > 0; ?>
        <tr data-s="<?=$o['status_id']?>" data-t="<?=e(strtolower('#' . $o['order_id'] . ' ' . $o['order_id'] . ' ' . $o['full_name']))?>">
          <td><span class="o-id">#<?=$o['order_id']?></span><span class="o-sub"><?=e(date('j M Y, H:i', strtotime($o['created_at'])))?></span></td>
          <td><?=e($o['full_name'])?></td>
          <td><span class="o-amt"><?=money($o['amount'])?></span><br>
            <span class="pill <?=$payClass[$o['payment_status']] ?? 'grey'?>"><?=e(ucwords(str_replace('_', ' ', $o['payment_status'])))?></span>
            <span class="o-sub"><?=e($o['method_name'])?><?php if ($o['refunded'] > 0): ?> &middot; refunded <?=money($o['refunded'])?><?php endif; ?></span></td>
          <td><form method="post" class="o-upd">
            <input type="hidden" name="order_id" value="<?=$o['order_id']?>">
            <select name="status" aria-label="Order status" data-cur="<?=$o['status_id']?>"><?php foreach ($sts as $s) echo '<option value="' . $s['status_id'] . '" ' . ($s['status_id'] == $o['status_id'] ? 'selected' : '') . '>' . e($s['status_name']) . '</option>'; ?></select>
            <input name="tracking" value="<?=e($o['tracking_no'])?>" data-cur="<?=e($o['tracking_no'])?>" placeholder="Tracking no" aria-label="Tracking number">
            <button class="ib" aria-label="Save order"><i class="bi bi-check2"></i></button></form>
            <span class="pill <?=$pillClass[$o['status_id']] ?? 'grey'?>"><?=e($statusName[$o['status_id']] ?? '')?></span></td>
          <td class="text-end"><?php if ($canRefund): ?><button type="button" class="ib rf" data-id="<?=$o['order_id']?>" data-left="<?=number_format($left, 2, '.', '')?>"><i class="bi bi-arrow-counterclockwise"></i> Refund</button><?php else: ?><span class="o-none">&ndash;</span><?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php if (!$rows): ?><div class="va-none"><i class="bi bi-inbox"></i>No orders yet.</div><?php endif; ?>
    <div class="va-none" id="nomatch" style="display:none"><i class="bi bi-funnel"></i>No orders match this view.</div>
  </section>
</div>

<dialog class="dlg" id="dlg">
  <form method="post" id="rform">
    <input type="hidden" name="refund" value="1"><input type="hidden" name="order_id" id="roid">
    <i class="big bi bi-arrow-counterclockwise"></i>
    <h3>Refund order <span id="rnum"></span></h3>
    <p>The money goes back to the customer's original payment method and they get an email. Up to <b style="color:#fff" id="rleft"></b> can still be refunded.</p>
    <label for="ramt">Amount</label>
    <input name="amount" id="ramt" type="number" step="0.01" min="0.01" required>
    <button type="button" class="full" id="rfull"><i class="bi bi-arrow-up-right me-1"></i>Refund the full remaining amount</button>
    <label for="rrea">Reason</label>
    <input name="reason" id="rrea" placeholder="e.g. Item returned, wrong size" maxlength="190">
    <div class="acts"><button type="button" class="btn-o" id="rno">Cancel</button><button class="btn-r" id="rgo"><i class="bi bi-arrow-counterclockwise"></i><span id="rgl">Issue refund</span></button></div>
  </form>
</dialog>

<script>
(function () {
  var $ = function (id) { return document.getElementById(id); };
  var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (es) {
    es.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
  }, {threshold: 0.08}) : null;
  document.querySelectorAll('.rv').forEach(function (el) { io ? io.observe(el) : el.classList.add('in'); });

  // filter by status tab + search
  var rows = document.querySelectorAll('.va-table tbody tr'), nm = $('nomatch'), cur = 'all', q = $('q');
  function filter() {
    var t = q.value.trim().toLowerCase().replace(/^#/, ''), n = 0;
    rows.forEach(function (r) { var ok = (cur === 'all' || r.dataset.s === cur) && (!t || r.dataset.t.indexOf(t) > -1); r.classList.toggle('hide', !ok); if (ok) n++; });
    nm.style.display = n || !rows.length ? 'none' : 'block';
  }
  document.querySelectorAll('#tabs .va-tab').forEach(function (b) { b.onclick = function () {
    document.querySelectorAll('#tabs .va-tab').forEach(function (x) { x.classList.remove('on'); }); b.classList.add('on'); cur = b.dataset.s; filter(); }; });
  q.oninput = filter;

  // highlight the save button once something changed
  document.querySelectorAll('.o-upd').forEach(function (f) {
    var btn = f.querySelector('button'), s = f.querySelector('select'), t = f.querySelector('input[name=tracking]');
    function chk() { btn.classList.toggle('ready', s.value !== s.dataset.cur || t.value.trim() !== t.dataset.cur); }
    s.onchange = chk; t.oninput = chk;
  });

  // refund dialog
  var dlg = $('dlg'), amt = $('ramt'), left = 0;
  document.querySelectorAll('.ib.rf').forEach(function (b) { b.onclick = function () {
    left = parseFloat(b.dataset.left); $('roid').value = b.dataset.id; $('rnum').textContent = '#' + b.dataset.id;
    $('rleft').textContent = 'LKR ' + left.toFixed(2); amt.max = left; amt.value = ''; $('rrea').value = '';
    if (typeof dlg.showModal === 'function') dlg.showModal(); else alert('Your browser does not support this dialog. Please update it.');
  }; });
  $('rfull').onclick = function () { amt.value = left.toFixed(2); amt.focus(); };
  $('rno').onclick = function () { dlg.close(); };
  dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
  $('rform').addEventListener('submit', function (e) {
    var v = parseFloat(amt.value);
    if (!(v > 0) || v > left + 0.001) { e.preventDefault(); amt.setCustomValidity('Enter an amount up to LKR ' + left.toFixed(2)); amt.reportValidity(); return; }
    amt.setCustomValidity(''); $('rgo').disabled = true; $('rgl').textContent = 'Refunding...';
  });
  amt.addEventListener('input', function () { amt.setCustomValidity(''); });
})();
</script>
</body></html>