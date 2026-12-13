<?php
require_once __DIR__ . '/includes/orders.php';
require_once __DIR__ . '/includes/wishlist.php';
$u = require_login(); $title = 'Wishlist'; $nav = 'wishlist';
$list = all('SELECT p.* FROM wishlists w JOIN products p ON p.product_id=w.product_id WHERE w.user_id=? AND p.is_active=1 ORDER BY w.wishlist_id DESC', [$u['user_id']]);
require __DIR__ . '/includes/header.php'; ?>
<section class="page-head"><span class="eyebrow">Favorites</span><h1>Wishlist</h1><p class="muted"><?= count($list) ?> parfum tersimpan</p></section>
<?php if (!$list): ?><div class="empty"><h3>Belum ada parfum favorit</h3><p>Tekan ikon hati pada parfum yang Anda suka, atau coba Fragrance Finder.</p><a class="btn" href="finder.php">Fragrance Finder</a> <a class="btn ghost" href="shop.php">Lihat koleksi</a></div>
<?php else: ?><div class="products"><?php foreach ($list as $p): require __DIR__ . '/includes/pcard.php'; endforeach; ?></div><?php endif; ?>
<?php require __DIR__ . '/includes/footer.php';
