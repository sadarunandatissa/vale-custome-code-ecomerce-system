<?php
require '../includes/db.php'; require_perm('reports');
if (isset($_POST['order_id'])) {
    $pdo->prepare('UPDATE orders SET status_id=? WHERE order_id=?')->execute([(int)$_POST['status'], (int)$_POST['order_id']]);
    audit($pdo, 'status change', 'order', (int)$_POST['order_id']);
    header('Location: index.php'); exit;
}
$kpi = $pdo->query("SELECT COALESCE(SUM(qty*unit_price),0) rev, COUNT(DISTINCT order_id) orders FROM order_items")->fetch();
$aov = $kpi['orders'] ? $kpi['rev'] / $kpi['orders'] : 0;
$pending = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status_id=1")->fetchColumn();
$low = $pdo->query("SELECT p.title,c.color_name,s.size_label,v.stock_qty,v.low_stock_threshold FROM product_variants v JOIN products p USING(product_id) JOIN colors c USING(color_id) JOIN sizes s USING(size_id) WHERE v.stock_qty<=v.low_stock_threshold ORDER BY v.stock_qty LIMIT 10")->fetchAll();
$top = $pdo->query("SELECT p.title,SUM(oi.qty) sold FROM order_items oi JOIN product_variants v USING(variant_id) JOIN products p USING(product_id) GROUP BY p.product_id,p.title ORDER BY sold DESC LIMIT 5")->fetchAll();
$orders = $pdo->query("SELECT o.order_id,a.full_name,o.status_id,pm.payment_status FROM orders o JOIN addresses a USING(address_id) JOIN payments pm USING(order_id) ORDER BY o.order_id DESC LIMIT 15")->fetchAll();
$sts = $pdo->query('SELECT * FROM order_statuses')->fetchAll();

// revenue per day for the last 14 days (gaps filled with 0), same basis as the Revenue card
$byDay = [];
foreach ($pdo->query("SELECT DATE(o.created_at) d, SUM(oi.qty*oi.unit_price) r FROM orders o JOIN order_items oi USING(order_id) WHERE o.created_at >= CURDATE() - INTERVAL 13 DAY GROUP BY DATE(o.created_at)") as $r) $byDay[$r['d']] = (float)$r['r'];
$days = [];
for ($i = 13; $i >= 0; $i--) { $d = date('Y-m-d', strtotime("-$i day")); $days[] = ['d' => $d, 'r' => $byDay[$d] ?? 0]; }
$thisWeek = array_sum(array_column(array_slice($days, 7), 'r')); $lastWeek = array_sum(array_column(array_slice($days, 0, 7), 'r'));
$delta = $lastWeek > 0 ? round(($thisWeek - $lastWeek) / $lastWeek * 100) : null;
$maxDay = max(1, max(array_column($days, 'r')));
$maxSold = $top ? max(array_column($top, 'sold')) : 1;
$statusName = []; foreach ($sts as $s) $statusName[$s['status_id']] = $s['status_name'];
$pillClass = [1 => 'amber', 2 => 'blue', 3 => 'violet', 4 => 'green', 5 => 'grey', 6 => 'red'];
$payClass = ['paid' => 'green', 'pending' => 'amber', 'refunded' => 'grey', 'partial_refund' => 'grey'];
$hour = (int)date('G'); $greet = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>VALE Admin</title><link rel="icon" href="../uploads/Vale_%20Curated%20Silhouettes.png">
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
.va-links a:hover{color:#fff!important;background:#1b1f29}
.va-links a i{color:var(--gold)}
.va-out{color:#8d93a1!important}.va-out:hover{color:#eb8a8a!important}

/* heading */
.va-head{display:flex;justify-content:space-between;align-items:flex-end;gap:1rem;flex-wrap:wrap;margin-bottom:1.5rem}
.va-eyebrow{font-size:.72rem;letter-spacing:.22em;text-transform:uppercase;color:var(--gold)}
.va-head h1{font-family:Georgia,serif;font-size:clamp(1.9rem,4vw,2.8rem);letter-spacing:-.04em;color:#fff;margin:.4rem 0 0;line-height:1.05}
.va-head h1 em{font-style:italic;font-weight:400;color:var(--gold)}
.va-date{color:var(--muted);font-size:.9rem;display:flex;align-items:center;gap:.5rem}

/* KPI */
.va-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:1rem;margin-bottom:1.25rem}
.va-kpi{position:relative;overflow:hidden;background:var(--card);border:1px solid var(--line);border-radius:1rem;padding:1.25rem 1.3rem;transition:.3s}
.va-kpi:hover{border-color:var(--gold);transform:translateY(-4px)}
.va-kpi:before{content:"";position:absolute;width:120px;height:120px;border-radius:50%;right:-40px;top:-50px;background:radial-gradient(circle,rgba(201,169,110,.22),transparent 65%)}
.va-ic{width:44px;height:44px;border-radius:50%;display:grid;place-items:center;background:#1b1f29;color:var(--gold);font-size:1.2rem;margin-bottom:.9rem}
.va-kpi small{display:block;color:var(--muted);font-size:.72rem;letter-spacing:.14em;text-transform:uppercase}
.va-kpi b{display:block;font:1.9rem Georgia,serif;color:#fff;letter-spacing:-.02em;margin-top:.2rem}
.va-kpi.alert b{color:#e8c98a}

/* panels */
.va-grid{display:grid;grid-template-columns:minmax(0,1.9fr) minmax(0,1fr);gap:1.25rem;margin-bottom:1.25rem}
.va-panel{background:var(--card);border:1px solid var(--line);border-radius:1.1rem;padding:1.4rem}
.va-ph{display:flex;justify-content:space-between;align-items:center;gap:1rem;margin-bottom:1.1rem;flex-wrap:wrap}
.va-ph h2{display:flex;align-items:center;gap:.6rem;font-size:.75rem;letter-spacing:.2em;text-transform:uppercase;color:var(--gold);margin:0}
.va-trend{display:inline-flex;align-items:center;gap:.4rem;font-size:.8rem;padding:.3rem .75rem;border-radius:99px;background:#1b1f29;color:#b7bcc8}
.va-trend.up{color:#6fcf97}.va-trend.down{color:#eb8a8a}

/* chart */
.va-chart{display:flex;align-items:flex-end;gap:.5rem;height:210px;padding-top:.5rem}
.va-bar{position:relative;flex:1;height:100%;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;gap:.5rem;min-width:0}
.va-bar i{display:block;width:100%;max-width:34px;border-radius:.45rem .45rem .2rem .2rem;background:linear-gradient(to top,rgba(201,169,110,.35),var(--gold));height:0;transition:height 1s cubic-bezier(.2,.8,.2,1);transition-delay:calc(var(--n)*.05s);min-height:3px;opacity:.55}
.va-bar.zero i{background:#232733;opacity:1}
.va-bar:hover i,.va-bar.today i{opacity:1}
.va-bar span{font-size:.66rem;color:#626878;white-space:nowrap}
.va-bar .tip{position:absolute;bottom:calc(var(--h) + 30px);left:50%;transform:translateX(-50%) translateY(6px);background:#1b1f29;border:1px solid #343a4a;color:#fff;font-size:.75rem;padding:.3rem .6rem;border-radius:.5rem;white-space:nowrap;opacity:0;pointer-events:none;transition:.2s;z-index:3}
.va-bar:hover .tip{opacity:1;transform:translateX(-50%)}

/* top sellers + low stock rows */
.va-row{padding:.7rem 0;border-bottom:1px solid var(--line)}.va-row:last-child{border-bottom:0;padding-bottom:0}.va-row:first-child{padding-top:0}
.va-row .t{display:flex;justify-content:space-between;gap:.75rem;font-size:.9rem;color:#e6e7eb;margin-bottom:.45rem}
.va-row .t span:first-child{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.va-row .t b{color:var(--gold);white-space:nowrap}
.va-track{height:6px;background:#1b1f29;border-radius:3px;overflow:hidden}
.va-track i{display:block;height:100%;width:0;border-radius:3px;background:linear-gradient(90deg,var(--gold),var(--gold-2));transition:width 1s cubic-bezier(.2,.8,.2,1) .2s}
.va-track.low i{background:linear-gradient(90deg,#eb6a6a,#e8a46a)}
.va-sub{color:var(--muted);font-size:.78rem}
.va-none{text-align:center;color:var(--muted);padding:1.5rem 0;font-size:.9rem}
.va-none i{display:block;font-size:1.6rem;color:var(--gold);margin-bottom:.4rem}

/* orders */
.va-tabs{display:flex;flex-wrap:wrap;gap:.4rem}
.va-tab{height:34px;padding:0 .95rem;border-radius:99px;border:1px solid var(--line);background:none;color:#b7bcc8;font-size:.78rem;cursor:pointer;transition:.25s}
.va-tab:hover{border-color:var(--gold);color:#fff}.va-tab.on{background:var(--gold);border-color:var(--gold);color:#0b0d12;font-weight:600}
.va-scroll{overflow-x:auto}
.va-table{width:100%;min-width:560px;border-collapse:collapse}
.va-table th{font-size:.68rem;letter-spacing:.16em;text-transform:uppercase;color:var(--muted);font-weight:600;padding:.5rem .6rem;text-align:left;border-bottom:1px solid var(--line)}
.va-table td{padding:.8rem .6rem;border-bottom:1px solid var(--line);color:#e6e7eb;font-size:.9rem;vertical-align:middle}
.va-table tr:last-child td{border-bottom:0}
.va-table tbody tr{transition:background .2s}.va-table tbody tr:hover{background:#151922}
.va-table tr.hide{display:none}
.va-id{color:#fff;font-weight:700}
.pill{display:inline-flex;align-items:center;gap:.4rem;height:26px;padding:0 .75rem;border-radius:99px;font-size:.72rem;font-weight:600;white-space:nowrap}
.pill:before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
.pill.amber{background:rgba(232,201,138,.12);color:#e8c98a}.pill.blue{background:rgba(110,160,232,.12);color:#8db4ee}
.pill.violet{background:rgba(170,130,232,.12);color:#c0a2f0}.pill.green{background:rgba(111,207,151,.12);color:#6fcf97}
.pill.grey{background:rgba(141,147,161,.14);color:#aab0bd}.pill.red{background:rgba(235,106,106,.12);color:#eb8a8a}
.va-upd{display:flex;gap:.4rem}
.va-upd select{height:38px;background:#0b0d12;border:1px solid var(--line);border-radius:.6rem;color:#fff;padding:0 .7rem;font-size:.82rem;transition:.25s;min-width:130px}
.va-upd select:focus{outline:0;border-color:var(--gold);box-shadow:0 0 0 .18rem rgba(201,169,110,.18)}
.va-upd select option{background:#12151c}
.va-upd button{width:38px;height:38px;border:1px solid var(--line);border-radius:.6rem;background:none;color:#626878;cursor:pointer;transition:.25s}
.va-upd button.ready{background:var(--gold);border-color:var(--gold);color:#0b0d12}
.va-upd button.ready:hover{background:var(--gold-2)}

@media(max-width:991.98px){.va-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.va-grid{grid-template-columns:1fr}}
@media(max-width:575.98px){.va-kpi b{font-size:1.5rem}.va-chart{gap:.25rem}.va-bar span:not(.keep){display:none}}
@media(prefers-reduced-motion:reduce){.va *{transition:none!important;animation:none!important}.js .rv{opacity:1;transform:none}}
</style>
<script>document.documentElement.classList.add('js')</script>
</head><body>

<nav class="va-nav">
  <a class="va-brand" href="index.php"><img src="../uploads/Vale_%20Curated%20Silhouettes.png" alt="VALE"><small>Admin</small></a>
  <div class="va-links"><?php include '_links.php'; ?><a class="va-out" href="../logout.php" aria-label="Sign out"><i class="bi bi-box-arrow-right"></i></a></div>
</nav>

<div class="va">
  <div class="va-head rv">
    <div><span class="va-eyebrow">Dashboard</span><h1><?=$greet?>, <em>admin</em>.</h1></div>
    <div class="va-date"><i class="bi bi-calendar3"></i><?=date('l, j F Y')?></div>
  </div>

  <div class="va-kpis">
    <?php foreach ([
      ['Revenue', $kpi['rev'], 'currency-dollar', true, ''],
      ['Orders', $kpi['orders'], 'receipt', false, ''],
      ['Avg order value', $aov, 'graph-up', true, ''],
      ['Pending', $pending, 'hourglass-split', false, $pending ? ' alert' : ''],
    ] as $n => [$label, $val, $icon, $isMoney, $cls]): ?>
      <div class="va-kpi rv<?=$cls?>" style="--d:<?=$n * .07?>s">
        <div class="va-ic"><i class="bi bi-<?=$icon?>"></i></div>
        <small><?=$label?></small>
        <b data-val="<?=e($val)?>" data-money="<?=$isMoney ? 1 : 0?>"><?=$isMoney ? money($val) : (int)$val?></b>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="va-grid">
    <section class="va-panel rv">
      <div class="va-ph"><h2><i class="bi bi-bar-chart"></i>Revenue, last 14 days</h2>
        <?php if ($delta !== null): ?><span class="va-trend <?=$delta >= 0 ? 'up' : 'down'?>"><i class="bi bi-arrow-<?=$delta >= 0 ? 'up' : 'down'?>-right"></i><?=abs($delta)?>% vs previous 7 days</span>
        <?php else: ?><span class="va-trend"><?=money($thisWeek)?> this week</span><?php endif; ?></div>
      <div class="va-chart">
        <?php foreach ($days as $n => $d): $h = $d['r'] > 0 ? max(4, round($d['r'] / $maxDay * 100)) : 0; $isToday = $n === 13; ?>
          <div class="va-bar<?=$d['r'] > 0 ? '' : ' zero'?><?=$isToday ? ' today' : ''?>" style="--n:<?=$n?>;--h:<?=$h?>%">
            <span class="tip"><?=date('j M', strtotime($d['d']))?>: <?=money($d['r'])?></span>
            <i data-h="<?=$h?>"></i>
            <span class="<?=$n % 2 === 1 || $isToday ? 'keep' : ''?>"><?=date('j', strtotime($d['d']))?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="va-panel rv" style="--d:.1s">
      <div class="va-ph"><h2><i class="bi bi-trophy"></i>Top sellers</h2></div>
      <?php foreach ($top as $t): ?>
        <div class="va-row"><div class="t"><span><?=e($t['title'])?></span><b><?=(int)$t['sold']?> sold</b></div>
          <div class="va-track"><i data-w="<?=round($t['sold'] / $maxSold * 100)?>"></i></div></div>
      <?php endforeach; ?>
      <?php if (!$top): ?><div class="va-none"><i class="bi bi-bag"></i>No sales yet.</div><?php endif; ?>
    </section>
  </div>

  <div class="va-grid">
    <section class="va-panel rv">
      <div class="va-ph"><h2><i class="bi bi-receipt"></i>Recent orders</h2>
        <div class="va-tabs" id="tabs">
          <button class="va-tab on" data-s="all">All</button>
          <?php foreach ($sts as $s): ?><button class="va-tab" data-s="<?=$s['status_id']?>"><?=e($s['status_name'])?></button><?php endforeach; ?>
        </div>
      </div>
      <div class="va-scroll"><table class="va-table">
        <thead><tr><th>Order</th><th>Customer</th><th>Payment</th><th>Status</th><th>Update</th></tr></thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
          <tr data-s="<?=$o['status_id']?>">
            <td class="va-id">#<?=$o['order_id']?></td>
            <td><?=e($o['full_name'])?></td>
            <td><span class="pill <?=$payClass[$o['payment_status']] ?? 'grey'?>"><?=e(ucwords(str_replace('_', ' ', $o['payment_status'])))?></span></td>
            <td><span class="pill <?=$pillClass[$o['status_id']] ?? 'grey'?>"><?=e($statusName[$o['status_id']] ?? '')?></span></td>
            <td><form method="post" class="va-upd"><input type="hidden" name="order_id" value="<?=$o['order_id']?>">
              <select name="status" aria-label="Order status" data-cur="<?=$o['status_id']?>">
                <?php foreach ($sts as $s) echo '<option value="' . $s['status_id'] . '" ' . ($s['status_id'] == $o['status_id'] ? 'selected' : '') . '>' . e($s['status_name']) . '</option>'; ?>
              </select>
              <button aria-label="Save status"><i class="bi bi-check2"></i></button></form></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <?php if (!$orders): ?><div class="va-none"><i class="bi bi-inbox"></i>No orders yet.</div><?php endif; ?>
      <div class="va-none" id="noMatch" style="display:none"><i class="bi bi-funnel"></i>No orders with this status.</div>
    </section>

    <section class="va-panel rv" style="--d:.1s">
      <div class="va-ph"><h2><i class="bi bi-exclamation-triangle"></i>Low stock</h2><span class="va-sub"><?=count($low)?> item<?=count($low) === 1 ? '' : 's'?></span></div>
      <?php foreach ($low as $l): $pct = $l['low_stock_threshold'] > 0 ? min(100, round($l['stock_qty'] / $l['low_stock_threshold'] * 100)) : 0; ?>
        <div class="va-row"><div class="t"><span><?=e($l['title'])?> <span class="va-sub">(<?=e($l['color_name'] . ' / ' . $l['size_label'])?>)</span></span><b style="<?=$l['stock_qty'] <= 0 ? 'color:#eb8a8a' : ''?>"><?=(int)$l['stock_qty']?> left</b></div>
          <div class="va-track low"><i data-w="<?=max($pct, $l['stock_qty'] > 0 ? 4 : 0)?>"></i></div></div>
      <?php endforeach; ?>
      <?php if (!$low): ?><div class="va-none"><i class="bi bi-check2-circle"></i>All stock levels look healthy.</div><?php endif; ?>
    </section>
  </div>
</div>

<script>
(function () {
  var fire = function (el) {
    el.querySelectorAll('[data-w]').forEach(function (b) { b.style.width = b.dataset.w + '%'; });
    el.querySelectorAll('[data-h]').forEach(function (b) { b.style.height = b.dataset.h + '%'; });
    el.querySelectorAll('[data-val]').forEach(count);
  };
  function count(el) {
    var to = parseFloat(el.dataset.val) || 0, money = el.dataset.money === '1', t0 = null;
    if (matchMedia('(prefers-reduced-motion:reduce)').matches) return;
    function fmt(v) { return money ? 'LKR ' + v.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}) : Math.round(v).toString(); }
    requestAnimationFrame(function step(t) { if (!t0) t0 = t; var p = Math.min((t - t0) / 900, 1); el.textContent = fmt(to * (1 - Math.pow(1 - p, 3))); if (p < 1) requestAnimationFrame(step); else el.textContent = fmt(to); });
  }
  var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (es) {
    es.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); fire(en.target); io.unobserve(en.target); } });
  }, {threshold: 0.12}) : null;
  document.querySelectorAll('.rv').forEach(function (el) { if (io) io.observe(el); else { el.classList.add('in'); fire(el); } });

  // order status tabs
  var rows = document.querySelectorAll('.va-table tbody tr'), noMatch = document.getElementById('noMatch');
  document.querySelectorAll('#tabs .va-tab').forEach(function (b) { b.onclick = function () {
    document.querySelectorAll('#tabs .va-tab').forEach(function (x) { x.classList.remove('on'); }); b.classList.add('on');
    var shown = 0; rows.forEach(function (r) { var ok = b.dataset.s === 'all' || r.dataset.s === b.dataset.s; r.classList.toggle('hide', !ok); if (ok) shown++; });
    noMatch.style.display = shown || !rows.length ? 'none' : 'block';
  }; });

  // highlight the save button once a different status is picked
  document.querySelectorAll('.va-upd select').forEach(function (s) { s.onchange = function () {
    s.nextElementSibling.classList.toggle('ready', s.value !== s.dataset.cur); }; });
})();
</script>
</body></html>