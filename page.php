<?php require 'includes/header.php'; $s=$pdo->prepare('SELECT * FROM pages WHERE slug=?'); $s->execute([$_GET['s']??'']); $p=$s->fetch();
echo $p?'<h2>'.e($p['title']).'</h2><div class="mt-3">'.nl2br(e($p['body'])).'</div>':'<p>Page not found.</p>'; require 'includes/footer.php'; ?>
