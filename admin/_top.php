<?php
require_once __DIR__ . '/../includes/orders.php';
$A = require_admin();  $page = $page ?? '';
$menu = ['index' => 'Dashboard', 'orders' => 'Orders', 'products' => 'Products', 'categories' => 'Categories', 'vouchers' => 'Vouchers', 'customers' => 'Customers', 'reviews' => 'Reviews'];
$ic = [
  'index' => '<path d="M3 11l9-8 9 8M5 10v10h5v-6h4v6h5V10"/>',
  'orders' => '<path d="M6 3h12l2 5H4l2-5zM4 8v12h16V8M9 12h6"/>',
  'products' => '<path d="M9 2h6v4H9zM7 6h10l1 4v11H6V10z"/>',
  'categories' => '<path d="M3 3h8v8H3zM13 3h8v8h-8zM3 13h8v8H3zM13 13h8v8h-8z"/>',
  'customers' => '<circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-7 7-7s7 3 7 7M17 4a4 4 0 010 8M22 21c0-3-2-5-4-6"/>',
  'vouchers' => '<path d="M3 8a2 2 0 012-2h14a2 2 0 012 2v2a2 2 0 100 4v2a2 2 0 01-2 2H5a2 2 0 01-2-2v-2a2 2 0 100-4z"/><path d="M14 7v10" stroke-dasharray="2 3"/>',
  'reviews' => '<path d="M12 3l2.8 5.7 6.2.9-4.5 4.4 1.1 6.2L12 17.2 6.4 20.2l1.1-6.2L3 9.6l6.2-.9z"/>',
];
$svg = fn($k) => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">' . $ic[$k] . '</svg>';
$toPack = (int)one("SELECT COUNT(*) c FROM orders WHERE status='paid'")['c'];
$lowStock = (int)one('SELECT COUNT(*) c FROM products WHERE is_active=1 AND stock<=5')['c'];
$badge = ['orders' => $toPack, 'products' => $lowStock];
$hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']; $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$today = $hari[(int)date('w')] . ', ' . date('j') . ' ' . $bulan[(int)date('n')] . ' ' . date('Y');
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin · <?= e($title ?? '') ?></title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>?v=<?= @filemtime(ROOT . '/assets/css/style.css') ?>"><link rel="stylesheet" href="<?= e(base_url('assets/css/admin.css')) ?>?v=<?= @filemtime(ROOT . '/assets/css/admin.css') ?>">
<style>.side-exp{margin:18px 0 0;padding:14px 12px 0;border-top:1px solid rgba(255,255,255,.12)}.side-exp small{display:block;font:600 10px var(--sans);letter-spacing:.16em;text-transform:uppercase;color:#8fa79a;margin-bottom:6px}.side-exp a{display:block;color:#c9d6ce;font-size:13px;text-decoration:none;padding:4px 0}.side-exp a:hover{color:#fff}</style>
<meta name="csrf" content="<?= e(csrf_token()) ?>"><meta name="base" content="<?= e(base_url()) ?>"></head><body class="adm">
<aside class="side">
  <a class="brand" href="index.php">iFragrance<small>Admin panel</small></a>
  <nav><?php foreach ($menu as $k => $l): ?><a href="<?= $k ?>.php" class="<?= $page === $k ? 'on' : '' ?>"><?= $svg($k) ?><span><?= $l ?></span><?php if (!empty($badge[$k])): ?><em><?= (int)$badge[$k] ?></em><?php endif; ?></a><?php endforeach; ?></nav>
  <div class="side-exp"><small>Export CSV</small><a href="export.php?type=orders">Pesanan</a><a href="export.php?type=products">Produk</a><a href="export.php?type=customers">Customer</a></div>
</aside>
<div class="toasts" id="toasts"><?php foreach (flashes() as [$t, $m]): ?><div class="toast <?= e($t) ?>"><?= e($m) ?></div><?php endforeach; ?></div>
<div class="adm-wrap">
  <header class="adm-bar"><div><b><?= e($menu[$page] ?? ($title ?? '')) ?></b><span><?= e($today) ?></span></div>
    <div class="adm-user">
      <form class="adm-search" action="orders.php" role="search"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg><input name="q" placeholder="Cari invoice atau customer" aria-label="Cari pesanan"></form>
      <a class="icon-btn" href="<?= e(base_url('index.php')) ?>" title="Lihat toko" aria-label="Lihat toko"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l1.5-5h15L21 9M3 9v11h18V9M3 9h18M9 20v-6h6v6"/></svg></a>
      <span class="av"><?= e(mb_strtoupper(mb_substr($A['name'], 0, 1))) ?></span><span class="who"><?= e($A['name']) ?><small>Administrator</small></span>
      <form method="post" action="<?= e(base_url('logout.php')) ?>"><?= csrf_field() ?><button class="icon-btn out" type="submit" title="Log out" aria-label="Log out"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9"/></svg></button></form></div></header>
<main class="adm-main">
