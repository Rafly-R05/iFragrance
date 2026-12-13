<?php
require_once __DIR__ . '/includes/auth_helpers.php';
$u = require_login(); $title = 'Profile'; $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = post('name'); $phone = post('phone'); $address = post('address');
    $newPassword = (string)($_POST['new_password'] ?? '');
    if (mb_strlen($address) > 1000) $err = 'Alamat maksimal 1000 karakter.';
    elseif (mb_strlen($name) < 2 || mb_strlen($name) > 100) $err = 'Nama harus 2 sampai 100 karakter.';
    elseif ($phone !== '' && !preg_match('/^[0-9+\-\s]{8,20}$/', $phone)) $err = 'Nomor WhatsApp tidak valid.';
    elseif ($newPassword !== '' && !password_verify((string)($_POST['old_password'] ?? ''), $u['password_hash'])) $err = 'Password lama salah.';
    elseif ($newPassword !== '' && ($pwErr = password_problem($newPassword, (string)($_POST['new_password_confirm'] ?? '')))) $err = $pwErr;
    if (!$err) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            q('UPDATE users SET name=?,phone=?,address=? WHERE user_id=?', [$name, $phone ?: null, $address ?: null, $u['user_id']]);
            if ($newPassword !== '') q('UPDATE users SET password_hash=? WHERE user_id=?', [password_hash($newPassword, PASSWORD_DEFAULT), $u['user_id']]);
            $pdo->commit(); flash('ok', 'Profil diperbarui.'); redirect('account.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('iFragrance profile update failed: ' . $e->getMessage()); $err = 'Profil belum dapat diperbarui. Coba lagi.';
        }
    }
}
require __DIR__ . '/includes/header.php'; ?>
<h1>Profile</h1><?php if ($u['role'] === 'admin'): ?><p><a class="btn small" href="admin/index.php">Admin panel</a></p><?php endif; ?><?php if ($err): ?><p class="badge bad" style="display:block;border-radius:10px;padding:10px 14px"><?= e($err) ?></p><?php endif; ?>
<form method="post" class="card" style="max-width:560px"><?= csrf_field() ?>
<label>Full name</label><input type="text" name="name" required value="<?= e($u['name']) ?>"><label>Email</label><input type="email" value="<?= e($u['email']) ?>" disabled>
<label>WhatsApp number</label><input type="tel" name="phone" value="<?= e($u['phone']) ?>"><label>Default address</label><textarea name="address" maxlength="1000"><?= e($u['address']) ?></textarea>
<h3 style="margin-top:24px">Change password</h3><label>Current password</label><input type="password" name="old_password" autocomplete="current-password"><label>New password</label><input type="password" name="new_password" minlength="8" maxlength="72" autocomplete="new-password"><label>Confirm new password</label><input type="password" name="new_password_confirm" minlength="8" maxlength="72" autocomplete="new-password">
<button class="btn" style="margin-top:18px">Save changes</button></form>
<form method="post" action="logout.php" class="account-logout"><?= csrf_field() ?><button class="btn ghost">Keluar dari akun</button></form>
<?php require __DIR__ . '/includes/footer.php';
