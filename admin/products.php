<?php $title = 'Products'; $page = 'products'; require_once __DIR__ . '/../includes/orders.php'; $A = require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $id = (int)post('id');
    if (post('action') === 'restock') {
        $n = max(1, min(1000, (int)post('amount', '10'))); q('UPDATE products SET stock = stock + ? WHERE product_id=?', [$n, $id]);
        flash('ok', 'Stok bertambah ' . $n . '.'); redirect(post('back') === 'dash' ? 'admin/index.php' : 'admin/products.php');
    }
    if (post('action') === 'toggle') { q('UPDATE products SET is_active = 1 - is_active WHERE product_id=?', [$id]); flash('ok', 'Status produk diubah.'); }
    if (post('action') === 'delete') {
        if (one('SELECT 1 FROM order_items WHERE product_id=?', [$id])) { q('UPDATE products SET is_active=0 WHERE product_id=?', [$id]); flash('info', 'Produk sudah pernah dipesan, jadi hanya dinonaktifkan.'); }
        else { $img = one('SELECT image FROM products WHERE product_id=?', [$id])['image'] ?? null; q('DELETE FROM products WHERE product_id=?', [$id]); if ($img) @unlink(ROOT . '/uploads/products/' . $img); flash('ok', 'Produk dihapus.'); }
    }
    redirect('admin/products.php');
}
require __DIR__ . '/_top.php'; $s = get('q');
$list = all('SELECT p.*, (SELECT GROUP_CONCAT(c.name SEPARATOR ", ") FROM product_categories pc JOIN categories c ON c.category_id=pc.category_id WHERE pc.product_id=p.product_id) cats FROM products p' . ($s ? ' WHERE p.name LIKE ? OR p.brand LIKE ?' : '') . ' ORDER BY p.product_id DESC', $s ? ["%$s%", "%$s%"] : []); ?>
<div style="display:flex;justify-content:space-between;align-items:center"><h1>Products</h1><a class="btn" href="product_form.php">+ Tambah produk</a></div>
<form class="toolbar"><input type="text" name="q" placeholder="Cari nama / brand" value="<?= e($s) ?>"><button class="btn small">Cari</button></form>
<table class="t"><tr><th></th><th>Produk</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Status</th><th></th></tr>
<?php foreach ($list as $p): ?><tr><td><div class="thumb"><?= bottle($p, 'sm') ?></div></td><td><b><?= e($p['name']) ?></b><br><span class="muted small"><?= e($p['brand']) ?> · <?= (int)$p['size_ml'] ?> ml · <?= e($p['family']) ?></span></td><td class="small"><?= e($p['cats']) ?></td><td><?= rp($p['price']) ?></td>
<td><span class="badge <?= $p['stock'] < 1 ? 'bad' : ($p['stock'] <= 10 ? 'warn' : 'ok') ?>"><?= (int)$p['stock'] ?></span></td><td><?= $p['is_active'] ? '<span class="badge ok">Aktif</span>' : '<span class="badge">Nonaktif</span>' ?></td>
<td><div class="actions"><a class="btn small ghost" href="product_form.php?id=<?= (int)$p['product_id'] ?>">Edit</a>
<form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['product_id'] ?>"><button class="btn small ghost" name="action" value="toggle"><?= $p['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
<form method="post" data-confirm="Hapus produk ini?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['product_id'] ?>"><button class="btn small danger" name="action" value="delete">Hapus</button></form></div></td></tr><?php endforeach; ?></table>
<?php require __DIR__ . '/_bottom.php';
