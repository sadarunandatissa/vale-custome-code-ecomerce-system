</main><footer class="border-top py-4 text-center text-muted small">
<?php foreach($pdo->query('SELECT slug,title FROM pages') as $pg) echo '<a class="text-muted me-3" href="page.php?s='.e($pg['slug']).'">'.e($pg['title']).'</a>'; ?>
<div class="mt-2">VALE - Curated Silhouettes for the modern wardrobe</div></footer></body></html>
