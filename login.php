<?php
require_once 'includes/db.php';
$err = '';
$emailVal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailVal = trim($_POST['email'] ?? '');
    $s = $pdo->prepare('SELECT u.*, r.role_name FROM users u JOIN roles r USING(role_id) WHERE email=?');
    $s->execute([$emailVal]);
    $u = $s->fetch();

    if ($u && !$u['is_suspended'] && $u['password_hash'] && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['uid']  = $u['user_id'];
        $_SESSION['role'] = $u['role_name'];
        header('Location: ' . ($u['role_name'] == 'customer' ? 'index.php' : ($u['role_name'] == 'admin' ? 'admin/index.php' : 'admin/orders.php')));
        exit;
    }
    $err = 'Invalid credentials or suspended account.';
}
$art = $pdo->query('SELECT url FROM product_images ORDER BY image_id DESC LIMIT 1')->fetchColumn();
require 'includes/header.php';
?>
<style>
body{background:#0b0d12}
.vl{--card:#12151c;--line:#232733;--ink:#f2f1ec;--muted:#8d93a1;--gold:#c9a96e;--gold-2:#dcbf86;color:var(--ink);overflow-x:clip}
.vl a{transition:color .25s,background .25s,border-color .25s,transform .25s}
.js .rv{opacity:0;transform:translateY(24px);transition:opacity .7s ease,transform .7s ease;transition-delay:var(--d,0s)}
.js .rv.in{opacity:1;transform:none}
.vl-eyebrow{font-size:.72rem;letter-spacing:.22em;text-transform:uppercase;color:var(--gold)}

/* split card */
.vl-wrap{position:relative;display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.05fr);max-width:1020px;margin:1rem auto 2rem;
 background:var(--card);border:1px solid var(--line);border-radius:1.5rem;overflow:hidden;isolation:isolate;box-shadow:0 30px 80px rgba(0,0,0,.45)}
.vl-glow{position:absolute;z-index:-1;width:460px;height:460px;border-radius:50%;filter:blur(90px);opacity:.22;background:radial-gradient(circle,var(--gold),transparent 65%);
 right:-140px;top:-170px;animation:vglow 9s ease-in-out infinite alternate;pointer-events:none}
@keyframes vglow{to{transform:translate(-40px,30px) scale(1.15)}}

/* left brand panel */
.vl-side{position:relative;display:flex;flex-direction:column;justify-content:space-between;gap:2rem;min-height:560px;padding:clamp(1.75rem,4vw,3rem);
 background:linear-gradient(160deg,#1a1e29,#0f1218);border-right:1px solid var(--line);overflow:hidden}
.vl-side img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:.28;transition:transform 1.2s ease}
.vl-wrap:hover .vl-side img{transform:scale(1.05)}
.vl-side:after{content:"";position:absolute;inset:0;background:linear-gradient(to top,rgba(11,13,18,.92),rgba(11,13,18,.35) 60%,rgba(11,13,18,.6))}
.vl-side>*{position:relative;z-index:2}
.vl-ring{position:absolute!important;z-index:1!important;border:1px dashed rgba(201,169,110,.35);border-radius:50%;width:78%;aspect-ratio:1;right:-30%;top:-12%;animation:vspin 40s linear infinite}
.vl-ring.b{width:52%;right:auto;left:-18%;top:auto;bottom:-14%;animation-direction:reverse}
@keyframes vspin{to{transform:rotate(360deg)}}
.vl-brand{color:#fff;font-size:1.8rem;letter-spacing:.4em;font-weight:300;text-decoration:none}
.vl-brand:hover{color:var(--gold)}
.vl-brand img{display:block;height:72px;width:auto;max-width:260px;object-fit:contain}
.vl-side h2{font-family:Georgia,serif;font-size:clamp(1.8rem,3.2vw,2.6rem);letter-spacing:-.04em;line-height:1.08;color:#fff;margin:0 0 .75rem}
.vl-side h2 em{font-style:italic;font-weight:400;color:var(--gold)}
.vl-side p{color:#b7bcc8;line-height:1.75;margin:0 0 1.5rem;max-width:340px}
.vl-perks{list-style:none;margin:0;padding:0;display:grid;gap:.75rem}
.vl-perks li{display:flex;align-items:center;gap:.8rem;color:#d6d8de;font-size:.92rem}
.vl-perks i{flex:none;width:36px;height:36px;border-radius:50%;display:grid;place-items:center;background:rgba(201,169,110,.14);border:1px solid rgba(201,169,110,.35);color:var(--gold)}

/* right form panel */
.vl-form{padding:clamp(1.75rem,5vw,3.5rem);display:flex;flex-direction:column;justify-content:center}
.vl-form h1{font-family:Georgia,serif;font-size:clamp(2.1rem,4.5vw,3rem);letter-spacing:-.045em;line-height:1.05;color:#fff;margin:.7rem 0 .6rem}
.vl-sub{color:var(--muted);line-height:1.7;margin:0 0 1.75rem}
.vl-alert{display:flex;gap:.75rem;align-items:center;margin-bottom:1.1rem;padding:.9rem 1.1rem;border:1px solid #5a2c2c;background:#241010;color:#eb9a9a;border-radius:.8rem;font-size:.92rem;animation:vshake .4s}
@keyframes vshake{25%{transform:translateX(-6px)}75%{transform:translateX(6px)}}

.vl-f{position:relative;margin-bottom:.85rem}
.vl-f>i{position:absolute;left:1.05rem;top:50%;transform:translateY(-50%);color:var(--muted);pointer-events:none;transition:.25s;z-index:1}
.vl-f input{width:100%;height:58px;background:#0b0d12;border:1px solid var(--line);border-radius:.85rem;color:#fff;padding:1.3rem 3rem .3rem 2.9rem;transition:.25s}
.vl-f label{position:absolute;left:2.9rem;top:50%;transform:translateY(-50%);color:#626878;font-size:.92rem;pointer-events:none;transition:.2s}
.vl-f input:focus,.vl-f input:not(:placeholder-shown){padding-top:1.4rem}
.vl-f input:focus+label,.vl-f input:not(:placeholder-shown)+label{top:.7rem;transform:none;font-size:.66rem;letter-spacing:.1em;text-transform:uppercase;color:var(--gold)}
.vl-f input:focus{outline:0;border-color:var(--gold);box-shadow:0 0 0 .2rem rgba(201,169,110,.18)}
.vl-f:focus-within>i{color:var(--gold)}
.vl-f input:-webkit-autofill{-webkit-text-fill-color:#fff;box-shadow:0 0 0 40px #0b0d12 inset}
.vl-eye{position:absolute;right:.5rem;top:50%;transform:translateY(-50%);width:42px;height:42px;border:0;border-radius:50%;background:none;color:var(--muted);cursor:pointer;display:grid;place-items:center}
.vl-eye:hover{color:var(--gold);background:#1b1f29}
.vl-caps{display:none;align-items:center;gap:.5rem;margin:-.2rem 0 .8rem;font-size:.8rem;color:#e8c98a}
.vl-caps.show{display:flex}

.vl-btn{width:100%;height:56px;margin-top:.5rem;border:0;border-radius:99px;background:var(--gold);color:#0b0d12;font-weight:700;display:flex;align-items:center;justify-content:center;gap:.6rem;cursor:pointer;transition:.25s}
.vl-btn:hover:not(:disabled){background:var(--gold-2);transform:translateY(-2px);box-shadow:0 10px 26px rgba(201,169,110,.25)}
.vl-btn:disabled{opacity:.8;cursor:wait}
.vl-spin{display:none;width:18px;height:18px;border:2px solid rgba(11,13,18,.3);border-top-color:#0b0d12;border-radius:50%;animation:vspin .7s linear infinite}
.vl-btn.load .vl-spin{display:block}.vl-btn.load .bi{display:none}

.vl-or{display:flex;align-items:center;gap:1rem;margin:1.5rem 0 1.1rem;color:#626878;font-size:.82rem}
.vl-or:before,.vl-or:after{content:"";flex:1;height:1px;background:var(--line)}
.vl-social{display:flex;flex-direction:column;gap:.6rem}
.vl-social .btn{height:50px;display:flex;align-items:center;justify-content:center;gap:.6rem;background:#0b0d12;border:1px solid var(--line);color:#fff;border-radius:99px}
.vl-social .btn:hover{border-color:var(--gold);color:var(--gold)}
.vl-social .g_id_signin,.vl-social #appleid-signin{max-width:100%;overflow:hidden;border-radius:99px}
.vl-social .small{color:#626878!important}

.vl-links{display:flex;flex-wrap:wrap;justify-content:space-between;gap:.5rem 1.5rem;margin-top:1.75rem;padding-top:1.25rem;border-top:1px solid var(--line);font-size:.9rem;color:var(--muted)}
.vl-links a,.vl-track a{color:var(--gold);text-decoration:none;border-bottom:1px solid transparent}
.vl-links a:hover,.vl-track a:hover{color:var(--gold-2);border-bottom-color:var(--gold-2)}
.vl-track{display:flex;align-items:center;gap:.5rem;margin-top:1rem;font-size:.85rem;color:#626878}

@media(max-width:860px){.vl-wrap{grid-template-columns:1fr}.vl-side{min-height:0;border-right:0;border-bottom:1px solid var(--line)}.vl-perks{display:none}.vl-side p{margin-bottom:0}}
@media(prefers-reduced-motion:reduce){.vl *,.vl *:before,.vl *:after{animation:none!important;transition:none!important}.js .rv{opacity:1;transform:none}}
</style>
<script>document.documentElement.classList.add('js')</script>

<div class="vl">
  <div class="vl-wrap rv">
    <span class="vl-glow"></span>

    <aside class="vl-side">
      <?php if ($art): ?><img src="<?= e($art) ?>" alt=""><?php endif; ?>
      <span class="vl-ring"></span><span class="vl-ring b"></span>
      <a class="vl-brand" href="index.php" aria-label="VALE home"><img src="uploads/Vale_%20Curated%20Silhouettes.png" alt="VALE"></a>
      <div>
        <h2>Make room for <em>your</em> style.</h2>
        <p>Curated silhouettes for the modern wardrobe, waiting in your account.</p>
        <ul class="vl-perks">
          <li><i class="bi bi-truck"></i>Track every order in one place</li>
          <li><i class="bi bi-heart"></i>Keep your wishlist across devices</li>
          <li><i class="bi bi-lightning-charge"></i>Check out faster next time</li>
        </ul>
      </div>
    </aside>

    <section class="vl-form">
      <span class="vl-eyebrow">Account</span>
      <h1>Welcome back.</h1>
      <p class="vl-sub">Sign in to see your orders, saved items and faster checkout.</p>

      <?php if ($err): ?>
        <div class="vl-alert" role="alert"><i class="bi bi-exclamation-circle fs-5"></i><span><?= e($err) ?></span></div>
      <?php endif; ?>

      <form method="post" id="vlform" novalidate>
        <div class="vl-f">
          <i class="bi bi-envelope"></i>
          <input id="vl-email" name="email" type="email" placeholder=" " value="<?= e($emailVal) ?>" autocomplete="email" required>
          <label for="vl-email">Email address</label>
        </div>
        <div class="vl-f">
          <i class="bi bi-lock"></i>
          <input id="vl-pass" name="password" type="password" placeholder=" " autocomplete="current-password" required>
          <label for="vl-pass">Password</label>
          <button type="button" class="vl-eye" id="vl-eye" aria-label="Show password"><i class="bi bi-eye"></i></button>
        </div>
        <div class="vl-caps" id="vl-caps"><i class="bi bi-capslock"></i> Caps Lock is on</div>

        <button type="submit" class="vl-btn" id="vl-btn"><i class="bi bi-box-arrow-in-right"></i><span class="vl-spin"></span><span id="vl-bl">Sign in</span></button>
      </form>

      <div class="vl-or">or continue with</div>
      <div class="vl-social"><?php include 'includes/social.php'; ?></div>

      <div class="vl-links">
        <span>New to VALE? <a href="register.php">Create an account</a></span>
        <span>In a hurry? <a href="checkout.php">Guest checkout</a></span>
      </div>
      <div class="vl-track"><i class="bi bi-info-circle"></i><span>Just checking an order? <a href="track.php">Track it without signing in</a>.</span></div>
    </section>
  </div>
</div>

<script>
(function () {
  var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (es) {
    es.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
  }, {threshold: 0.08}) : null;
  document.querySelectorAll('.rv').forEach(function (el) { io ? io.observe(el) : el.classList.add('in'); });

  var pass = document.getElementById('vl-pass'), eye = document.getElementById('vl-eye'), caps = document.getElementById('vl-caps');
  eye.onclick = function () {
    var show = pass.type === 'password'; pass.type = show ? 'text' : 'password';
    eye.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    eye.firstElementChild.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
  };
  function capsCheck(e) { if (e.getModifierState) caps.classList.toggle('show', e.getModifierState('CapsLock')); }
  pass.addEventListener('keydown', capsCheck); pass.addEventListener('keyup', capsCheck); pass.addEventListener('blur', function () { caps.classList.remove('show'); });

  var f = document.getElementById('vlform'), b = document.getElementById('vl-btn');
  f.addEventListener('submit', function (e) {
    if (!f.checkValidity()) { e.preventDefault(); f.reportValidity(); return; }
    b.classList.add('load'); b.disabled = true; document.getElementById('vl-bl').textContent = 'Signing in...';
  });
})();
</script>
<?php require 'includes/footer.php'; ?>