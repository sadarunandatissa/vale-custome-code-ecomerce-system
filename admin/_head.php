<?php
// Shared admin header. Pages include it after require_perm(...) and close with: </div></body></html>
// Optional: set $pageTitle before including to change the browser tab title.
$logo = '../uploads/' . rawurlencode('Vale_ Curated Silhouettes.png');
?>
<!doctype html><html lang="en" data-bs-theme="dark"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e(isset($pageTitle) ? $pageTitle . ' - VALE Admin' : 'VALE Admin')?></title>
<link rel="icon" href="<?=$logo?>">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
body{background:#0b0d12;color:#f2f1ec}
.va{--card:#12151c;--line:#232733;--muted:#8d93a1;--gold:#c9a96e;--gold-2:#dcbf86;max-width:1240px;margin:0 auto;padding:1.75rem 1rem 3rem;overflow-x:clip}
:root{--card:#12151c;--line:#232733;--muted:#8d93a1;--gold:#c9a96e;--gold-2:#dcbf86}

/* top bar */
.va-nav{position:sticky;top:0;z-index:50;display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;padding:.7rem 1.25rem;background:rgba(13,15,20,.92);backdrop-filter:blur(10px);border-bottom:1px solid var(--line)}
.va-brand{display:inline-flex;align-items:center;gap:.8rem;color:#fff;letter-spacing:.4em;font-weight:300;font-size:1.25rem;text-decoration:none}
.va-brand img{height:38px;width:auto;max-width:160px;object-fit:contain;display:block}
.va-brand small{letter-spacing:.2em;font-size:.62rem;color:var(--gold);text-transform:uppercase;padding-left:.8rem;border-left:1px solid var(--line)}
.va-links{display:flex;flex-wrap:wrap;align-items:center;gap:.25rem}
.va-links a{color:#b7bcc8!important;text-decoration:none;font-size:.85rem;padding:.45rem .8rem;border-radius:99px;margin:0!important;transition:.25s}
.va-links a:hover{color:#fff!important;background:#1b1f29}.va-links a i{color:var(--gold)}
.va-out{color:#8d93a1!important}.va-out:hover{color:#eb8a8a!important}
a:focus-visible,button:focus-visible{outline:2px solid var(--gold);outline-offset:2px}

/* shared look for pages that still use plain Bootstrap markup */
.va h4{font-family:Georgia,serif;font-size:1.5rem;letter-spacing:-.03em;color:#fff;margin:1.5rem 0 1rem}
.va h4 small{font-family:system-ui,sans-serif;letter-spacing:0;color:var(--muted)!important}
.va .text-muted{color:var(--muted)!important}
.va .bg-white,.va .card{background-color:var(--card)!important;color:#d6d8de}
.va .card{border:1px solid var(--line);border-radius:1rem}
.va .table{--bs-table-bg:var(--card);--bs-table-color:#d6d8de;--bs-table-border-color:var(--line);--bs-table-hover-bg:#161a23;border-radius:.9rem;overflow:hidden}
.va .table th{color:var(--gold);font-size:.7rem;letter-spacing:.12em;text-transform:uppercase;font-weight:600}
.va .form-control,.va .form-select{background-color:#0b0d12;border:1px solid var(--line);border-radius:.8rem;color:#fff;min-height:46px}
.va .form-control:focus,.va .form-select:focus{background-color:#0b0d12;color:#fff;border-color:var(--gold);box-shadow:0 0 0 .2rem rgba(201,169,110,.18)}
.va .form-control::placeholder{color:#4d5362}
.va .form-check-input:checked{background-color:var(--gold);border-color:var(--gold)}
.va .btn{border-radius:99px;font-weight:600;transition:.25s}
.va .btn-dark{background:var(--gold);border-color:var(--gold);color:#0b0d12}
.va .btn-dark:hover,.va .btn-dark:focus{background:var(--gold-2);border-color:var(--gold-2);color:#0b0d12}
.va .btn-outline-dark,.va .btn-outline-secondary{color:#d6d8de;border-color:#2f3442}
.va .btn-outline-dark:hover,.va .btn-outline-secondary:hover{background:transparent;border-color:var(--gold);color:var(--gold)}
.va .badge.bg-dark{background:rgba(201,169,110,.14)!important;color:var(--gold);font-weight:600}
.va .alert{border-radius:.85rem;border:1px solid #5a4a2c;background:#241d10;color:#e8c98a}
.va .alert-success{border-color:#2c5a3d;background:#10241a;color:#8ad9a8}
.va .alert-danger{border-color:#5a2c2c;background:#241010;color:#eb9a9a}
.va a.text-danger{color:#eb8a8a!important}

@media(max-width:640px){.va-brand img{height:32px}.va-brand small{display:none}}
</style></head><body>

<nav class="va-nav">
  <a class="va-brand" href="index.php" aria-label="VALE Admin home">
    <img src="<?=$logo?>" alt="VALE" onerror="this.replaceWith(document.createTextNode('VALE'))"><small>Admin</small>
  </a>
  <div class="va-links"><?php include '_links.php'; ?><a class="va-out" href="../logout.php" aria-label="Sign out"><i class="bi bi-box-arrow-right"></i></a></div>
</nav>

<div class="va">