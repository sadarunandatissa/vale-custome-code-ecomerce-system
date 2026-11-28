<style>
.vale-product-card{transition:transform .25s ease}
.vale-product-card:hover{transform:translateY(-5px)}
.vale-product-image{background:#f1efea;aspect-ratio:4/5}
.vale-product-image>a,.vale-product-image img{display:block;width:100%;height:100%}
.vale-product-image img{object-fit:cover;transition:transform .4s ease}
.vale-product-card:hover .vale-product-image img{transform:scale(1.045)}
.vale-product-badge{position:absolute;left:.75rem;top:.75rem;background:#fff;padding:.35rem .55rem;font-size:.65rem;letter-spacing:.08em;text-transform:uppercase}
.vale-product-actions{position:absolute;right:.7rem;top:.7rem;display:grid;gap:.45rem}
.vale-product-category{font-size:.65rem;letter-spacing:.1em}
</style>
<?php
function render_product_cards($products, $wishlist)
{
    if (!$products) {
        echo '<div class="col-12"><p class="text-muted mb-0">Pieces will appear here as soon as they are available.</p></div>';
        return;
    }
    foreach ($products as $product):
        $productId = (int)$product['product_id'];
        $outOfStock = (int)$product['stock'] <= 0;
        $badge = $outOfStock ? 'Out of Stock' : ($product['badge'] ?? '');
        $isWishlisted = in_array($productId, $wishlist);
        ?>
        <div class="col-6 col-lg-3">
            <article class="vale-product-card h-100">
                <div class="vale-product-image position-relative overflow-hidden">
                    <a href="product.php?id=<?=$productId?>" aria-label="<?=e($product['title'])?>">
                        <img src="<?=e($product['img'] ?: 'https://placehold.co/600x800?text=VALE')?>" alt="<?=e($product['title'])?>" loading="lazy">
                    </a>
                    <?php if ($badge): ?><span class="vale-product-badge"><?=e($badge)?></span><?php endif; ?>
                    <div class="vale-product-actions">
                        <button type="button" class="btn btn-light btn-sm rounded-circle" aria-label="Add to wishlist" onclick="wish(<?=$productId?>,this)">
                            <i class="bi bi-heart<?=$isWishlisted ? '-fill text-danger' : ''?>"></i>
                        </button>
                        <button type="button" class="btn btn-light btn-sm rounded-circle" aria-label="Quick view" onclick="quick(<?=$productId?>)">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="pt-3">
                    <div class="small text-uppercase text-muted vale-product-category"><?=e($product['section_name'].' / '.$product['category_name'])?></div>
                    <h3 class="h6 mt-1 mb-2"><a class="text-dark text-decoration-none" href="product.php?id=<?=$productId?>"><?=e($product['title'])?></a></h3>
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <div>
                            <?php if ($product['sale_price']): ?>
                                <strong><?=money($product['sale_price'])?></strong> <del class="small text-muted"><?=money($product['price'])?></del>
                            <?php else: ?>
                                <strong><?=money($product['price'])?></strong>
                            <?php endif; ?>
                        </div>
                        <span class="small text-warning" title="Customer rating"><i class="bi bi-star-fill"></i> <?=$product['rate'] ?: 'New'?></span>
                    </div>
                    <a href="product.php?id=<?=$productId?>" class="btn btn-outline-dark btn-sm w-100 mt-3<?=$outOfStock ? ' disabled' : ''?>"<?=$outOfStock ? ' aria-disabled="true"' : ''?>><?=$outOfStock ? 'Out of stock' : 'View piece'?></a>
                </div>
            </article>
        </div>
    <?php endforeach;
}
?>
