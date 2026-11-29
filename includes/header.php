<?php require_once __DIR__.'/db.php';
$cartCount = array_sum($_SESSION['cart'] ?? []);
$cur = basename($_SERVER['SCRIPT_NAME']);
$logo = 'uploads/' . rawurlencode('Vale_ Curated Silhouettes.png');
$menu = [];
foreach ($pdo->query('SELECT s.section_id,s.section_name,c.category_id,c.category_name FROM sections s LEFT JOIN categories c USING(section_id) ORDER BY s.section_id,c.category_id') as $r) {
  $menu[$r['section_id']]['name'] = $r['section_name'];
  if ($r['category_id']) $menu[$r['section_id']]['cats'][$r['category_id']] = $r['category_name'];
}
function vact($f, $cur) { return $f === $cur ? ' active' : ''; }
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>VALE - Curated Silhouettes</title>
<link rel="icon" href="<?=$logo?>">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
.brand{letter-spacing:.35em;font-weight:300}.pcard img{aspect-ratio:3/4;object-fit:cover;transition:.3s}
.pcard:hover img{transform:scale(1.03)}

/* ---------- header: 3-zone grid (brand | nav | actions) ---------- */
.vh{background:#0d0f14;position:sticky;top:0;z-index:1040;border-bottom:1px solid #1d212b;transition:background .3s,box-shadow .3s}
.vh.scrolled{background:rgba(13,15,20,.92);backdrop-filter:blur(10px);box-shadow:0 6px 24px rgba(0,0,0,.35)}
.vh *{box-sizing:border-box}
.vh a,.vh button{color:#b7bcc8;text-decoration:none;transition:color .25s,background .25s,transform .25s;font-family:inherit}
.vh-in{position:relative;display:grid;grid-template-columns:auto 1fr auto;align-items:center;column-gap:1rem;min-height:68px;transition:min-height .3s}
.vh.scrolled .vh-in{min-height:54px}

.vh-brand{grid-column:1;grid-row:1;color:#fff!important;font-size:1.6rem;line-height:1;letter-spacing:.4em;font-weight:300;margin-right:-.4em}
.vh-brand:hover{color:#c9a96e!important}
.vh-brand img{display:block;height:50px;width:auto;max-width:210px;object-fit:contain}

.vh-act{grid-column:3;grid-row:1;justify-self:end;display:flex;align-items:center;gap:.25rem}
.vh-ic{width:42px;height:42px;padding:0;border:0;border-radius:50%;background:none;display:inline-flex;align-items:center;justify-content:center;font-size:1.15rem;line-height:1;position:relative;cursor:pointer}
.vh-ic i{line-height:1;display:block}
.vh-ic:hover,.vh-ic.active{background:#1b1f29;color:#c9a96e}
.vh-badge{position:absolute;top:3px;right:1px;min-width:18px;height:18px;padding:0 5px;border-radius:9px;background:#c9a96e;color:#0d0f14;font-size:.68rem;font-weight:700;line-height:18px;text-align:center;animation:vpop .5s ease}
@keyframes vpop{0%{transform:scale(0)}70%{transform:scale(1.3)}100%{transform:scale(1)}}

/* nav (mobile: second row, full width) */
.vh-nav{grid-column:1/-1;grid-row:2;display:none;flex-direction:column;padding:.25rem 0 1rem;border-top:1px solid #1d212b}
.vh-nav.open{display:flex}
.vh-link{display:flex;align-items:center;justify-content:space-between;width:100%;padding:.8rem 0;border:0;background:none;font-size:.82rem;letter-spacing:.12em;text-transform:uppercase;line-height:1;position:relative;cursor:pointer;text-align:left}
.vh-link:hover,.vh-link.active{color:#fff}
.vh-link .bi{font-size:.7rem;margin-left:.4rem;transition:transform .25s}
.vdd.open>.vh-link .bi{transform:rotate(180deg)}

/* dropdown panels */
.vdd{position:relative}
.vmenu{display:none;background:#151821;border:1px solid #262a34;border-radius:.75rem;padding:1rem 1.25rem;box-shadow:0 18px 40px rgba(0,0,0,.45)}
.vdd.open>.vmenu{display:block}
.vmenu h6{margin:.25rem 0 .5rem;font-size:.7rem;letter-spacing:.18em;text-transform:uppercase}
.vmenu h6 a{color:#c9a96e}
.vmenu a{display:block;padding:.28rem 0;font-size:.9rem}
.vmenu a:hover{color:#fff;transform:translateX(4px)}
.vmega{display:flex;flex-direction:column;gap:.75rem}
.vmenu hr{border-color:#262a34;opacity:1;margin:.75rem 0}
.vacct{position:absolute;right:0;top:calc(100% + 8px);min-width:210px;z-index:5}
.vacct a{display:flex;align-items:center;gap:.65rem;padding:.5rem 0}
.vacct a i{width:1.1rem;text-align:center}

/* search bar */
.vsearch{display:none;background:#12151c;border-top:1px solid #1d212b;padding:1rem 0}
.vsearch.open{display:block;animation:vdrop .25s ease}
@keyframes vdrop{from{opacity:0;transform:translateY(-8px)}to{opacity:1;transform:none}}
.vsearch form{display:flex;align-items:center;gap:.5rem}
.vsearch input{flex:1;height:46px;background:#0d0f14;border:1px solid #262a34;color:#fff;border-radius:23px;padding:0 1.25rem}
.vsearch input:focus{outline:0;border-color:#c9a96e;box-shadow:0 0 0 .2rem rgba(201,169,110,.2)}
.vsearch .vgo{height:46px;width:46px;border:0;border-radius:50%;background:#c9a96e;color:#0d0f14;display:inline-flex;align-items:center;justify-content:center}
.vsearch .vgo:hover{background:#dcbf86}

/* desktop */
@media(min-width:992px){
 .vh-in{grid-template-columns:1fr auto 1fr}
 .vh-burger{display:none!important}
 .vh-nav{grid-column:2;grid-row:1;display:flex;flex-direction:row;align-items:center;justify-content:center;gap:2rem;padding:0;border:0}
 .vh-link{width:auto;padding:.5rem 0;justify-content:center}
 .vh-link::after{content:"";position:absolute;left:0;bottom:0;height:1px;width:0;background:#c9a96e;transition:width .3s}
 .vh-link:hover::after,.vh-link.active::after{width:100%}
 .vh-nav .vdd.vshop{position:static;padding:1.3rem 0;margin:-1.3rem 0}
 .vh-nav .vdd.vshop .vmenu{position:absolute;top:100%;left:50%;transform:translateX(-50%);min-width:560px;margin-top:-1px}
 .vh-nav .vdd.vshop:hover>.vmenu{display:block}
 .vmega{flex-direction:row;justify-content:space-between;gap:2.5rem}
 .vmega>div{flex:1}
}
</style></head><body>

<header class="vh" id="vh">
 <div class="container vh-in">
  <a class="vh-brand" href="index.php" aria-label="VALE home"><img src="<?=$logo?>" alt="VALE" onerror="this.replaceWith(document.createTextNode('VALE'))"></a>

  <nav class="vh-nav" id="vnav" aria-label="Main">
   <a class="vh-link<?=vact('index.php',$cur)?>" href="index.php">Home</a>
   <div class="vdd vshop">
    <button class="vh-link<?=vact('shop.php',$cur)?>" type="button" data-toggle="dd">Shop <i class="bi bi-chevron-down"></i></button>
    <div class="vmenu">
     <div class="vmega">
      <?php foreach ($menu as $sid => $s): ?>
       <div><h6><a href="shop.php?sec=<?=(int)$sid?>"><?=e($s['name'])?></a></h6>
       <?php foreach (($s['cats'] ?? []) as $cid => $cn) echo '<a href="shop.php?cat='.(int)$cid.'">'.e($cn).'</a>'; ?></div>
      <?php endforeach; ?>
     </div>
     <hr><a href="shop.php"><i class="bi bi-grid me-1"></i> View all products</a>
    </div>
   </div>
   <a class="vh-link<?=vact('track.php',$cur)?>" href="track.php">Track order</a>
  </nav>

  <div class="vh-act">
   <button class="vh-ic" type="button" id="vsbtn" aria-label="Search"><i class="bi bi-search"></i></button>
   <a class="vh-ic<?=vact('wishlist.php',$cur)?>" href="wishlist.php" aria-label="Wishlist"><i class="bi bi-heart"></i></a>
   <a class="vh-ic<?=vact('cart.php',$cur)?>" href="cart.php" aria-label="Cart"><i class="bi bi-bag"></i>
    <?php if ($cartCount): ?><span class="vh-badge"><?= (int)$cartCount ?></span><?php endif; ?></a>
   <div class="vdd">
    <button class="vh-ic" type="button" data-toggle="dd" aria-label="Account"><i class="bi bi-person"></i></button>
    <div class="vmenu vacct">
     <?php if (isset($_SESSION['uid'])): ?>
      <?php if (is_admin()): ?><a href="admin/index.php"><i class="bi bi-speedometer2"></i> Admin dashboard</a><?php endif; ?>
      <a href="wishlist.php"><i class="bi bi-heart"></i> Wishlist</a>
      <a href="track.php"><i class="bi bi-truck"></i> Track order</a>
      <a href="logout.php"><i class="bi bi-box-arrow-right"></i> Sign out</a>
     <?php else: ?>
      <a href="login.php"><i class="bi bi-box-arrow-in-right"></i> Sign in</a>
      <a href="register.php"><i class="bi bi-person-plus"></i> Create account</a>
      <a href="track.php"><i class="bi bi-truck"></i> Track order</a>
     <?php endif; ?>
    </div>
   </div>
   <button class="vh-ic vh-burger" type="button" id="vburger" aria-label="Menu"><i class="bi bi-list" style="font-size:1.5rem"></i></button>
  </div>
 </div>

 <div class="vsearch" id="vsearch"><div class="container">
  <form action="shop.php" method="get">
   <input type="search" name="q" id="vq" placeholder="Search products" autocomplete="off">
   <button class="vgo" aria-label="Search"><i class="bi bi-search"></i></button>
  </form>
 </div></div>
</header>

<script>
(function(){
 var h=document.getElementById('vh'),nav=document.getElementById('vnav'),sb=document.getElementById('vsearch'),q=document.getElementById('vq');
 function closeDD(){document.querySelectorAll('.vdd.open').forEach(function(x){x.classList.remove('open')})}
 function scrolled(){h.classList.toggle('scrolled',scrollY>20)} scrolled(); addEventListener('scroll',scrolled,{passive:true});
 document.getElementById('vburger').onclick=function(){nav.classList.toggle('open')};
 document.getElementById('vsbtn').onclick=function(){sb.classList.toggle('open');if(sb.classList.contains('open'))q.focus()};
 document.querySelectorAll('[data-toggle="dd"]').forEach(function(b){b.onclick=function(e){
  e.stopPropagation();var d=b.closest('.vdd'),was=d.classList.contains('open');closeDD();if(!was)d.classList.add('open')}});
 document.addEventListener('click',function(e){if(!e.target.closest('.vdd'))closeDD()});
 document.addEventListener('keydown',function(e){if(e.key==='Escape'){sb.classList.remove('open');closeDD()}});
})();
</script>
<main class="container py-4">