<?php require '../includes/db.php'; require_perm('content');
if(isset($_POST['b_title'])){ $pdo->prepare('INSERT INTO banners(title,image_url,link_url) VALUES(?,?,?)')->execute([$_POST['b_title'],$_POST['b_img'],$_POST['b_link']]); audit($pdo,'create','banner',$pdo->lastInsertId()); header('Location: cms.php'); exit; }
if(isset($_GET['bt'])){ $pdo->prepare('UPDATE banners SET is_active=1-is_active WHERE banner_id=?')->execute([(int)$_GET['bt']]); header('Location: cms.php'); exit; }
if(isset($_GET['bd'])){ $pdo->prepare('DELETE FROM banners WHERE banner_id=?')->execute([(int)$_GET['bd']]); header('Location: cms.php'); exit; }
if(isset($_POST['slug'])){ $slug=preg_replace('/[^a-z0-9-]/','',strtolower(str_replace(' ','-',$_POST['slug'])));
 $pdo->prepare('INSERT INTO pages(slug,title,body) VALUES(?,?,?) ON DUPLICATE KEY UPDATE title=VALUES(title),body=VALUES(body)')->execute([$slug,$_POST['title'],$_POST['body']]); audit($pdo,'save','page',0); header('Location: cms.php'); exit; }
if(isset($_GET['pd'])){ $pdo->prepare('DELETE FROM pages WHERE page_id=?')->execute([(int)$_GET['pd']]); header('Location: cms.php'); exit; }
$bs=$pdo->query('SELECT * FROM banners')->fetchAll(); $ps=$pdo->query('SELECT * FROM pages')->fetchAll(); $edit=null;
if(isset($_GET['pe'])){ $s=$pdo->prepare('SELECT * FROM pages WHERE page_id=?'); $s->execute([(int)$_GET['pe']]); $edit=$s->fetch(); } include '_head.php'; ?>
<h4>Homepage banners</h4><form method="post" class="row g-2 mb-3"><div class="col-md-3"><input name="b_title" class="form-control" placeholder="Title" required></div>
<div class="col-md-4"><input name="b_img" class="form-control" placeholder="Image URL" required></div><div class="col-md-3"><input name="b_link" class="form-control" placeholder="Link URL"></div>
<div class="col-md-2"><button class="btn btn-dark w-100"><i class="bi bi-plus-lg"></i> Add</button></div></form>
<table class="table bg-white mb-4"><?php foreach($bs as $b): ?><tr><td><?=e($b['title'])?></td><td><a href="?bt=<?=$b['banner_id']?>" class="badge bg-<?=$b['is_active']?'success':'secondary'?> text-decoration-none"><?=$b['is_active']?'Live':'Hidden'?></a></td>
<td class="text-end"><a class="text-danger" href="?bd=<?=$b['banner_id']?>"><i class="bi bi-trash"></i></a></td></tr><?php endforeach;?></table>
<h4>Static pages</h4><form method="post" class="mb-3"><div class="row g-2 mb-2"><div class="col-md-4"><input name="slug" value="<?=e($edit['slug']??'')?>" class="form-control" placeholder="slug e.g. faq" required></div>
<div class="col-md-8"><input name="title" value="<?=e($edit['title']??'')?>" class="form-control" placeholder="Title" required></div></div>
<textarea name="body" rows="6" class="form-control mb-2" placeholder="Content"><?=e($edit['body']??'')?></textarea><button class="btn btn-dark"><i class="bi bi-save"></i> Save page</button></form>
<table class="table bg-white"><?php foreach($ps as $p): ?><tr><td><?=e($p['title'])?> <span class="text-muted small">/<?=e($p['slug'])?></span></td>
<td class="text-end"><a href="?pe=<?=$p['page_id']?>"><i class="bi bi-pencil"></i></a> <a class="text-danger" href="?pd=<?=$p['page_id']?>"><i class="bi bi-trash"></i></a></td></tr><?php endforeach;?></table></div></body></html>
