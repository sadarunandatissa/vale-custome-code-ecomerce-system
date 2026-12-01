<?php
// If you see a blank page, uncomment the next line to show the PHP error:
// ini_set('display_errors', 1); error_reporting(E_ALL);
require '../includes/db.php'; require_perm('staff');
$perms = ['reports' => 'bar-chart', 'products' => 'box-seam', 'orders' => 'bag', 'promotions' => 'tag', 'content' => 'image', 'settings' => 'gear', 'staff' => 'people'];
$flash = $_SESSION['flash'] ?? ''; $flashType = $_SESSION['flash_type'] ?? 'good'; unset($_SESSION['flash'], $_SESSION['flash_type']);
$errS = ''; $errR = '';
function initial($n) { return preg_match('/^./us', $n, $m) ? strtoupper($m[0]) : '?'; }
function back($m, $t = 'good', $hash = '') { $_SESSION['flash'] = $m; $_SESSION['flash_type'] = $t; header('Location: staff.php' . $hash); exit; }

$roles = $pdo->query("SELECT * FROM roles WHERE role_name NOT IN ('customer','admin') ORDER BY role_name")->fetchAll();
$allroles = $pdo->query("SELECT * FROM roles WHERE role_name<>'customer' ORDER BY role_name")->fetchAll();
$canAssignAdmin = ($_SESSION['role'] ?? '') === 'admin';
if (!$canAssignAdmin) $allroles = array_values(array_filter($allroles, function ($role) { return $role['role_name'] !== 'admin'; }));
$editableIds = array_map('intval', array_column($roles, 'role_id')); $assignableIds = array_map('intval', array_column($allroles, 'role_id'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'role_add') {
        $n = strtolower(trim($_POST['new_role'] ?? ''));
        if (!preg_match('/^[a-z0-9][a-z0-9 _-]{1,29}$/', $n)) $errR = 'Role names use 2 to 30 letters, numbers, spaces or dashes.';
        else {
            $st = $pdo->prepare('INSERT IGNORE INTO roles(role_name) VALUES(?)'); $st->execute([$n]);
            if (!$st->rowCount()) $errR = 'A role called "' . $n . '" already exists.';
            else { audit($pdo, 'create role', 'role', $pdo->lastInsertId()); back('Role created. Tick its permissions below.', 'good', '#roles'); }
        }
    } elseif ($action === 'perms_save') {
        $rid = (int)($_POST['role_id'] ?? 0);
        if (!in_array($rid, $editableIds, true)) back('That role cannot be edited.', 'bad', '#roles');
        $pdo->prepare('DELETE FROM role_permissions WHERE role_id=?')->execute([$rid]);
        $ins = $pdo->prepare('INSERT INTO role_permissions VALUES(?,?)');
        foreach (array_unique((array)($_POST['p'] ?? [])) as $p) if (isset($perms[$p])) $ins->execute([$rid, $p]);
        audit($pdo, 'save permissions', 'role', $rid); back('Permissions saved.', 'good', '#roles');
    } elseif ($action === 'staff_add') {
        $n = trim($_POST['s_name'] ?? ''); $em = trim($_POST['s_email'] ?? ''); $pw = $_POST['s_pass'] ?? ''; $rl = (int)($_POST['s_role'] ?? 0);
        if ($n === '' || strlen($n) > 100) $errS = 'Enter the staff member\'s name.';
        elseif (!filter_var($em, FILTER_VALIDATE_EMAIL) || strlen($em) > 150) $errS = 'Enter a valid email address.';
        elseif (strlen($pw) < 8) $errS = 'The password needs at least 8 characters.';
        elseif (!in_array($rl, $assignableIds, true) && !(!$canAssignAdmin && $target['role_name'] === 'admin' && $rl === (int)$target['role_id'])) $errS = 'Choose a role.';
        else {
            try {
                $pdo->prepare('INSERT INTO users(name,email,password_hash,role_id) VALUES(?,?,?,?)')->execute([$n, $em, password_hash($pw, PASSWORD_DEFAULT), $rl]);
                audit($pdo, 'create staff', 'user', $pdo->lastInsertId()); back('Staff account created.', 'good', '#staff');
            } catch (PDOException $x) {
                $errS = $x->getCode() === '23000' ? 'An account with that email already exists.' : 'The account could not be created. Try again.';
            }
        }
    } elseif ($action === 'staff_update') {
        $id = (int)($_POST['staff_id'] ?? 0);
        $n = trim($_POST['s_name'] ?? ''); $em = trim($_POST['s_email'] ?? ''); $pw = $_POST['s_pass'] ?? ''; $rl = (int)($_POST['s_role'] ?? 0);
        $st = $pdo->prepare("SELECT u.user_id,u.role_id,r.role_name FROM users u JOIN roles r USING(role_id) WHERE u.user_id=? AND r.role_name<>'customer'");
        $st->execute([$id]); $target = $st->fetch();
        if (!$target) $errS = 'That staff account could not be found.';
        elseif ($n === '' || strlen($n) > 100) $errS = 'Enter the staff member\'s name.';
        elseif (!filter_var($em, FILTER_VALIDATE_EMAIL) || strlen($em) > 150) $errS = 'Enter a valid email address.';
        elseif ($pw !== '' && strlen($pw) < 8) $errS = 'The password needs at least 8 characters.';
        elseif (!in_array($rl, $assignableIds, true)) $errS = 'Choose a role.';
        elseif ($id === (int)$_SESSION['uid'] && $rl !== (int)$target['role_id']) $errS = 'You cannot change your own staff role.';
        elseif ($target['role_name'] === 'admin' && $rl !== (int)$target['role_id'] && (int)$pdo->query("SELECT COUNT(*) FROM users u JOIN roles r USING(role_id) WHERE r.role_name='admin' AND u.is_suspended=0")->fetchColumn() <= 1) $errS = 'At least one active administrator must remain.';
        else {
            try {
                if ($pw !== '') {
                    $pdo->prepare('UPDATE users SET name=?,email=?,password_hash=?,role_id=? WHERE user_id=?')
                        ->execute([$n, $em, password_hash($pw, PASSWORD_DEFAULT), $rl, $id]);
                } else {
                    $pdo->prepare('UPDATE users SET name=?,email=?,role_id=? WHERE user_id=?')
                        ->execute([$n, $em, $rl, $id]);
                }
                audit($pdo, 'update staff', 'user', $id); back('Staff account updated.', 'good', '#staff');
            } catch (PDOException $x) {
                $errS = $x->getCode() === '23000' ? 'An account with that email already exists.' : 'The account could not be updated. Try again.';
            }
        }
    } elseif ($action === 'staff_delete' || $action === 'staff_restore') {
        $id = (int)($_POST['staff_id'] ?? 0);
        $st = $pdo->prepare("SELECT u.user_id,u.is_suspended,r.role_name FROM users u JOIN roles r USING(role_id) WHERE u.user_id=? AND r.role_name<>'customer'");
        $st->execute([$id]); $target = $st->fetch();
        if (!$target) back('That staff account could not be found.', 'bad', '#staff');
        if ($id === (int)$_SESSION['uid']) back('You cannot deactivate your own account.', 'bad', '#staff');
        if ($action === 'staff_delete' && (int)$target['is_suspended']) back('That staff account is already deactivated.', 'bad', '#staff');
        if ($action === 'staff_restore' && !(int)$target['is_suspended']) back('That staff account is already active.', 'bad', '#staff');
        if ($action === 'staff_delete' && $target['role_name'] === 'admin' && (int)$pdo->query("SELECT COUNT(*) FROM users u JOIN roles r USING(role_id) WHERE r.role_name='admin' AND u.is_suspended=0")->fetchColumn() <= 1) {
            back('At least one active administrator must remain.', 'bad', '#staff');
        }
        $suspended = $action === 'staff_delete' ? 1 : 0;
        $pdo->prepare('UPDATE users SET is_suspended=? WHERE user_id=?')->execute([$suspended, $id]);
        audit($pdo, $action === 'staff_delete' ? 'deactivate staff' : 'restore staff', 'user', $id);
        back($action === 'staff_delete' ? 'Staff account deactivated. Sign-in is disabled and history is retained.' : 'Staff account restored.', 'good', '#staff');
    }
}

$staffEditId = $errS && ($_POST['action'] ?? '') === 'staff_update' ? (int)($_POST['staff_id'] ?? 0) : (int)($_GET['edit_staff'] ?? 0);
$staffForm = null;
if ($staffEditId) {
    $st = $pdo->prepare("SELECT u.user_id,u.name,u.email,u.role_id,r.role_name FROM users u JOIN roles r USING(role_id) WHERE u.user_id=? AND r.role_name<>'customer'");
    $st->execute([$staffEditId]); $staffForm = $st->fetch();
    if (!$staffForm && !$errS) $errS = 'That staff account could not be found.';
    if ($staffForm && !$canAssignAdmin && $staffForm['role_name'] === 'admin') $allroles[] = ['role_id' => $staffForm['role_id'], 'role_name' => 'admin'];
}
$staff = $pdo->query("SELECT u.user_id,u.name,u.email,u.is_suspended,u.role_id,r.role_name FROM users u JOIN roles r USING(role_id) WHERE r.role_name<>'customer' ORDER BY u.is_suspended, r.role_name, u.name")->fetchAll();
$logs = $pdo->query('SELECT l.*,u.name FROM audit_logs l JOIN users u USING(user_id) ORDER BY log_id DESC LIMIT 25')->fetchAll();
$have = [];
foreach ($pdo->query('SELECT role_id,permission FROM role_permissions')->fetchAll() as $rp) $have[(int)$rp['role_id']][] = $rp['permission'];
$sp = $errS ? $_POST : [];
$staffName = $sp['s_name'] ?? ($staffForm['name'] ?? '');
$staffEmail = $sp['s_email'] ?? ($staffForm['email'] ?? '');
$staffRole = (int)($sp['s_role'] ?? ($staffForm['role_id'] ?? 0));
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Staff - VALE Admin</title><link rel="icon" href="../uploads/Vale_%20Curated%20Silhouettes.png">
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
.va-sep{height:1px;background:var(--line);margin:1.75rem 0 1.4rem}

/* fields */
.cf-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:.85rem;align-items:start}
.cf-f{grid-column:span 6;position:relative}.cf-f.h{grid-column:span 3}
.cf-f input,.cf-f select{width:100%;height:58px;background:#0b0d12;border:1px solid var(--line);border-radius:.8rem;color:#fff;padding:1.45rem 1rem .45rem;font-size:.95rem;transition:.25s}
.cf-f select{appearance:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' fill='none' stroke='%23c9a96e' stroke-width='2'%3E%3Cpath d='M1 1.5l5 5 5-5'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 1rem center;padding-right:2.4rem}
.cf-f label{position:absolute;left:1rem;top:.62rem;font-size:.66rem;letter-spacing:.1em;text-transform:uppercase;color:var(--gold);pointer-events:none}
.cf-f input:focus,.cf-f select:focus{outline:0;border-color:var(--gold);box-shadow:0 0 0 .2rem rgba(201,169,110,.18)}
.cf-f input::placeholder{color:#4d5362}
.cf-note{font-size:.76rem;color:#626878;margin:.4rem .15rem 0}
.cf-act{grid-column:span 6;display:flex;gap:.7rem;flex-wrap:wrap}

.btn-g{display:inline-flex;align-items:center;justify-content:center;gap:.5rem;height:50px;padding:0 1.8rem;border:0;border-radius:99px;background:var(--gold);color:#0b0d12;font-weight:700;cursor:pointer;transition:.25s;text-decoration:none}
.btn-g:hover:not(:disabled){background:var(--gold-2);transform:translateY(-2px);box-shadow:0 10px 26px rgba(201,169,110,.25);color:#0b0d12}.btn-g:disabled{opacity:.75;cursor:wait}
.btn-g.sm{height:42px;padding:0 1.3rem;font-size:.9rem}
.btn-o{display:inline-flex;align-items:center;justify-content:center;gap:.5rem;height:50px;padding:0 1.4rem;border:1px solid #2f3442;border-radius:99px;color:#d6d8de;background:none;font-weight:600;cursor:pointer;text-decoration:none;transition:.25s}
.btn-o:hover{border-color:var(--gold);color:var(--gold)}

/* lists */
.bl{display:grid;gap:.85rem}
.row-i{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:.8rem 1rem;background:#0f1218;border:1px solid var(--line);border-radius:.9rem;transition:.25s}
.row-i:hover{border-color:#343a4a}
.who{display:flex;align-items:center;gap:.9rem;min-width:0}
.av{flex:none;width:40px;height:40px;border-radius:50%;display:grid;place-items:center;background:rgba(201,169,110,.12);color:var(--gold);font-family:Georgia,serif;font-size:1.1rem}
.r-t{color:#fff;font-weight:600;display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.r-s{display:block;color:var(--muted);font-size:.78rem;margin-top:.15rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.pill{display:inline-flex;align-items:center;gap:.4rem;height:26px;padding:0 .75rem;border-radius:99px;font-size:.72rem;font-weight:600;white-space:nowrap}
.pill:before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
.pill.gold{background:rgba(201,169,110,.14);color:var(--gold)}.pill.grey{background:rgba(141,147,161,.14);color:#aab0bd}.pill.red{background:rgba(235,106,106,.12);color:#eb8a8a}
.staff-actions{display:flex;align-items:center;gap:.45rem;flex-wrap:wrap}.staff-actions form{margin:0}
.staff-actions .btn-o{height:38px;padding:0 .9rem;font-size:.8rem}.staff-actions .btn-o.danger{color:#eb8a8a;border-color:#5a2c2c}.staff-actions .btn-o.danger:hover{color:#fff;background:#5a2c2c}
.va-none{text-align:center;color:var(--muted);padding:2rem 0;font-size:.9rem}.va-none i{display:block;font-size:1.8rem;color:var(--gold);margin-bottom:.4rem}

/* role cards and permission chips */
.rc{padding:1.1rem 1.15rem;background:#0f1218;border:1px solid var(--line);border-radius:.9rem}
.rc-h{display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap;margin-bottom:.9rem}
.rc-h b{color:#fff;font-size:1rem}.rc-h .cnt{color:var(--muted);font-size:.78rem}
.chips{display:flex;flex-wrap:wrap;gap:.5rem}
.chip{position:relative;cursor:pointer}
.chip input{position:absolute;opacity:0;inset:0;margin:0;cursor:pointer}
.chip span{display:inline-flex;align-items:center;gap:.45rem;height:38px;padding:0 1rem;border:1px solid #2f3442;border-radius:99px;color:#aab0bd;font-size:.85rem;transition:.25s}
.chip span i{color:#626878;transition:.25s}
.chip:hover span{border-color:#4a5164}
.chip input:checked+span{background:rgba(201,169,110,.14);border-color:var(--gold);color:#fff}.chip input:checked+span i{color:var(--gold)}
.chip input:focus-visible+span{box-shadow:0 0 0 .2rem rgba(201,169,110,.3)}
.rc-f{display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;margin-top:1rem}
.newrole{display:flex;gap:.7rem;flex-wrap:wrap;align-items:flex-start}
.newrole .cf-f{flex:1 1 260px;max-width:340px}

/* audit table */
.lg{overflow-x:auto;border:1px solid var(--line);border-radius:.9rem}
.lg table{width:100%;border-collapse:collapse;font-size:.85rem;min-width:560px}
.lg th{padding:.7rem 1rem;text-align:left;font-size:.66rem;letter-spacing:.14em;text-transform:uppercase;color:var(--gold);font-weight:600;background:#0f1218;border-bottom:1px solid var(--line)}
.lg td{padding:.7rem 1rem;color:#d6d8de;border-bottom:1px solid var(--line);white-space:nowrap}
.lg tr:last-child td{border-bottom:0}.lg td.m{color:var(--muted)}

.toast{position:fixed;left:50%;bottom:1.5rem;z-index:1060;padding:.7rem 1.2rem;background:#1b1f29;border:1px solid #343a4a;border-radius:99px;color:#d6d8de;font-size:.88rem;transform:translate(-50%,30px);opacity:0;pointer-events:none;transition:.3s}
.toast.show{transform:translate(-50%,0);opacity:1}

@media(max-width:640px){.cf-f.h{grid-column:span 6}.row-i{flex-wrap:wrap}}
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
    <div><span class="va-eyebrow">Staff</span><h1>People, roles and <em>activity</em>.</h1></div>
    <div class="va-jump"><a href="#staff"><i class="bi bi-people"></i> Accounts</a><a href="#roles"><i class="bi bi-shield-check"></i> Roles</a><a href="#audit"><i class="bi bi-clock-history"></i> Audit log</a></div>
  </div>

  <?php if ($flash): ?><div class="va-flash <?=e($flashType)?>" role="status"><i class="bi bi-<?=$flashType === 'good' ? 'check-circle' : 'exclamation-circle'?> fs-5"></i><span><?=e($flash)?></span></div><?php endif; ?>

  <!-- ACCOUNTS -->
  <section class="va-panel rv" id="staff">
    <div class="va-ph"><h2><i class="bi bi-people"></i>Staff accounts</h2><span class="sub"><?=count($staff)?> account<?=count($staff) === 1 ? '' : 's'?></span></div>
    <?php if ($errS): ?><div class="va-flash bad" role="alert"><i class="bi bi-exclamation-circle fs-5"></i><span><?=e($errS)?></span></div><?php endif; ?>
    <?php if ($staffForm): ?><div class="va-ph"><h2><i class="bi bi-pencil-square"></i>Edit staff account</h2><a class="btn-o" style="height:40px" href="staff.php#staff"><i class="bi bi-x-lg"></i> Cancel</a></div><?php endif; ?>
    <form method="post" id="sform" novalidate>
      <input type="hidden" name="action" value="<?=$staffForm ? 'staff_update' : 'staff_add'?>">
      <?php if ($staffForm): ?><input type="hidden" name="staff_id" value="<?=(int)$staffForm['user_id']?>"><?php endif; ?>
      <div class="cf-grid">
        <div class="cf-f h"><input name="s_name" id="s_name" placeholder="Full name" value="<?=e($staffName)?>" maxlength="100" autocomplete="off" required><label for="s_name">Name</label></div>
        <div class="cf-f h"><input name="s_email" id="s_email" type="email" placeholder="name@example.com" value="<?=e($staffEmail)?>" maxlength="150" autocomplete="off" required><label for="s_email">Email</label></div>
        <div class="cf-f h"><input name="s_pass" id="s_pass" type="password" placeholder="<?=$staffForm ? 'Leave blank to keep current password' : 'At least 8 characters'?>" autocomplete="new-password"<?=$staffForm ? '' : ' required'?>><label for="s_pass"><?=$staffForm ? 'New password (optional)' : 'Password'?></label></div>
        <div class="cf-f h"><select name="s_role" id="s_role" required><?php foreach ($allroles as $r): ?><option value="<?=(int)$r['role_id']?>"<?=($staffRole === (int)$r['role_id']) ? ' selected' : ''?>><?=e($r['role_name'])?></option><?php endforeach; ?></select><label for="s_role">Role</label></div>
        <div class="cf-act"><button class="btn-g" id="ssave"><i class="bi bi-<?=$staffForm ? 'save' : 'person-plus'?>"></i><span><?=$staffForm ? 'Save changes' : 'Add staff'?></span></button></div>
      </div>
    </form>

    <div class="va-sep"></div>
    <p class="cf-note">Deactivated accounts cannot sign in. Their order and audit history is retained.</p>
    <div class="bl">
      <?php foreach ($staff as $s): ?>
        <div class="row-i">
          <div class="who"><span class="av" aria-hidden="true"><?=e(initial($s['name']))?></span><div style="min-width:0"><span class="r-t"><?=e($s['name'])?></span><span class="r-s"><?=e($s['email'])?></span></div></div>
          <span class="pill <?=$s['role_name'] === 'admin' ? 'gold' : 'grey'?>"><?=e($s['role_name'])?></span>
          <span class="pill <?=$s['is_suspended'] ? 'red' : 'grey'?>"><?=$s['is_suspended'] ? 'Deactivated' : 'Active'?></span>
          <div class="staff-actions">
            <a class="btn-o" href="?edit_staff=<?=(int)$s['user_id']?>#staff"><i class="bi bi-pencil"></i> Edit</a>
            <form method="post" onsubmit="return confirm('<?=$s['is_suspended'] ? 'Restore' : 'Deactivate'?> this staff account?<?=$s['is_suspended'] ? '' : ' Sign-in will be disabled; order and audit history will be retained.'?>')">
              <input type="hidden" name="action" value="<?=$s['is_suspended'] ? 'staff_restore' : 'staff_delete'?>">
              <input type="hidden" name="staff_id" value="<?=(int)$s['user_id']?>">
              <button class="btn-o <?=$s['is_suspended'] ? '' : 'danger'?>" type="submit"><i class="bi bi-<?=$s['is_suspended'] ? 'arrow-counterclockwise' : 'person-x'?>"></i> <?=$s['is_suspended'] ? 'Restore' : 'Deactivate'?></button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
      <?php if (!$staff): ?><div class="va-none"><i class="bi bi-people"></i>No staff yet. Add the first account above.</div><?php endif; ?>
    </div>
  </section>

  <!-- ROLES -->
  <section class="va-panel rv" id="roles">
    <div class="va-ph"><h2><i class="bi bi-shield-check"></i>Role permissions</h2><span class="sub">Admin always has everything</span></div>
    <div class="bl">
      <?php foreach ($roles as $r): $rid = (int)$r['role_id']; $mine = $have[$rid] ?? []; ?>
        <form method="post" class="rc">
          <input type="hidden" name="action" value="perms_save"><input type="hidden" name="role_id" value="<?=$rid?>">
          <div class="rc-h"><b><?=e($r['role_name'])?></b><span class="cnt"><span class="n"><?=count(array_intersect($mine, array_keys($perms)))?></span> of <?=count($perms)?> allowed</span></div>
          <div class="chips">
            <?php foreach ($perms as $p => $ic): ?><label class="chip"><input type="checkbox" name="p[]" value="<?=e($p)?>"<?=in_array($p, $mine, true) ? ' checked' : ''?>><span><i class="bi bi-<?=$ic?>"></i><?=e($p)?></span></label><?php endforeach; ?>
          </div>
          <div class="rc-f"><button class="btn-g sm"><i class="bi bi-save"></i><span>Save permissions</span></button></div>
        </form>
      <?php endforeach; ?>
      <?php if (!$roles): ?><div class="va-none"><i class="bi bi-shield-check"></i>No custom roles yet. Create one below.</div><?php endif; ?>
    </div>

    <div class="va-sep"></div>
    <?php if ($errR): ?><div class="va-flash bad" role="alert"><i class="bi bi-exclamation-circle fs-5"></i><span><?=e($errR)?></span></div><?php endif; ?>
    <form method="post" id="rform" class="newrole" novalidate>
      <input type="hidden" name="action" value="role_add">
      <div class="cf-f"><input name="new_role" id="new_role" placeholder="e.g. support" value="<?=e($errR ? ($_POST['new_role'] ?? '') : '')?>" maxlength="30" required><label for="new_role">New role</label></div>
      <button class="btn-o" id="rsave"><i class="bi bi-plus-lg"></i><span>Create role</span></button>
    </form>
  </section>

  <!-- AUDIT -->
  <section class="va-panel rv" id="audit">
    <div class="va-ph"><h2><i class="bi bi-clock-history"></i>Audit log</h2><span class="sub">Latest <?=count($logs)?></span></div>
    <?php if ($logs): ?>
      <div class="lg"><table>
        <thead><tr><th>When</th><th>Who</th><th>Action</th><th>Item</th></tr></thead>
        <tbody><?php foreach ($logs as $l): ?><tr><td class="m"><?=e($l['logged_at'])?></td><td><?=e($l['name'])?></td><td><?=e($l['action'])?></td><td class="m"><?=e($l['entity'] . ' #' . $l['entity_id'])?></td></tr><?php endforeach; ?></tbody>
      </table></div>
    <?php else: ?><div class="va-none"><i class="bi bi-clock-history"></i>Nothing logged yet. Changes by staff will show here.</div><?php endif; ?>
  </section>
</div>

<div class="toast" id="toast" role="status"></div>

<script>
(function () {
  var $ = function (id) { return document.getElementById(id); };
  var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (es) {
    es.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
  }, {threshold: 0.05}) : null;
  document.querySelectorAll('.rv').forEach(function (el) { io ? io.observe(el) : el.classList.add('in'); });
  var tT; function toast(m) { var t = $('toast'); t.textContent = m; t.classList.add('show'); clearTimeout(tT); tT = setTimeout(function () { t.classList.remove('show'); }, 2400); }
  function busy(btn, txt) { btn.disabled = true; btn.lastElementChild.textContent = txt; }

  // add staff: same rules as the server
  $('sform').addEventListener('submit', function (e) {
    var em = $('s_email').value.trim();
    if (!$('s_name').value.trim()) { e.preventDefault(); toast('Enter the staff member\'s name.'); return; }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(em) || em.length > 150) { e.preventDefault(); toast('Enter a valid email address.'); return; }
    var editing = !!$('sform').querySelector('[name=staff_id]'), pw = $('s_pass').value;
    if ((!editing || pw !== '') && pw.length < 8) { e.preventDefault(); toast('The password needs at least 8 characters.'); return; }
    busy($('ssave'), editing ? 'Saving...' : 'Adding...');
  });

  // new role
  $('rform').addEventListener('submit', function (e) {
    if (!/^[a-z0-9][a-z0-9 _-]{1,29}$/i.test($('new_role').value.trim())) { e.preventDefault(); toast('Use 2 to 30 letters, numbers, spaces or dashes.'); return; }
    busy($('rsave'), 'Creating...');
  });

  // permission cards: live count, save feedback
  document.querySelectorAll('.rc').forEach(function (f) {
    var n = f.querySelector('.n');
    f.addEventListener('change', function () { n.textContent = f.querySelectorAll('input[type=checkbox]:checked').length; });
    f.addEventListener('submit', function () { busy(f.querySelector('button'), 'Saving...'); });
  });
})();
</script>
</body></html>