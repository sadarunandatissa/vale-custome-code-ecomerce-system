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
require 'includes/header.php';
?>

<style>
  .vale-login {
    --bg-card: #121722;
    --bg-field: #0b0e15;
    --line: #202838;
    --line-strong: #2c364b;
    --gold: #cfae70;
    --gold-hover: #dcbf88;
    --text: #f4f1ea;
    --muted: #8a93a6;
    width: 100%;
    max-width: 540px;
    margin: 56px auto 72px;
    padding: 0 16px;
    box-sizing: border-box;
    position: relative;
    z-index: 1;
  }
  .vl-backdrop {
    position: fixed;
    inset: 68px 0 0;
    z-index: 0;
    overflow: hidden;
    pointer-events: none;
    background:
      radial-gradient(ellipse at 50% 45%, rgba(32,39,53,.34), transparent 62%),
      #0d0f14;
  }
  .vl-orb {
    position: absolute;
    width: clamp(240px, 38vw, 560px);
    aspect-ratio: 1;
    border-radius: 50%;
    filter: blur(90px);
    opacity: .2;
    will-change: transform;
    animation: vl-breathe 9s ease-in-out infinite alternate;
    transition: transform 1s cubic-bezier(.2,.7,.2,1);
  }
  .vl-orb--gold {
    top: 8%;
    left: 12%;
    background: #b68b4c;
    transform: translate3d(var(--vl-parallax-x, 0px), var(--vl-parallax-y, 0px), 0);
  }
  .vl-orb--blue {
    right: 10%;
    bottom: 4%;
    width: clamp(220px, 32vw, 460px);
    background: #394d73;
    animation-delay: -4s;
    transform: translate3d(var(--vl-parallax-x-reverse, 0px), var(--vl-parallax-y-reverse, 0px), 0);
  }
  @keyframes vl-breathe {
    from { opacity: .12; }
    to { opacity: .26; }
  }
  .vale-login .vl-card {
    position: relative;
    overflow: hidden;
    background: var(--bg-card);
    border: 1px solid var(--line);
    border-radius: 28px;
    padding: 48px 44px 40px;
  }
  /* soft gold glow in the top-right corner, like the tracking card */
  .vale-login .vl-card::before {
    content: "";
    position: absolute;
    top: -140px; right: -140px;
    width: 460px; height: 380px;
    background: radial-gradient(closest-side, rgba(207,174,112,.16), rgba(207,174,112,0));
    pointer-events: none;
  }
  .vale-login .vl-inner { position: relative; width: 100%; }

  .vale-login .vl-eyebrow {
    font-size: 12px;
    letter-spacing: .28em;
    text-transform: uppercase;
    color: var(--gold);
    margin: 0 0 22px;
  }
  .vale-login h1 {
    font-family: "Source Serif 4", "Newsreader", Georgia, "Times New Roman", serif;
    font-weight: 500;
    font-size: clamp(2.2rem, 5vw, 3.4rem);
    letter-spacing: -.02em;
    line-height: 1.08;
    color: var(--text);
    margin: 0 0 14px;
  }
  .vale-login .vl-sub {
    color: var(--muted);
    font-size: 1.05rem;
    line-height: 1.75;
    margin: 0 0 30px;
  }

  .vale-login .vl-alert {
    display: flex; gap: 10px; align-items: flex-start;
    background: rgba(220,90,90,.08);
    border: 1px solid rgba(220,90,90,.35);
    color: #f0a8a8;
    border-radius: 14px;
    padding: 12px 16px;
    font-size: .92rem;
    margin-bottom: 18px;
  }

  .vale-login .vl-field { position: relative; margin-bottom: 14px; }
  .vale-login .vl-field > svg.vl-ico {
    position: absolute; left: 18px; top: 50%; transform: translateY(-50%);
    width: 18px; height: 18px; stroke: var(--muted); fill: none; stroke-width: 1.7;
    pointer-events: none;
  }
  .vale-login .vl-input {
    width: 100%;
    height: 62px;
    background: var(--bg-field);
    border: 1px solid var(--line);
    border-radius: 16px;
    color: var(--text);
    font-size: 1rem;
    padding: 0 52px 0 50px;
    transition: border-color .15s, box-shadow .15s;
  }
  .vale-login .vl-input::placeholder { color: #6f788b; }
  .vale-login .vl-input:hover { border-color: var(--line-strong); }
  .vale-login .vl-input:focus {
    outline: none;
    border-color: var(--gold);
    box-shadow: 0 0 0 3px rgba(207,174,112,.18);
  }
  .vale-login .vl-input:-webkit-autofill {
    -webkit-text-fill-color: var(--text);
    -webkit-box-shadow: 0 0 0 100px var(--bg-field) inset;
  }
  .vale-login .vl-toggle {
    position: absolute; right: 10px; top: 50%; transform: translateY(-50%);
    width: 40px; height: 40px;
    display: grid; place-items: center;
    background: none; border: 0; border-radius: 10px;
    cursor: pointer;
  }
  .vale-login .vl-toggle svg { width: 18px; height: 18px; stroke: var(--muted); fill: none; stroke-width: 1.7; }
  .vale-login .vl-toggle:hover svg { stroke: var(--text); }
  .vale-login .vl-toggle:focus-visible { outline: 2px solid var(--gold); }

  .vale-login .vl-btn {
    width: 100%;
    height: 62px;
    margin-top: 6px;
    background: var(--gold);
    color: #14110a;
    font-weight: 600;
    font-size: 1.02rem;
    border: 0;
    border-radius: 16px;
    display: inline-flex; align-items: center; justify-content: center; gap: 10px;
    cursor: pointer;
    transition: background .15s, transform .05s;
  }
  .vale-login .vl-btn:hover { background: var(--gold-hover); }
  .vale-login .vl-btn:active { transform: translateY(1px); }
  .vale-login .vl-btn:focus-visible { outline: 2px solid var(--text); outline-offset: 3px; }
  .vale-login .vl-btn svg { width: 18px; height: 18px; stroke: currentColor; fill: none; stroke-width: 2; }

  .vale-login .vl-divider {
    display: flex; align-items: center; gap: 14px;
    color: var(--muted); font-size: .85rem;
    margin: 28px 0 18px;
  }
  .vale-login .vl-divider::before,
  .vale-login .vl-divider::after { content: ""; flex: 1; height: 1px; background: var(--line); }

  /* make whatever includes/social.php outputs sit nicely on the dark card */
  .vale-login .vl-social a,
  .vale-login .vl-social button {
    border-radius: 14px;
  }
  .vale-login .vl-social .btn {
    background: var(--bg-field);
    border: 1px solid var(--line);
    color: var(--text);
    height: 54px;
    display: flex; align-items: center; justify-content: center; gap: 10px;
  }
  .vale-login .vl-social .btn:hover { border-color: var(--line-strong); background: #0f131c; }
  .vale-login .vl-social .g_id_signin {
    width: 100% !important;
    max-width: 100%;
    overflow: hidden;
    border-radius: 16px;
  }
  .vale-login .vl-social .g_id_signin iframe {
    display: block;
    width: 100% !important;
    height: 62px !important;
    border-radius: 16px;
  }

  .vale-login .vl-links {
    display: flex; flex-wrap: wrap; justify-content: space-between; gap: 10px 22px;
    margin-top: 28px;
    padding-top: 22px;
    border-top: 1px solid var(--line);
    font-size: .95rem;
  }
  .vale-login .vl-links span { color: var(--muted); }
  .vale-login .vl-links a {
    color: var(--gold);
    text-decoration: none;
    border-bottom: 1px solid transparent;
  }
  .vale-login .vl-links a:hover { border-bottom-color: var(--gold); }
  .vale-login .vl-note {
    display: flex; align-items: center; gap: 8px;
    color: var(--muted); font-size: .88rem; margin-top: 18px;
  }
  .vale-login .vl-note svg { width: 15px; height: 15px; stroke: var(--muted); fill: none; stroke-width: 1.7; flex: none; }

  @media (max-width: 640px) {
    .vale-login { margin: 32px auto 48px; }
    .vale-login .vl-card { padding: 36px 22px 30px; border-radius: 22px; }
    .vale-login .vl-links { flex-direction: column; }
  }
  @media (prefers-reduced-motion: reduce) {
    .vl-orb { animation: none; transition: none; }
  }
</style>

<div class="vl-backdrop" id="vl-backdrop" aria-hidden="true">
  <span class="vl-orb vl-orb--gold"></span>
  <span class="vl-orb vl-orb--blue"></span>
</div>

<main class="vale-login">
  <section class="vl-card">
    <div class="vl-inner">
      <p class="vl-eyebrow">Account</p>
      <h1>Welcome back.</h1>
      <p class="vl-sub">Sign in to see your orders, saved items and faster checkout.</p>

      <?php if ($err): ?>
        <div class="vl-alert" role="alert">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" style="flex:none;margin-top:2px"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16.5v.01"/></svg>
          <span><?= e($err) ?></span>
        </div>
      <?php endif; ?>

      <form method="post" novalidate>
        <div class="vl-field">
          <svg class="vl-ico" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 6.5 8.5 6.5 8.5-6.5"/></svg>
          <input class="vl-input" name="email" type="email" placeholder="Email address"
                 value="<?= e($emailVal) ?>" autocomplete="email" required>
        </div>

        <div class="vl-field">
          <svg class="vl-ico" viewBox="0 0 24 24"><rect x="4" y="10.5" width="16" height="10" rx="2"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/></svg>
          <input class="vl-input" id="vl-pass" name="password" type="password" placeholder="Password"
                 autocomplete="current-password" required>
          <button type="button" class="vl-toggle" id="vl-toggle" aria-label="Show password">
            <svg viewBox="0 0 24 24"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
        </div>

        <button type="submit" class="vl-btn">
          <svg viewBox="0 0 24 24"><path d="M15 4h4a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-4M10 8l4 4-4 4M14 12H4"/></svg>
          Sign in
        </button>
      </form>

      <div class="vl-divider">or continue with</div>
      <div class="vl-social"><?php include 'includes/social.php'; ?></div>

      <div class="vl-links">
        <span>New to Vale? <a href="register.php">Create an account</a></span>
        <span>In a hurry? <a href="checkout.php">Guest checkout</a></span>
      </div>

      <p class="vl-note">
        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8v.01"/></svg>
        Just want to check an order? <a href="track.php" style="color:var(--gold);text-decoration:none">Track it without signing in</a>.
      </p>
    </div>
  </section>
</main>

<script>
  (function () {
    var btn = document.getElementById('vl-toggle'), inp = document.getElementById('vl-pass');
    if (btn && inp) {
      btn.addEventListener('click', function () {
        var show = inp.type === 'password';
        inp.type = show ? 'text' : 'password';
        btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
      });
    }

    var backdrop = document.getElementById('vl-backdrop');
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    if (backdrop && !reduceMotion && finePointer) {
      document.addEventListener('pointermove', function (event) {
        var x = (event.clientX / window.innerWidth - .5) * 36;
        var y = (event.clientY / window.innerHeight - .5) * 36;
        backdrop.style.setProperty('--vl-parallax-x', x + 'px');
        backdrop.style.setProperty('--vl-parallax-y', y + 'px');
        backdrop.style.setProperty('--vl-parallax-x-reverse', -x + 'px');
        backdrop.style.setProperty('--vl-parallax-y-reverse', -y + 'px');
      }, { passive: true });
    }
  })();
</script>

<?php require 'includes/footer.php'; ?>