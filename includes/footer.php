</main>
<style>
.vf{background:#0d0f14;color:#9aa0ac;margin-top:4rem;position:relative}
.vf::before{content:"";position:absolute;inset:0 0 auto 0;height:2px;background:linear-gradient(90deg,transparent,#c9a96e,transparent)}
.vf h6{color:#fff;letter-spacing:.15em;font-size:.75rem;text-transform:uppercase;margin-bottom:1rem}
.vf a{color:#9aa0ac;text-decoration:none;transition:.25s}
.vf .vl{display:inline-block;padding:.2rem 0;position:relative}
.vf .vl::after{content:"";position:absolute;left:0;bottom:0;height:1px;width:0;background:#c9a96e;transition:.3s}
.vf .vl:hover{color:#fff}.vf .vl:hover::after{width:100%}
.vf .vbrand{color:#fff;letter-spacing:.4em;font-weight:300;font-size:1.8rem}
.vf .vbrand img{display:block;height:54px;width:auto;max-width:220px;object-fit:contain}
.vf .vsoc a{width:40px;height:40px;border:1px solid #262a34;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;margin-right:.5rem}
.vf .vsoc a:hover{background:#c9a96e;border-color:#c9a96e;color:#0d0f14;transform:translateY(-3px)}
.vf .vnews{background:#151821;border:1px solid #262a34;border-radius:.75rem;padding:1.25rem}
.vf .vnews input{background:#0d0f14;border-color:#262a34;color:#fff}
.vf .vnews input:focus{border-color:#c9a96e;box-shadow:0 0 0 .2rem rgba(201,169,110,.2)}
.vf .vbtn{background:#c9a96e;color:#0d0f14;border:0;font-weight:600}.vf .vbtn:hover{background:#dcbf86}
.vf .vpay i{font-size:1.5rem;margin-left:.75rem;transition:.25s}.vf .vpay i:hover{color:#fff}
.vf hr{border-color:#262a34;opacity:1}
.vtop{position:fixed;right:1.25rem;bottom:1.25rem;width:44px;height:44px;border-radius:50%;border:1px solid #262a34;background:#151821;color:#c9a96e;
 opacity:0;pointer-events:none;transform:translateY(10px);transition:.3s;z-index:1030}
.vtop.show{opacity:1;pointer-events:auto;transform:none}.vtop:hover{background:#c9a96e;color:#0d0f14}
@media(max-width:767px){.vcol h6{cursor:pointer;display:flex;justify-content:space-between;margin-bottom:.5rem}.vcol .vbody{display:none}.vcol.open .vbody{display:block}.vcol .vchev{transition:.25s}.vcol.open .vchev{transform:rotate(180deg)}}
@media(min-width:768px){.vchev{display:none}}
</style>

<footer class="vf pt-5 pb-3"><div class="container">
 <div class="row g-4">
  <div class="col-md-4"><div class="vbrand mb-2"><img src="uploads/Vale_%20Curated%20Silhouettes.png" alt="VALE"></div>
   <p class="small pe-md-4">Curated silhouettes for the modern wardrobe. Menswear, womenswear and shoes, chosen with care.</p>
   <div class="vsoc"><a href="#" aria-label="Instagram"><i class="bi bi-instagram"></i></a><a href="#" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
   <a href="#" aria-label="TikTok"><i class="bi bi-tiktok"></i></a><a href="#" aria-label="Pinterest"><i class="bi bi-pinterest"></i></a></div></div>

  <div class="col-6 col-md-2 vcol"><h6>Shop <i class="bi bi-chevron-down vchev"></i></h6><div class="vbody">
   <?php foreach($pdo->query('SELECT section_id,section_name FROM sections') as $sc) echo '<a class="vl d-block" href="index.php?sec='.(int)$sc['section_id'].'">'.e($sc['section_name']).'</a>'; ?>
   <a class="vl d-block" href="wishlist.php">Wishlist</a></div></div>

  <div class="col-6 col-md-2 vcol"><h6>Help <i class="bi bi-chevron-down vchev"></i></h6><div class="vbody">
   <a class="vl d-block" href="track.php">Track order</a><a class="vl d-block" href="cart.php">Cart</a>
   <?php foreach($pdo->query('SELECT slug,title FROM pages') as $pg) echo '<a class="vl d-block" href="page.php?s='.e($pg['slug']).'">'.e($pg['title']).'</a>'; ?></div></div>

  <div class="col-md-4"><h6>Join the list</h6><form class="vnews" id="vnews" novalidate>
   <p class="small mb-2">New arrivals and private sales, no spam.</p>
   <div class="input-group"><span class="input-group-text bg-transparent border-secondary-subtle text-secondary"><i class="bi bi-envelope"></i></span>
   <input type="email" name="email" class="form-control" placeholder="Your email" required><button type="submit" class="btn vbtn">Subscribe</button></div>
   <div class="small mt-2" id="vmsg" aria-live="polite"></div></form></div>
 </div>
 <hr class="my-4">
 <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small">
  <span>&copy; <?= date('Y') ?> VALE. All rights reserved.</span>
  <span class="vpay"><i class="bi bi-credit-card" title="Card"></i><i class="bi bi-paypal" title="PayPal"></i><i class="bi bi-cash-coin" title="Cash on delivery"></i><i class="bi bi-shield-lock" title="Secure checkout"></i></span>
 </div></div></footer>

<button class="vtop" id="vtop" aria-label="Back to top"><i class="bi bi-arrow-up"></i></button>
<script>
(function(){
 var t=document.getElementById('vtop');
 addEventListener('scroll',function(){t.classList.toggle('show',scrollY>400)},{passive:true});
 t.onclick=function(){scrollTo({top:0,behavior:'smooth'})};
 document.querySelectorAll('.vcol h6').forEach(function(h){h.onclick=function(){h.parentElement.classList.toggle('open')}});
 var f=document.getElementById('vnews'),m=document.getElementById('vmsg');
 f.onsubmit=function(e){e.preventDefault();var v=f.elements.email.value.trim(),b=f.querySelector('button[type="submit"]');
  if(!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(v)){m.className='small mt-2 text-danger';m.textContent='Enter a valid email address.';return}
  b.disabled=true;
  fetch('newsletter.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'email='+encodeURIComponent(v)})
  .then(function(r){return r.json().then(function(d){if(!r.ok||!d.ok)throw new Error(d.msg||'Something went wrong. Try again.');return d})})
  .then(function(d){m.className='small mt-2 text-success';m.textContent=d.msg;f.reset()})
  .catch(function(err){m.className='small mt-2 text-danger';m.textContent=err.message||'Something went wrong. Try again.'})
  .then(function(){b.disabled=false})};
})();
</script>
</body></html>