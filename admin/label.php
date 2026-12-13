<?php
require_once __DIR__ . '/../includes/orders.php'; require_admin();
$o = get_order((int)get('id')); if (!$o || !in_array($o['status'], ['paid', 'packed', 'shipped', 'completed'], true)) { http_response_code(404); exit('Label hanya tersedia untuk pesanan yang sudah dibayar.'); }
$qty = array_sum(array_column($o['items'], 'quantity'));
?><!doctype html><html lang="id"><meta charset="utf-8"><title>Label <?= e($o['invoice_no']) ?></title>
<style>
body{margin:0;background:#e9e4da;font-family:Arial,sans-serif;color:#111}.bar{text-align:center;padding:14px}.bar button{padding:10px 24px;border:0;border-radius:99px;background:#1b3329;color:#fff;cursor:pointer;font-size:14px}
.lb{width:100mm;min-height:140mm;margin:0 auto 24px;background:#fff;border:2px solid #111;padding:6mm;box-sizing:border-box;display:flex;flex-direction:column;gap:4mm}
.top{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid #111;padding-bottom:3mm}.logo{font:600 20px Georgia,serif;color:#1b3329}.cr{font-size:12px;font-weight:700;text-align:right;text-transform:uppercase}
.k{font-size:9px;letter-spacing:.1em;color:#555;text-transform:uppercase;margin-bottom:1mm}.to{border:2px solid #111;padding:3mm}.to b{font-size:17px;display:block}.to p{margin:1mm 0 0;font-size:14px;line-height:1.35}
.resi{border:1px dashed #111;padding:2.5mm;text-align:center}.resi b{font:700 18px 'Courier New',monospace;letter-spacing:.06em}
table{width:100%;border-collapse:collapse;font-size:11px}td{padding:1mm 0;border-bottom:1px dotted #aaa}.f{font-size:10px;color:#444;margin-top:auto;display:flex;justify-content:space-between}
@media print{body{background:#fff}.bar{display:none}.lb{margin:0;border-width:2px}@page{size:100mm 150mm;margin:0}}
</style>
<body><div class="bar"><button onclick="print()">Cetak label</button></div>
<div class="lb">
  <div class="top"><div><span class="logo">iFragrance</span><div style="font-size:10px"><?= e(cfg('store.email')) ?> · <?= e(cfg('store.phone')) ?></div></div><div class="cr"><?= $o['courier'] ? e(strtoupper($o['courier'])) : 'KURIR' ?><br><span style="font-weight:400"><?= e(ucfirst($o['shipping_method'])) ?></span></div></div>
  <div class="resi"><div class="k">Nomor resi</div><b><?= $o['tracking_no'] ? e($o['tracking_no']) : '________________' ?></b></div>
  <div class="to"><div class="k">Penerima</div><b><?= e($o['recipient_name']) ?></b><p><?= e($o['recipient_phone']) ?></p><p><?= nl2br(e($o['shipping_address'])) ?></p></div>
  <div><div class="k">Isi paket (<?= (int)$qty ?> item)</div><table><?php foreach ($o['items'] as $it): ?><tr><td><?= e($it['name']) ?> <?= (int)$it['size_ml'] ?>ml</td><td style="text-align:right">× <?= (int)$it['quantity'] ?></td></tr><?php endforeach; ?></table></div>
  <div class="f"><span>Invoice: <?= e($o['invoice_no']) ?></span><span>Mudah pecah · Parfum</span></div>
</div></body></html>
