<?php require_once __DIR__ . '/../includes/orders.php'; $A = require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $a = post('action'); $n = post('name');
    if ($a !== 'delete' && ($n === '' || mb_strlen($n) > 100)) { flash('error', 'Nama kategori harus 1–100 karakter.'); redirect('admin/categories.php'); }
    try {
        if ($a === 'add' && $n !== '') { q('INSERT INTO categories (name) VALUES (?)', [$n]); flash('ok', 'Kategori ditambahkan.'); }
        if ($a === 'rename' && $n !== '') { q('UPDATE categories SET name=? WHERE category_id=?', [$n, (int)post('id')]); flash('ok', 'Kategori diubah.'); }
        if ($a === 'delete') { q('DELETE FROM categories WHERE category_id=?', [(int)post('id')]); flash('ok', 'Kategori dihapus.'); }
    } catch (PDOException $e) { flash('error', 'Nama kategori sudah dipakai.'); }
    redirect('admin/categories.php');
}
$title = 'Categories'; $page = 'categories'; require __DIR__ . '/_top.php';
$list = all('SELECT c.*, (SELECT COUNT(*) FROM product_categories pc WHERE pc.category_id=c.category_id) n FROM categories c ORDER BY c.name'); ?>
<h1>Categories</h1><form method="post" class="toolbar"><?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="text" name="name" maxlength="100" placeholder="Nama kategori baru" required><button class="btn small">Tambah</button></form>
<table class="t"><tr><th>Nama</th><th>Produk</th><th></th></tr><?php foreach ($list as $c): ?><tr>
<td><form method="post" class="toolbar" style="margin:0"><?= csrf_field() ?><input type="hidden" name="action" value="rename"><input type="hidden" name="id" value="<?= (int)$c['category_id'] ?>"><input type="text" name="name" maxlength="100" value="<?= e($c['name']) ?>"><button class="btn small ghost">Simpan</button></form></td><td><?= (int)$c['n'] ?></td>
<td class="right"><form method="post" data-confirm="Hapus kategori ini?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$c['category_id'] ?>"><button class="btn small danger">Hapus</button></form></td></tr><?php endforeach; ?></table>
<?php require __DIR__ . '/_bottom.php';
