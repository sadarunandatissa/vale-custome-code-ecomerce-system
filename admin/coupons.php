<?php
require '../includes/db.php'; require_perm('promotions');
$flash = $_SESSION['flash'] ?? ''; $flashType = $_SESSION['flash_type'] ?? 'good'; unset($_SESSION['flash'], $_SESSION['flash_type']);
$err = '';
function back($m, $t = 'good') { $_SESSION['flash'] = $m; $_SESSION['flash_type'] = $t; header('Location: coupons.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'add';

    if ($action === 'toggle') {
        $id = (int)($_POST['coupon_id'] ?? 0);
        $pdo->prepare('UPDATE coupons SET is_active=1-is_active WHERE coupon_id=?')->execute([$id]);
        audit($pdo, 'toggle', 'coupon', $id);
        back('Coupon updated.');
    }
    if ($action === 'delete') {
        $id = (int)($_POST['coupon_id'] ?? 0);
        try {
            $pdo->prepare('DELETE FROM coupons WHERE coupon_id=?')->execute([$id]);
            audit($pdo, 'delete', 'coupon', $id);
            back('Coupon deleted.');
        } catch (Exception $x) {   // used by past orders: keep the record, just switch it off
            $pdo->prepare('UPDATE coupons SET is_active=0 WHERE coupon_id=?')->execute([$id]);
            audit($pdo, 'deactivate', 'coupon', $id);
            back('That coupon is used by past orders, so it was switched off instead of deleted.', 'warn');
        }
    }

    // add
    $code = strtoupper(trim($_POST['code'] ?? '')); $type = $_POST['type'] ?? ''; $value = (float)($_POST['value'] ?? 0); $exp = trim($_POST['expires'] ?? '');
    if (!preg_match('/^[A-Z0-9_-]{3,30}$/', $code)) $err = 'Use 3 to 30 letters, numbers, dashes or underscores for the code.';
    elseif (!in_array($type, ['percent', 'fixed', 'free_shipping'], true)) $err = 'Choose a coupon type.';
    elseif ($type === 'percent' && ($value <= 0 || $value > 100)) $err = 'A percent discount must be between 1 and 100.';
    elseif ($type === 'fixed' && $value <= 0) $err = 'Enter a fixed amount greater than 0.';
    elseif ($exp !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $exp) || $exp < date('Y-m-d'))) $err = 'The expiry date cannot be in the past.';
    else {
        if ($type === 'free_shipping') $value = 0;
        try {
            $pdo->prepare('INSERT INTO coupons(code,type,value,expires_at) VALUES(?,?,?,?)')->execute([$code, $type, $value, $exp ?: null]);
            audit($pdo, 'create', 'coupon', $pdo->lastInsertId());
            back("Coupon $code created.");
        } catch (PDOException $x) { $err = 'A coupon with that code already exists.'; }
    }
}

$cs = $pdo->query('SELECT c.*,(SELECT COUNT(*) FROM orders o WHERE o.coupon_id=c.coupon_id) used FROM coupons c ORDER BY c.coupon_id DESC')->fetchAll();
$today = date('Y-m-d'); $counts = ['all' => count($cs), 'active' => 0, 'off' => 0, 'expired' => 0];
foreach ($cs as &$c) {
    $c['state'] = ($c['expires_at'] && $c['expires_at'] < $today) ? 'expired' : ($c['is_active'] ? 'active' : 'off');
    $counts[$c['state']]++;
}
unset($c);
function offer($c) { return $c['type'] === 'percent' ? rtrim(rtrim(number_format($c['value'], 2), '0'), '.') . '% off' : ($c['type'] === 'fixed' ? money($c['value']) . ' off' : 'Free shipping'); }
$pv = $err ? $_POST : [];
$vCode = e($pv['code'] ?? ''); $vType = $pv['type'] ?? 'percent'; $vVal = e($pv['value'] ?? ''); $vExp = e($pv['expires'] ?? '');
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Coupons - VALE Admin</title><link rel="icon" href="../uploads/Vale_%20Curated%20Silhouettes.png">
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
.va-flash.good{border:1px solid #2c5a3d;background:#10241a;color:#8ad9a8}.va-flash.bad{border:1px solid #5a2c2c;background:#241010;color:#eb9a9a}.va-flash.warn{border:1px solid #5a4a2c;background:#241d10;color:#e8c98a}
@keyframes vdrop{from{opacity:0;transform:translateY(-8px)}}
.va-flash.bad{animation:vshake .4s}@keyframes vshake{25%{transform:translateX(-6px)}75%{transform:translateX(6px)}}

.va-panel{background:var(--card);border:1px solid var(--line);border-radius:1.1rem;padding:clamp(1.15rem,3vw,1.6rem);margin-bottom:1.5rem}
.va-ph{display:flex;justify-content:space-between;align-items:center;gap:1rem;margin-bottom:1.25rem;flex-wrap:wrap}
.va-ph h2{display:flex;align-items:center;gap:.6rem;font-size:.75rem;letter-spacing:.2em;text-transform:uppercase;color:var(--gold);margin:0}

/* create form + live ticket preview */
.cf{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(0,1fr);gap:1.75rem;align-items:start}
.cf-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:.85rem}
.cf-f{grid-column:span 3;position:relative}.cf-f.w{grid-column:span 6}
.cf-f input,.cf-f select{width:100%;height:58px;background:#0b0d12;border:1px solid var(--line);border-radius:.8rem;color:#fff;padding:1.45rem 1rem .45rem;font-size:.95rem;transition:.25s}
.cf-f select{appearance:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' fill='none' stroke='%238d93a1' stroke-width='2'%3E%3Cpath d='M1 1l5 5 5-5'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 1rem center;padding-right:2.4rem}
.cf-f label{position:absolute;left:1rem;top:.62rem;font-size:.66rem;letter-spacing:.1em;text-transform:uppercase;color:var(--gold);pointer-events:none}
.cf-f input:focus,.cf-f select:focus{outline:0;border-color:var(--gold);box-shadow:0 0 0 .2rem rgba(201,169,110,.18)}
.cf-f input::placeholder{color:#4d5362}.cf-f option{background:#12151c}
.cf-f input:disabled{opacity:.45;cursor:not-allowed}
#code{text-transform:uppercase;letter-spacing:.1em;font-weight:600;padding-right:7.5rem}
.cf-gen{position:absolute;right:.55rem;top:50%;transform:translateY(-50%);height:38px;padding:0 .85rem;border:1px solid #2f3442;border-radius:99px;background:none;color:#d6d8de;font-size:.76rem;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:.4rem;transition:.25s}
.cf-gen:hover{border-color:var(--gold);color:var(--gold)}
.cf-note{font-size:.76rem;color:#626878;margin:.4rem .15rem 0}
.cf-chips{display:flex;flex-wrap:wrap;gap:.4rem;margin-top:.5rem}
.cf-chips button{height:30px;padding:0 .8rem;border:1px solid var(--line);border-radius:99px;background:none;color:#b7bcc8;font-size:.74rem;cursor:pointer;transition:.25s}
.cf-chips button:hover{border-color:var(--gold);color:var(--gold)}

.tk{position:sticky;top:90px}
.tk-card{position:relative;overflow:hidden;border-radius:1rem;padding:1.4rem 1.5rem;background:linear-gradient(150deg,#1d2230,#12151c);border:1px solid #343a4a;isolation:isolate}
.tk-card:before{content:"";position:absolute;z-index:-1;width:240px;height:240px;border-radius:50%;right:-80px;top:-100px;background:radial-gradient(circle,rgba(201,169,110,.32),transparent 65%)}
.tk-card:after{content:"";position:absolute;left:-11px;top:62%;width:22px;height:22px;border-radius:50%;background:var(--card);box-shadow:calc(100% + 0px) 0 0 var(--card)}
.tk small{display:block;font-size:.66rem;letter-spacing:.2em;text-transform:uppercase;color:var(--gold)}
.tk .off{font:2.1rem Georgia,serif;color:#fff;letter-spacing:-.03em;margin:.5rem 0 1.4rem;line-height:1.1;transition:.2s}
.tk .cd{display:inline-flex;align-items:center;gap:.6rem;padding:.55rem .95rem;border:1px dashed #5a6074;border-radius:.6rem;color:#fff;font-weight:700;letter-spacing:.14em;font-size:.95rem}
.tk .ex{display:flex;align-items:center;gap:.4rem;margin-top:1rem;font-size:.8rem;color:var(--muted)}
.tk-hint{font-size:.76rem;color:#626878;margin:.7rem .2rem 0;text-align:center}

.btn-g{display:inline-flex;align-items:center;justify-content:center;gap:.5rem;height:50px;padding:0 1.8rem;border:0;border-radius:99px;background:var(--gold);color:#0b0d12;font-weight:700;cursor:pointer;transition:.25s;margin-top:.5rem}
.btn-g:hover:not(:disabled){background:var(--gold-2);transform:translateY(-2px);box-shadow:0 10px 26px rgba(201,169,110,.25)}.btn-g:disabled{opacity:.75;cursor:wait}

/* list */
.va-tabs{display:flex;flex-wrap:wrap;gap:.4rem}
.va-tab{display:inline-flex;align-items:center;gap:.5rem;height:36px;padding:0 .95rem;border-radius:99px;border:1px solid var(--line);background:none;color:#b7bcc8;font-size:.8rem;cursor:pointer;transition:.25s}
.va-tab:hover{border-color:var(--gold);color:#fff}.va-tab.on{background:var(--gold);border-color:var(--gold);color:#0b0d12;font-weight:600}
.va-tab em{font-style:normal;font-size:.7rem;padding:.05rem .45rem;border-radius:99px;background:rgba(255,255,255,.08)}.va-tab.on em{background:rgba(11,13,18,.18)}
.va-bar{display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap;margin-bottom:1.1rem}
.va-search{position:relative;flex:1;max-width:280px;min-width:170px}
.va-search i{position:absolute;left:1rem;top:50%;transform:translateY(-50%);color:var(--muted)}
.va-search input{width:100%;height:40px;background:#0b0d12;border:1px solid var(--line);border-radius:99px;color:#fff;padding:0 1rem 0 2.6rem;transition:.25s}
.va-search input:focus{outline:0;border-color:var(--gold);box-shadow:0 0 0 .2rem rgba(201,169,110,.18)}.va-search input::placeholder{color:#626878}
.va-scroll{overflow-x:auto}
.va-table{width:100%;min-width:720px;border-collapse:collapse}
.va-table th{font-size:.68rem;letter-spacing:.16em;text-transform:uppercase;color:var(--muted);font-weight:600;padding:.5rem .7rem;text-align:left;border-bottom:1px solid var(--line)}
.va-table td{padding:.85rem .7rem;border-bottom:1px solid var(--line);color:#e6e7eb;font-size:.9rem;vertical-align:middle}
.va-table tr:last-child td{border-bottom:0}.va-table tbody tr{transition:background .2s}.va-table tbody tr:hover{background:#151922}.va-table tr.hide{display:none}
.cp-code{display:inline-flex;align-items:center;gap:.5rem;color:#fff;font-weight:700;letter-spacing:.08em}
.cp-copy{border:0;background:none;color:#626878;cursor:pointer;padding:.15rem;transition:.25s}.cp-copy:hover{color:var(--gold)}
.cp-sub{display:block;color:var(--muted);font-size:.76rem;margin-top:.15rem}
.pill{display:inline-flex;align-items:center;gap:.4rem;height:26px;padding:0 .75rem;border-radius:99px;font-size:.72rem;font-weight:600;white-space:nowrap}
.pill:before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
.pill.green{background:rgba(111,207,151,.12);color:#6fcf97}.pill.grey{background:rgba(141,147,161,.14);color:#aab0bd}.pill.red{background:rgba(235,106,106,.12);color:#eb8a8a}
.sw{position:relative;width:46px;height:26px;border-radius:99px;border:1px solid #343a4a;background:#1b1f29;cursor:pointer;transition:.25s;padding:0}
.sw:after{content:"";position:absolute;left:3px;top:3px;width:18px;height:18px;border-radius:50%;background:#8d93a1;transition:.25s}
.sw.on{background:var(--gold);border-color:var(--gold)}.sw.on:after{left:23px;background:#0b0d12}
.sw:hover{border-color:var(--gold)}
.ib{width:38px;height:38px;border-radius:50%;border:1px solid var(--line);background:none;color:#b7bcc8;display:inline-grid;place-items:center;cursor:pointer;transition:.25s}
.ib:hover{border-color:#eb6a6a;color:#eb6a6a;transform:translateY(-2px)}
.va-none{text-align:center;color:var(--muted);padding:2.2rem 0;font-size:.9rem}.va-none i{display:block;font-size:1.8rem;color:var(--gold);margin-bottom:.4rem}

/* delete dialog */
.dlg{border:1px solid #343a4a;border-radius:1.1rem;background:#12151c;color:#f2f1ec;padding:1.75rem;max-width:420px;width:calc(100% - 2rem)}
.dlg::backdrop{background:rgba(5,6,9,.7);backdrop-filter:blur(3px)}
.dlg[open]{animation:vpop .25s ease}@keyframes vpop{from{opacity:0;transform:scale(.95)}}
.dlg i.big{display:grid;place-items:center;width:56px;height:56px;border-radius:50%;background:rgba(235,106,106,.12);color:#eb8a8a;font-size:1.5rem;margin-bottom:1rem}
.dlg h3{font-family:Georgia,serif;font-size:1.5rem;letter-spacing:-.03em;color:#fff;margin:0 0 .5rem}
.dlg p{color:var(--muted);line-height:1.6;margin:0 0 1.4rem;font-size:.92rem}
.dlg .acts{display:flex;gap:.6rem;justify-content:flex-end}
.btn-o{display:inline-flex;align-items:center;gap:.5rem;height:46px;padding:0 1.4rem;border:1px solid #2f3442;border-radius:99px;color:#d6d8de;background:none;font-weight:600;cursor:pointer;transition:.25s}.btn-o:hover{border-color:var(--gold);color:var(--gold)}
.btn-r{display:inline-flex;align-items:center;gap:.5rem;height:46px;padding:0 1.4rem;border:0;border-radius:99px;background:#eb6a6a;color:#fff;font-weight:700;cursor:pointer;transition:.25s}.btn-r:hover{background:#f07f7f}

.toast{position:fixed;left:50%;bottom:1.5rem;z-index:1060;padding:.7rem 1.2rem;background:#1b1f29;border:1px solid #343a4a;border-radius:99px;color:#d6d8de;font-size:.88rem;transform:translate(-50%,30px);opacity:0;pointer-events:none;transition:.3s}
.toast.show{transform:translate(-50%,0);opacity:1}

@media(max-width:900px){.cf{grid-template-columns:1fr}.tk{position:static}}
@media(max-width:575.98px){.cf-f{grid-column:span 6}}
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
    <div><span class="va-eyebrow">Promotions</span><h1>Coupons and <em>flash sales</em>.</h1></div>
    <span class="va-sub"><?=$counts['active']?> active of <?=$counts['all']?> coupon<?=$counts['all'] === 1 ? '' : 's'?></span>
  </div>

  <?php if ($flash): ?><div class="va-flash <?=e($flashType)?>" role="status"><i class="bi bi-<?=$flashType === 'good' ? 'check-circle' : 'exclamation-circle'?> fs-5"></i><span><?=e($flash)?></span></div><?php endif; ?>
  <?php if ($err): ?><div class="va-flash bad" role="alert"><i class="bi bi-exclamation-circle fs-5"></i><span><?=e($err)?></span></div><?php endif; ?>

  <section class="va-panel rv">
    <div class="va-ph"><h2><i class="bi bi-plus-circle"></i>New coupon</h2></div>
    <form method="post" id="cform" novalidate>
      <input type="hidden" name="action" value="add">
      <div class="cf">
        <div>
          <div class="cf-grid">
            <div class="cf-f w"><input name="code" id="code" placeholder="e.g. SUMMER20" value="<?=$vCode?>" maxlength="30" autocomplete="off" required>
              <label for="code">Code</label><button type="button" class="cf-gen" id="gen"><i class="bi bi-magic"></i> Generate</button></div>
            <div class="cf-f"><select name="type" id="type">
              <option value="percent" <?=$vType === 'percent' ? 'selected' : ''?>>Percent off</option>
              <option value="fixed" <?=$vType === 'fixed' ? 'selected' : ''?>>Fixed amount</option>
              <option value="free_shipping" <?=$vType === 'free_shipping' ? 'selected' : ''?>>Free shipping</option></select><label for="type">Type</label></div>
            <div class="cf-f"><input name="value" id="value" type="number" step="0.01" min="0" placeholder="20" value="<?=$vVal?>"><label for="value" id="vlabel">Percent</label></div>
            <div class="cf-f w"><input name="expires" id="expires" type="date" min="<?=$today?>" value="<?=$vExp?>"><label for="expires">Expiry date (optional)</label>
              <div class="cf-note">Leave empty for no expiry. For a flash sale, pick a short window.</div>
              <div class="cf-chips"><button type="button" data-d="1">Ends tomorrow</button><button type="button" data-d="3">3 days</button><button type="button" data-d="7">1 week</button><button type="button" data-d="30">30 days</button><button type="button" data-d="0">No expiry</button></div></div>
          </div>
          <button class="btn-g" id="save"><i class="bi bi-plus-lg"></i><span id="savel">Create coupon</span></button>
        </div>
        <div class="tk"><div class="tk-card"><small>Live preview</small><div class="off" id="pOff">20% off</div>
          <span class="cd"><i class="bi bi-tag"></i><span id="pCode">YOURCODE</span></span>
          <div class="ex"><i class="bi bi-clock"></i><span id="pExp">No expiry</span></div></div>
          <p class="tk-hint">This is how the offer reads to your team.</p></div>
      </div>
    </form>
  </section>

  <section class="va-panel rv" style="--d:.08s">
    <div class="va-bar">
      <div class="va-tabs" id="tabs">
        <button class="va-tab on" data-s="all">All <em><?=$counts['all']?></em></button>
        <button class="va-tab" data-s="active">Active <em><?=$counts['active']?></em></button>
        <button class="va-tab" data-s="off">Off <em><?=$counts['off']?></em></button>
        <button class="va-tab" data-s="expired">Expired <em><?=$counts['expired']?></em></button>
      </div>
      <div class="va-search"><i class="bi bi-search"></i><input type="search" id="q" placeholder="Search codes" aria-label="Search coupons"></div>
    </div>
    <div class="va-scroll"><table class="va-table">
      <thead><tr><th>Code</th><th>Offer</th><th>Expires</th><th>Used</th><th>Status</th><th>On</th><th class="text-end">Delete</th></tr></thead>
      <tbody>
      <?php foreach ($cs as $c): ?>
        <tr data-s="<?=$c['state']?>" data-t="<?=e(strtolower($c['code']))?>">
          <td><span class="cp-code"><?=e($c['code'])?><button type="button" class="cp-copy" data-c="<?=e($c['code'])?>" aria-label="Copy code"><i class="bi bi-copy"></i></button></span></td>
          <td><?=e(offer($c))?></td>
          <td><?=$c['expires_at'] ? e(date('j M Y', strtotime($c['expires_at']))) : '<span class="cp-sub" style="margin:0">No expiry</span>'?></td>
          <td><?=(int)$c['used']?> order<?=$c['used'] == 1 ? '' : 's'?></td>
          <td><span class="pill <?=$c['state'] === 'active' ? 'green' : ($c['state'] === 'expired' ? 'red' : 'grey')?>"><?=ucfirst($c['state'])?></span></td>
          <td><form method="post"><input type="hidden" name="action" value="toggle"><input type="hidden" name="coupon_id" value="<?=$c['coupon_id']?>">
            <button class="sw<?=$c['is_active'] ? ' on' : ''?>" aria-label="<?=$c['is_active'] ? 'Turn off' : 'Turn on'?> <?=e($c['code'])?>" role="switch" aria-checked="<?=$c['is_active'] ? 'true' : 'false'?>"></button></form></td>
          <td class="text-end"><button type="button" class="ib del" data-id="<?=$c['coupon_id']?>" data-code="<?=e($c['code'])?>" aria-label="Delete <?=e($c['code'])?>"><i class="bi bi-trash"></i></button></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php if (!$cs): ?><div class="va-none"><i class="bi bi-tag"></i>No coupons yet. Create your first one above.</div><?php endif; ?>
    <div class="va-none" id="nomatch" style="display:none"><i class="bi bi-funnel"></i>No coupons match this view.</div>
  </section>
</div>

<dialog class="dlg" id="dlg">
  <form method="post"><input type="hidden" name="action" value="delete"><input type="hidden" name="coupon_id" id="did">
    <i class="big bi bi-trash"></i><h3>Delete this coupon?</h3>
    <p><b id="dcode" style="color:#fff"></b> will stop working. If past orders used it, it is switched off instead so your order history stays intact.</p>
    <div class="acts"><button type="button" class="btn-o" id="dno">Cancel</button><button class="btn-r"><i class="bi bi-trash"></i> Delete</button></div>
  </form>
</dialog>
<div class="toast" id="toast" role="status"></div>

<script>
(function () {
  var $ = function (id) { return document.getElementById(id); };
  var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (es) {
    es.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
  }, {threshold: 0.06}) : null;
  document.querySelectorAll('.rv').forEach(function (el) { io ? io.observe(el) : el.classList.add('in'); });

  var toastT; function toast(m) { var t = $('toast'); t.textContent = m; t.classList.add('show'); clearTimeout(toastT); toastT = setTimeout(function () { t.classList.remove('show'); }, 2000); }

  // form: type changes the value field, live ticket preview
  var type = $('type'), val = $('value'), code = $('code'), exp = $('expires');
  function money(n) { return 'LKR ' + (Math.round(n * 100) / 100).toFixed(2); }
  function refresh() {
    var t = type.value, v = parseFloat(val.value), off;
    $('vlabel').textContent = t === 'percent' ? 'Percent' : (t === 'fixed' ? 'Amount' : 'Value');
    val.disabled = t === 'free_shipping'; val.placeholder = t === 'percent' ? '20' : (t === 'fixed' ? '10.00' : 'Not needed');
    if (t === 'free_shipping') { off = 'Free shipping'; val.value = ''; }
    else if (!(v > 0)) off = t === 'percent' ? '% off' : 'LKR off';
    else off = t === 'percent' ? v + '% off' : money(v) + ' off';
    $('pOff').textContent = off;
    $('pCode').textContent = code.value.trim().toUpperCase() || 'YOURCODE';
    if (exp.value) { var d = new Date(exp.value + 'T00:00:00'); $('pExp').textContent = 'Ends ' + d.toLocaleDateString(undefined, {day: 'numeric', month: 'short', year: 'numeric'}); }
    else $('pExp').textContent = 'No expiry';
  }
  [type, val, code, exp].forEach(function (el) { el.addEventListener('input', refresh); el.addEventListener('change', refresh); });
  code.addEventListener('input', function () { code.value = code.value.toUpperCase().replace(/[^A-Z0-9_-]/g, ''); refresh(); });
  $('gen').onclick = function () {
    var w = ['SAVE', 'VALE', 'FLASH', 'STYLE', 'NEW'], s = '', c = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    for (var i = 0; i < 4; i++) s += c[Math.floor(Math.random() * c.length)];
    code.value = w[Math.floor(Math.random() * w.length)] + s; refresh(); code.focus();
  };
  document.querySelectorAll('.cf-chips button').forEach(function (b) { b.onclick = function () {
    var n = +b.dataset.d; if (!n) { exp.value = ''; } else { var d = new Date(); d.setDate(d.getDate() + n); exp.value = d.toISOString().slice(0, 10); } refresh(); }; });
  refresh();

  var f = $('cform');
  f.addEventListener('submit', function (e) {
    var t = type.value, v = parseFloat(val.value), msg = '';
    if (!/^[A-Z0-9_-]{3,30}$/.test(code.value)) msg = 'Use 3 to 30 letters, numbers, dashes or underscores.';
    else if (t === 'percent' && !(v > 0 && v <= 100)) msg = 'Percent must be between 1 and 100.';
    else if (t === 'fixed' && !(v > 0)) msg = 'Enter an amount greater than 0.';
    if (msg) { e.preventDefault(); toast(msg); return; }
    $('save').disabled = true; $('savel').textContent = 'Creating...';
  });

  // list: tabs, search, copy, delete dialog
  var rows = document.querySelectorAll('.va-table tbody tr'), cur = 'all', q = $('q'), nm = $('nomatch');
  function filter() {
    var t = q.value.trim().toLowerCase(), n = 0;
    rows.forEach(function (r) { var ok = (cur === 'all' || r.dataset.s === cur) && (!t || r.dataset.t.indexOf(t) > -1); r.classList.toggle('hide', !ok); if (ok) n++; });
    nm.style.display = n || !rows.length ? 'none' : 'block';
  }
  document.querySelectorAll('#tabs .va-tab').forEach(function (b) { b.onclick = function () {
    document.querySelectorAll('#tabs .va-tab').forEach(function (x) { x.classList.remove('on'); }); b.classList.add('on'); cur = b.dataset.s; filter(); }; });
  q.oninput = filter;
  document.querySelectorAll('.cp-copy').forEach(function (b) { b.onclick = function () {
    (navigator.clipboard ? navigator.clipboard.writeText(b.dataset.c) : Promise.reject()).then(function () { toast('Copied ' + b.dataset.c); }).catch(function () { toast('Could not copy'); }); }; });
  var dlg = $('dlg');
  document.querySelectorAll('.ib.del').forEach(function (b) { b.onclick = function () {
    if (typeof dlg.showModal !== 'function') { if (confirm('Delete coupon ' + b.dataset.code + '?')) { var fm = document.createElement('form'); fm.method = 'post'; fm.innerHTML = '<input name="action" value="delete"><input name="coupon_id" value="' + b.dataset.id + '">'; document.body.appendChild(fm); fm.submit(); } return; }
    $('did').value = b.dataset.id; $('dcode').textContent = b.dataset.code; dlg.showModal(); }; });
  $('dno').onclick = function () { dlg.close(); };
  dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
})();
</script>
</body></html>