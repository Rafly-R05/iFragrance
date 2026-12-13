<?php require_once __DIR__ . '/../includes/orders.php'; $A = require_admin();
$id = (int)get('id'); $p = $id ? one('SELECT * FROM products WHERE product_id=?', [$id]) : null; if ($id && !$p) redirect('admin/products.php');
$cats = all('SELECT * FROM categories ORDER BY name'); $sel = $id ? array_column(all('SELECT category_id FROM product_categories WHERE product_id=?', [$id]), 'category_id') : []; $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $f = ['name', 'brand', 'family', 'top_notes', 'middle_notes', 'base_notes', 'scent_profile', 'description', 'color']; $d = []; foreach ($f as $k) $d[$k] = post($k);
    $d['size_ml'] = (int)post('size_ml'); $d['price'] = (float)post('price'); $d['stock'] = (int)post('stock'); $d['is_active'] = isset($_POST['is_active']) ? 1 : 0;
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $d['color'])) $d['color'] = '#B8A088';
    $img = $p['image'] ?? null;
    $newImage = null;
    foreach (['name'=>150,'brand'=>100,'family'=>40,'top_notes'=>200,'middle_notes'=>200,'base_notes'=>200,'scent_profile'=>200,'description'=>10000] as $key=>$limit) {
        if (mb_strlen($d[$key]) > $limit) $err = "Kolom $key maksimal $limit karakter.";
    }
    if ($d['name'] === '' || $d['brand'] === '' || !preg_match('/^[1-9]\d{0,8}$/D', post('size_ml'))
        || !preg_match('/^\d{1,10}$/D', post('price')) || !preg_match('/^\d{1,9}$/D', post('stock'))) {
        $err = 'Periksa nama, brand, ukuran, harga rupiah dan stok.';
    }
    $file = $_FILES['image'] ?? [];
    if (!$err && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $info = $file['error'] === UPLOAD_ERR_OK ? @getimagesize($file['tmp_name']) : false;
        $ext = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$info['mime'] ?? ''] ?? null;
        if (!$ext || $file['size'] > 2097152 || $info[0] * $info[1] > 40000000) {
            $err = 'Gambar harus JPG/PNG/WEBP maksimal 2 MB dan 40 megapiksel.';
        } else {
            $img = bin2hex(random_bytes(16)) . '.' . $ext;
            $newImage = ROOT . '/uploads/products/' . $img;
            if (!move_uploaded_file($file['tmp_name'], $newImage)) $err = 'Gambar gagal disimpan. Periksa izin folder produk.';
        }
    }
    if (!$err) {
      try {
        db()->beginTransaction();
        if ($id) {
            $current = one('SELECT stock,image FROM products WHERE product_id=? FOR UPDATE', [$id]);
            if (!$current || (string)$current['stock'] !== post('original_stock') || $current['image'] !== $p['image']) {
                throw new DomainException('Data produk berubah. Muat ulang sebelum menyimpan.');
            }
        }
        $cols = array_merge($f, ['size_ml', 'price', 'stock', 'is_active']);
        if ($id) { q('UPDATE products SET ' . implode('=?,', $cols) . '=?, image=? WHERE product_id=?', [...array_map(fn($k) => $d[$k], $cols), $img, $id]); }
        else { q('INSERT INTO products (' . implode(',', $cols) . ',image) VALUES (' . implode(',', array_fill(0, count($cols) + 1, '?')) . ')', [...array_map(fn($k) => $d[$k], $cols), $img]); $id = (int)db()->lastInsertId(); }
        q('DELETE FROM product_categories WHERE product_id=?', [$id]);
        foreach ((array)($_POST['cats'] ?? []) as $c) q('INSERT IGNORE INTO product_categories (product_id,category_id) VALUES (?,?)', [$id, (int)$c]);
        db()->commit();
        if ($newImage && !empty($p['image'])) @unlink(ROOT . '/uploads/products/' . basename($p['image']));
        flash('ok', 'Produk disimpan.'); redirect('admin/products.php');
      } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        if ($newImage) @unlink($newImage);
        if ($e instanceof DomainException) { flash('error', $e->getMessage()); redirect('admin/product_form.php?id='.$id); }
        error_log('Product save: '.$e->getMessage());
        $err = 'Produk gagal disimpan. Periksa isian lalu coba lagi.';
      }
    }
    $p = array_merge($p ?? [], $d); $sel = array_map('intval', (array)($_POST['cats'] ?? []));
}
$title = $p ? 'Edit produk' : 'Tambah produk'; $page = 'products'; require __DIR__ . '/_top.php';
$v = fn($k, $d = '') => e($p[$k] ?? $d); ?>
<p><a href="products.php">← Products</a></p><h1><?= $title ?></h1><?php if ($err): ?><p class="badge bad" style="display:block;border-radius:10px;padding:10px 14px"><?= e($err) ?></p><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="card" style="max-width:820px"><?= csrf_field() ?><input type="hidden" name="original_stock" value="<?= e(post('original_stock', (string)($p['stock'] ?? ''))) ?>">
<div class="grid2"><div><label>Nama</label><input type="text" name="name" required value="<?= $v('name') ?>"></div><div><label>Brand</label><input type="text" name="brand" required value="<?= $v('brand', 'iFragrance') ?>"></div>
<div><label>Ukuran (ml)</label><input type="number" name="size_ml" min="1" required value="<?= $v('size_ml', 50) ?>"></div><div><label>Harga (Rp)</label><input type="number" name="price" min="0" step="1" required value="<?= $v('price') ?>"></div>
<div><label>Stok</label><input type="number" name="stock" min="0" required value="<?= $v('stock', 0) ?>"></div><div><label>Family</label><select name="family"><?php foreach (['Citrus', 'Floral', 'Woody', 'Oriental', 'Fresh'] as $x) echo '<option ' . (($p['family'] ?? '') === $x ? 'selected' : '') . ">$x</option>"; ?></select></div>
<div><label>Top notes</label><input type="text" name="top_notes" value="<?= $v('top_notes') ?>"></div><div><label>Middle notes</label><input type="text" name="middle_notes" value="<?= $v('middle_notes') ?>"></div>
<div><label>Base notes</label><input type="text" name="base_notes" value="<?= $v('base_notes') ?>"></div><div><label>Scent profile (pisahkan koma)</label><input type="text" name="scent_profile" value="<?= $v('scent_profile') ?>"></div></div>
<label>Deskripsi</label><textarea name="description"><?= $v('description') ?></textarea>
<div class="grid2"><div><label>Warna botol (jika tanpa gambar)</label><input type="color" name="color" value="<?= $v('color', '#B8A088') ?>" style="height:44px;padding:4px"></div><div><label>Gambar produk (opsional, maks 2MB)</label><input type="file" name="image" accept="image/png,image/jpeg,image/webp"></div></div>
<label>Kategori / mood</label><div class="checks"><?php foreach ($cats as $c): ?><label><input type="checkbox" name="cats[]" value="<?= (int)$c['category_id'] ?>" <?= in_array($c['category_id'], $sel) ? 'checked' : '' ?>> <?= e($c['name']) ?></label><?php endforeach; ?></div>
<label class="chk" style="display:flex;gap:8px;font-weight:400"><input type="checkbox" name="is_active" <?= ($p['is_active'] ?? 1) ? 'checked' : '' ?>> Tampilkan di toko</label>
<button class="btn" style="margin-top:20px">Simpan produk</button></form>
<?php require __DIR__ . '/_bottom.php';
