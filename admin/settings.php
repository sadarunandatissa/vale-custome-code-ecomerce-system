<?php
require '../includes/db.php'; require_perm('settings');
$flash = $_SESSION['flash'] ?? ''; $flashType = $_SESSION['flash_type'] ?? 'good'; unset($_SESSION['flash'], $_SESSION['flash_type']);
$errZ = ''; $errT = '';
function back($m, $t = 'good', $hash = '') { $_SESSION['flash'] = $m; $_SESSION['flash_type'] = $t; header('Location: settings.php' . $hash); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'pm_toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('UPDATE payment_methods SET is_enabled=1-is_enabled WHERE method_id=?')->execute([$id]); audit($pdo, 'toggle', 'payment_method', $id); back('Payment method updated.', 'good', '#payments');
    } elseif ($action === 'zone_delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM shipping_zones WHERE zone_id=? AND country<>'*'")->execute([$id]); audit($pdo, 'delete', 'shipping', $id); back('Shipping zone deleted.', 'good', '#shipping');
    } elseif ($action === 'tax_delete') {
        $c = trim($_POST['id'] ?? '');
        $pdo->prepare("DELETE FROM tax_rates WHERE country=? AND country<>'*'")->execute([$c]); audit($pdo, 'delete', 'tax', 0); back('Tax rate deleted.', 'good', '#tax');
    } elseif ($action === 'zone_save') {
        $c = trim($_POST['z_country'] ?? ''); $r = trim($_POST['z_rate'] ?? ''); $f = trim($_POST['z_free'] ?? '');
        if ($c === '' || mb_strlen($c) > 60) $errZ = 'Enter a country, or * for everywhere else.';
        elseif (!is_numeric($r) || (float)$r < 0) $errZ = 'Enter the flat rate as a number, 0 or more.';
        elseif (!is_numeric($f) || (float)$f < 0) $errZ = 'Enter the free shipping threshold as a number, 0 or more.';
        else {
            $pdo->prepare('INSERT INTO shipping_zones(country,flat_rate,free_over) VALUES(?,?,?) ON DUPLICATE KEY UPDATE flat_rate=VALUES(flat_rate),free_over=VALUES(free_over)')->execute([$c, (float)$r, (float)$f]);
            audit($pdo, 'save', 'shipping', 0); back('Shipping zone saved.', 'good', '#shipping');
        }
    } elseif ($action === 'tax_save') {
        $c = trim($_POST['t_country'] ?? ''); $r = trim($_POST['t_rate'] ?? '');
        if ($c === '' || mb_strlen($c) > 60) $errT = 'Enter a country, or * for everywhere else.';
        elseif (!is_numeric($r) || (float)$r < 0 || (float)$r > 100) $errT = 'Enter the tax rate as a percent between 0 and 100.';
        else {
            $pdo->prepare('INSERT INTO tax_rates(country,rate_percent) VALUES(?,?) ON DUPLICATE KEY UPDATE rate_percent=VALUES(rate_percent)')->execute([$c, (float)$r]);
            audit($pdo, 'save', 'tax', 0); back('Tax rate saved.', 'good', '#tax');
        }
    }
}

$zs = $pdo->query('SELECT * FROM shipping_zones ORDER BY country')->fetchAll();
$ts = $pdo->query('SELECT * FROM tax_rates ORDER BY country')->fetchAll();
$ms = $pdo->query('SELECT * FROM payment_methods')->fetchAll();
$zp = $errZ ? $_POST : []; $tp = $errT ? $_POST : [];
$on = 0; foreach ($ms as $m) if ($m['is_enabled']) $on++;
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Settings - VALE Admin</title><link rel="icon" href="../uploads/Vale_%20Curated%20Silhouettes.png">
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
.va-jump{display:flex;gap:.4rem;flex-wrap:wrap}
.va-jump a{height:36px;padding:0 1rem;display:inline-flex;align-items:center;gap:.4rem;border:1px solid var(--line);border-radius:99px;color:#b7bcc8;text-decoration:none;font-size:.8rem;transition:.25s}
.va-jump a:hover{border-color:var(--gold);color:#fff}

.va-flash{display:flex;gap:.75rem;align-items:center;margin-bottom:1.25rem;padding:.95rem 1.15rem;border-radius:.85rem;font-size:.92rem;animation:vdrop .35s ease}
.va-flash.good{border:1px solid #2c5a3d;background:#10241a;color:#8ad9a8}.va-flash.bad{border:1px solid #5a2c2c;background:#241010;color:#eb9a9a;animation:vshake .4s}
@keyframes vdrop{from{opacity:0;transform:translateY(-8px)}}@keyframes vshake{25%{transform:translateX(-6px)}75%{transform:translateX(6px)}}

.va-panel{background:var(--card);border:1px solid var(--line);border-radius:1.1rem;padding:clamp(1.15rem,3vw,1.6rem);margin-bottom:1.5rem;scroll-margin-top:90px}
.va-ph{display:flex;justify-content:space-between;align-items:center;gap:1rem;margin-bottom:1.25rem;flex-wrap:wrap}
.va-ph h2{display:flex;align-items:center;gap:.6rem;font-size:.75rem;letter-spacing:.2em;text-transform:uppercase;color:var(--gold);margin:0}
.va-ph .sub{color:var(--muted);font-size:.85rem}

/* fields */
.cf-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:.85rem;align-items:start}
.cf-f{grid-column:span 6;position:relative}.cf-f.h{grid-column:span 3}.cf-f.t{grid-column:span 2}
.cf-f input{width:100%;height:58px;background:#0b0d12;border:1px solid var(--line);border-radius:.8rem;color:#fff;padding:1.45rem 1rem .45rem;font-size:.95rem;transition:.25s}
.cf-f label{position:absolute;left:1rem;top:.62rem;font-size:.66rem;letter-spacing:.1em;text-transform:uppercase;color:var(--gold);pointer-events:none}
.cf-f input:focus{outline:0;border-color:var(--gold);box-shadow:0 0 0 .2rem rgba(201,169,110,.18)}
.cf-f input::placeholder{color:#4d5362}
.cf-note{font-size:.76rem;color:#626878;margin:.4rem .15rem 0}
.cf-act{grid-column:span 6;display:flex;gap:.7rem;flex-wrap:wrap}

.btn-g{display:inline-flex;align-items:center;justify-content:center;gap:.5rem;height:50px;padding:0 1.8rem;border:0;border-radius:99px;background:var(--gold);color:#0b0d12;font-weight:700;cursor:pointer;transition:.25s;text-decoration:none}
.btn-g:hover:not(:disabled){background:var(--gold-2);transform:translateY(-2px);box-shadow:0 10px 26px rgba(201,169,110,.25);color:#0b0d12}.btn-g:disabled{opacity:.75;cursor:wait}
.btn-o{display:inline-flex;align-items:center;justify-content:center;gap:.5rem;height:50px;padding:0 1.4rem;border:1px solid #2f3442;border-radius:99px;color:#d6d8de;background:none;font-weight:600;cursor:pointer;text-decoration:none;transition:.25s}
.btn-o:hover{border-color:var(--gold);color:var(--gold)}

/* lists */
.bl{display:grid;gap:.85rem}
.va-sep{height:1px;background:var(--line);margin:1.75rem 0 1.4rem}
.row-i{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:.9rem 1rem;background:#0f1218;border:1px solid var(--line);border-radius:.9rem;transition:.25s}
.row-i:hover{border-color:#343a4a}.row-i.off{opacity:.62}
.r-t{color:#fff;font-weight:600}.r-s{display:block;color:var(--muted);font-size:.78rem;margin-top:.15rem}
.r-act{display:flex;align-items:center;gap:.5rem;flex:none}
.pill{display:inline-flex;align-items:center;gap:.4rem;height:26px;padding:0 .75rem;border-radius:99px;font-size:.72rem;font-weight:600;white-space:nowrap}
.pill:before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
.pill.green{background:rgba(111,207,151,.12);color:#6fcf97}.pill.grey{background:rgba(141,147,161,.14);color:#aab0bd}.pill.gold{background:rgba(201,169,110,.14);color:var(--gold)}
.sw{position:relative;width:46px;height:26px;border-radius:99px;border:1px solid #343a4a;background:#1b1f29;cursor:pointer;transition:.25s;padding:0}
.sw:after{content:"";position:absolute;left:3px;top:3px;width:18px;height:18px;border-radius:50%;background:#8d93a1;transition:.25s}
.sw.on{background:var(--gold);border-color:var(--gold)}.sw.on:after{left:23px;background:#0b0d12}.sw:hover{border-color:var(--gold)}
.ib{width:38px;height:38px;border-radius:50%;border:1px solid var(--line);background:none;color:#b7bcc8;display:inline-grid;place-items:center;text-decoration:none;cursor:pointer;transition:.25s}
.ib:hover{border-color:var(--gold);color:var(--gold);transform:translateY(-2px)}.ib.del:hover{border-color:#eb6a6a;color:#eb6a6a}
.va-none{text-align:center;color:var(--muted);padding:2rem 0;font-size:.9rem}.va-none i{display:block;font-size:1.8rem;color:var(--gold);margin-bottom:.4rem}
.vals{display:flex;gap:1.5rem;flex-wrap:wrap;color:#d6d8de;font-size:.88rem}.vals span small{display:block;color:var(--muted);font-size:.68rem;letter-spacing:.08em;text-transform:uppercase}

/* dialog */
.dlg{border:1px solid #343a4a;border-radius:1.1rem;background:#12151c;color:#f2f1ec;padding:1.75rem;max-width:420px;width:calc(100% - 2rem)}
.dlg::backdrop{background:rgba(5,6,9,.7);backdrop-filter:blur(3px)}
.dlg[open]{animation:vpop .25s ease}@keyframes vpop{from{opacity:0;transform:scale(.95)}}
.dlg i.big{display:grid;place-items:center;width:56px;height:56px;border-radius:50%;background:rgba(235,106,106,.12);color:#eb8a8a;font-size:1.5rem;margin-bottom:1rem}
.dlg h3{font-family:Georgia,serif;font-size:1.5rem;letter-spacing:-.03em;color:#fff;margin:0 0 .5rem}
.dlg p{color:var(--muted);line-height:1.6;margin:0 0 1.4rem;font-size:.92rem}
.dlg .da{display:flex;gap:.6rem;justify-content:flex-end}
.dlg .btn-o{height:46px}
.btn-r{display:inline-flex;align-items:center;gap:.5rem;height:46px;padding:0 1.4rem;border:0;border-radius:99px;background:#eb6a6a;color:#fff;font-weight:700;cursor:pointer;transition:.25s}.btn-r:hover{background:#f07f7f}
.toast{position:fixed;left:50%;bottom:1.5rem;z-index:1060;padding:.7rem 1.2rem;background:#1b1f29;border:1px solid #343a4a;border-radius:99px;color:#d6d8de;font-size:.88rem;transform:translate(-50%,30px);opacity:0;pointer-events:none;transition:.3s}
.toast.show{transform:translate(-50%,0);opacity:1}

@media(max-width:640px){.cf-f.h,.cf-f.t{grid-column:span 6}.row-i{flex-wrap:wrap}.r-act{width:100%;justify-content:flex-end}}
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
    <div><span class="va-eyebrow">Settings</span><h1>Payments, shipping and <em>tax</em>.</h1></div>
    <div class="va-jump"><a href="#payments"><i class="bi bi-credit-card"></i> Payments</a><a href="#shipping"><i class="bi bi-truck"></i> Shipping</a><a href="#tax"><i class="bi bi-percent"></i> Tax</a></div>
  </div>

  <?php if ($flash): ?><div class="va-flash <?=e($flashType)?>" role="status"><i class="bi bi-<?=$flashType === 'good' ? 'check-circle' : 'exclamation-circle'?> fs-5"></i><span><?=e($flash)?></span></div><?php endif; ?>

  <!-- PAYMENTS -->
  <section class="va-panel rv" id="payments">
    <div class="va-ph"><h2><i class="bi bi-credit-card"></i>Payment methods</h2><span class="sub"><?=$on?> on of <?=count($ms)?></span></div>
    <div class="bl">
      <?php foreach ($ms as $m): ?>
        <div class="row-i<?=$m['is_enabled'] ? '' : ' off'?>">
          <div><span class="r-t"><?=e($m['method_name'])?></span></div>
          <div class="r-act">
            <span class="pill <?=$m['is_enabled'] ? 'green' : 'grey'?>"><?=$m['is_enabled'] ? 'On' : 'Off'?></span>
            <form method="post"><input type="hidden" name="action" value="pm_toggle"><input type="hidden" name="id" value="<?=(int)$m['method_id']?>">
              <button class="sw<?=$m['is_enabled'] ? ' on' : ''?>" role="switch" aria-checked="<?=$m['is_enabled'] ? 'true' : 'false'?>" aria-label="Turn <?=$m['is_enabled'] ? 'off' : 'on'?> <?=e($m['method_name'])?>"></button></form>
          </div>
        </div>
      <?php endforeach; ?>
      <?php if (!$ms): ?><div class="va-none"><i class="bi bi-credit-card"></i>No payment methods are set up yet.</div><?php endif; ?>
    </div>
    <p class="cf-note">Gateway keys and sandbox or live mode are set in includes/config.php.</p>
  </section>

  <!-- SHIPPING -->
  <section class="va-panel rv" id="shipping">
    <div class="va-ph"><h2><i class="bi bi-truck"></i>Shipping zones</h2><span class="sub"><?=count($zs)?> zone<?=count($zs) === 1 ? '' : 's'?></span></div>
    <?php if ($errZ): ?><div class="va-flash bad" role="alert"><i class="bi bi-exclamation-circle fs-5"></i><span><?=e($errZ)?></span></div><?php endif; ?>
    <form method="post" id="zform" novalidate>
      <input type="hidden" name="action" value="zone_save">
      <div class="cf-grid">
        <div class="cf-f t"><input name="z_country" id="z_country" placeholder="Sri Lanka or *" value="<?=e($zp['z_country'] ?? '')?>" maxlength="60" required><label for="z_country">Country</label></div>
        <div class="cf-f t"><input name="z_rate" id="z_rate" type="number" step="0.01" min="0" placeholder="0.00" value="<?=e($zp['z_rate'] ?? '')?>" required><label for="z_rate">Flat rate</label></div>
        <div class="cf-f t"><input name="z_free" id="z_free" type="number" step="0.01" min="0" placeholder="0.00" value="<?=e($zp['z_free'] ?? '')?>" required><label for="z_free">Free over</label></div>
        <div class="cf-f"><div class="cf-note" style="margin:0 .15rem">Use * for every country without its own zone. Saving an existing country updates it.</div></div>
        <div class="cf-act"><button class="btn-g" id="zsave"><i class="bi bi-save"></i><span>Save zone</span></button></div>
      </div>
    </form>

    <div class="va-sep"></div>
    <div class="bl">
      <?php foreach ($zs as $z): $star = $z['country'] === '*'; ?>
        <div class="row-i">
          <div><span class="r-t"><?=$star ? 'Everywhere else' : e($z['country'])?></span><?php if ($star): ?><span class="r-s">Default zone, always kept</span><?php endif; ?></div>
          <div class="vals"><span><small>Flat rate</small><?=money($z['flat_rate'])?></span><span><small>Free over</small><?=money($z['free_over'])?></span></div>
          <div class="r-act">
            <button type="button" class="ib ed" data-t="z" data-c="<?=e($z['country'])?>" data-a="<?=e(number_format((float)$z['flat_rate'], 2, '.', ''))?>" data-b="<?=e(number_format((float)$z['free_over'], 2, '.', ''))?>" aria-label="Edit <?=e($z['country'])?>" title="Edit"><i class="bi bi-pencil"></i></button>
            <?php if (!$star): ?><button type="button" class="ib del" data-a="zone_delete" data-id="<?=(int)$z['zone_id']?>" data-name="<?=e($z['country'])?>" data-what="shipping zone" aria-label="Delete <?=e($z['country'])?>" title="Delete"><i class="bi bi-trash"></i></button><?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
      <?php if (!$zs): ?><div class="va-none"><i class="bi bi-truck"></i>No shipping zones yet. Add one above.</div><?php endif; ?>
    </div>
  </section>

  <!-- TAX -->
  <section class="va-panel rv" id="tax">
    <div class="va-ph"><h2><i class="bi bi-percent"></i>Tax rates (VAT/GST)</h2><span class="sub"><?=count($ts)?> rate<?=count($ts) === 1 ? '' : 's'?></span></div>
    <?php if ($errT): ?><div class="va-flash bad" role="alert"><i class="bi bi-exclamation-circle fs-5"></i><span><?=e($errT)?></span></div><?php endif; ?>
    <form method="post" id="tform" novalidate>
      <input type="hidden" name="action" value="tax_save">
      <div class="cf-grid">
        <div class="cf-f h"><input name="t_country" id="t_country" placeholder="Sri Lanka or *" value="<?=e($tp['t_country'] ?? '')?>" maxlength="60" required><label for="t_country">Country</label></div>
        <div class="cf-f h"><input name="t_rate" id="t_rate" type="number" step="0.01" min="0" max="100" placeholder="0.00" value="<?=e($tp['t_rate'] ?? '')?>" required><label for="t_rate">Rate (%)</label></div>
        <div class="cf-f"><div class="cf-note" style="margin:0 .15rem">Use * for every country without its own rate.</div></div>
        <div class="cf-act"><button class="btn-g" id="tsave"><i class="bi bi-save"></i><span>Save rate</span></button></div>
      </div>
    </form>

    <div class="va-sep"></div>
    <div class="bl">
      <?php foreach ($ts as $t): $star = $t['country'] === '*'; ?>
        <div class="row-i">
          <div><span class="r-t"><?=$star ? 'Everywhere else' : e($t['country'])?></span><?php if ($star): ?><span class="r-s">Default rate, always kept</span><?php endif; ?></div>
          <div class="vals"><span><small>Rate</small><?=e($t['rate_percent'])?>%</span></div>
          <div class="r-act">
            <button type="button" class="ib ed" data-t="t" data-c="<?=e($t['country'])?>" data-a="<?=e($t['rate_percent'])?>" aria-label="Edit <?=e($t['country'])?>" title="Edit"><i class="bi bi-pencil"></i></button>
            <?php if (!$star): ?><button type="button" class="ib del" data-a="tax_delete" data-id="<?=e($t['country'])?>" data-name="<?=e($t['country'])?>" data-what="tax rate" aria-label="Delete <?=e($t['country'])?>" title="Delete"><i class="bi bi-trash"></i></button><?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
      <?php if (!$ts): ?><div class="va-none"><i class="bi bi-percent"></i>No tax rates yet. Add one above.</div><?php endif; ?>
    </div>
  </section>
</div>

<dialog class="dlg" id="dlg">
  <form method="post"><input type="hidden" name="action" id="dact"><input type="hidden" name="id" id="did">
    <i class="big bi bi-trash"></i><h3 id="dh">Delete this?</h3>
    <p><b id="dname" style="color:#fff"></b> <span id="dmsg"></span></p>
    <div class="da"><button type="button" class="btn-o" id="dno">Cancel</button><button class="btn-r"><i class="bi bi-trash"></i> Delete</button></div>
  </form>
</dialog>
<div class="toast" id="toast" role="status"></div>

<script>
(function () {
  var $ = function (id) { return document.getElementById(id); };
  var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (es) {
    es.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
  }, {threshold: 0.05}) : null;
  document.querySelectorAll('.rv').forEach(function (el) { io ? io.observe(el) : el.classList.add('in'); });
  var tT; function toast(m) { var t = $('toast'); t.textContent = m; t.classList.add('show'); clearTimeout(tT); tT = setTimeout(function () { t.classList.remove('show'); }, 2200); }

  // edit: copy a row into its form, then save to update
  document.querySelectorAll('.ib.ed').forEach(function (b) { b.onclick = function () {
    var z = b.dataset.t === 'z', f = $(z ? 'z_country' : 't_country');
    f.value = b.dataset.c; $(z ? 'z_rate' : 't_rate').value = b.dataset.a; if (z) $('z_free').value = b.dataset.b;
    $(z ? 'zform' : 'tform').scrollIntoView({behavior: 'smooth', block: 'center'}); f.focus();
    toast('Editing ' + (b.dataset.c === '*' ? 'everywhere else' : b.dataset.c) + '. Change the values and save.'); }; });

  // validation mirrors the server
  function num(v) { return v.trim() !== '' && !isNaN(v) && +v >= 0; }
  $('zform').addEventListener('submit', function (e) {
    if (!$('z_country').value.trim()) { e.preventDefault(); toast('Enter a country, or * for everywhere else.'); return; }
    if (!num($('z_rate').value) || !num($('z_free').value)) { e.preventDefault(); toast('Enter the flat rate and free-over amount as numbers.'); return; }
    $('zsave').disabled = true; $('zsave').lastElementChild.textContent = 'Saving...';
  });
  $('tform').addEventListener('submit', function (e) {
    var r = $('t_rate').value;
    if (!$('t_country').value.trim()) { e.preventDefault(); toast('Enter a country, or * for everywhere else.'); return; }
    if (!num(r) || +r > 100) { e.preventDefault(); toast('Enter a rate between 0 and 100.'); return; }
    $('tsave').disabled = true; $('tsave').lastElementChild.textContent = 'Saving...';
  });

  // delete dialog
  var dlg = $('dlg');
  document.querySelectorAll('.ib.del').forEach(function (b) { b.onclick = function () {
    if (typeof dlg.showModal !== 'function') {
      if (confirm('Delete "' + b.dataset.name + '"?')) { var f = document.createElement('form'); f.method = 'post'; var a = document.createElement('input'), i = document.createElement('input'); a.name = 'action'; a.value = b.dataset.a; i.name = 'id'; i.value = b.dataset.id; f.appendChild(a); f.appendChild(i); document.body.appendChild(f); f.submit(); }
      return;
    }
    $('dact').value = b.dataset.a; $('did').value = b.dataset.id; $('dname').textContent = b.dataset.name;
    $('dh').textContent = 'Delete this ' + b.dataset.what + '?';
    $('dmsg').textContent = 'will be removed. Orders will use the "everywhere else" default instead.';
    dlg.showModal(); }; });
  $('dno').onclick = function () { dlg.close(); };
  dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
})();
</script>
</body></html>