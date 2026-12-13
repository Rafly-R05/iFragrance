<?php
/** Security helpers for sessions, rate limits, one-time OTPs and password UI. */
require_once __DIR__ . '/core.php';

function client_ip(): string { return (string)($_SERVER['REMOTE_ADDR'] ?? '0'); }
function rl_path(string $key): string {
    $d = ROOT . '/storage/ratelimit';
    if (!is_dir($d)) @mkdir($d, 0700, true);
    return $d . '/' . hash('sha256', $key) . '.json';
}
function rl_read(string $key, int $window): array {
    $file = rl_path($key); $data = [];
    $handle = @fopen($file, 'c+');
    if ($handle) {
        if (flock($handle, LOCK_SH)) {
            rewind($handle); $data = json_decode((string)stream_get_contents($handle), true) ?: [];
            flock($handle, LOCK_UN);
        }
        fclose($handle);
    }
    $from = time() - $window;
    return array_values(array_filter($data, static fn($t) => is_int($t) && $t > $from));
}
function rl_wait(string $key, int $max, int $window): int {
    $attempts = rl_read($key, $window);
    if (count($attempts) < $max) return 0;
    sort($attempts);
    return max(1, $attempts[count($attempts) - $max] + $window - time());
}
function rl_fail(string $key, int $window): void {
    $handle = @fopen(rl_path($key), 'c+');
    if (!$handle) { error_log('iFragrance: rate-limit storage unavailable.'); return; }
    if (flock($handle, LOCK_EX)) {
        rewind($handle); $attempts = json_decode((string)stream_get_contents($handle), true) ?: [];
        $from = time() - $window;
        $attempts = array_values(array_filter($attempts, static fn($t) => is_int($t) && $t > $from));
        $attempts[] = time(); rewind($handle); ftruncate($handle, 0);
        fwrite($handle, json_encode($attempts)); fflush($handle); flock($handle, LOCK_UN);
    }
    fclose($handle);
}
function rl_clear(string $key): void { $file = rl_path($key); if (is_file($file)) @unlink($file); }
function rl_message(int $sec): string {
    $minutes = (int)ceil($sec / 60);
    return 'Terlalu banyak percobaan yang salah. Coba lagi dalam ' . ($minutes <= 1 ? 'kurang dari 1 menit' : $minutes . ' menit') . '.';
}

function otp_subject(string $email): string { return strtolower(trim($email)); }
/** Create an unpredictable six-digit, ten-minute code; only the keyed hash is stored. */
function otp_issue(string $purpose, string $email): string {
    if (!in_array($purpose, ['register', 'reset'], true)) throw new InvalidArgumentException('Jenis OTP tidak valid.');
    $email = otp_subject($email);
    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $pdo = db();
    $pdo->beginTransaction();
    try {
        q('UPDATE auth_otps SET consumed_at=? WHERE purpose=? AND subject=? AND consumed_at IS NULL', [date('Y-m-d H:i:s'), $purpose, $email]);
        q('INSERT INTO auth_otps (purpose,subject,code_hash,expires_at,attempts) VALUES (?,?,?,?,0)', [
            $purpose, $email, hash_hmac('sha256', $code, cfg('secret')), date('Y-m-d H:i:s', time() + 600),
        ]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    return $code;
}
/** Consume a matching OTP once, and only while it remains within its ten-minute lifetime. */
function otp_consume(string $purpose, string $email, string $input): bool {
    $email = otp_subject($email); $input = preg_replace('/\s+/', '', $input);
    if ($input === '' || !preg_match('/\A\d{6}\z/', $input)) return false;
    $pdo = db(); $pdo->beginTransaction();
    try {
        $row = one('SELECT otp_id,code_hash,expires_at,consumed_at,attempts FROM auth_otps WHERE purpose=? AND subject=? ORDER BY otp_id DESC LIMIT 1 FOR UPDATE', [$purpose, $email]);
        if (!$row || $row['consumed_at'] !== null || strtotime($row['expires_at']) < time() || (int)$row['attempts'] >= 5) {
            $pdo->commit(); return false;
        }
        $valid = hash_equals((string)$row['code_hash'], hash_hmac('sha256', $input, cfg('secret')));
        if (!$valid) {
            $tries = (int)$row['attempts'] + 1;
            q('UPDATE auth_otps SET attempts=?,consumed_at=? WHERE otp_id=?', [$tries, $tries >= 5 ? date('Y-m-d H:i:s') : null, $row['otp_id']]);
            $pdo->commit(); return false;
        }
        q('UPDATE auth_otps SET consumed_at=? WHERE otp_id=? AND consumed_at IS NULL', [date('Y-m-d H:i:s'), $row['otp_id']]);
        $pdo->commit(); return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

function password_problem(string $pw, string $confirm): ?string {
    if ($pw === '') return 'Password wajib diisi.';
    if (strlen($pw) < 8) return 'Password minimal 8 karakter.';
    if (strlen($pw) > 72) return 'Password maksimal 72 karakter.';
    if ($pw !== $confirm) return 'Password dan konfirmasi password tidak sama. Periksa kembali.';
    return null;
}
function mask_email(string $email): string {
    [$user, $domain] = array_pad(explode('@', $email, 2), 2, '');
    return mb_substr($user, 0, 2) . str_repeat('•', max(2, mb_strlen($user) - 2)) . '@' . $domain;
}
function pw_field(string $name, string $label, string $placeholder = '', array $o = []): string {
    $id = $o['id'] ?? $name; $auto = $o['autocomplete'] ?? 'new-password'; $min = $o['min'] ?? '8';
    $match = isset($o['match']) ? ' data-match="#' . e($o['match']) . '"' : '';
    $eye = '<svg class="i-show" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>'
         . '<svg class="i-hide" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17.9 17.9A10.1 10.1 0 0112 19c-6.4 0-10-7-10-7a18.4 18.4 0 014.1-5.1M9.9 5.2A9.9 9.9 0 0112 5c6.4 0 10 7 10 7a18.5 18.5 0 01-2.2 3.2M1 1l22 22M9.9 9.9a3 3 0 004.2 4.2"/></svg>';
    return '<label for="' . e($id) . '">' . e($label) . '</label><div class="pw"><input type="password" id="' . e($id) . '" name="' . e($name) . '" required minlength="' . e($min) . '" maxlength="72" autocomplete="' . e($auto) . '" placeholder="' . e($placeholder) . '"' . $match . '>'
         . '<button type="button" class="pw-eye" data-pw="#' . e($id) . '" aria-label="Tampilkan password" aria-pressed="false" title="Tampilkan / sembunyikan password">' . $eye . '</button></div>'
         . (isset($o['match']) ? '<p class="pw-hint" data-hint-for="#' . e($id) . '" hidden></p>' : '');
}
function auth_art(): string {
    $html = '<aside class="auth-art"><div><span class="eyebrow">iFragrance</span><h2>Find your signature scent.</h2><p>Simpan bag, pantau pesanan, dan lihat invoice melalui akun Anda.</p></div><div class="auth-arch">';
    foreach (all('SELECT * FROM products WHERE is_active=1 ORDER BY product_id LIMIT 3') as $product) $html .= '<div class="b">' . bottle($product) . '</div>';
    return $html . '</div></aside>';
}
