<?php
require_once 'includes/db.php';
$err = '';
$emailVal = '';

// choose where to go after signing in (only pages on this site)
$next = $_POST['next'] ?? $_GET['next'] ?? '';
if (!preg_match('~^[a-z0-9_-]+\.php(\?[\w=&%.-]*)?$~i', $next)) $next = '';

// light brute-force guard: 5 failed attempts per 10 minutes for this browser session
$now = time();
$_SESSION['login_fails'] = array_values(array_filter($_SESSION['login_fails'] ?? [], function ($t) use ($now) { return $t > $now - 600; }));
$locked = count($_SESSION['login_fails']) >= 5;
$wait = $locked ? max(1, (int)ceil(($_SESSION['login_fails'][0] + 600 - $now) / 60)) : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailVal = trim($_POST['email'] ?? '');
    if ($locked) {
        $err = 'Too many attempts. Please try again in about ' . $wait . ' minute' . ($wait === 1 ? '' : 's') . '.';
    } else {
        $s = $pdo->prepare('SELECT u.*, r.role_name FROM users u JOIN roles r USING(role_id) WHERE email=?');
        $s->execute([$emailVal]);
        $u = $s->fetch();

        if ($u && !$u['is_suspended'] && $u['password_hash'] && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
            session_regenerate_id(true);
            unset($_SESSION['login_fails']);
            $_SESSION['uid']  = $u['user_id'];
            $_SESSION['role'] = $u['role_name'];
            if ($u['role_name'] == 'customer') $to = $next ?: 'index.php';
            else $to = $u['role_name'] == 'admin' ? 'admin/index.php' : 'admin/orders.php';
            header('Location: ' . $to);
            exit;
        }
        $_SESSION['login_fails'][] = $now;
        $left = 5 - count($_SESSION['login_fails']);
        $err = 'Invalid credentials or suspended account.' . ($left > 0 && $left <= 2 ? ' ' . $left . ' attempt' . ($left === 1 ? '' : 's') . ' left.' : '');
    }
}
$art = $pdo->query('SELECT url FROM product_images ORDER BY image_id DESC LIMIT 1')->fetchColumn();
require 'includes/header.php';
?>
<style>
body{background:#0b0d12}
.vl{--card:#12151c;--line:#232733;--ink:#f2f1ec;--muted:#8d93a1;--gold:#c9a96e;--gold-2:#dcbf86;color:var(--ink);overflow-x:clip}
.vl a{transition:color .25s,background .25s,border-color .25s,transform .25s}
.js .rv{opacity:0;transform:translateY(26px);transition:opacity .8s ease,transform .8s ease;transition-delay:var(--d,0s)}
.js .rv.in{opacity:1;transform:none}
.vl-eyebrow{font-size:.72rem;letter-spacing:.22em;text-transform:uppercase;color:var(--gold)}

/* full-width stage: editorial text on the left, glass form card on the right */
.vl-stage{position:relative;display:grid;grid-template-columns:minmax(0,1.1fr) minmax(0,.9fr);align-items:center;gap:clamp(1.5rem,5vw,5rem);
 min-height:min(720px,calc(100vh - 120px));padding:clamp(1.5rem,5vw,4rem);border:1px solid var(--line);border-radius:1.5rem;overflow:hidden;isolation:isolate;background:#0f1218;margin-bottom:2rem}
.vl-bg{position:absolute;inset:-4%;z-index:-3;background-size:cover;background-position:center;opacity:.36;filter:saturate(.8);
 transform:translate3d(var(--px,0px),var(--py,0px),0) scale(1.06);transition:transform .9s cubic-bezier(.2,.7,.2,1)}
.vl-stage:before{content:"";position:absolute;inset:0;z-index:-2;background:linear-gradient(100deg,rgba(11,13,18,.96) 5%,rgba(11,13,18,.7) 45%,rgba(11,13,18,.35))}
.vl-orb{position:absolute;z-index:-1;border-radius:50%;filter:blur(90px);pointer-events:none;animation:vglow 9s ease-in-out infinite alternate}
.vl-orb.a{width:460px;height:460px;left:-120px;bottom:-200px;background:rgba(201,169,110,.2)}
.vl-orb.b{width:360px;height:360px;right:-100px;top:-140px;background:rgba(80,100,150,.22);animation-delay:-4s}
@keyframes vglow{to{transform:translate(40px,-30px) scale(1.15)}}

.vl-copy{display:flex;flex-direction:column;align-items:flex-start;gap:1.6rem;align-self:stretch;justify-content:space-between}
.vl-brand{display:inline-block;color:#fff;font-size:1.8rem;letter-spacing:.4em;font-weight:300;text-decoration:none}
.vl-brand:hover{color:var(--gold)}
.vl-brand img{display:block;height:72px;width:auto;max-width:260px;object-fit:contain}
.vl-copy h2{font-family:Georgia,serif;font-size:clamp(2.4rem,5vw,4.4rem);letter-spacing:-.05em;line-height:1;color:#fff;margin:.9rem 0 1rem}
.vl-copy h2 .ln{display:block;overflow:hidden;padding-bottom:.08em}
.vl-copy h2 .ln>span{display:block;transform:translateY(110%);animation:vline .9s cubic-bezier(.2,.8,.2,1) forwards}
.vl-copy h2 .ln:nth-child(2)>span{animation-delay:.12s}
@keyframes vline{to{transform:none}}
.vl-copy h2 em{font-style:italic;font-weight:400;color:var(--gold)}
.vl-copy p{color:#b7bcc8;line-height:1.75;margin:0;max-width:400px}
.vl-perks{display:flex;flex-wrap:wrap;gap:.7rem}
.vl-perks span{display:inline-flex;align-items:center;gap:.6rem;height:44px;padding:0 1.1rem 0 .6rem;border:1px solid rgba(255,255,255,.14);border-radius:99px;background:rgba(18,21,28,.55);backdrop-filter:blur(8px);color:#d6d8de;font-size:.85rem;transition:.3s}
.vl-perks span:hover{border-color:var(--gold);transform:translateY(-3px)}
.vl-perks i{width:30px;height:30px;border-radius:50%;display:grid;place-items:center;background:rgba(201,169,110,.16);color:var(--gold);font-size:.95rem}

/* glass card */
.vl-card{position:relative;width:100%;max-width:470px;justify-self:end;background:rgba(18,21,28,.78);backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px);
 border:1px solid rgba(255,255,255,.1);border-radius:1.4rem;padding:clamp(1.5rem,4vw,2.4rem);box-shadow:0 30px 80px rgba(0,0,0,.5)}
.vl-card:before{content:"";position:absolute;inset:0;border-radius:inherit;padding:1px;background:linear-gradient(150deg,rgba(201,169,110,.55),transparent 40%);
 -webkit-mask:linear-gradient(#000 0 0) content-box,linear-gradient(#000 0 0);-webkit-mask-composite:xor;mask-composite:exclude;pointer-events:none}
.vl-card h1{font-family:Georgia,serif;font-size:clamp(1.9rem,3.5vw,2.4rem);letter-spacing:-.045em;line-height:1.05;color:#fff;margin:.6rem 0 .5rem}
.vl-sub{color:var(--muted);line-height:1.65;margin:0 0 1.5rem;font-size:.95rem}
.vl-alert{display:flex;gap:.75rem;align-items:center;margin-bottom:1.1rem;padding:.9rem 1.1rem;border:1px solid #5a2c2c;background:rgba(36,16,16,.85);color:#eb9a9a;border-radius:.8rem;font-size:.9rem;animation:vshake .4s}
.vl-alert.warn{border-color:#5a4a2c;background:rgba(36,29,16,.85);color:#e8c98a}
@keyframes vshake{25%{transform:translateX(-6px)}75%{transform:translateX(6px)}}

.vl-f{position:relative;margin-bottom:.85rem}
.vl-f>i{position:absolute;left:1.05rem;top:50%;transform:translateY(-50%);color:var(--muted);pointer-events:none;transition:.25s;z-index:1}
.vl-f input{width:100%;height:58px;background:rgba(11,13,18,.85);border:1px solid var(--line);border-radius:.85rem;color:#fff;padding:1.3rem 3rem .3rem 2.9rem;transition:.25s}
.vl-f label{position:absolute;left:2.9rem;top:50%;transform:translateY(-50%);color:#626878;font-size:.92rem;pointer-events:none;transition:.2s}
.vl-f input:focus,.vl-f input:not(:placeholder-shown){padding-top:1.4rem}
.vl-f input:focus+label,.vl-f input:not(:placeholder-shown)+label{top:.7rem;transform:none;font-size:.66rem;letter-spacing:.1em;text-transform:uppercase;color:var(--gold)}
.vl-f input:focus{outline:0;border-color:var(--gold);box-shadow:0 0 0 .2rem rgba(201,169,110,.18)}
.vl-f:focus-within>i{color:var(--gold)}
.vl-f input:-webkit-autofill{-webkit-text-fill-color:#fff;box-shadow:0 0 0 40px #0b0d12 inset}
.vl-eye{position:absolute;right:.5rem;top:50%;transform:translateY(-50%);width:42px;height:42px;border:0;border-radius:50%;background:none;color:var(--muted);cursor:pointer;display:grid;place-items:center}
.vl-eye:hover{color:var(--gold);background:#1b1f29}
.vl-caps{display:none;align-items:center;gap:.5rem;margin:-.2rem 0 .8rem;font-size:.8rem;color:#e8c98a}.vl-caps.show{display:flex}

.vl-btn{width:100%;height:56px;margin-top:.5rem;border:0;border-radius:99px;background:var(--gold);color:#0b0d12;font-weight:700;display:flex;align-items:center;justify-content:center;gap:.6rem;cursor:pointer;transition:.25s}
.vl-btn:hover:not(:disabled){background:var(--gold-2);transform:translateY(-2px);box-shadow:0 10px 26px rgba(201,169,110,.25)}
.vl-btn:disabled{opacity:.8;cursor:not-allowed}
.vl-spin{display:none;width:18px;height:18px;border:2px solid rgba(11,13,18,.3);border-top-color:#0b0d12;border-radius:50%;animation:vspin .7s linear infinite}
@keyframes vspin{to{transform:rotate(360deg)}}
.vl-btn.load .vl-spin{display:block}.vl-btn.load .bi{display:none}

.vl-or{display:flex;align-items:center;gap:1rem;margin:1.4rem 0 1.1rem;color:#626878;font-size:.82rem}
.vl-or:before,.vl-or:after{content:"";flex:1;height:1px;background:var(--line)}
.vl-social{display:flex;flex-direction:column;gap:.6rem}
.vl-social .btn{height:50px;display:flex;align-items:center;justify-content:center;gap:.6rem;background:rgba(11,13,18,.85);border:1px solid var(--line);color:#fff;border-radius:99px}
.vl-social .btn:hover{border-color:var(--gold);color:var(--gold)}
.vl-social .g_id_signin,.vl-social #appleid-signin{max-width:100%;overflow:hidden;border-radius:99px}
.vl-social .small{color:#626878!important}

.vl-links{display:flex;flex-wrap:wrap;justify-content:space-between;gap:.5rem 1.5rem;margin-top:1.5rem;padding-top:1.15rem;border-top:1px solid var(--line);font-size:.88rem;color:var(--muted)}
.vl-links a,.vl-track a{color:var(--gold);text-decoration:none;border-bottom:1px solid transparent}
.vl-links a:hover,.vl-track a:hover{color:var(--gold-2);border-bottom-color:var(--gold-2)}
.vl-track{display:flex;align-items:center;gap:.5rem;margin-top:.9rem;font-size:.82rem;color:#626878}

@media(max-width:991.98px){
 .vl-stage{grid-template-columns:1fr;min-height:0;gap:1.75rem}
 .vl-copy{gap:1rem}.vl-copy h2{font-size:clamp(2rem,8vw,3rem);margin:.5rem 0}.vl-copy p,.vl-perks{display:none}
 .vl-card{justify-self:center}
}
@media(prefers-reduced-motion:reduce){.vl *,.vl *:before,.vl *:after{animation:none!important;transition:none!important}.js .rv{opacity:1;transform:none}.vl-copy h2 .ln>span{transform:none}}
</style>
<script>document.documentElement.classList.add('js')</script>

<div class="vl">
  <div class="vl-stage rv" id="vlstage">
    <?php if ($art): ?><div class="vl-bg" id="vlbg" style="background-image:url('<?= e($art) ?>')"></div><?php endif; ?>
    <span class="vl-orb a"></span><span class="vl-orb b"></span>

    <div class="vl-copy">
      <a class="vl-brand" href="index.php" aria-label="VALE home"><img src="uploads/Vale_%20Curated%20Silhouettes.png" alt="VALE" onerror="this.replaceWith(document.createTextNode('VALE'))"></a>
      <div>
        <span class="vl-eyebrow">Your account</span>
        <h2><span class="ln"><span>Make room</span></span><span class="ln"><span>for <em>your</em> style.</span></span></h2>
        <p>Curated silhouettes for the modern wardrobe, waiting in your account.</p>
      </div>
      <div class="vl-perks">
        <span><i class="bi bi-truck"></i>Track every order</span>
        <span><i class="bi bi-heart"></i>Synced wishlist</span>
        <span><i class="bi bi-lightning-charge"></i>Faster checkout</span>
      </div>
    </div>

    <section class="vl-card">
      <span class="vl-eyebrow">Sign in</span>
      <h1>Welcome back.</h1>
      <p class="vl-sub">Sign in to see your orders, saved items and faster checkout.</p>

      <?php if ($err): ?>
        <div class="vl-alert<?= $locked ? ' warn' : '' ?>" role="alert"><i class="bi bi-<?= $locked ? 'hourglass-split' : 'exclamation-circle' ?> fs-5"></i><span><?= e($err) ?></span></div>
      <?php elseif ($locked): ?>
        <div class="vl-alert warn" role="alert"><i class="bi bi-hourglass-split fs-5"></i><span>Too many attempts. Please try again in about <?= $wait ?> minute<?= $wait === 1 ? '' : 's' ?>.</span></div>
      <?php endif; ?>

      <form method="post" id="vlform" novalidate>
        <?php if ($next): ?><input type="hidden" name="next" value="<?= e($next) ?>"><?php endif; ?>
        <div class="vl-f">
          <i class="bi bi-envelope"></i>
          <input id="vl-email" name="email" type="email" placeholder=" " value="<?= e($emailVal) ?>" autocomplete="email" required autofocus>
          <label for="vl-email">Email address</label>
        </div>
        <div class="vl-f">
          <i class="bi bi-lock"></i>
          <input id="vl-pass" name="password" type="password" placeholder=" " autocomplete="current-password" required>
          <label for="vl-pass">Password</label>
          <button type="button" class="vl-eye" id="vl-eye" aria-label="Show password"><i class="bi bi-eye"></i></button>
        </div>
        <div class="vl-caps" id="vl-caps"><i class="bi bi-capslock"></i> Caps Lock is on</div>

        <button type="submit" class="vl-btn" id="vl-btn" <?= $locked ? 'disabled' : '' ?>><i class="bi bi-box-arrow-in-right"></i><span class="vl-spin"></span><span id="vl-bl">Sign in</span></button>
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
  }, {threshold: 0.05}) : null;
  document.querySelectorAll('.rv').forEach(function (el) { io ? io.observe(el) : el.classList.add('in'); });

  // background drifts slightly with the pointer
  var st = document.getElementById('vlstage'), bg = document.getElementById('vlbg');
  if (st && bg && matchMedia('(hover:hover) and (prefers-reduced-motion:no-preference)').matches) {
    st.addEventListener('mousemove', function (e) {
      var r = st.getBoundingClientRect(); bg.style.setProperty('--px', ((e.clientX - r.left) / r.width - .5) * -28 + 'px'); bg.style.setProperty('--py', ((e.clientY - r.top) / r.height - .5) * -28 + 'px');
    });
  }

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
    if (b.disabled) { e.preventDefault(); return; }
    if (!f.checkValidity()) { e.preventDefault(); f.reportValidity(); return; }
    b.classList.add('load'); b.disabled = true; document.getElementById('vl-bl').textContent = 'Signing in...';
  });
})();
</script>
<?php require 'includes/footer.php'; ?>