<?php require_once __DIR__ . '/../includes/orders.php'; require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (post('action') === 'bulk_pack') {
        $n = 0; foreach ((array)($_POST['ids'] ?? []) as $id) { $o = one('SELECT status FROM orders WHERE order_id=?', [(int)$id]); if ($o && $o['status'] === 'paid') { if (set_order_status((int)$id, 'packed', 'Dikemas (aksi massal)')) $n++; } }
        flash($n ? 'ok' : 'info', $n ? $n . ' pesanan ditandai dikemas.' : 'Pilih minimal satu pesanan yang berstatus Dibayar.');
    }
    redirect('admin/orders.php?status=' . urlencode(post('status')));
}
$title = 'Orders'; $page = 'orders'; require __DIR__ . '/_top.php';
$tabs = ['' => ['Semua', null], 'pending' => ['Menunggu bayar', ['pending']], 'paid' => ['Perlu dikemas', ['paid']], 'packed' => ['Dikemas', ['packed']], 'shipped' => ['Dikirim', ['shipped']], 'completed' => ['Selesai', ['completed']], 'batal' => ['Batal', ['cancelled', 'expired']]];
$st = get('status'); if (!isset($tabs[$st])) $st = ''; $s = get('q');
$cnt = array_column(all('SELECT status, COUNT(*) n FROM orders GROUP BY status'), 'n', 'status');
$w = ['1=1']; $par = [];
if ($tabs[$st][1]) { $w[] = 'o.status IN (' . implode(',', array_fill(0, count($tabs[$st][1]), '?')) . ')'; array_push($par, ...$tabs[$st][1]); }
if ($s) { $w[] = '(o.invoice_no LIKE ? OR u.name LIKE ? OR u.email LIKE ? OR o.recipient_name LIKE ?)'; array_push($par, "%$s%", "%$s%", "%$s%", "%$s%"); }
$list = all('SELECT o.*, u.name uname, p.method pm FROM orders o JOIN users u ON u.user_id=o.user_id LEFT JOIN payments p ON p.order_id=o.order_id WHERE ' . implode(' AND ', $w) . ' ORDER BY o.order_id DESC LIMIT 200', $par);
$q = $s ? '&q=' . urlencode($s) : ''; $bulk = $st === 'paid' && $list; ?>
<h1>Orders</h1>
<?php if (!payment_submission_schema_ready()): ?><div class="card payment-migration-banner"><b>Siapkan kolom pembayaran</b><p>Jalankan migrasi satu kali sebelum customer dapat mengirim data transaksi dan bukti pembayaran.</p>Periksa impor database.</div><?php endif; ?>
<div class="tabs-s"><?php foreach ($tabs as $k => [$l, $set]): $n = $set ? array_sum(array_map(fn($x) => (int)($cnt[$x] ?? 0), $set)) : array_sum($cnt); ?>
  <a class="<?= $st === $k ? 'on' : '' ?>" href="?status=<?= $k ?><?= $q ?>"><?= $l ?><em><?= $n ?></em></a><?php endforeach; ?></div>
<form class="toolbar"><input type="hidden" name="status" value="<?= e($st) ?>"><input type="text" name="q" placeholder="Cari invoice, customer, atau penerima" value="<?= e($s) ?>"><button class="btn small">Cari</button><?php if ($s): ?><a class="small" href="?status=<?= e($st) ?>">Hapus pencarian</a><?php endif; ?></form>
<form method="post"><?= csrf_field() ?><input type="hidden" name="status" value="<?= e($st) ?>">
<?php if ($bulk): ?><div class="bulkbar"><button class="btn small" name="action" value="bulk_pack">Tandai dikemas (yang dicentang)</button><span class="muted">Centang beberapa pesanan sekaligus untuk mempercepat pengemasan.</span></div><?php endif; ?>
<table class="t"><tr><?php if ($bulk): ?><th style="width:34px"><input type="checkbox" id="selAll" aria-label="Pilih semua"></th><?php endif; ?><th>Invoice</th><th>Tanggal</th><th>Customer</th><th>Total</th><th>Pembayaran</th><th>Status</th><th></th></tr>
<?php foreach ($list as $o): [$l, $c] = status_label($o['status']); ?><tr><?php if ($bulk): ?><td><input type="checkbox" name="ids[]" value="<?= (int)$o['order_id'] ?>" class="selOne" aria-label="Pilih <?= e($o['invoice_no']) ?>"></td><?php endif; ?><td><b><?= e($o['invoice_no']) ?></b></td><td><?= e(date('d M H:i', strtotime($o['order_date']))) ?></td><td><?= e($o['uname']) ?></td><td><?= rp($o['total_price']) ?></td>
<td class="small"><?= $o['pm'] && $o['pm'] !== 'unselected' ? e(strtoupper(str_replace('_', ' ', $o['pm']))) : '<span class="muted">-</span>' ?></td><td><span class="badge <?= $c ?>"><?= $l ?></span></td><td class="right"><a class="btn small ghost" href="order.php?id=<?= (int)$o['order_id'] ?>">Detail</a></td></tr><?php endforeach; ?>
<?php if (!$list): ?><tr><td colspan="8" class="empty">Tidak ada pesanan.</td></tr><?php endif; ?></table></form>
<?php if ($bulk): ?><script>document.getElementById('selAll').addEventListener('change',function(e){document.querySelectorAll('.selOne').forEach(function(x){x.checked=e.target.checked})});</script><?php endif; ?>
<?php require __DIR__ . '/_bottom.php';
