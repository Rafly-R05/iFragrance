<?php
require_once __DIR__ . '/includes/orders.php';
$u = require_login(); $title = 'Checkout'; $nav = 'cart';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $previous = one('SELECT order_id FROM orders WHERE user_id=? AND idempotency_key=?', [$u['user_id'], post('idempotency_key')]);
    if ($previous) redirect('payment.php?id=' . $previous['order_id']);
}
$rows = cart_rows($u['user_id']); if (!$rows) { flash('info', 'Bag Anda kosong.'); redirect('cart.php'); }
$sub = 0; foreach ($rows as $r) $sub += $r['price'] * $r['quantity'];
$checkoutKey = $_SESSION['checkout_key'] ??= bin2hex(random_bytes(32));
$ship = cfg('store.shipping'); $err = '';
require_once __DIR__ . '/includes/vouchers.php';
$vErr = ''; $vcode = $_SESSION['voucher'] ?? ''; $disc = 0; $va = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $va = post('voucher_action');
    if ($va === 'remove') { unset($_SESSION['voucher']); $vcode = ''; }
    elseif ($va === 'apply' || (post('voucher_code') !== '' && strtoupper(post('voucher_code')) !== $vcode)) {
        if (post('voucher_code') === '') $vErr = 'Masukkan kode voucher.';
        else { $vv = voucher_find(post('voucher_code')); [$dd, $ve] = voucher_calc($vv, (float)$sub);
            if ($ve) { $vErr = $ve; unset($_SESSION['voucher']); $vcode = ''; } else { $_SESSION['voucher'] = $vv['code']; $vcode = $vv['code']; } }
    }
    $d = ['name' => post('name'), 'phone' => normalize_phone(post('phone')), 'address' => post('address'), 'method' => isset($ship[post('shipping_method')]) ? post('shipping_method') : 'regular'];
    if (!hash_equals($checkoutKey, post('idempotency_key'))) $err = 'Checkout telah berubah. Periksa ulang ringkasan.';
    elseif ($va !== '' || $vErr) { /* hanya aksi voucher */ }
    elseif (mb_strlen($d['name']) < 2 || mb_strlen($d['name']) > 100 || strlen($d['phone']) < 10 || strlen($d['phone']) > 15 || mb_strlen($d['address']) > 1000 || mb_strlen($d['address']) < 10) $err = 'Lengkapi nama, nomor WhatsApp valid, dan alamat (min. 10 karakter).';
    else {
        $d['voucher'] = $vcode; $res = create_order($u, $d, (string)($_POST['idempotency_key'] ?? ''));
        if (is_int($res)) {
            q('UPDATE users SET phone=COALESCE(NULLIF(phone,\'\'),?), address=COALESCE(NULLIF(address,\'\'),?) WHERE user_id=?', [$d['phone'], $d['address'], $u['user_id']]);
            unset($_SESSION['voucher'], $_SESSION['checkout_key']); redirect('payment.php?id=' . $res);
        }
        $err = $res;
    }
}
$vrow = $vcode ? voucher_find($vcode) : null;
if ($vrow) { [$disc, $ve2] = voucher_calc($vrow, (float)$sub); if ($ve2) { $disc = 0; unset($_SESSION['voucher']); $vcode = ''; $vErr = $vErr ?: $ve2; $vrow = null; } }
$v = fn($k, $d = '') => $_POST[$k] ?? $d;
require __DIR__ . '/includes/header.php'; ?>
<h1>Checkout</h1>
<div class="steps"><span class="on">01 Delivery</span><span>02 Payment</span><span>03 Review</span></div>
<?php if ($err): ?><p class="badge bad" style="display:block;border-radius:10px;padding:10px 14px"><?= e($err) ?></p><?php endif; ?>
<form method="post" class="two"><?= csrf_field() ?><input type="hidden" name="idempotency_key" value="<?= e($checkoutKey) ?>"><button type="submit" tabindex="-1" aria-hidden="true" style="position:absolute;left:-9999px">Continue</button>
  <div>
    <div class="card"><h3>Delivery address</h3>
      <div class="grid2"><div><label>Recipient name</label><input type="text" name="name" maxlength="100" required value="<?= e($v('name', $u['name'])) ?>"></div>
      <div><label>Nomor penerima (gunakan data fiktif)</label><input type="tel" name="phone" maxlength="20" required placeholder="08123456789" value="<?= e($v('phone', $u['phone'])) ?>"></div></div>
      <label>Full address</label><textarea name="address" maxlength="1000" required placeholder="Jalan, nomor, kota, provinsi, kode pos"><?= e($v('address', $u['address'])) ?></textarea>
      <p class="small muted" style="margin-bottom:0">Email invoice <b><?= e($u['email']) ?></b>.</p></div>
    <div class="card" style="margin-top:16px"><h3>Shipping method</h3>
      <?php foreach ($ship as $k => $s): $cost = ($k === 'regular' && $sub >= cfg('store.free_shipping_min')) ? 0 : $s['cost']; ?>
        <label class="opt"><input type="radio" name="shipping_method" value="<?= $k ?>" data-cost="<?= (int)$s['cost'] ?>" <?= $v('shipping_method', 'regular') === $k ? 'checked' : '' ?>><span class="grow"><b><?= e($s['label']) ?></b><br><span class="muted small"><?= e($s['eta']) ?></span></span><b><?= $cost ? rp($cost) : 'Free' ?></b></label>
      <?php endforeach; ?></div>
  </div>
  <div class="card sum" id="sum" data-sub="<?= (int)$sub ?>" data-free="<?= (int)cfg('store.free_shipping_min') ?>" data-discount="<?= (int)$disc ?>"><div class="muted small">SUMMARY</div>
    <?php foreach ($rows as $r): ?><div class="row"><span><?= e($r['name']) ?> × <?= (int)$r['quantity'] ?></span><b><?= rp($r['price'] * $r['quantity']) ?></b></div><?php endforeach; ?>
    <div class="vbox"><?php if ($vrow): ?><div class="vok"><span><b><?= e($vrow['code']) ?></b> aktif · hemat <?= rp($disc) ?></span><button class="link" name="voucher_action" value="remove" formnovalidate>Hapus</button></div>
      <?php else: ?><div class="vin"><input type="text" name="voucher_code" placeholder="Kode voucher" value="<?= e(post('voucher_code')) ?>" autocomplete="off" style="text-transform:uppercase"><button class="btn small ghost" name="voucher_action" value="apply" formnovalidate>Pakai</button></div><?php endif; ?>
      <?php if ($vErr): ?><p class="out" style="margin:8px 0 0"><?= e($vErr) ?></p><?php endif; ?></div>
    <?php if ($disc > 0): ?><div class="row disc"><span>Diskon (<?= e($vcode) ?>)</span><b>− <?= rp($disc) ?></b></div><?php endif; ?>
    <div class="row"><span>Shipping</span><b id="shipCost">-</b></div>
    <div class="row total"><span>Total</span><span id="grand"><?= rp($sub - $disc) ?></span></div>
    <button class="btn block">Continue to payment</button><p class="small muted" style="text-align:center;margin-bottom:0">Stok ditahan selama <?= (int)cfg('store.order_expiry_hours') ?> jam setelah pesanan dibuat.</p></div>
</form>
<?php require __DIR__ . '/includes/footer.php';
