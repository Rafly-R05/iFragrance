<?php
require_once __DIR__ . '/includes/orders.php';
require_once __DIR__ . '/includes/wishlist.php';
$p = one('SELECT * FROM products WHERE product_id=? AND is_active=1', [(int)get('id')]);
if (!$p) { http_response_code(404); $title = 'Not found'; require __DIR__ . '/includes/header.php'; echo '<div class="empty"><h2>Produk tidak ditemukan</h2><a class="btn" href="shop.php">Kembali ke shop</a></div>'; require __DIR__ . '/includes/footer.php'; exit; }
$title = $p['name']; $nav = 'shop';
$rv = one('SELECT COALESCE(AVG(rating),0) a, COUNT(*) n FROM reviews WHERE product_id=?', [$p['product_id']]);
$dist = array_column(all('SELECT rating, COUNT(*) n FROM reviews WHERE product_id=? GROUP BY rating', [$p['product_id']]), 'n', 'rating');
$reviews = all('SELECT r.*, u.name FROM reviews r JOIN users u ON u.user_id=r.user_id WHERE r.product_id=? ORDER BY r.created_at DESC LIMIT 20', [$p['product_id']]);
$related = all('SELECT * FROM products WHERE is_active=1 AND product_id<>? ORDER BY (family=?) DESC, product_id DESC LIMIT 4', [$p['product_id'], $p['family']]);
$recent = ['id' => (int)$p['product_id'], 'name' => $p['name'], 'brand' => $p['brand'], 'price' => rp($p['price']), 'color' => $p['color'], 'img' => $p['image'] ? base_url('uploads/products/' . $p['image']) : null, 'url' => base_url('product.php?id=' . $p['product_id'])];
$prod = $p; $tags = array_filter(array_map('trim', explode(',', (string)$p['scent_profile'])));
require __DIR__ . '/includes/header.php'; ?>
<div class="crumb"><a href="shop.php">Shop</a><span>/</span><?php if ($p['family']): ?><a href="shop.php?family[]=<?= urlencode($p['family']) ?>"><?= e($p['family']) ?></a><span>/</span><?php endif; ?><?= e($p['name']) ?></div>
<div class="pd" data-recent="<?= e(json_encode($recent, JSON_UNESCAPED_UNICODE)) ?>">
  <div class="pd-stage" style="--c:<?= e($p['color']) ?>"><?= bottle($p, 'lg') ?><span class="pd-ml"><?= (int)$p['size_ml'] ?> ml</span></div>
  <div class="pd-info">
    <span class="eyebrow"><?= e($p['brand']) ?></span>
    <h1><?= e($p['name']) ?></h1>
    <p class="lede"><?= e($p['description']) ?></p>
    <div class="rate"><span class="star"><?= stars((float)$rv['a']) ?></span><span class="muted small"><?= $rv['n'] ? number_format((float)$rv['a'], 1) . ' dari ' . (int)$rv['n'] . ' ulasan' : 'Belum ada ulasan' ?></span></div>
    <div class="pd-price"><b><?= rp($p['price']) ?></b><span class="muted small"><?= (int)$p['size_ml'] ?> ml · <?= $p['stock'] > 0 ? ($p['stock'] <= 5 ? 'Tinggal ' . (int)$p['stock'] : 'Stok tersedia') : 'Stok habis' ?></span></div>
    <div class="buy">
      <?php if ($p['stock'] > 0): ?><div class="qty"><button type="button" data-step="-1" aria-label="Kurangi">−</button><span id="pqty" data-max="<?= (int)$p['stock'] ?>">1</span><button type="button" data-step="1" aria-label="Tambah">+</button></div>
      <button class="btn lg" data-add="<?= (int)$p['product_id'] ?>">Add to bag</button><?php else: ?><button class="btn lg" disabled>Sold out</button><?php endif; ?>
      <button type="button" class="heart-btn <?= in_array((int)$p['product_id'], wish_ids(), true) ? 'on' : '' ?>" data-wish="<?= (int)$p['product_id'] ?>" aria-label="Simpan ke wishlist"><?= heart_svg() ?></button>
    </div>
    <ul class="assure"><li>Gratis ongkir reguler mulai <?= e(rp(cfg('store.free_shipping_min'))) ?></li><li>Invoice tersedia di akun</li><li>Stok ditahan <?= (int)cfg('store.order_expiry_hours') ?> jam setelah checkout</li></ul>
    <div class="pyr-notes"><span class="eyebrow">Fragrance notes</span>
      <div class="pn t"><small>Top · 0–15 menit</small><b><?= e($p['top_notes'] ?: '—') ?></b></div>
      <div class="pn m"><small>Middle · 2–4 jam</small><b><?= e($p['middle_notes'] ?: '—') ?></b></div>
      <div class="pn b"><small>Base · 6 jam lebih</small><b><?= e($p['base_notes'] ?: '—') ?></b></div></div>
    <?php if ($tags): ?><div class="tags"><?php foreach ($tags as $t): ?><span><?= e($t) ?></span><?php endforeach; ?></div><?php endif; ?>
    <details class="acc"><summary>Pengiriman</summary><p>Reguler 2–4 hari kerja, express 1–2 hari kerja. Nomor resi muncul di halaman tracking setelah paket dikirim.</p></details>
    <details class="acc"><summary>Pembayaran</summary><p>Selesaikan pembayaran dalam <?= (int)cfg('store.order_expiry_hours') ?> jam. Pesanan yang belum dibayar otomatis dibatalkan dan stok dikembalikan.</p></details>
  </div>
</div>
<section class="rv-sec"><div class="hm-head"><h2>Ulasan pelanggan</h2></div>
  <?php if (!$reviews): ?><p class="muted">Belum ada ulasan. Selesaikan pesanan untuk menjadi yang pertama.</p><?php else: ?>
  <div class="rv-grid"><div class="rv-sum"><b><?= number_format((float)$rv['a'], 1) ?></b><span class="star"><?= stars((float)$rv['a']) ?></span><span class="muted small"><?= (int)$rv['n'] ?> ulasan</span>
    <?php for ($i = 5; $i >= 1; $i--): $c = (int)($dist[$i] ?? 0); ?><div class="bar"><span><?= $i ?>★</span><i><u style="width:<?= $rv['n'] ? round($c / $rv['n'] * 100) : 0 ?>%"></u></i><span><?= $c ?></span></div><?php endfor; ?></div>
  <div><?php foreach ($reviews as $r): ?><div class="review"><div><span class="star"><?= stars((float)$r['rating']) ?></span> <b><?= e($r['name']) ?></b> <span class="muted small"><?= e(date('d M Y', strtotime($r['created_at']))) ?></span></div><p><?= e($r['comment']) ?></p></div><?php endforeach; ?></div></div><?php endif; ?></section>
<section class="rv-sec" id="recentWrap" hidden><div class="hm-head"><h2>Terakhir dilihat</h2></div><div class="recent" id="recent"></div></section>
<?php if ($related): ?><section class="rv-sec"><div class="hm-head"><h2>You may also like</h2><a href="shop.php">Lihat semua</a></div><div class="products"><?php foreach ($related as $p): require __DIR__ . '/includes/pcard.php'; endforeach; ?></div></section><?php endif; ?>
<?php require __DIR__ . '/includes/footer.php';
