<?php
require_once __DIR__ . '/includes/orders.php';
$title = 'Bandingkan parfum'; $nav = 'shop';
$ids = array_slice(array_values(array_unique(array_filter(array_map('intval', explode(',', get('ids')))))), 0, 3);
$list = [];
if ($ids) {
    $in = implode(',', array_fill(0, count($ids), '?'));
    $rows = all("SELECT p.*, (SELECT COALESCE(AVG(r.rating),0) FROM reviews r WHERE r.product_id=p.product_id) rating, (SELECT COUNT(*) FROM reviews r WHERE r.product_id=p.product_id) nrev,
        (SELECT GROUP_CONCAT(c.name SEPARATOR ', ') FROM product_categories pc JOIN categories c ON c.category_id=pc.category_id WHERE pc.product_id=p.product_id) cats
        FROM products p WHERE p.is_active=1 AND p.product_id IN ($in)", $ids);
    $by = array_column($rows, null, 'product_id'); foreach ($ids as $i) if (isset($by[$i])) $list[] = $by[$i];
}
$n = count($list);
$minPrice = $n ? min(array_column($list, 'price')) : 0;
$perMl = fn($p) => $p['price'] / max(1, $p['size_ml']); $minMl = $n ? min(array_map($perMl, $list)) : 0;
require __DIR__ . '/includes/header.php'; ?>
<section class="page-head"><span class="eyebrow">Compare</span><h1>Bandingkan parfum</h1><p class="muted">Lihat perbedaan notes, harga, dan ukuran secara berdampingan.</p></section>
<?php if ($n < 2): ?>
  <div class="empty"><h3>Pilih minimal 2 parfum</h3><p>Tekan tombol <b>+ Bandingkan</b> di kartu parfum pada halaman Shop, lalu buka perbandingannya di sini.</p><a class="btn" href="shop.php">Buka Shop</a></div>
<?php else: ?>
<div class="cmp-wrap"><table class="cmp">
  <tr><th></th><?php foreach ($list as $p): ?><td class="cmp-head"><a class="cmp-x" href="compare.php?ids=<?= e(implode(',', array_diff($ids, [$p['product_id']]))) ?>" aria-label="Hapus dari perbandingan">×</a>
    <a class="cmp-pic" href="product.php?id=<?= (int)$p['product_id'] ?>" style="--c:<?= e($p['color']) ?>"><?= bottle($p) ?></a>
    <span class="eyebrow" style="margin:10px 0 2px"><?= e($p['brand']) ?></span><a href="product.php?id=<?= (int)$p['product_id'] ?>"><h3><?= e($p['name']) ?></h3></a>
    <?php if ($p['stock'] > 0): ?><button class="btn small" data-add="<?= (int)$p['product_id'] ?>">Add to bag</button><?php else: ?><button class="btn small" disabled>Sold out</button><?php endif; ?></td><?php endforeach; ?></tr>
  <tr><th>Harga</th><?php foreach ($list as $p): ?><td class="<?= $p['price'] == $minPrice ? 'best' : '' ?>"><b><?= rp($p['price']) ?></b><?= $p['price'] == $minPrice ? '<em>Termurah</em>' : '' ?></td><?php endforeach; ?></tr>
  <tr><th>Ukuran</th><?php foreach ($list as $p): ?><td><?= (int)$p['size_ml'] ?> ml</td><?php endforeach; ?></tr>
  <tr><th>Harga per ml</th><?php foreach ($list as $p): $v = $perMl($p); ?><td class="<?= abs($v - $minMl) < 0.01 ? 'best' : '' ?>"><?= rp($v) ?><?= abs($v - $minMl) < 0.01 ? '<em>Paling hemat</em>' : '' ?></td><?php endforeach; ?></tr>
  <tr><th>Family</th><?php foreach ($list as $p): ?><td><?= e($p['family']) ?></td><?php endforeach; ?></tr>
  <tr><th>Top notes</th><?php foreach ($list as $p): ?><td><?= e($p['top_notes'] ?: '-') ?></td><?php endforeach; ?></tr>
  <tr><th>Middle notes</th><?php foreach ($list as $p): ?><td><?= e($p['middle_notes'] ?: '-') ?></td><?php endforeach; ?></tr>
  <tr><th>Base notes</th><?php foreach ($list as $p): ?><td><?= e($p['base_notes'] ?: '-') ?></td><?php endforeach; ?></tr>
  <tr><th>Karakter</th><?php foreach ($list as $p): ?><td><div class="tags" style="margin:0"><?php foreach (array_filter(array_map('trim', explode(',', (string)$p['scent_profile']))) as $t): ?><span><?= e($t) ?></span><?php endforeach; ?></div></td><?php endforeach; ?></tr>
  <tr><th>Kategori</th><?php foreach ($list as $p): ?><td class="small"><?= e($p['cats'] ?: '-') ?></td><?php endforeach; ?></tr>
  <tr><th>Rating</th><?php foreach ($list as $p): ?><td><?= $p['nrev'] ? '<span class="star">' . stars((float)$p['rating']) . '</span> ' . number_format((float)$p['rating'], 1) . ' <span class="muted small">(' . (int)$p['nrev'] . ')</span>' : '<span class="muted small">Belum ada ulasan</span>' ?></td><?php endforeach; ?></tr>
  <tr><th>Stok</th><?php foreach ($list as $p): ?><td><?= $p['stock'] > 0 ? ($p['stock'] <= 5 ? '<span class="out">Tinggal ' . (int)$p['stock'] . '</span>' : 'Tersedia') : '<span class="out">Habis</span>' ?></td><?php endforeach; ?></tr>
</table></div>
<p class="small muted" style="margin-top:18px"><a href="shop.php">← Kembali ke Shop</a></p>
<?php endif; require __DIR__ . '/includes/footer.php';
