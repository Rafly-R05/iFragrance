<?php require_once __DIR__ . '/../includes/orders.php'; $A = require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); q('DELETE FROM reviews WHERE review_id=?', [(int)post('id')]); flash('ok', 'Ulasan dihapus.'); redirect('admin/reviews.php'); }
$title = 'Reviews'; $page = 'reviews'; require __DIR__ . '/_top.php';
$avg = all('SELECT p.name, p.stock, COALESCE(AVG(r.rating),0) a, COUNT(r.review_id) n FROM products p LEFT JOIN reviews r ON r.product_id=p.product_id GROUP BY p.product_id, p.name, p.stock ORDER BY n DESC, p.name LIMIT 12');
$list = all('SELECT r.*, p.name pname, u.name uname FROM reviews r JOIN products p ON p.product_id=r.product_id JOIN users u ON u.user_id=r.user_id ORDER BY r.review_id DESC LIMIT 100'); ?>
<h1>Rating &amp; stok produk</h1><table class="t"><tr><th>Produk</th><th>Rating</th><th>Ulasan</th><th>Stok</th></tr><?php foreach ($avg as $r): ?><tr><td><?= e($r['name']) ?></td><td class="star"><?= $r['n'] ? stars((float)$r['a']) . ' <span class="muted small">' . number_format((float)$r['a'], 1) . '</span>' : '<span class="muted small">-</span>' ?></td><td><?= (int)$r['n'] ?></td><td><?= (int)$r['stock'] ?></td></tr><?php endforeach; ?></table>
<h2 style="margin-top:32px">Semua ulasan</h2><table class="t"><tr><th>Produk</th><th>Customer</th><th>Rating</th><th>Komentar</th><th></th></tr>
<?php foreach ($list as $r): ?><tr><td><?= e($r['pname']) ?></td><td><?= e($r['uname']) ?></td><td class="star"><?= stars((float)$r['rating']) ?></td><td><?= e($r['comment']) ?></td><td class="right"><form method="post" data-confirm="Hapus ulasan?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['review_id'] ?>"><button class="btn small danger">Hapus</button></form></td></tr><?php endforeach; ?>
<?php if (!$list): ?><tr><td colspan="5" class="empty">Belum ada ulasan.</td></tr><?php endif; ?></table>
<?php require __DIR__ . '/_bottom.php';
