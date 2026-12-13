<?php
require_once __DIR__ . '/includes/orders.php';
$row = one('SELECT order_id, invoice_no, user_id FROM orders WHERE invoice_no=?', [get('no')]);
$u = user();
$signed = $row && hash_equals(hash_hmac('sha256', (string)$row['invoice_no'], (string)cfg('secret')), get('key'));
if (!$row || (!$signed && (!$u || ($u['role'] !== 'admin' && $u['user_id'] != $row['user_id'])))) { http_response_code(404); exit('Invoice tidak ditemukan atau tautannya tidak valid.'); }
$o = get_order((int)$row['order_id']);
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Invoice <?= e($o['invoice_no']) ?></title><link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>?v=<?= @filemtime(ROOT . '/assets/css/style.css') ?>"><style>.invoice-page{margin:0 auto;padding:18px;max-width:720px}.invoice-print{display:block;margin:16px auto;padding:10px 22px;border:0;background:#1b3329;color:#fff;border-radius:99px;cursor:pointer}@media print{body{background:#fff!important}.invoice-page{padding:0}.invoice-print{display:none}}</style></head>
<body style="background:#efe8dc;margin:0;padding:24px"><main class="invoice-page"><?= invoice_html($o) ?>
<button class="invoice-print" onclick="window.print()">Cetak / simpan PDF</button></main></body></html>
