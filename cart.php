<?php
require_once __DIR__ . '/includes/orders.php';
$u = require_login(); $title = 'Your bag'; $nav = 'cart';
$rows = cart_rows($u['user_id']); $sub = 0; $qty = 0; foreach ($rows as $r) { $sub += $r['price'] * $r['quantity']; $qty += $r['quantity']; }
$free = (float)cfg('store.free_shipping_min'); $left = max(0, $free - $sub); $pct = $free ? min(100, round($sub / $free * 100)) : 100;
require __DIR__ . '/includes/header.php'; ?>
<section class="page-head"><span class="eyebrow">Shopping</span><h1>Your bag</h1><p class="muted"><?= $qty ?> item<?= $qty === 1 ? '' : 's' ?></p></section>
<?php if (!$rows): ?><div class="empty"><h3>Bag Anda masih kosong</h3><p>Temukan aroma favorit Anda.</p><a class="btn" href="shop.php">Explore collection</a></div><?php else: ?>
<div class="two"><div>
  <div class="ship-bar"><p><?= $left > 0 ? 'Tambah <b>' . rp($left) . '</b> lagi untuk gratis ongkir reguler.' : '<b>Gratis ongkir reguler</b> sudah Anda dapatkan.' ?></p><i><u style="width:<?= $pct ?>%"></u></i></div>
<?php foreach ($rows as $r): ?>
  <div class="line" data-id="<?= (int)$r['cart_item_id'] ?>"><a class="pic" href="product.php?id=<?= (int)$r['product_id'] ?>" style="--c:<?= e($r['color']) ?>"><?= bottle($r, 'sm') ?></a>
    <div class="grow"><span class="eyebrow"><?= e($r['brand']) ?></span><a href="product.php?id=<?= (int)$r['product_id'] ?>"><h3><?= e($r['name']) ?></h3></a><div class="muted small"><?= (int)$r['size_ml'] ?> ml · <?= rp($r['price']) ?></div>
      <?php if (!$r['is_active']): ?><div class="out">Produk dinonaktifkan. Hapus dari bag.</div><?php elseif ($r['quantity'] > $r['stock']): ?><div class="out">Stok tersisa <?= (int)$r['stock'] ?>. Kurangi jumlah.</div><?php endif; ?></div>
    <div class="line-r"><b><?= rp($r['price'] * $r['quantity']) ?></b>
      <div class="qty"><button type="button" data-q="-1" aria-label="Kurangi">−</button><span class="q"><?= (int)$r['quantity'] ?></span><button type="button" data-q="1" aria-label="Tambah">+</button></div>
      <button class="link" data-remove>Remove</button></div></div>
<?php endforeach; ?></div>
<aside class="card sum sticky"><span class="eyebrow">Order summary</span>
  <div class="row"><span>Subtotal</span><b><?= rp($sub) ?></b></div><div class="row"><span>Shipping</span><span class="muted">Dihitung saat checkout</span></div>
  <div class="row total"><span>Total</span><span><?= rp($sub) ?></span></div>
  <a class="btn block lg" href="checkout.php">Proceed to checkout</a>
  <a class="link center" href="shop.php">Lanjut belanja</a></aside></div>
<?php endif; require __DIR__ . '/includes/footer.php';
