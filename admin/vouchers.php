<?php require_once __DIR__ . '/../includes/orders.php'; $A = require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $a = post('action');
    if ($a === 'add') {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', post('code'))); $type = post('type') === 'fixed' ? 'fixed' : 'percent'; $val = (float)post('value');
        $date = post('expires_at');
        $valid = static fn($v) => (bool)preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $v);
        if (strlen($code) > 30 || !$valid(post('value')) || !$valid(post('min_subtotal') ?: '0')
            || (post('max_discount') !== '' && !$valid(post('max_discount')))
            || (post('quota') !== '' && !preg_match('/^[1-9]\d{0,8}$/D', post('quota')))
            || ($date !== '' && (!preg_match('/^[1-9]\d{3}-\d{2}-\d{2}$/D', $date) || date('Y-m-d', strtotime($date) ?: 0) !== $date))) {
            flash('error', 'Periksa kode, nilai, kuota dan tanggal voucher.');
        } elseif (strlen($code) < 3 || $val <= 0 || ($type === 'percent' && $val > 100)) flash('error', 'Kode minimal 3 karakter dan nilai diskon harus valid (persen maks 100).');
        elseif (one('SELECT 1 FROM vouchers WHERE code=?', [$code])) flash('error', 'Kode sudah ada.');
        else {
            q('INSERT INTO vouchers (code,type,value,min_subtotal,max_discount,quota,expires_at,is_active) VALUES (?,?,?,?,?,?,?,1)',
              [$code, $type, $val, (float)post('min_subtotal'), post('max_discount') !== '' ? (float)post('max_discount') : null, post('quota') !== '' ? (int)post('quota') : null, post('expires_at') ?: null]);
            flash('ok', 'Voucher ' . $code . ' dibuat.');
        }
    }
    if ($a === 'toggle') { q('UPDATE vouchers SET is_active = 1 - is_active WHERE voucher_id=?', [(int)post('id')]); flash('ok', 'Status voucher diubah.'); }
    if ($a === 'delete') {
        $v = one('SELECT * FROM vouchers WHERE voucher_id=?', [(int)post('id')]);
        if ($v && one('SELECT 1 FROM orders WHERE voucher_code=?', [$v['code']])) { q('UPDATE vouchers SET is_active=0 WHERE voucher_id=?', [$v['voucher_id']]); flash('info', 'Voucher sudah dipakai di pesanan, jadi hanya dinonaktifkan.'); }
        elseif ($v) { q('DELETE FROM vouchers WHERE voucher_id=?', [$v['voucher_id']]); flash('ok', 'Voucher dihapus.'); }
    }
    redirect('admin/vouchers.php');
}
$title = 'Vouchers'; $page = 'vouchers'; require __DIR__ . '/_top.php';
require_once __DIR__ . '/../includes/vouchers.php';
$list = all('SELECT * FROM vouchers ORDER BY voucher_id DESC'); ?>
<h1>Vouchers</h1><p class="muted">Kode promo yang bisa dipakai customer di halaman checkout.</p>
<form method="post" class="card" style="margin:18px 0 26px"><?= csrf_field() ?><input type="hidden" name="action" value="add"><h3>Buat voucher</h3>
  <div class="grid2"><div><label>Kode</label><input type="text" name="code" maxlength="30" required placeholder="mis. RAMADAN20" style="text-transform:uppercase"></div>
  <div><label>Jenis</label><select name="type"><option value="percent">Persen (%)</option><option value="fixed">Potongan tetap (Rp)</option></select></div>
  <div><label>Nilai</label><input type="number" name="value" min="1" step="any" required placeholder="10 atau 50000"></div>
  <div><label>Minimal belanja (Rp)</label><input type="number" name="min_subtotal" min="0" value="0"></div>
  <div><label>Maks. diskon untuk persen (Rp, opsional)</label><input type="number" name="max_discount" min="0"></div>
  <div><label>Kuota pemakaian (opsional)</label><input type="number" name="quota" min="1"></div>
  <div><label>Berlaku sampai (opsional)</label><input type="date" name="expires_at"></div></div>
  <button class="btn" style="margin-top:18px">Simpan voucher</button></form>
<table class="t"><tr><th>Kode</th><th>Diskon</th><th>Syarat</th><th>Terpakai</th><th>Berlaku</th><th>Status</th><th></th></tr>
<?php foreach ($list as $v): $exp = $v['expires_at'] && $v['expires_at'] < date('Y-m-d'); ?><tr>
  <td><b><?= e($v['code']) ?></b></td><td><?= e(voucher_label($v)) ?><?= $v['type'] === 'percent' && $v['max_discount'] ? '<br><span class="muted small">maks ' . rp($v['max_discount']) . '</span>' : '' ?></td>
  <td class="small"><?= $v['min_subtotal'] > 0 ? 'Min. ' . rp($v['min_subtotal']) : 'Tanpa minimum' ?></td><td><?= (int)$v['used_count'] ?><?= $v['quota'] !== null ? ' / ' . (int)$v['quota'] : '' ?></td>
  <td class="small"><?= $v['expires_at'] ? e(date('d M Y', strtotime($v['expires_at']))) : 'Tanpa batas' ?></td>
  <td><?= $exp ? '<span class="badge bad">Kedaluwarsa</span>' : ($v['is_active'] ? '<span class="badge ok">Aktif</span>' : '<span class="badge">Nonaktif</span>') ?></td>
  <td><div class="actions"><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$v['voucher_id'] ?>"><button class="btn small ghost" name="action" value="toggle"><?= $v['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
  <form method="post" data-confirm="Hapus voucher ini?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$v['voucher_id'] ?>"><button class="btn small danger" name="action" value="delete">Hapus</button></form></div></td></tr><?php endforeach; ?>
<?php if (!$list): ?><tr><td colspan="7" class="empty">Belum ada voucher.</td></tr><?php endif; ?></table>
<?php require __DIR__ . '/_bottom.php';
