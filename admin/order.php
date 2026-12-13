<?php require_once __DIR__ . '/../includes/orders.php'; $A = require_admin();
$o = get_order((int)get('id')); if (!$o) { flash('error', 'Pesanan tidak ditemukan.'); redirect('admin/orders.php'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $a = post('action'); $id = $o['order_id']; $s = $o['status'];
    if ($a === 'pack' && $s === 'paid') { if (set_order_status($id, 'packed', 'Pesanan dikemas')) flash('ok', 'Status: Dikemas.'); else flash('info', 'Status pesanan sudah berubah.'); }
    elseif ($a === 'ship' && $s === 'packed') {
        if (post('courier') === '' || post('tracking_no') === '' || mb_strlen(post('tracking_no')) > 60 || mb_strlen(post('courier')) > 30) flash('error', 'Isi kurir dan nomor resi.');
        else { if (set_order_status($id, 'shipped', 'Dikirim via ' . post('courier'), ['courier' => post('courier'), 'tracking_no' => post('tracking_no')])) flash('ok', 'Status: Dikirim.'); else flash('info', 'Status pesanan sudah berubah.'); }
    } elseif ($a === 'complete' && $s === 'shipped') { if (set_order_status($id, 'completed', 'Diselesaikan admin')) flash('ok', 'Pesanan selesai.'); else flash('info', 'Status pesanan sudah berubah.'); }
    elseif ($a === 'cancel' && $s === 'pending') { if (cancel_order($id, 'cancelled', 'Dibatalkan admin')) flash('ok', 'Pesanan dibatalkan, stok dikembalikan.'); else flash('info', 'Status pesanan sudah berubah.'); }
    elseif ($a === 'resend' && $o['pay_status'] === 'success') { try { send_invoice($id); flash('ok', 'Invoice diproses ulang. Periksa log notifikasi.'); }
        catch (Throwable $e) { flash('error', 'Periksa penyimpanan salinan invoice.'); } }
    redirect('admin/order.php?id=' . $id);
}
$title = $o['invoice_no']; $page = 'orders'; require __DIR__ . '/_top.php';
[$sl, $sc] = status_label($o['status']); $logs = all('SELECT * FROM order_status_logs WHERE order_id=? ORDER BY log_id DESC', [$o['order_id']]);
$notif = all('SELECT * FROM notification_logs WHERE order_id=? ORDER BY id DESC', [$o['order_id']]);
$paymentData = payment_submission_schema_ready() ? one('SELECT payer_name,payer_provider,submitted_amount,transaction_reference,transaction_at,proof_file,submitted_at,confirmation_mode FROM payments WHERE order_id=?', [$o['order_id']]) : null;
$btn = fn($a, $l, $cls = '') => '<form method="post" style="display:inline">' . csrf_field() . '<input type="hidden" name="action" value="' . $a . '"><button class="btn small ' . $cls . '">' . $l . '</button></form>'; ?>
<p><a href="orders.php">← Semua pesanan</a></p><h1><?= e($o['invoice_no']) ?> <span class="badge <?= $sc ?>" style="font-size:14px;vertical-align:middle"><?= $sl ?></span></h1>
<div class="cols"><div>
<table class="t"><tr><th>Produk</th><th>Qty</th><th>Harga</th><th class="right">Subtotal</th></tr>
<?php foreach ($o['items'] as $it): ?><tr><td><?= e($it['name']) ?> <span class="muted small"><?= (int)$it['size_ml'] ?> ml</span></td><td><?= (int)$it['quantity'] ?></td><td><?= rp($it['price']) ?></td><td class="right"><?= rp($it['price'] * $it['quantity']) ?></td></tr><?php endforeach; ?>
<?php if ($o['discount'] > 0): ?><tr><td colspan="3" class="right">Diskon<?= $o['voucher_code'] ? ' (' . e($o['voucher_code']) . ')' : '' ?></td><td class="right">− <?= rp($o['discount']) ?></td></tr><?php endif; ?><tr><td colspan="3" class="right">Ongkir (<?= e($o['shipping_method']) ?>)</td><td class="right"><?= rp($o['shipping_cost']) ?></td></tr><tr><td colspan="3" class="right"><b>Total</b></td><td class="right"><b><?= rp($o['total_price']) ?></b></td></tr></table>
<div class="card" style="margin-top:16px"><h3>Penerima</h3><b><?= e($o['recipient_name']) ?></b> · <?= e($o['recipient_phone']) ?><br><?= nl2br(e($o['shipping_address'])) ?><br><span class="muted small">Akun: <?= e($o['uname']) ?> (<?= e($o['email']) ?>)</span>
<p class="small">Pembayaran: <b><?= e(strtoupper(str_replace('_', ' ', $o['pay_method']))) ?></b> · <?= e($o['pay_status'] ?? 'belum tercatat') ?><?= $o['paid_at'] ? ' · ' . e(date('d M H:i', strtotime($o['paid_at']))) : '' ?><?= $o['tracking_no'] ? '<br>Resi: <b>' . e(strtoupper($o['courier']) . ' ' . $o['tracking_no']) . '</b>' : '' ?></p>
<?php if (!$paymentData): ?><p class="small muted">Kolom konfirmasi belum tersedia. Periksa impor database.</p>
<?php elseif (!empty($paymentData['submitted_at'])): ?>
  <div class="payment-admin-details"><b>Data konfirmasi yang dikirim customer</b>
    <span>Pembayar: <?= e($paymentData['payer_name'] ?? '-') ?></span>
    <?php if (($o['pay_method'] ?? '') !== 'qris'): ?><span>Penyedia: <?= e($paymentData['payer_provider'] ?? '-') ?></span><?php endif; ?>
    <span>Nominal yang dilaporkan: <?= $paymentData['submitted_amount'] !== null ? rp($paymentData['submitted_amount']) : '-' ?></span>
    <span>Referensi: <?= e($paymentData['transaction_reference'] ?: 'Tidak diisi') ?></span>
    <span>Waktu transaksi: <?= $paymentData['transaction_at'] ? e(date('d M Y H:i', strtotime($paymentData['transaction_at']))) : '-' ?></span>
    <span>Konfirmasi: <?= e($paymentData['confirmation_mode'] === 'demo_auto' ? 'Otomatis' : ($paymentData['confirmation_mode'] ?? '-')) ?> · dana tidak diverifikasi</span>
    <?php if ($paymentData['proof_file']): ?><a class="btn small ghost" target="_blank" rel="noopener" href="payment_proof.php?id=<?= (int)$o['order_id'] ?>">Lihat bukti pembayaran</a><?php endif; ?>
  </div>
<?php else: ?><p class="small muted">Belum ada data konfirmasi yang dikirim.</p><?php endif; ?></div>
<div class="card" style="margin-top:16px"><h3>Log notifikasi invoice</h3><?php if (!$notif) echo '<p class="muted small">Belum ada.</p>'; foreach ($notif as $n): ?><div class="small" style="margin:6px 0"><span class="badge <?= $n['status'] === 'sent' ? 'ok' : ($n['status'] === 'failed' ? 'bad' : 'warn') ?>"><?= e($n['channel'] . ': ' . $n['status']) ?></span> <?= e($n['recipient']) ?> <span class="muted">· <?= e($n['detail']) ?></span></div><?php endforeach; ?></div></div>
<div><div class="card"><h3>Tindakan</h3><div style="display:flex;flex-direction:column;gap:10px;align-items:flex-start">
<?php if ($o['status'] === 'pending') echo $btn('cancel', 'Batalkan pesanan', 'danger'); ?>
<?php if ($o['status'] === 'paid') echo $btn('pack', 'Tandai dikemas'); ?>
<?php if ($o['status'] === 'packed'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="ship"><label>Kurir</label><select name="courier"><?php foreach (['jne', 'jnt', 'sicepat', 'anteraja', 'pos'] as $c) echo "<option value=\"$c\">" . strtoupper($c) . '</option>'; ?></select><label>Nomor resi</label><input type="text" name="tracking_no" required maxlength="60" placeholder="JP123456789"><button class="btn small" style="margin-top:12px">Kirim paket</button></form><?php endif; ?>
<?php if ($o['status'] === 'shipped') echo $btn('complete', 'Tandai selesai'); ?>
<?php if (in_array($o['status'], ['paid', 'packed', 'shipped', 'completed'])): ?><a class="btn small ghost" target="_blank" href="label.php?id=<?= (int)$o['order_id'] ?>">Cetak label pengiriman</a><?php endif; ?>
<?php if ($o['pay_status'] === 'success') echo $btn('resend', 'Kirim ulang invoice', 'ghost') . '<a class="btn small ghost" target="_blank" href="' . e(invoice_url($o)) . '">Lihat invoice</a>'; ?>
</div></div>
<div class="card" style="margin-top:16px"><h3>Riwayat status</h3><?php foreach ($logs as $l): ?><div class="small" style="margin:6px 0"><b><?= e($l['status']) ?></b> · <?= e(date('d M H:i', strtotime($l['created_at']))) ?><br><span class="muted"><?= e($l['note']) ?></span></div><?php endforeach; ?></div></div></div>
<?php require __DIR__ . '/_bottom.php';
