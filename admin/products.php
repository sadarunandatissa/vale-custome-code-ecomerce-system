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
                    if ($newImage) {
                        if (!remove_product_image_file($newImage)) {
                            throw new RuntimeException('Product save failed and the uploaded image could not be removed.', 0, $ex);
                        }
                    }
                    throw $ex;
                }

                if ($newImage && $oldImage && !remove_product_image_file($oldImage['url'])) {
                    $error = 'Product saved, but its previous image could not be removed.';
                } else {
                    header('Location: products.php');
                    exit;
                }
            }
        }
    } else {
        $error = 'Unsupported product action.';
    }
}

$editing = null;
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
    (SELECT url FROM product_images WHERE product_id=p.product_id ORDER BY sort_order,image_id LIMIT 1) image_url
    FROM products p JOIN categories c USING(category_id) JOIN sections s USING(section_id)
    WHERE p.is_archived=0 ORDER BY p.product_id DESC")->fetchAll();
?>
<!doctype html><html><head><meta charset="utf-8"><title>Products</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet"></head><body class="bg-light"><div class="container py-4">
<a href="index.php"><i class="bi bi-arrow-left"></i> Dashboard</a>
<h4 class="my-3"><?= $editing ? 'Edit product' : 'Add product' ?></h4>
<?php if ($error): ?><div class="alert alert-danger"><?=e($error)?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="row g-2 mb-4">
<input type="hidden" name="action" value="save">
<?php if ($editing): ?><input type="hidden" name="product_id" value="<?=$editing['product_id']?>"><?php endif; ?>
<div class="col-md-4"><input name="title" class="form-control" placeholder="Title" value="<?=e($editing['title'] ?? '')?>" required></div>
<div class="col-md-4"><select name="category_id" class="form-select" required>
<?php foreach (['Men', 'Women'] as $section): $sectionCats = array_filter($cats, function ($cat) use ($section) { return $cat['section_name'] === $section; }); if ($sectionCats): ?>
<optgroup label="<?=$section?>"><?php foreach ($sectionCats as $cat): ?>
<option value="<?=$cat['category_id']?>" <?=($editing && (int)$editing['category_id'] === (int)$cat['category_id']) ? 'selected' : ''?>><?=e($cat['category_name'])?></option>
<?php endforeach; ?></optgroup><?php endif; endforeach; ?>
<?php if ($editing && isset($legacyCategory)): ?><optgroup label="Existing category"><option value="<?=$legacyCategory['category_id']?>" selected><?=e($legacyCategory['section_name'].' / '.$legacyCategory['category_name'])?></option></optgroup><?php endif; ?>
</select></div>
<div class="col-md-2"><input name="price" type="number" min="0" step="0.01" class="form-control" placeholder="Price (LKR)" value="<?=e($editing['price'] ?? '')?>" required></div>
<div class="col-md-2"><input name="sale_price" type="number" min="0" step="0.01" class="form-control" placeholder="Sale price (LKR)" value="<?=e($editing['sale_price'] ?? '')?>"></div>
<div class="col-md-4"><input name="image" type="file" accept="image/jpeg,image/png,image/webp,image/gif" class="form-control">
<div class="form-text">JPEG, PNG, WebP, or GIF; maximum 2 MB. Leave empty to keep the current image.</div></div>
<div class="col-md-2"><input name="stock" type="number" min="0" step="1" value="<?=$editing ? '' : '10'?>" class="form-control" placeholder="Stock per variant" <?=$editing ? '' : 'required'?>></div>
<div class="col-md-2"><select name="badge" class="form-select"><option value="">No badge</option>
<?php foreach (['New', 'Sale', 'Best Seller'] as $badge): ?><option value="<?=e($badge)?>" <?=($editing['badge'] ?? '') === $badge ? 'selected' : ''?>><?=e($badge)?></option><?php endforeach; ?></select></div>
<div class="col-12"><textarea name="description" class="form-control" placeholder="Description"><?=e($editing['description'] ?? '')?></textarea></div>
<?php if ($editing): ?><div class="col-12 form-text">Leave stock empty to keep current inventory; a value updates every size/color variant.</div><?php endif; ?>
<?php if (!empty($editing['image_url'])): ?><div class="col-12"><img src="<?=e(admin_product_image_src($editing['image_url']))?>" alt="Current product image" style="max-width:100px;max-height:120px;object-fit:cover"></div><?php endif; ?>
<div class="col-12"><button class="btn btn-dark"><i class="bi bi-<?=$editing ? 'check-lg' : 'plus-lg'?>"></i> <?=$editing ? 'Save changes' : 'Add product'?></button>
<?php if ($editing): ?> <a class="btn btn-outline-secondary" href="products.php">Cancel</a><?php endif; ?></div></form>
<h5>Products</h5><div class="table-responsive"><table class="table bg-white align-middle"><thead><tr><th>Image</th><th>Product</th><th>Category</th><th>Price</th><th class="text-end">Actions</th></tr></thead><tbody>
<?php foreach ($products as $product): ?><tr>
<td><?php if ($product['image_url']): ?><img src="<?=e(admin_product_image_src($product['image_url']))?>" alt="" style="width:48px;height:60px;object-fit:cover"><?php endif; ?></td>
<td><?=e($product['title'])?></td><td><?=e($product['section_name'].' / '.$product['category_name'])?></td><td><?=money($product['price'])?></td>
<td class="text-end"><a class="btn btn-sm btn-outline-dark" href="?edit=<?=$product['product_id']?>"><i class="bi bi-pencil"></i> Edit</a>
<form method="post" class="d-inline" onsubmit="return confirm('Delete this product from the catalog? Existing order history will be preserved.')">
<input type="hidden" name="action" value="delete"><input type="hidden" name="product_id" value="<?=$product['product_id']?>">
<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Delete</button></form></td></tr><?php endforeach; ?>
</tbody></table></div></div></body></html>
