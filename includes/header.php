<?php require_once __DIR__ . '/orders.php'; require_once __DIR__ . '/wishlist.php';  $U = user(); $title = $title ?? 'iFragrance'; $nav = $nav ?? ''; ?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · iFragrance</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>?v=<?= @filemtime(ROOT . '/assets/css/style.css') ?>">
<meta name="csrf" content="<?= e(csrf_token()) ?>"><meta name="base" content="<?= e(base_url()) ?>">
</head>
<body class="page-<?= e($nav ?: 'home') ?>">
<div class="announce">Gratis ongkir reguler mulai <?= e(rp(cfg('store.free_shipping_min'))) ?></div>
<header class="top" id="top">
  <button class="burger" type="button" aria-label="Buka menu" aria-expanded="false" aria-controls="menuL"><span></span><span></span></button>
  <nav class="menu-l" id="menuL">
    <a href="<?= e(base_url('shop.php')) ?>" class="<?= $nav === 'shop' ? 'on' : '' ?>">Shop</a>
    <a href="<?= e(base_url('index.php#collections')) ?>">Collections</a>
    <a href="<?= e(base_url('finder.php')) ?>" class="<?= $nav === 'finder' ? 'on' : '' ?>">Finder</a>
    <?php if ($U): ?><a href="<?= e(base_url('orders.php')) ?>" class="<?= $nav === 'orders' ? 'on' : '' ?>">My orders</a><?php endif; ?>
  </nav>
  <a class="logo" href="<?= e(base_url('index.php')) ?>" aria-label="iFragrance">iFragrance</a>
  <div class="menu-r">
    <form class="search" action="<?= e(base_url('shop.php')) ?>" role="search">
      <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
      <input name="q" placeholder="Search a scent" value="<?= e(get('q')) ?>" aria-label="Search">
    </form>
    <div class="acct">
      <button class="acct-btn" type="button" aria-haspopup="true"><?= $U ? e(explode(' ', $U['name'])[0]) : 'Account' ?></button>
      <div class="acct-menu">
        <?php if ($U): ?>
          <a href="<?= e(base_url('account.php')) ?>">Profile</a><a href="<?= e(base_url('orders.php')) ?>">My orders</a>
          <?php if ($U['role'] === 'admin'): ?><a href="<?= e(base_url('admin/index.php')) ?>">Admin panel</a><?php endif; ?>
          <form method="post" action="<?= e(base_url('logout.php')) ?>"><?= csrf_field() ?><button type="submit" class="menu-logout">Log out</button></form>
        <?php else: ?>
          <a class="btn small" href="<?= e(base_url('auth.php')) ?>">Log in</a><a class="btn small ghost" href="<?= e(base_url('auth.php?tab=signup')) ?>">Create account</a>
        <?php endif; ?>
      </div>
    </div>
    <a class="wish-link <?= $nav === 'wishlist' ? 'on' : '' ?>" href="<?= e(base_url('wishlist.php')) ?>" aria-label="Wishlist"><?= heart_svg() ?><span class="bag-n" id="wishCount"><?= wish_count() ?></span></a>
    <a class="bag-link <?= $nav === 'cart' ? 'on' : '' ?>" href="<?= e(base_url('cart.php')) ?>" aria-label="Bag">Bag<span class="bag-n" id="bagCount"><?= cart_count() ?></span></a>
  </div>
</header>
<div class="mobile-tools">
  <form class="search" action="<?= e(base_url('shop.php')) ?>" role="search">
    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
    <input name="q" placeholder="Cari aroma" value="<?= e(get('q')) ?>" aria-label="Cari parfum">
  </form>
</div>
<div class="toasts" id="toasts"><?php foreach (flashes() as [$t, $m]): ?><div class="toast <?= e($t) ?>"><?= e($m) ?></div><?php endforeach; ?></div>
<main class="wrap">
