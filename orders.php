<?php
require_once __DIR__ . '/includes/orders.php';
$u = require_login(); $title = 'My orders'; $nav = 'orders';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'reorder') {
    csrf_check(); $o = get_order((int)post('id'), $u['user_id']); $added = 0; $short = 0;
    if ($o) foreach ($o['items'] as $it) {
        $pr = one('SELECT stock, is_active FROM products WHERE product_id=?', [$it['product_id']]);
        $cur = (int)(one('SELECT quantity FROM cart_items WHERE user_id=? AND product_id=?', [$u['user_id'], $it['product_id']])['quantity'] ?? 0);
        $can = $pr && $pr['is_active'] ? min((int)$it['quantity'], (int)$pr['stock'] - $cur) : 0;
        if ($can > 0) { q('INSERT INTO cart_items (user_id,product_id,quantity) VALUES (?,?,?) ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)', [$u['user_id'], $it['product_id'], $can]); $added++; }
        if ($can < (int)$it['quantity']) $short++;
    }
    flash($added ? 'ok' : 'error', $added ? $added . ' produk dimasukkan ke bag.' . ($short ? ' Sebagian stok tidak mencukupi, jumlahnya disesuaikan.' : '') : 'Produk dari pesanan ini sedang habis.');
    redirect($added ? 'cart.php' : 'orders.php');
}
$list = all('SELECT o.*, p.status pay_status FROM orders o LEFT JOIN payments p ON p.order_id=o.order_id WHERE o.user_id=? ORDER BY o.order_id DESC', [$u['user_id']]);
require __DIR__ . '/includes/header.php'; ?>
<h1>My orders</h1>
<?php if (!$list): ?><div class="empty"><h3>Belum ada pesanan</h3><a class="btn" href="shop.php">Mulai belanja</a></div><?php else: ?>
<table class="t"><tr><th>Invoice</th><th>Tanggal</th><th>Total</th><th>Status</th><th></th></tr>
<?php foreach ($list as $o): [$l, $c] = status_label($o['status']); ?><tr><td><b><?= e($o['invoice_no']) ?></b></td><td><?= e(date('d M Y H:i', strtotime($o['order_date']))) ?></td><td><?= rp($o['total_price']) ?></td><td><span class="badge <?= $c ?>"><?= $l ?></span></td>
<td class="right"><?php if ($o['status'] === 'pending'): ?><a class="btn small" href="payment.php?id=<?= (int)$o['order_id'] ?>">Bayar</a><?php else: ?><a class="btn small ghost" href="tracking.php?id=<?= (int)$o['order_id'] ?>">Track</a> <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="reorder"><input type="hidden" name="id" value="<?= (int)$o['order_id'] ?>"><button class="btn small">Beli lagi</button></form><?php endif; ?></td></tr><?php endforeach; ?></table><?php endif; ?>
<?php require __DIR__ . '/includes/footer.php';
