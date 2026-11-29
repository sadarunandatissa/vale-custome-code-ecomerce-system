<?php
require '../includes/db.php'; require_perm('content');
$flash = $_SESSION['flash'] ?? ''; $flashType = $_SESSION['flash_type'] ?? 'good'; unset($_SESSION['flash'], $_SESSION['flash_type']);
$errB = ''; $errP = '';
function back($m, $t = 'good', $hash = '') { $_SESSION['flash'] = $m; $_SESSION['flash_type'] = $t; header('Location: cms.php' . $hash); exit; }
function valid_img($u) { return preg_match('~^https?://~i', $u) ? (bool)filter_var($u, FILTER_VALIDATE_URL) : (bool)preg_match('~^(uploads/|/)[\w./%-]+$~', $u); }
function valid_link($u) { return $u === '' || (bool)preg_match('~^(https?://\S+|/?[\w./?=&%#-]+|#[\w-]+)$~i', $u); }
function make_slug($s) { $s = preg_replace('/[^a-z0-9-]/', '', strtolower(str_replace([' ', '_'], '-', trim($s)))); return trim(preg_replace('/-+/', '-', $s), '-'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'banner_add') {
        $t = trim($_POST['b_title'] ?? ''); $img = trim($_POST['b_img'] ?? ''); $link = trim($_POST['b_link'] ?? '');
        if ($t === '') $errB = 'Enter a banner title.';
        elseif (!valid_img($img)) $errB = 'Enter a full image URL (https://...) or a path like uploads/banner.jpg.';
        elseif (!valid_link($link)) $errB = 'The link must be a web address, a page like shop.php, or an anchor like #new-arrivals.';
        else {
            $pdo->prepare('INSERT INTO banners(title,image_url,link_url) VALUES(?,?,?)')->execute([$t, $img, $link]);
            audit($pdo, 'create', 'banner', $pdo->lastInsertId()); back('Banner added and live on the homepage.');
        }
    } elseif ($action === 'banner_toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('UPDATE banners SET is_active=1-is_active WHERE banner_id=?')->execute([$id]); audit($pdo, 'toggle', 'banner', $id); back('Banner updated.');
    } elseif ($action === 'banner_delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM banners WHERE banner_id=?')->execute([$id]); audit($pdo, 'delete', 'banner', $id); back('Banner deleted.');
    } elseif ($action === 'page_delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM pages WHERE page_id=?')->execute([$id]); audit($pdo, 'delete', 'page', $id); back('Page deleted.');
    } elseif ($action === 'page_save') {
        $pid = (int)($_POST['page_id'] ?? 0); $slug = make_slug($_POST['slug'] ?? ''); $title = trim($_POST['title'] ?? ''); $body = $_POST['body'] ?? '';
        if ($slug === '') $errP = 'Enter a page address using letters, numbers and dashes, like return-policy.';
        elseif ($title === '') $errP = 'Enter a page title.';
        else {
            try {
                if ($pid) { $pdo->prepare('UPDATE pages SET slug=?,title=?,body=? WHERE page_id=?')->execute([$slug, $title, $body, $pid]); audit($pdo, 'save', 'page', $pid); back('Page saved.'); }
                else { $pdo->prepare('INSERT INTO pages(slug,title,body) VALUES(?,?,?)')->execute([$slug, $title, $body]); audit($pdo, 'create', 'page', $pdo->lastInsertId()); back('Page created.'); }
            } catch (PDOException $x) { $errP = 'A page with the address /' . $slug . ' already exists. Edit that one instead, or choose another address.'; }
        }
    }
}

$bs = $pdo->query('SELECT * FROM banners ORDER BY banner_id DESC')->fetchAll();
$ps = $pdo->query('SELECT page_id,slug,title,LENGTH(body) len FROM pages ORDER BY title')->fetchAll();
$edit = null;
if (isset($_GET['pe'])) { $s = $pdo->prepare('SELECT * FROM pages WHERE page_id=?'); $s->execute([(int)$_GET['pe']]); $edit = $s->fetch(); }
$posted = $errP && ($_POST['action'] ?? '') === 'page_save';
$pId = $posted ? (int)($_POST['page_id'] ?? 0) : (int)($edit['page_id'] ?? 0);
$pSlug = $posted ? ($_POST['slug'] ?? '') : ($edit['slug'] ?? ''); $pTitle = $posted ? ($_POST['title'] ?? '') : ($edit['title'] ?? ''); $pBody = $posted ? ($_POST['body'] ?? '') : ($edit['body'] ?? '');
$bp = $errB && ($_POST['action'] ?? '') === 'banner_add' ? $_POST : [];
$live = 0; foreach ($bs as $b) if ($b['is_active']) $live++;
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Content - VALE Admin</title><link rel="icon" href="../uploads/Vale_%20Curated%20Silhouettes.png">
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
.va-jump{display:flex;gap:.4rem}
.va-jump a{height:36px;padding:0 1rem;display:inline-flex;align-items:center;gap:.4rem;border:1px solid var(--line);border-radius:99px;color:#b7bcc8;text-decoration:none;font-size:.8rem;transition:.25s}
.va-jump a:hover{border-color:var(--gold);color:#fff}

.va-flash{display:flex;gap:.75rem;align-items:center;margin-bottom:1.25rem;padding:.95rem 1.15rem;border-radius:.85rem;font-size:.92rem;animation:vdrop .35s ease}
.va-flash.good{border:1px solid #2c5a3d;background:#10241a;color:#8ad9a8}.va-flash.bad{border:1px solid #5a2c2c;background:#241010;color:#eb9a9a;animation:vshake .4s}.va-flash.warn{border:1px solid #5a4a2c;background:#241d10;color:#e8c98a}
@keyframes vdrop{from{opacity:0;transform:translateY(-8px)}}@keyframes vshake{25%{transform:translateX(-6px)}75%{transform:translateX(6px)}}

.va-panel{background:var(--card);border:1px solid var(--line);border-radius:1.1rem;padding:clamp(1.15rem,3vw,1.6rem);margin-bottom:1.5rem;scroll-margin-top:90px}
.va-panel.editing{border-color:var(--gold);box-shadow:0 0 0 .2rem rgba(201,169,110,.12)}
.va-ph{display:flex;justify-content:space-between;align-items:center;gap:1rem;margin-bottom:1.25rem;flex-wrap:wrap}
.va-ph h2{display:flex;align-items:center;gap:.6rem;font-size:.75rem;letter-spacing:.2em;text-transform:uppercase;color:var(--gold);margin:0}
.va-ph .sub{color:var(--muted);font-size:.85rem}
.va-split{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(0,1fr);gap:1.75rem;align-items:start}

/* fields */
.cf-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:.85rem}
.cf-f{grid-column:span 6;position:relative}.cf-f.h{grid-column:span 3}
.cf-f input,.cf-f textarea{width:100%;background:#0b0d12;border:1px solid var(--line);border-radius:.8rem;color:#fff;padding:1.45rem 1rem .45rem;font-size:.95rem;transition:.25s}
.cf-f input{height:58px}.cf-f textarea{min-height:220px;resize:vertical;padding-top:1.8rem;line-height:1.7}
.cf-f label{position:absolute;left:1rem;top:.62rem;font-size:.66rem;letter-spacing:.1em;text-transform:uppercase;color:var(--gold);pointer-events:none}
.cf-f input:focus,.cf-f textarea:focus{outline:0;border-color:var(--gold);box-shadow:0 0 0 .2rem rgba(201,169,110,.18)}
.cf-f input::placeholder,.cf-f textarea::placeholder{color:#4d5362}
.cf-pre{position:absolute;left:1rem;bottom:.45rem;font-size:.95rem;color:#626878;pointer-events:none;display:none}
.cf-f.slug input{padding-left:1rem}
.cf-note{font-size:.76rem;color:#626878;margin:.4rem .15rem 0}
.cf-count{position:absolute;right:.9rem;bottom:.6rem;font-size:.72rem;color:#626878;pointer-events:none}

.btn-g{display:inline-flex;align-items:center;justify-content:center;gap:.5rem;height:50px;padding:0 1.8rem;border:0;border-radius:99px;background:var(--gold);color:#0b0d12;font-weight:700;cursor:pointer;transition:.25s;text-decoration:none}
.btn-g:hover:not(:disabled){background:var(--gold-2);transform:translateY(-2px);box-shadow:0 10px 26px rgba(201,169,110,.25);color:#0b0d12}.btn-g:disabled{opacity:.75;cursor:wait}
.btn-o{display:inline-flex;align-items:center;justify-content:center;gap:.5rem;height:50px;padding:0 1.4rem;border:1px solid #2f3442;border-radius:99px;color:#d6d8de;background:none;font-weight:600;cursor:pointer;text-decoration:none;transition:.25s}
.btn-o:hover{border-color:var(--gold);color:var(--gold)}
.acts{display:flex;flex-wrap:wrap;gap:.7rem;margin-top:1rem}

/* banner live preview */
.bp{position:sticky;top:90px}
.bp-card{position:relative;display:block;height:190px;border-radius:1rem;overflow:hidden;background:#0f1218;border:1px solid var(--line)}
.bp-card img{width:100%;height:100%;object-fit:cover;filter:brightness(.62);display:none}
.bp-card.ok img{display:block}
.bp-card .ph{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:.4rem;color:#626878;font-size:.82rem;text-align:center;padding:1rem}
.bp-card.ok .ph{display:none}.bp-card .ph i{font-size:1.8rem;color:var(--gold)}
.bp-card .tt{position:absolute;left:1.25rem;bottom:1rem;font:1.5rem Georgia,serif;color:#fff;text-shadow:0 2px 12px rgba(0,0,0,.5);max-width:85%}
.bp-hint{font-size:.76rem;color:#626878;margin:.7rem .2rem 0;text-align:center}

/* lists */
.bl{display:grid;gap:.85rem}
.bi-row{display:grid;grid-template-columns:150px minmax(0,1fr) auto;gap:1.1rem;align-items:center;padding:.8rem;background:#0f1218;border:1px solid var(--line);border-radius:.9rem;transition:.25s}
.bi-row:hover{border-color:#343a4a}
.bi-row.off{opacity:.62}
.bi-img{width:150px;aspect-ratio:16/7;border-radius:.6rem;overflow:hidden;background:#0b0d12;border:1px solid var(--line);display:grid;place-items:center;color:#4d5362}
.bi-img img{width:100%;height:100%;object-fit:cover}
.bi-t{color:#fff;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.bi-s{color:var(--muted);font-size:.78rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;display:block;margin-top:.2rem}
.bi-act{display:flex;align-items:center;gap:.6rem}
.pill{display:inline-flex;align-items:center;gap:.4rem;height:26px;padding:0 .75rem;border-radius:99px;font-size:.72rem;font-weight:600;white-space:nowrap}
.pill:before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
.pill.green{background:rgba(111,207,151,.12);color:#6fcf97}.pill.grey{background:rgba(141,147,161,.14);color:#aab0bd}
.sw{position:relative;width:46px;height:26px;border-radius:99px;border:1px solid #343a4a;background:#1b1f29;cursor:pointer;transition:.25s;padding:0}
.sw:after{content:"";position:absolute;left:3px;top:3px;width:18px;height:18px;border-radius:50%;background:#8d93a1;transition:.25s}
.sw.on{background:var(--gold);border-color:var(--gold)}.sw.on:after{left:23px;background:#0b0d12}.sw:hover{border-color:var(--gold)}
.ib{width:38px;height:38px;border-radius:50%;border:1px solid var(--line);background:none;color:#b7bcc8;display:inline-grid;place-items:center;text-decoration:none;cursor:pointer;transition:.25s}
.ib:hover{border-color:var(--gold);color:var(--gold);transform:translateY(-2px)}.ib.del:hover{border-color:#eb6a6a;color:#eb6a6a}

.pg-row{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:.9rem 1rem;background:#0f1218;border:1px solid var(--line);border-radius:.9rem;transition:.25s}
.pg-row:hover{border-color:#343a4a}.pg-row.cur{border-color:var(--gold);background:rgba(201,169,110,.06)}
.pg-t{color:#fff;font-weight:600}.pg-s{display:block;color:var(--muted);font-size:.78rem;margin-top:.15rem}
.pg-act{display:flex;gap:.4rem;flex:none}
.va-none{text-align:center;color:var(--muted);padding:2rem 0;font-size:.9rem}.va-none i{display:block;font-size:1.8rem;color:var(--gold);margin-bottom:.4rem}
.va-sep{height:1px;background:var(--line);margin:1.75rem 0 1.4rem}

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

@media(max-width:900px){.va-split{grid-template-columns:1fr}.bp{position:static}}
@media(max-width:640px){.bi-row{grid-template-columns:96px minmax(0,1fr)}.bi-img{width:96px}.bi-act{grid-column:1/-1;justify-content:flex-end}.cf-f.h{grid-column:span 6}}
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
    <div><span class="va-eyebrow">Content</span><h1>Banners and <em>pages</em>.</h1></div>
    <div class="va-jump"><a href="#banners"><i class="bi bi-image"></i> Banners</a><a href="#pages"><i class="bi bi-file-text"></i> Pages</a></div>
  </div>

  <?php if ($flash): ?><div class="va-flash <?=e($flashType)?>" role="status"><i class="bi bi-<?=$flashType === 'good' ? 'check-circle' : 'exclamation-circle'?> fs-5"></i><span><?=e($flash)?></span></div><?php endif; ?>

  <!-- BANNERS -->
  <section class="va-panel rv" id="banners">
    <div class="va-ph"><h2><i class="bi bi-image"></i>Homepage banners</h2><span class="sub"><?=$live?> live of <?=count($bs)?></span></div>
    <?php if ($errB): ?><div class="va-flash bad" role="alert"><i class="bi bi-exclamation-circle fs-5"></i><span><?=e($errB)?></span></div><?php endif; ?>
    <form method="post" id="bform" novalidate>
      <input type="hidden" name="action" value="banner_add">
      <div class="va-split">
        <div>
          <div class="cf-grid">
            <div class="cf-f"><input name="b_title" id="b_title" placeholder="e.g. Summer sale: up to 30% off" value="<?=e($bp['b_title'] ?? '')?>" maxlength="120" required><label for="b_title">Title</label></div>
            <div class="cf-f"><input name="b_img" id="b_img" placeholder="https://... or uploads/banner.jpg" value="<?=e($bp['b_img'] ?? '')?>" required><label for="b_img">Image URL</label></div>
            <div class="cf-f"><input name="b_link" id="b_link" placeholder="shop.php?sec=1 or https://..." value="<?=e($bp['b_link'] ?? '')?>"><label for="b_link">Link (optional)</label>
              <div class="cf-note">Where the banner goes when clicked. Empty jumps to New arrivals.</div></div>
          </div>
          <div class="acts"><button class="btn-g" id="bsave"><i class="bi bi-plus-lg"></i><span>Add banner</span></button></div>
        </div>
        <div class="bp"><div class="bp-card" id="bpc"><img id="bpi" alt=""><div class="ph"><i class="bi bi-image"></i><span id="bph">Paste an image URL to preview</span></div><span class="tt" id="bpt"></span></div>
          <p class="bp-hint">Live preview. The homepage shows banners in two columns at about 190px tall.</p></div>
      </div>
    </form>

    <div class="va-sep"></div>
    <div class="bl">
      <?php foreach ($bs as $b): ?>
        <div class="bi-row<?=$b['is_active'] ? '' : ' off'?>">
          <div class="bi-img"><img src="<?=e($b['image_url'])?>" alt="" loading="lazy" onerror="this.replaceWith(Object.assign(document.createElement('i'),{className:'bi bi-image-alt'}))"></div>
          <div><div class="bi-t"><?=e($b['title'])?></div><span class="bi-s"><i class="bi bi-link-45deg"></i> <?=e($b['link_url'] ?: 'Jumps to New arrivals')?></span></div>
          <div class="bi-act">
            <span class="pill <?=$b['is_active'] ? 'green' : 'grey'?>"><?=$b['is_active'] ? 'Live' : 'Hidden'?></span>
            <form method="post"><input type="hidden" name="action" value="banner_toggle"><input type="hidden" name="id" value="<?=$b['banner_id']?>">
              <button class="sw<?=$b['is_active'] ? ' on' : ''?>" role="switch" aria-checked="<?=$b['is_active'] ? 'true' : 'false'?>" aria-label="<?=$b['is_active'] ? 'Hide' : 'Show'?> <?=e($b['title'])?>"></button></form>
            <button type="button" class="ib del" data-a="banner_delete" data-id="<?=$b['banner_id']?>" data-name="<?=e($b['title'])?>" aria-label="Delete <?=e($b['title'])?>"><i class="bi bi-trash"></i></button>
          </div>
        </div>
      <?php endforeach; ?>
      <?php if (!$bs): ?><div class="va-none"><i class="bi bi-image"></i>No banners yet. Add one above and it appears on the homepage.</div><?php endif; ?>
    </div>
  </section>

  <!-- PAGES -->
  <section class="va-panel rv<?=$pId ? ' editing' : ''?>" id="pages">
    <div class="va-ph"><h2><i class="bi bi-<?=$pId ? 'pencil-square' : 'file-earmark-plus'?>"></i><?=$pId ? 'Edit page' : 'New page'?></h2>
      <?php if ($pId): ?><a class="btn-o" style="height:40px" href="cms.php#pages"><i class="bi bi-x-lg"></i> Cancel</a><?php endif; ?></div>
    <?php if ($errP): ?><div class="va-flash bad" role="alert"><i class="bi bi-exclamation-circle fs-5"></i><span><?=e($errP)?></span></div><?php endif; ?>
    <form method="post" id="pform" novalidate>
      <input type="hidden" name="action" value="page_save"><input type="hidden" name="page_id" value="<?=$pId?>">
      <div class="cf-grid">
        <div class="cf-f h"><input name="title" id="p_title" placeholder="e.g. Return Policy" value="<?=e($pTitle)?>" maxlength="150" required><label for="p_title">Title</label></div>
        <div class="cf-f h slug"><input name="slug" id="p_slug" placeholder="return-policy" value="<?=e($pSlug)?>" maxlength="60" required><label for="p_slug">Page address</label></div>
        <div class="cf-f"><div class="cf-note" id="purl" style="margin:0 .15rem .5rem">Address: <b style="color:#d6d8de" id="purlv">page.php?s=<?=e($pSlug ?: '...')?></b></div></div>
        <div class="cf-f"><textarea name="body" id="p_body" placeholder="Write the page content here. Line breaks are kept."><?=e($pBody)?></textarea><label for="p_body">Content</label><span class="cf-count" id="pcount">0 characters</span></div>
      </div>
      <div class="acts"><button class="btn-g" id="psave"><i class="bi bi-save"></i><span><?=$pId ? 'Save changes' : 'Create page'?></span></button>
        <?php if ($pId && $pSlug): ?><a class="btn-o" href="../page.php?s=<?=e($pSlug)?>" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> View page</a><?php endif; ?></div>
    </form>

    <div class="va-sep"></div>
    <div class="va-ph" style="margin-bottom:.9rem"><h2><i class="bi bi-files"></i>All pages</h2><span class="sub"><?=count($ps)?> page<?=count($ps) === 1 ? '' : 's'?>, linked in the site footer</span></div>
    <div class="bl">
      <?php foreach ($ps as $p): ?>
        <div class="pg-row<?=$pId === (int)$p['page_id'] ? ' cur' : ''?>">
          <div><span class="pg-t"><?=e($p['title'])?></span><span class="pg-s">/<?=e($p['slug'])?> &middot; <?=number_format((int)$p['len'])?> characters</span></div>
          <div class="pg-act">
            <a class="ib" href="../page.php?s=<?=e($p['slug'])?>" target="_blank" rel="noopener" aria-label="View <?=e($p['title'])?>" title="View"><i class="bi bi-box-arrow-up-right"></i></a>
            <a class="ib" href="?pe=<?=$p['page_id']?>#pages" aria-label="Edit <?=e($p['title'])?>" title="Edit"><i class="bi bi-pencil"></i></a>
            <button type="button" class="ib del" data-a="page_delete" data-id="<?=$p['page_id']?>" data-name="<?=e($p['title'])?>" aria-label="Delete <?=e($p['title'])?>" title="Delete"><i class="bi bi-trash"></i></button>
          </div>
        </div>
      <?php endforeach; ?>
      <?php if (!$ps): ?><div class="va-none"><i class="bi bi-file-earmark-text"></i>No pages yet. Create your first one above.</div><?php endif; ?>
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

  // banner live preview
  var bt = $('b_title'), bi = $('b_img'), card = $('bpc'), img = $('bpi'), t0;
  function prevB() {
    $('bpt').textContent = bt.value;
    var u = bi.value.trim(); if (!u) { card.classList.remove('ok'); $('bph').textContent = 'Paste an image URL to preview'; return; }
    clearTimeout(t0); t0 = setTimeout(function () { img.src = /^https?:\/\//i.test(u) ? u : '../' + u.replace(/^\//, ''); }, 350);
  }
  img.onload = function () { card.classList.add('ok'); };
  img.onerror = function () { card.classList.remove('ok'); $('bph').textContent = 'That image could not be loaded'; };
  bt.oninput = prevB; bi.oninput = prevB; prevB();
  $('bform').addEventListener('submit', function (e) {
    var u = bi.value.trim();
    if (!bt.value.trim()) { e.preventDefault(); toast('Enter a banner title.'); return; }
    if (!/^(https?:\/\/\S+|(uploads\/|\/)[\w.\/%-]+)$/i.test(u)) { e.preventDefault(); toast('Enter a full image URL or a path like uploads/banner.jpg.'); return; }
    $('bsave').disabled = true; $('bsave').lastElementChild.textContent = 'Adding...';
  });

  // page editor: auto address, character count
  var pt = $('p_title'), ps = $('p_slug'), pb = $('p_body'), touched = <?=$pId ? 'true' : 'false'?>;
  function slugify(s) { return s.toLowerCase().replace(/[\s_]+/g, '-').replace(/[^a-z0-9-]/g, '').replace(/-+/g, '-').replace(/^-|-$/g, ''); }
  function url() { $('purlv').textContent = 'page.php?s=' + (slugify(ps.value) || '...'); }
  pt.addEventListener('input', function () { if (!touched) { ps.value = slugify(pt.value); } url(); });
  ps.addEventListener('input', function () { touched = true; url(); });
  function count() { $('pcount').textContent = pb.value.length.toLocaleString() + ' characters'; }
  pb.addEventListener('input', count); count(); url();
  $('pform').addEventListener('submit', function (e) {
    if (!pt.value.trim() || !slugify(ps.value)) { e.preventDefault(); toast('Enter a title and a page address.'); return; }
    ps.value = slugify(ps.value); $('psave').disabled = true; $('psave').lastElementChild.textContent = 'Saving...';
  });

  // delete dialog
  var dlg = $('dlg');
  document.querySelectorAll('.ib.del').forEach(function (b) { b.onclick = function () {
    var page = b.dataset.a === 'page_delete';
    if (typeof dlg.showModal !== 'function') {
      if (confirm('Delete "' + b.dataset.name + '"?')) { var f = document.createElement('form'); f.method = 'post'; f.innerHTML = '<input name="action" value="' + b.dataset.a + '"><input name="id" value="' + b.dataset.id + '">'; document.body.appendChild(f); f.submit(); }
      return;
    }
    $('dact').value = b.dataset.a; $('did').value = b.dataset.id; $('dname').textContent = b.dataset.name;
    $('dh').textContent = page ? 'Delete this page?' : 'Delete this banner?';
    $('dmsg').textContent = page ? 'will be removed and its footer link will disappear.' : 'will be removed from the homepage.';
    dlg.showModal(); }; });
  $('dno').onclick = function () { dlg.close(); };
  dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
})();
</script>
</body></html>