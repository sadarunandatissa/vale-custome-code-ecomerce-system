<?php
require '../includes/db.php';
require_perm('products');

function save_product_image($file)
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (in_array($file['error'] ?? null, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        throw new RuntimeException('The image must be 2 MB or smaller.');
    }
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The image could not be uploaded.');
    }
    if (!is_uploaded_file($file['tmp_name']) || $file['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('Choose an image smaller than 2 MB.');
    }

    $imageInfo = @getimagesize($file['tmp_name']);
    $mime = $imageInfo['mime'] ?? '';
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];
    if (!$imageInfo || !isset($extensions[$mime])) {
        throw new RuntimeException('Upload a valid JPEG, PNG, WebP, or GIF image.');
    }

    $directory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'products';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('The product image folder could not be created.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($file['tmp_name'], $directory . DIRECTORY_SEPARATOR . $filename)) {
        throw new RuntimeException('The uploaded image could not be saved.');
    }

    return 'uploads/products/' . $filename;
}

function remove_product_image_file($url)
{
    if (!preg_match('~^uploads/products/[a-f0-9]{32}\.(jpg|png|webp|gif)$~D', (string)$url)) {
        return true;
    }
    $path = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $url);
    return !is_file($path) || unlink($path);
}

function admin_product_image_src($url)
{
    return strpos((string)$url, 'uploads/') === 0 ? '../' . $url : $url;
}

$error = '';
$cats = $pdo->query("SELECT c.category_id, c.category_name, s.section_name
    FROM categories c JOIN sections s USING(section_id)
    WHERE s.section_name IN ('Men', 'Women')
    ORDER BY s.section_id, c.category_name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id = (int)($_POST['product_id'] ?? 0);
        $s = $pdo->prepare('UPDATE products SET is_archived=1 WHERE product_id=? AND is_archived=0');
        $s->execute([$id]);
        if ($s->rowCount()) {
            audit($pdo, 'delete', 'product', $id);
            header('Location: products.php');
            exit;
        }
        $error = 'That product could not be found.';
    } elseif ($action === 'save') {
        $id = (int)($_POST['product_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $price = $_POST['price'] ?? '';
        $salePrice = trim($_POST['sale_price'] ?? '');
        $stockInput = trim($_POST['stock'] ?? '');
        $stock = $stockInput === '' && $id ? null : filter_var($stockInput, FILTER_VALIDATE_INT);
        $badge = trim($_POST['badge'] ?? '');
        $productExists = true;
        if ($id) {
            $s = $pdo->prepare('SELECT product_id FROM products WHERE product_id=? AND is_archived=0');
            $s->execute([$id]);
            $productExists = (bool)$s->fetchColumn();
        }
        $allowedCategoryIds = array_map('intval', array_column($cats, 'category_id'));
        if ($id && !in_array($categoryId, $allowedCategoryIds, true)) {
            $s = $pdo->prepare('SELECT category_id FROM products WHERE product_id=? AND category_id=? AND is_archived=0');
            $s->execute([$id, $categoryId]);
            if ($s->fetchColumn()) {
                $allowedCategoryIds[] = $categoryId;
            }
        }

        if (!$productExists) {
            $error = 'That product could not be found.';
        } elseif ($title === '') {
            $error = 'Enter a product title.';
        } elseif (!in_array($categoryId, $allowedCategoryIds, true)) {
            $error = 'Choose a Men or Women product category.';
        } elseif (!is_numeric($price) || (float)$price < 0) {
            $error = 'Enter a valid product price.';
        } elseif ($salePrice !== '' && (!is_numeric($salePrice) || (float)$salePrice < 0)) {
            $error = 'Enter a valid sale price.';
        } elseif ($stock === false || ($stock !== null && $stock < 0) || (!$id && $stock === null)) {
            $error = 'Stock must be a non-negative whole number.';
        } elseif ($badge !== '' && !in_array($badge, ['New', 'Sale', 'Best Seller'], true)) {
            $error = 'Choose a valid product badge.';
        } else {
            try {
                $newImage = save_product_image($_FILES['image'] ?? []);
            } catch (RuntimeException $ex) {
                $error = $ex->getMessage();
                $newImage = null;
            }

            if (!$error) {
                $oldImage = null;
                $failed = false;
                $pdo->beginTransaction();
                try {
                    if ($id) {
                        $s = $pdo->prepare('SELECT product_id FROM products WHERE product_id=? AND is_archived=0');
                        $s->execute([$id]);
                        if (!$s->fetchColumn()) {
                            throw new RuntimeException('That product could not be found.');
                        }
                        $pdo->prepare('UPDATE products SET category_id=?,title=?,description=?,price=?,sale_price=?,badge=? WHERE product_id=?')
                            ->execute([$categoryId, $title, $description, $price, $salePrice !== '' ? $salePrice : null, $badge !== '' ? $badge : null, $id]);
                        if ($stock !== null) {
                            $pdo->prepare('UPDATE product_variants SET stock_qty=? WHERE product_id=?')->execute([$stock, $id]);
                        }
                        $s = $pdo->prepare('SELECT image_id,url FROM product_images WHERE product_id=? ORDER BY sort_order,image_id LIMIT 1');
                        $s->execute([$id]);
                        $oldImage = $s->fetch();
                        if ($newImage) {
                            if ($oldImage) {
                                $pdo->prepare('UPDATE product_images SET url=? WHERE image_id=?')->execute([$newImage, $oldImage['image_id']]);
                            } else {
                                $pdo->prepare('INSERT INTO product_images(product_id,url) VALUES(?,?)')->execute([$id, $newImage]);
                            }
                        }
                        audit($pdo, 'update', 'product', $id);
                    } else {
                        $pdo->prepare('INSERT INTO products(category_id,title,description,price,sale_price,badge) VALUES(?,?,?,?,?,?)')
                            ->execute([$categoryId, $title, $description, $price, $salePrice !== '' ? $salePrice : null, $badge !== '' ? $badge : null]);
                        $id = (int)$pdo->lastInsertId();
                        if ($newImage) {
                            $pdo->prepare('INSERT INTO product_images(product_id,url) VALUES(?,?)')->execute([$id, $newImage]);
                        }
                        $colors = $pdo->query('SELECT color_id FROM colors')->fetchAll();
                        $sizes = $pdo->query('SELECT size_id FROM sizes')->fetchAll();
                        $variant = $pdo->prepare('INSERT INTO product_variants(product_id,color_id,size_id,sku,stock_qty) VALUES(?,?,?,?,?)');
                        foreach ($colors as $color) {
                            foreach ($sizes as $size) {
                                $variant->execute([$id, $color['color_id'], $size['size_id'], "P$id-{$color['color_id']}-{$size['size_id']}", $stock]);
                            }
                        }
                        audit($pdo, 'create', 'product', $id);
                    }
                    $pdo->commit();
                } catch (Throwable $ex) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $failed = true;
                    $error = $ex instanceof RuntimeException ? $ex->getMessage() : 'The product could not be saved. Please try again.';
                    if ($newImage && !remove_product_image_file($newImage)) {
                        $error .= ' The uploaded image could not be removed.';
                    }
                }

                if (!$failed) {
                    if ($newImage && $oldImage && !remove_product_image_file($oldImage['url'])) {
                        $error = 'Product saved, but its previous image could not be removed.';
                    } else {
                        header('Location: products.php');
                        exit;
                    }
                }
            }
        }
    } else {
        $error = 'Unsupported product action.';
    }
}

$editing = null;
$legacyCategory = null;
$editId = (int)($_GET['edit'] ?? 0);
if ($editId) {
    $s = $pdo->prepare('SELECT p.*,
        (SELECT url FROM product_images WHERE product_id=p.product_id ORDER BY sort_order,image_id LIMIT 1) image_url
        FROM products p WHERE p.product_id=? AND p.is_archived=0');
    $s->execute([$editId]);
    $editing = $s->fetch();
    if (!$editing) {
        $error = 'That product could not be found.';
    } elseif (!in_array((int)$editing['category_id'], array_map('intval', array_column($cats, 'category_id')), true)) {
        $s = $pdo->prepare('SELECT c.category_id,c.category_name,s.section_name FROM categories c JOIN sections s USING(section_id) WHERE c.category_id=?');
        $s->execute([$editing['category_id']]);
        $legacyCategory = $s->fetch();
        if ($legacyCategory) {
            $cats[] = $legacyCategory;
        }
    }
}

$products = $pdo->query("SELECT p.*,c.category_name,s.section_name,
    (SELECT url FROM product_images WHERE product_id=p.product_id ORDER BY sort_order,image_id LIMIT 1) image_url,
    (SELECT COALESCE(SUM(stock_qty),0) FROM product_variants WHERE product_id=p.product_id) stock
    FROM products p JOIN categories c USING(category_id) JOIN sections s USING(section_id)
    WHERE p.is_archived=0 ORDER BY p.product_id DESC")->fetchAll();

// form values: keep what was typed after an error, otherwise the product being edited
$posted = $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save' && $error;
$val = function ($key, $default = '') use ($posted, $editing) {
    if ($posted) return $_POST[$key] ?? $default;
    return $editing[$key] ?? $default;
};
$selCat = $posted ? (int)($_POST['category_id'] ?? 0) : (int)($editing['category_id'] ?? 0);
$selBadge = $val('badge');
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Products - VALE Admin</title><link rel="icon" href="../uploads/Vale_%20Curated%20Silhouettes.png">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
body{background:#0b0d12;color:#f2f1ec}
.va{--card:#12151c;--line:#232733;--muted:#8d93a1;--gold:#c9a96e;--gold-2:#dcbf86;max-width:1240px;margin:0 auto;padding:1.75rem 1rem 3rem;overflow-x:clip}
.js .rv{opacity:0;transform:translateY(20px);transition:opacity .6s ease,transform .6s ease;transition-delay:var(--d,0s)}
.js .rv.in{opacity:1;transform:none}

/* top bar (same as dashboard) */
.va-nav{position:sticky;top:0;z-index:50;display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;padding:.85rem 1.25rem;background:rgba(13,15,20,.92);backdrop-filter:blur(10px);border-bottom:1px solid var(--line)}
.va-brand{display:inline-flex;align-items:center;gap:.8rem;color:#fff;letter-spacing:.4em;font-weight:300;font-size:1.25rem;text-decoration:none}
.va-brand img{height:38px;width:auto;max-width:160px;object-fit:contain}
.va-brand small{letter-spacing:.2em;font-size:.62rem;color:var(--gold);margin-left:.7rem;text-transform:uppercase}
.va-links{display:flex;flex-wrap:wrap;align-items:center;gap:.25rem}
.va-links a{color:#b7bcc8!important;text-decoration:none;font-size:.85rem;padding:.45rem .8rem;border-radius:99px;margin:0!important;transition:.25s}
.va-links a:hover{color:#fff!important;background:#1b1f29}.va-links a i{color:var(--gold)}
.va-out{color:#8d93a1!important}.va-out:hover{color:#eb8a8a!important}

.va-head{display:flex;justify-content:space-between;align-items:flex-end;gap:1rem;flex-wrap:wrap;margin-bottom:1.5rem}
.va-eyebrow{font-size:.72rem;letter-spacing:.22em;text-transform:uppercase;color:var(--gold)}
.va-head h1{font-family:Georgia,serif;font-size:clamp(1.9rem,4vw,2.8rem);letter-spacing:-.04em;color:#fff;margin:.4rem 0 0;line-height:1.05}
.va-head h1 em{font-style:italic;font-weight:400;color:var(--gold)}
.va-back{color:var(--muted);text-decoration:none;font-size:.88rem}.va-back:hover{color:var(--gold)}

.va-alert{display:flex;gap:.75rem;align-items:center;margin-bottom:1.25rem;padding:.95rem 1.15rem;border:1px solid #5a2c2c;background:#241010;color:#eb9a9a;border-radius:.85rem;animation:vshake .4s}
@keyframes vshake{25%{transform:translateX(-6px)}75%{transform:translateX(6px)}}

.va-panel{background:var(--card);border:1px solid var(--line);border-radius:1.1rem;padding:clamp(1.15rem,3vw,1.75rem);margin-bottom:1.5rem}
.va-panel.editing{border-color:var(--gold);box-shadow:0 0 0 .2rem rgba(201,169,110,.12)}
.va-ph{display:flex;justify-content:space-between;align-items:center;gap:1rem;margin-bottom:1.25rem;flex-wrap:wrap}
.va-ph h2{display:flex;align-items:center;gap:.6rem;font-size:.75rem;letter-spacing:.2em;text-transform:uppercase;color:var(--gold);margin:0}

/* form */
.pf{display:grid;grid-template-columns:260px minmax(0,1fr);gap:1.75rem;align-items:start}
.pf-drop{position:relative;display:block;aspect-ratio:3/4;border:1px dashed #343a4a;border-radius:1rem;background:#0f1218;overflow:hidden;cursor:pointer;transition:.25s}
.pf-drop:hover,.pf-drop.over{border-color:var(--gold);background:#141822}
.pf-drop input{position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%}
.pf-ph{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:.5rem;text-align:center;padding:1rem;color:var(--muted);font-size:.85rem;pointer-events:none}
.pf-ph i{font-size:2rem;color:var(--gold)}.pf-ph small{color:#626878;font-size:.74rem}
.pf-drop img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;display:none}
.pf-drop.has img{display:block}.pf-drop.has .pf-ph{display:none}
.pf-chg{position:absolute;left:.6rem;right:.6rem;bottom:.6rem;z-index:2;display:none;text-align:center;padding:.45rem;border-radius:.6rem;background:rgba(13,15,20,.85);backdrop-filter:blur(6px);color:#d6d8de;font-size:.78rem;pointer-events:none}
.pf-drop.has .pf-chg{display:block}
.pf-hint{font-size:.76rem;color:#626878;margin-top:.6rem;line-height:1.5}
.pf-hint.bad{color:#eb9a9a}

.pf-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:.85rem}
.pf-f{grid-column:span 6;position:relative}.pf-f.h{grid-column:span 3}.pf-f.t{grid-column:span 2}
.pf-f input,.pf-f select,.pf-f textarea{width:100%;background:#0b0d12;border:1px solid var(--line);border-radius:.8rem;color:#fff;padding:1.45rem 1rem .45rem;font-size:.95rem;transition:.25s}
.pf-f input,.pf-f select{height:58px}
.pf-f textarea{min-height:120px;resize:vertical;padding-top:1.7rem}
.pf-f select{appearance:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' fill='none' stroke='%238d93a1' stroke-width='2'%3E%3Cpath d='M1 1l5 5 5-5'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 1rem center;padding-right:2.4rem}
.pf-f label{position:absolute;left:1rem;top:.62rem;font-size:.66rem;letter-spacing:.1em;text-transform:uppercase;color:var(--gold);pointer-events:none}
.pf-f input::placeholder,.pf-f textarea::placeholder{color:#4d5362}
.pf-f input:focus,.pf-f select:focus,.pf-f textarea:focus{outline:0;border-color:var(--gold);box-shadow:0 0 0 .2rem rgba(201,169,110,.18)}
.pf-f option,.pf-f optgroup{background:#12151c;color:#fff}
.pf-note{font-size:.76rem;color:#626878;margin:.4rem .15rem 0}
.pf-off{display:none;position:absolute;right:.8rem;top:.8rem;padding:.2rem .6rem;border-radius:99px;background:rgba(201,169,110,.15);border:1px solid rgba(201,169,110,.4);color:var(--gold);font-size:.72rem;font-weight:700}
.pf-off.show{display:block}
.pf-badges{display:flex;flex-wrap:wrap;gap:.5rem}
.pf-badges label{position:static;text-transform:none;letter-spacing:0;font-size:.82rem;color:#b7bcc8;display:block;cursor:pointer;pointer-events:auto}
.pf-badges input{position:absolute;opacity:0;width:0;height:0}
.pf-badges span{display:inline-flex;align-items:center;height:38px;padding:0 1rem;border:1px solid var(--line);border-radius:99px;transition:.25s}
.pf-badges label:hover span{border-color:#343a4a}
.pf-badges input:checked+span{background:var(--gold);border-color:var(--gold);color:#0b0d12;font-weight:600}
.pf-badges input:focus-visible+span{box-shadow:0 0 0 .2rem rgba(201,169,110,.3)}
.pf-title{display:block;font-size:.66rem;letter-spacing:.1em;text-transform:uppercase;color:var(--gold);margin-bottom:.55rem}

.pf-actions{display:flex;flex-wrap:wrap;gap:.75rem;margin-top:.5rem}
.btn-g{display:inline-flex;align-items:center;justify-content:center;gap:.5rem;height:50px;padding:0 1.6rem;border:0;border-radius:99px;background:var(--gold);color:#0b0d12;font-weight:700;cursor:pointer;text-decoration:none;transition:.25s}
.btn-g:hover:not(:disabled){background:var(--gold-2);transform:translateY(-2px);box-shadow:0 10px 26px rgba(201,169,110,.25);color:#0b0d12}
.btn-g:disabled{opacity:.75;cursor:wait}
.btn-o{display:inline-flex;align-items:center;justify-content:center;gap:.5rem;height:50px;padding:0 1.4rem;border:1px solid #2f3442;border-radius:99px;color:#d6d8de;text-decoration:none;font-weight:600;background:none;cursor:pointer;transition:.25s}
.btn-o:hover{border-color:var(--gold);color:var(--gold)}
.spin{display:none;width:16px;height:16px;border:2px solid rgba(11,13,18,.3);border-top-color:#0b0d12;border-radius:50%;animation:vspin .7s linear infinite}
@keyframes vspin{to{transform:rotate(360deg)}}
.btn-g.load .spin{display:block}.btn-g.load .bi{display:none}

/* product list */
.pl-search{position:relative;flex:1;max-width:320px;min-width:180px}
.pl-search i{position:absolute;left:1rem;top:50%;transform:translateY(-50%);color:var(--muted)}
.pl-search input{width:100%;height:42px;background:#0b0d12;border:1px solid var(--line);border-radius:99px;color:#fff;padding:0 1rem 0 2.6rem;transition:.25s}
.pl-search input:focus{outline:0;border-color:var(--gold);box-shadow:0 0 0 .2rem rgba(201,169,110,.18)}
.pl-search input::placeholder{color:#626878}
.va-scroll{overflow-x:auto}
.va-table{width:100%;min-width:680px;border-collapse:collapse}
.va-table th{font-size:.68rem;letter-spacing:.16em;text-transform:uppercase;color:var(--muted);font-weight:600;padding:.5rem .7rem;text-align:left;border-bottom:1px solid var(--line)}
.va-table td{padding:.75rem .7rem;border-bottom:1px solid var(--line);color:#e6e7eb;font-size:.9rem;vertical-align:middle}
.va-table tr:last-child td{border-bottom:0}
.va-table tbody tr{transition:background .2s}.va-table tbody tr:hover{background:#151922}
.va-table tr.hide{display:none}.va-table tr.cur{background:rgba(201,169,110,.07)}
.pl-th{width:50px;aspect-ratio:3/4;border-radius:.5rem;object-fit:cover;background:#0f1218;border:1px solid var(--line);display:block}
.pl-noimg{width:50px;aspect-ratio:3/4;border-radius:.5rem;background:#0f1218;border:1px dashed #343a4a;display:grid;place-items:center;color:#4d5362}
.pl-name{color:#fff;font-weight:600}.pl-sub{display:block;color:var(--muted);font-size:.78rem}
.pill{display:inline-flex;align-items:center;gap:.4rem;height:26px;padding:0 .75rem;border-radius:99px;font-size:.72rem;font-weight:600;white-space:nowrap}
.pill:before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}
.pill.green{background:rgba(111,207,151,.12);color:#6fcf97}.pill.amber{background:rgba(232,201,138,.12);color:#e8c98a}.pill.red{background:rgba(235,106,106,.12);color:#eb8a8a}
.pill.gold{background:rgba(201,169,110,.14);color:var(--gold)}.pill.gold:before{display:none}
.pl-price b{color:#fff}.pl-price del{color:#6c7280;font-size:.8rem;margin-left:.4rem}
.pl-act{display:flex;justify-content:flex-end;gap:.4rem}
.ib{width:38px;height:38px;border-radius:50%;border:1px solid var(--line);background:none;color:#b7bcc8;display:grid;place-items:center;text-decoration:none;cursor:pointer;transition:.25s}
.ib:hover{border-color:var(--gold);color:var(--gold);transform:translateY(-2px)}.ib.del:hover{border-color:#eb6a6a;color:#eb6a6a}
.va-none{text-align:center;color:var(--muted);padding:2rem 0;font-size:.9rem}.va-none i{display:block;font-size:1.8rem;color:var(--gold);margin-bottom:.4rem}

/* delete dialog */
.dlg{border:1px solid #343a4a;border-radius:1.1rem;background:#12151c;color:#f2f1ec;padding:1.75rem;max-width:420px;width:calc(100% - 2rem)}
.dlg::backdrop{background:rgba(5,6,9,.7);backdrop-filter:blur(3px)}
.dlg[open]{animation:vpop .25s ease}@keyframes vpop{from{opacity:0;transform:scale(.95)}}
.dlg i.big{display:grid;place-items:center;width:56px;height:56px;border-radius:50%;background:rgba(235,106,106,.12);color:#eb8a8a;font-size:1.5rem;margin-bottom:1rem}
.dlg h3{font-family:Georgia,serif;font-size:1.5rem;letter-spacing:-.03em;color:#fff;margin:0 0 .5rem}
.dlg p{color:var(--muted);line-height:1.6;margin:0 0 1.5rem;font-size:.92rem}
.dlg .acts{display:flex;gap:.6rem;justify-content:flex-end}
.btn-r{display:inline-flex;align-items:center;gap:.5rem;height:46px;padding:0 1.4rem;border:0;border-radius:99px;background:#eb6a6a;color:#fff;font-weight:700;cursor:pointer;transition:.25s}
.btn-r:hover{background:#f07f7f}

@media(max-width:860px){.pf{grid-template-columns:1fr}.pf-drop{max-width:260px}}
@media(max-width:575.98px){.pf-f.h,.pf-f.t{grid-column:span 6}}
@media(prefers-reduced-motion:reduce){.va *,.dlg{transition:none!important;animation:none!important}.js .rv{opacity:1;transform:none}}
</style>
<script>document.documentElement.classList.add('js')</script>
</head><body>

<nav class="va-nav">
  <a class="va-brand" href="index.php"><img src="../uploads/Vale_%20Curated%20Silhouettes.png" alt="VALE"><small>Admin</small></a>
  <div class="va-links"><?php include '_links.php'; ?><a class="va-out" href="../logout.php" aria-label="Sign out"><i class="bi bi-box-arrow-right"></i></a></div>
</nav>

<div class="va">
  <div class="va-head rv">
    <div><span class="va-eyebrow">Catalog</span><h1><?= $editing ? 'Edit <em>product</em>.' : 'Manage <em>products</em>.' ?></h1></div>
    <a class="va-back" href="index.php"><i class="bi bi-arrow-left me-1"></i>Dashboard</a>
  </div>

  <?php if ($error): ?><div class="va-alert" role="alert"><i class="bi bi-exclamation-circle fs-5"></i><span><?=e($error)?></span></div><?php endif; ?>

  <section class="va-panel rv<?= $editing ? ' editing' : '' ?>" id="form">
    <div class="va-ph"><h2><i class="bi bi-<?= $editing ? 'pencil-square' : 'plus-circle' ?>"></i><?= $editing ? 'Edit product' : 'Add product' ?></h2>
      <?php if ($editing): ?><a class="btn-o" style="height:40px" href="products.php"><i class="bi bi-x-lg"></i> Cancel</a><?php endif; ?></div>

    <form method="post" enctype="multipart/form-data" id="pform" novalidate>
      <input type="hidden" name="action" value="save">
      <?php if ($editing): ?><input type="hidden" name="product_id" value="<?=$editing['product_id']?>"><?php endif; ?>
      <div class="pf">
        <div>
          <label class="pf-drop<?= !empty($editing['image_url']) ? ' has' : '' ?>" id="drop">
            <input type="file" name="image" id="img" accept="image/jpeg,image/png,image/webp,image/gif">
            <span class="pf-ph"><i class="bi bi-cloud-arrow-up"></i>Drop an image here or click to browse<small>JPEG, PNG, WebP or GIF, up to 2 MB</small></span>
            <img id="prev" alt="Product image preview" src="<?= !empty($editing['image_url']) ? e(admin_product_image_src($editing['image_url'])) : '' ?>">
            <span class="pf-chg"><i class="bi bi-arrow-repeat me-1"></i>Click or drop to replace</span>
          </label>
          <div class="pf-hint" id="imgHint"><?= $editing ? 'Leave empty to keep the current image.' : 'A 3:4 portrait photo works best.' ?></div>
        </div>

        <div class="pf-grid">
          <div class="pf-f"><input name="title" id="f-title" placeholder="e.g. Linen Camp Shirt" value="<?=e($val('title'))?>" required><label for="f-title">Title</label></div>
          <div class="pf-f"><select name="category_id" id="f-cat" required>
            <?php foreach (['Men', 'Women'] as $section): $sectionCats = array_filter($cats, function ($cat) use ($section) { return $cat['section_name'] === $section; }); if ($sectionCats): ?>
              <optgroup label="<?=$section?>"><?php foreach ($sectionCats as $cat): ?>
                <option value="<?=$cat['category_id']?>" <?= $selCat === (int)$cat['category_id'] ? 'selected' : '' ?>><?=e($cat['category_name'])?></option>
              <?php endforeach; ?></optgroup>
            <?php endif; endforeach; ?>
            <?php if ($editing && $legacyCategory): ?><optgroup label="Existing category"><option value="<?=$legacyCategory['category_id']?>" selected><?=e($legacyCategory['section_name'].' / '.$legacyCategory['category_name'])?></option></optgroup><?php endif; ?>
          </select><label for="f-cat">Category</label></div>

          <div class="pf-f h"><input name="price" id="f-price" type="number" min="0" step="0.01" placeholder="0.00" value="<?=e($val('price'))?>" required><label for="f-price">Price</label></div>
          <div class="pf-f h"><input name="sale_price" id="f-sale" type="number" min="0" step="0.01" placeholder="Optional" value="<?=e($val('sale_price'))?>"><label for="f-sale">Sale price</label><span class="pf-off" id="off"></span></div>

          <div class="pf-f"><input name="stock" id="f-stock" type="number" min="0" step="1" placeholder="<?= $editing ? 'Leave empty to keep current stock' : 'e.g. 10' ?>" value="<?= $posted ? e($_POST['stock'] ?? '') : ($editing ? '' : '10') ?>" <?= $editing ? '' : 'required' ?>><label for="f-stock">Stock per variant</label>
            <div class="pf-note"><?= $editing ? 'A value here updates every size and color variant.' : 'Every size and color combination starts with this much stock.' ?></div></div>

          <div class="pf-f"><span class="pf-title">Badge</span><div class="pf-badges">
            <label><input type="radio" name="badge" value="" <?= $selBadge === '' ? 'checked' : '' ?>><span>None</span></label>
            <?php foreach (['New', 'Sale', 'Best Seller'] as $b): ?><label><input type="radio" name="badge" value="<?=e($b)?>" <?= $selBadge === $b ? 'checked' : '' ?>><span><?=e($b)?></span></label><?php endforeach; ?>
          </div></div>

          <div class="pf-f"><textarea name="description" id="f-desc" placeholder="Fabric, fit, care instructions..."><?=e($val('description'))?></textarea><label for="f-desc">Description</label></div>
        </div>
      </div>
      <div class="pf-actions"><button class="btn-g" id="save"><i class="bi bi-<?= $editing ? 'check-lg' : 'plus-lg' ?>"></i><span class="spin"></span><span id="savel"><?= $editing ? 'Save changes' : 'Add product' ?></span></button></div>
    </form>
  </section>

  <section class="va-panel rv" style="--d:.08s">
    <div class="va-ph"><h2><i class="bi bi-grid"></i>Products <span style="color:var(--muted);letter-spacing:0;text-transform:none" id="cnt">(<?=count($products)?>)</span></h2>
      <div class="pl-search"><i class="bi bi-search"></i><input type="search" id="q" placeholder="Search products" aria-label="Search products"></div></div>
    <div class="va-scroll"><table class="va-table">
      <thead><tr><th>Image</th><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
      <?php foreach ($products as $p): $st = (int)$p['stock']; ?>
        <tr data-t="<?=e(strtolower($p['title'] . ' ' . $p['section_name'] . ' ' . $p['category_name']))?>" class="<?= $editing && (int)$editing['product_id'] === (int)$p['product_id'] ? 'cur' : '' ?>">
          <td><?php if ($p['image_url']): ?><img class="pl-th" src="<?=e(admin_product_image_src($p['image_url']))?>" alt="" loading="lazy"><?php else: ?><span class="pl-noimg"><i class="bi bi-image"></i></span><?php endif; ?></td>
          <td><span class="pl-name"><?=e($p['title'])?></span><?php if ($p['badge']): ?><span class="pl-sub"><span class="pill gold"><?=e($p['badge'])?></span></span><?php endif; ?></td>
          <td><?=e($p['section_name'])?><span class="pl-sub"><?=e($p['category_name'])?></span></td>
          <td class="pl-price"><?php if ($p['sale_price']): ?><b><?=money($p['sale_price'])?></b><del><?=money($p['price'])?></del><?php else: ?><b><?=money($p['price'])?></b><?php endif; ?></td>
          <td><span class="pill <?= $st <= 0 ? 'red' : ($st <= 10 ? 'amber' : 'green') ?>"><?= $st <= 0 ? 'Out of stock' : $st . ' in stock' ?></span></td>
          <td><div class="pl-act">
            <a class="ib" href="?edit=<?=$p['product_id']?>#form" aria-label="Edit <?=e($p['title'])?>" title="Edit"><i class="bi bi-pencil"></i></a>
            <button type="button" class="ib del" data-id="<?=$p['product_id']?>" data-name="<?=e($p['title'])?>" aria-label="Delete <?=e($p['title'])?>" title="Delete"><i class="bi bi-trash"></i></button>
          </div></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php if (!$products): ?><div class="va-none"><i class="bi bi-bag"></i>No products yet. Add your first one above.</div><?php endif; ?>
    <div class="va-none" id="nomatch" style="display:none"><i class="bi bi-search"></i>No products match your search.</div>
  </section>
</div>

<dialog class="dlg" id="dlg">
  <form method="post">
    <input type="hidden" name="action" value="delete"><input type="hidden" name="product_id" id="dlgid">
    <i class="big bi bi-trash"></i>
    <h3>Delete this product?</h3>
    <p><b id="dlgname" style="color:#fff"></b> will be removed from the catalog. Existing order history is preserved.</p>
    <div class="acts"><button type="button" class="btn-o" style="height:46px" id="dlgno">Cancel</button><button class="btn-r"><i class="bi bi-trash"></i> Delete</button></div>
  </form>
</dialog>

<script>
(function () {
  var $ = function (id) { return document.getElementById(id); };
  var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (es) {
    es.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
  }, {threshold: 0.08}) : null;
  document.querySelectorAll('.rv').forEach(function (el) { io ? io.observe(el) : el.classList.add('in'); });

  // image upload: preview, drag and drop, size check
  var drop = $('drop'), inp = $('img'), prev = $('prev'), hint = $('imgHint'), hintText = hint.textContent;
  function showFile(f) {
    if (!f) return;
    if (f.size > 2 * 1024 * 1024) { hint.textContent = 'That image is over 2 MB. Choose a smaller one.'; hint.className = 'pf-hint bad'; inp.value = ''; return; }
    if (!/^image\/(jpeg|png|webp|gif)$/.test(f.type)) { hint.textContent = 'Use a JPEG, PNG, WebP or GIF image.'; hint.className = 'pf-hint bad'; inp.value = ''; return; }
    prev.src = URL.createObjectURL(f); drop.classList.add('has'); hint.textContent = f.name + ' (' + Math.round(f.size / 1024) + ' KB)'; hint.className = 'pf-hint';
  }
  inp.onchange = function () { showFile(inp.files[0]); };
  ['dragenter', 'dragover'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('over'); }); });
  ['dragleave', 'drop'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.remove('over'); }); });
  drop.addEventListener('drop', function (e) {
    var f = e.dataTransfer.files[0]; if (!f) return;
    try { var dt = new DataTransfer(); dt.items.add(f); inp.files = dt.files; } catch (x) {}
    showFile(f);
  });

  // live discount badge
  var price = $('f-price'), sale = $('f-sale'), off = $('off');
  function calc() {
    var p = parseFloat(price.value), s = parseFloat(sale.value);
    if (p > 0 && s >= 0 && sale.value !== '' && s < p) { off.textContent = '-' + Math.round((1 - s / p) * 100) + '%'; off.classList.add('show'); } else off.classList.remove('show');
  }
  price.oninput = sale.oninput = calc; calc();

  // validation + saving state
  var f = $('pform'), b = $('save');
  f.addEventListener('submit', function (e) {
    if (!f.checkValidity()) { e.preventDefault(); f.reportValidity(); return; }
    b.classList.add('load'); b.disabled = true; $('savel').textContent = 'Saving...';
  });

  // search
  var rows = document.querySelectorAll('.va-table tbody tr'), q = $('q'), cnt = $('cnt'), nm = $('nomatch');
  q.oninput = function () {
    var t = q.value.trim().toLowerCase(), n = 0;
    rows.forEach(function (r) { var ok = !t || r.dataset.t.indexOf(t) > -1; r.classList.toggle('hide', !ok); if (ok) n++; });
    cnt.textContent = '(' + n + ')'; nm.style.display = n || !rows.length ? 'none' : 'block';
  };

  // delete dialog (falls back to a plain confirm if <dialog> is unsupported)
  var dlg = $('dlg');
  document.querySelectorAll('.ib.del').forEach(function (btn) { btn.onclick = function () {
    if (typeof dlg.showModal !== 'function') {
      if (confirm('Delete "' + btn.dataset.name + '" from the catalog? Existing order history will be preserved.')) {
        var fm = document.createElement('form'); fm.method = 'post';
        fm.innerHTML = '<input name="action" value="delete"><input name="product_id" value="' + btn.dataset.id + '">'; document.body.appendChild(fm); fm.submit();
      } return;
    }
    $('dlgid').value = btn.dataset.id; $('dlgname').textContent = btn.dataset.name; dlg.showModal();
  }; });
  $('dlgno').onclick = function () { dlg.close(); };
  dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
})();
</script>
</body></html>