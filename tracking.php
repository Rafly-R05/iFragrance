<?php
require_once __DIR__ . '/includes/orders.php';
$u = require_login(); $title = 'Track order'; $nav = 'orders';
$o = get_order((int)get('id'), $u['user_id']); if (!$o) { flash('error', 'Pesanan tidak ditemukan.'); redirect('orders.php'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $a = post('action');
    if ($a === 'received' && $o['status'] === 'shipped') { if (set_order_status($o['order_id'], 'completed', 'Paket diterima customer')) flash('ok', 'Terima kasih! Pesanan selesai. Silakan beri ulasan.'); else flash('info', 'Status pesanan sudah berubah.'); }
    if ($a === 'review' && $o['status'] === 'completed') {
        $n = 0;
        foreach ($o['items'] as $it) {
            $r = (int)($_POST['rating'][$it['product_id']] ?? 0); if ($r < 1 || $r > 5) continue;
            $n += q('INSERT IGNORE INTO reviews (product_id,user_id,order_id,rating,comment) VALUES (?,?,?,?,?)', [$it['product_id'], $u['user_id'], $o['order_id'], $r, mb_substr(trim($_POST['comment'][$it['product_id']] ?? ''), 0, 500)])->rowCount();
        }
        flash($n ? 'ok' : 'error', $n ? 'Ulasan terkirim. Terima kasih!' : 'Pilih bintang untuk minimal satu produk.');
    }
    redirect('tracking.php?id=' . $o['order_id']);
}
$logs = []; foreach (all('SELECT status, created_at, note FROM order_status_logs WHERE order_id=? ORDER BY log_id', [$o['order_id']]) as $l) $logs[$l['status']] ??= $l;
$steps = [['pending', 'Order placed'], ['paid', 'Payment confirmed'], ['packed', 'Packed'], ['shipped', 'Shipped'], ['completed', 'Delivered']];
$reviewed = array_column(all('SELECT product_id FROM reviews WHERE order_id=?', [$o['order_id']]), 'product_id');
[$sl, $sc] = status_label($o['status']);
require __DIR__ . '/includes/header.php'; ?>
<h1>Track your order</h1><p class="muted small">Order <?= e($o['invoice_no']) ?> · <span class="badge <?= $sc ?>"><?= $sl ?></span></p>
<?php if (in_array($o['status'], ['expired', 'cancelled'])): ?><div class="card empty"><h3>Pesanan <?= strtolower($sl) ?></h3><a class="btn" href="shop.php">Belanja lagi</a></div>
<?php elseif ($o['status'] === 'pending'): ?><div class="card empty"><h3>Menunggu pembayaran</h3><a class="btn" href="payment.php?id=<?= (int)$o['order_id'] ?>">Bayar sekarang</a></div>
<?php else: ?>
<div class="card track"><div><h3><?= $o['status'] === 'completed' ? 'Your scent has arrived.' : 'Your scent is on its way.' ?></h3>
  <ul class="tl"><?php foreach ($steps as [$k, $l]): $done = isset($logs[$k]) || ($k === 'completed' && $o['status'] === 'completed'); ?>
    <li class="<?= $done ? 'done' : '' ?>"><span><?= $l ?></span><time><?= isset($logs[$k]) ? e(date('d M · H:i', strtotime($logs[$k]['created_at']))) : '—' ?></time></li><?php endforeach; ?></ul></div>
  <div class="resi"><div class="muted small">TRACKING NUMBER</div><b style="font-size:18px"><?= $o['tracking_no'] ? e(strtoupper($o['courier']) . ' · ' . $o['tracking_no']) : 'Belum tersedia' ?></b>
    <div class="muted small" style="margin-top:12px">DESTINATION</div><b><?= e($o['recipient_name']) ?></b><br><span class="small"><?= nl2br(e($o['shipping_address'])) ?></span>
    <div style="margin-top:16px;display:flex;gap:8px;flex-wrap:wrap"><a class="btn small ghost" target="_blank" href="<?= e(invoice_url($o)) ?>">Invoice</a>
    <?php if ($o['status'] === 'shipped'): ?><form method="post" data-confirm="Konfirmasi paket sudah diterima?"><?= csrf_field() ?><input type="hidden" name="action" value="received"><button class="btn small">Paket sudah diterima</button></form><?php endif; ?></div></div></div>
<?php if ($o['status'] === 'completed' && count($reviewed) < count($o['items'])): ?><form method="post" class="card" style="margin-top:20px"><?= csrf_field() ?><input type="hidden" name="action" value="review"><h3>Beri rating &amp; ulasan</h3>
  <?php foreach ($o['items'] as $it): ?><div class="review"><b><?= e($it['name']) ?></b>
    <?php if (in_array($it['product_id'], $reviewed)): ?> <span class="badge ok">Sudah diulas</span><?php else: ?>
    <div class="stars-input"><input type="hidden" name="rating[<?= (int)$it['product_id'] ?>]" value="0"><?php for ($i = 1; $i <= 5; $i++): ?><button type="button" class="star" style="background:none;border:0;font-size:26px;cursor:pointer" aria-label="<?= $i ?> bintang">★</button><?php endfor; ?></div>
    <input type="text" name="comment[<?= (int)$it['product_id'] ?>]" placeholder="Ceritakan aromanya (opsional)" maxlength="500"><?php endif; ?></div><?php endforeach; ?>
  <button class="btn" style="margin-top:12px">Kirim ulasan</button></form><?php elseif ($o['status'] === 'completed'): ?><p>Semua produk sudah diulas.</p><?php endif; endif; ?>
<?php require __DIR__ . '/includes/footer.php';
