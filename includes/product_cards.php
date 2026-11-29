<?php
// Same function name and arguments as before: render_product_cards($products, $wishlist)
// Same JS hooks as before: wish(id, button) and quick(id)
function render_product_cards($products, $wishlist)
{
    static $styled = false;
    if (!$styled) { $styled = true; ?>
<style>
.vpc{--ink:#17181c;--mute:#7b7f8a;--gold:#9a7a3e;--paper:#f1efea;--line:#e4e1da;position:relative;display:flex;flex-direction:column;height:100%}
.vpc-img{position:relative;overflow:hidden;background:var(--paper);aspect-ratio:4/5}
.vpc-img>a{display:block;width:100%;height:100%}
.vpc-img img{display:block;width:100%;height:100%;object-fit:cover;transition:transform .6s cubic-bezier(.2,.7,.2,1),filter .3s}
.vpc:hover .vpc-img img,.vpc:focus-within .vpc-img img{transform:scale(1.05)}
.vpc.out .vpc-img img{filter:grayscale(1) opacity(.55)}

.vpc-badge{position:absolute;left:.7rem;top:.7rem;padding:.3rem .6rem;background:#fff;color:var(--ink);font-size:.68rem;font-weight:600;letter-spacing:.04em}
.vpc-badge.sale{background:var(--ink);color:#fff}
.vpc-badge.out{background:#fff;color:var(--mute)}

.vpc-act{position:absolute;right:.7rem;top:.7rem;display:grid;gap:.45rem;opacity:0;transform:translateX(8px);transition:opacity .25s,transform .25s}
.vpc:hover .vpc-act,.vpc:focus-within .vpc-act{opacity:1;transform:none}
@media(hover:none){.vpc-act{opacity:1;transform:none}}
.vpc-act button{width:38px;height:38px;border:0;border-radius:50%;background:#fff;color:var(--ink);display:grid;place-items:center;box-shadow:0 2px 10px rgba(0,0,0,.12);transition:transform .2s,color .2s;cursor:pointer;padding:0}
.vpc-act button:hover{transform:scale(1.08);color:var(--gold)}
.vpc-act button:focus-visible,.vpc-cta:focus-visible,.vpc-t a:focus-visible,.vpc-img>a:focus-visible{outline:2px solid var(--gold);outline-offset:2px}

.vpc-b{padding-top:.9rem;display:flex;flex-direction:column;flex:1}
.vpc-c{font-size:.78rem;color:var(--mute)}
.vpc-t{font-family:Georgia,serif;font-size:1.05rem;line-height:1.3;letter-spacing:-.01em;margin:.2rem 0 .55rem}
.vpc-t a{color:#fff;text-decoration:none}.vpc-t a:hover{color:#fff}
.vpc-p{display:flex;justify-content:space-between;align-items:baseline;gap:.5rem;margin-top:auto}
.vpc-price{color:var(--ink);font-weight:600}
.vpc-price del{color:var(--mute);font-weight:400;font-size:.85rem;margin-left:.35rem}
.vpc-price.sale strong{color:var(--gold)}
.vpc-r{font-size:.8rem;color:var(--mute);white-space:nowrap}.vpc-r i{color:#c9a96e}
.vpc-low{font-size:.75rem;color:var(--gold);margin-top:.25rem}
.vpc-cta{display:block;margin-top:.85rem;padding:.6rem 0;text-align:center;font-size:.85rem;font-weight:600;color:#fff;text-decoration:none;border:1px solid #fff;transition:background .25s,color .25s}
.vpc-cta:hover{background:var(--ink);color:#fff}
.vpc-cta.off{border-color:var(--line);color:var(--mute);pointer-events:none}
.vpc-empty{color:var(--mute);margin:0}

@media(prefers-reduced-motion:reduce){.vpc *{transition:none!important}.vpc:hover .vpc-img img{transform:none}}
</style>
<?php }

    if (!$products) {
        echo '<div class="col-12"><p class="vpc-empty">Pieces will appear here as soon as they are available.</p></div>';
        return;
    }

    $wishIds = array_map('intval', (array)$wishlist);
    foreach ($products as $product):
        $id = (int)$product['product_id'];
        $stock = (int)$product['stock'];
        $out = $stock <= 0;
        $onSale = !empty($product['sale_price']) && (float)$product['sale_price'] < (float)$product['price'];
        $off = $onSale ? (int)round((1 - (float)$product['sale_price'] / (float)$product['price']) * 100) : 0;
        if ($out) { $badge = 'Out of stock'; $badgeCls = 'out'; }
        elseif (!empty($product['badge'])) { $badge = $product['badge']; $badgeCls = ''; }
        elseif ($off > 0) { $badge = $off . '% off'; $badgeCls = 'sale'; }
        else { $badge = ''; $badgeCls = ''; }
        $wished = in_array($id, $wishIds, true);
        $img = $product['img'] ?: 'https://placehold.co/600x800?text=VALE';
        $rate = is_numeric($product['rate'] ?? null) && (float)$product['rate'] > 0 ? number_format((float)$product['rate'], 1) : '';
        ?>
        <div class="col-6 col-lg-3">
            <article class="vpc<?=$out ? ' out' : ''?>">
                <div class="vpc-img">
                    <a href="product.php?id=<?=$id?>" aria-label="<?=e($product['title'])?>">
                        <img src="<?=e($img)?>" alt="<?=e($product['title'])?>" loading="lazy" onerror="this.onerror=null;this.src='https://placehold.co/600x800?text=VALE'">
                    </a>
                    <?php if ($badge): ?><span class="vpc-badge <?=$badgeCls?>"><?=e($badge)?></span><?php endif; ?>
                    <div class="vpc-act">
                        <button type="button" aria-label="Add <?=e($product['title'])?> to wishlist" onclick="wish(<?=$id?>,this)"><i class="bi bi-heart<?=$wished ? '-fill text-danger' : ''?>"></i></button>
                        <button type="button" aria-label="Quick view <?=e($product['title'])?>" onclick="quick(<?=$id?>)"><i class="bi bi-eye"></i></button>
                    </div>
                </div>
                <div class="vpc-b">
                    <div class="vpc-c"><?=e($product['section_name'] . ' / ' . $product['category_name'])?></div>
                    <h3 class="vpc-t"><a href="product.php?id=<?=$id?>"><?=e($product['title'])?></a></h3>
                    <div class="vpc-p">
                        <div class="vpc-price<?=$onSale ? ' sale' : ''?>">
                            <?php if ($onSale): ?><strong><?=money($product['sale_price'])?></strong><del><?=money($product['price'])?></del>
                            <?php else: ?><strong><?=money($product['price'])?></strong><?php endif; ?>
                        </div>
                        <span class="vpc-r" title="Customer rating"><?php if ($rate): ?><i class="bi bi-star-fill"></i> <?=$rate?><?php else: ?>New<?php endif; ?></span>
                    </div>
                    <?php if (!$out && $stock <= 3): ?><div class="vpc-low">Only <?=$stock?> left</div><?php endif; ?>
                    <a href="product.php?id=<?=$id?>" class="vpc-cta<?=$out ? ' off' : ''?>"<?=$out ? ' aria-disabled="true" tabindex="-1"' : ''?>><?=$out ? 'Out of stock' : 'View piece'?></a>
                </div>
            </article>
        </div>
    <?php endforeach;
}