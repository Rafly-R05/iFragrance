<?php $title = 'Dashboard'; $page = 'index'; require __DIR__ . '/_top.php';
$paid = "status IN ('paid','packed','shipped','completed')";
$range = in_array((int)get('range', '7'), [7, 14, 30], true) ? (int)get('range', '7') : 7;
$fmt = function ($v) { return $v >= 1e6 ? rtrim(rtrim(number_format($v / 1e6, 1, ',', ''), '0'), ',') . ' jt' : ($v >= 1e3 ? round($v / 1e3) . ' rb' : (string)round($v)); };

$rev   = (float)one("SELECT COALESCE(SUM(total_price),0) s FROM orders WHERE $paid")['s'];
$revT  = (float)one("SELECT COALESCE(SUM(total_price),0) s FROM orders WHERE $paid AND DATE(order_date)=CURDATE()")['s'];
$revY  = (float)one("SELECT COALESCE(SUM(total_price),0) s FROM orders WHERE $paid AND DATE(order_date)=CURDATE()-INTERVAL 1 DAY")['s'];
$nPaid = (int)one("SELECT COUNT(*) c FROM orders WHERE $paid")['c'];
$avg   = $nPaid ? $rev / $nPaid : 0;
$nCust = (int)one("SELECT COUNT(*) c FROM users WHERE role='customer'")['c'];
$delta = $revY > 0 ? round(($revT - $revY) / $revY * 100) : null;

$st = array_column(all('SELECT status, COUNT(*) n FROM orders GROUP BY status'), 'n', 'status'); $totalO = array_sum($st);
$pipe = ['pending' => ['Menunggu bayar', '#d8b45a'], 'paid' => ['Perlu dikemas', '#b08d4c'], 'packed' => ['Dikemas', '#7f9b86'], 'shipped' => ['Dikirim', '#4f7a63'], 'completed' => ['Selesai', '#1b3329'], 'cancelled' => ['Batal', '#c98a7e'], 'expired' => ['Kedaluwarsa', '#a4402f']];

$days = []; for ($i = $range - 1; $i >= 0; $i--) $days[date('Y-m-d', strtotime("-$i day"))] = 0.0;
foreach (all("SELECT DATE(order_date) d, SUM(total_price) s FROM orders WHERE $paid AND order_date >= CURDATE() - INTERVAL " . ($range - 1) . " DAY GROUP BY DATE(order_date)") as $r) $days[$r['d']] = (float)$r['s'];
$rangeSum = array_sum($days); $mx = max($days) ?: 1; $step = pow(10, floor(log10($mx))); $top = ceil($mx / $step) * $step; if ($top / $step < 3) $top = $step * 3;
$W = 720; $H = 250; $pl = 54; $pb = 28; $pt = 14; $n = count($days); $cw = ($W - $pl) / $n; $bw = min(38, $cw * .6);

$low = all('SELECT product_id,name,stock FROM products WHERE is_active=1 AND stock<=10 ORDER BY stock, name LIMIT 6');
$recent = all('SELECT o.*, u.name uname FROM orders o JOIN users u ON u.user_id=o.user_id ORDER BY o.order_id DESC LIMIT 7');
$best = all("SELECT p.name, SUM(oi.quantity) q FROM order_items oi JOIN orders o ON o.order_id=oi.order_id JOIN products p ON p.product_id=oi.product_id WHERE o.$paid GROUP BY p.product_id, p.name ORDER BY q DESC LIMIT 5"); $bmax = $best ? max(array_column($best, 'q')) : 1;
$jam = (int)date('G'); $sapa = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 19 ? 'Selamat sore' : 'Selamat malam'));
?>
<div class="dash-hello"><div><h1><?= $sapa ?>, <?= e(explode(' ', $A['name'])[0]) ?>.</h1>
  <p class="muted"><?= $toPack ? "Ada <b>$toPack pesanan</b> yang sudah dibayar dan menunggu dikemas." : 'Tidak ada pesanan yang menunggu dikemas.' ?></p></div>
  <div class="actions"><?php if ($toPack): ?><a class="btn" href="orders.php?status=paid">Proses pesanan</a><?php endif; ?><a class="btn ghost" href="product_form.php">Tambah produk</a></div></div>

<div class="kpis">
  <div class="kpi hero"><span>Pendapatan total</span><b><?= rp($rev) ?></b><small><?= $nPaid ?> pesanan dibayar</small></div>
  <div class="kpi"><span>Hari ini</span><b><?= rp($revT) ?></b><small class="<?= $delta === null ? '' : ($delta >= 0 ? 'up' : 'down') ?>"><?= $delta === null ? 'Belum ada pembanding kemarin' : (($delta >= 0 ? '▲ ' : '▼ ') . abs($delta) . '% dari kemarin') ?></small></div>
  <div class="kpi"><span>Rata-rata pesanan</span><b><?= rp($avg) ?></b><small>Dari pesanan yang dibayar</small></div>
  <div class="kpi"><span>Customer</span><b><?= $nCust ?></b><small>Akun terdaftar</small></div>
</div>

<div class="dash-grid">
  <section class="card">
    <div class="card-h"><div><h3>Pendapatan</h3><span class="muted small"><?= rp($rangeSum) ?> dalam <?= $range ?> hari terakhir</span></div>
      <div class="seg"><?php foreach ([7, 14, 30] as $r): ?><a class="<?= $range === $r ? 'on' : '' ?>" href="?range=<?= $r ?>"><?= $r ?> hari</a><?php endforeach; ?></div></div>
    <svg class="chart" viewBox="0 0 <?= $W ?> <?= $H ?>" role="img" aria-label="Grafik pendapatan <?= $range ?> hari terakhir">
      <?php for ($g = 0; $g <= 3; $g++): $val = $top / 3 * $g; $y = $H - $pb - ($H - $pb - $pt) * ($val / $top); ?>
        <line x1="<?= $pl ?>" x2="<?= $W ?>" y1="<?= round($y, 1) ?>" y2="<?= round($y, 1) ?>" class="gl"/><text x="<?= $pl - 8 ?>" y="<?= round($y + 4, 1) ?>" text-anchor="end" class="gt"><?= $val ? $fmt($val) : '0' ?></text>
      <?php endfor; $i = 0; foreach ($days as $d => $v): $h = ($H - $pb - $pt) * ($v / $top); $x = $pl + $cw * $i + ($cw - $bw) / 2; $isT = $d === date('Y-m-d'); ?>
        <rect x="<?= round($x, 1) ?>" y="<?= round($H - $pb - $h, 1) ?>" width="<?= round($bw, 1) ?>" height="<?= max(round($h, 1), $v > 0 ? 3 : 0) ?>" rx="5" class="<?= $isT ? 'bt' : 'bn' ?>"><title><?= e(date('d M', strtotime($d)) . ': ' . rp($v)) ?></title></rect>
        <?php if ($range <= 7 || $i % ($range > 14 ? 4 : 2) === 0 || $isT): ?><text x="<?= round($x + $bw / 2, 1) ?>" y="<?= $H - 8 ?>" text-anchor="middle" class="gt"><?= date('d/m', strtotime($d)) ?></text><?php endif; $i++; endforeach; ?>
    </svg>
  </section>
  <section class="card">
    <div class="card-h"><h3>Status pesanan</h3><a class="small" href="orders.php">Semua</a></div>
    <?php if (!$totalO): ?><p class="muted">Belum ada pesanan.</p><?php else: ?>
    <div class="pipe"><?php foreach ($pipe as $k => [$l, $c]) if (!empty($st[$k])): ?><i style="flex:<?= (int)$st[$k] ?>;background:<?= $c ?>" title="<?= e($l) ?>: <?= (int)$st[$k] ?>"></i><?php endif; ?></div>
    <ul class="legend"><?php foreach ($pipe as $k => [$l, $c]): ?><li><a href="orders.php?status=<?= $k ?>"><i style="background:<?= $c ?>"></i><?= e($l) ?><b><?= (int)($st[$k] ?? 0) ?></b></a></li><?php endforeach; ?></ul><?php endif; ?>
  </section>
</div>

<div class="dash-grid b">
  <section><div class="card-h"><h3>Pesanan terbaru</h3><a class="small" href="orders.php">Lihat semua</a></div>
    <table class="t"><tr><th>Invoice</th><th>Customer</th><th>Total</th><th>Status</th></tr>
    <?php foreach ($recent as $o): [$l, $c] = status_label($o['status']); ?><tr><td><a href="order.php?id=<?= (int)$o['order_id'] ?>"><b><?= e($o['invoice_no']) ?></b></a><br><span class="muted small"><?= e(date('d M H:i', strtotime($o['order_date']))) ?></span></td><td><?= e($o['uname']) ?></td><td><?= rp($o['total_price']) ?></td><td><span class="badge <?= $c ?>"><?= $l ?></span></td></tr><?php endforeach; ?>
    <?php if (!$recent): ?><tr><td colspan="4" class="empty">Belum ada pesanan.</td></tr><?php endif; ?></table></section>
  <div class="stack">
    <section class="card"><div class="card-h"><h3>Terlaris</h3></div><?php if (!$best) echo '<p class="muted">Belum ada penjualan.</p>'; foreach ($best as $b): ?>
      <div class="rank"><div><span><?= e($b['name']) ?></span><b><?= (int)$b['q'] ?> pcs</b></div><i><u style="width:<?= round($b['q'] / $bmax * 100) ?>%"></u></i></div><?php endforeach; ?></section>
    <section class="card"><div class="card-h"><h3>Stok menipis</h3><a class="small" href="products.php">Kelola</a></div><?php if (!$low) echo '<p class="muted">Semua stok aman.</p>'; foreach ($low as $p): ?>
      <div class="lowrow"><a class="rank" href="product_form.php?id=<?= (int)$p['product_id'] ?>"><div><span><?= e($p['name']) ?></span><b class="<?= $p['stock'] < 1 ? 'bad' : '' ?>"><?= $p['stock'] < 1 ? 'Habis' : (int)$p['stock'] . ' tersisa' ?></b></div><i class="<?= $p['stock'] <= 3 ? 'warn' : '' ?>"><u style="width:<?= min(100, max(4, $p['stock'] * 10)) ?>%"></u></i></a><form method="post" action="products.php" class="restock"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['product_id'] ?>"><input type="hidden" name="back" value="dash"><input type="number" name="amount" value="10" min="1" max="1000" aria-label="Jumlah tambah stok"><button class="btn small ghost" name="action" value="restock">+ Stok</button></form></div><?php endforeach; ?></section>
  </div>
</div>
<?php require __DIR__ . '/_bottom.php';
