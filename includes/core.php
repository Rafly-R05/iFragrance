<?php
declare(strict_types=1);
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    $https = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => $https,
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_name('ifrDemo');
    session_start();
}
date_default_timezone_set('Asia/Jakarta');
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);
define('ROOT', dirname(__DIR__));
$GLOBALS['CFG'] = require ROOT . '/config/config.php';
if (PHP_SAPI !== 'cli') {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}

function cfg(string $path, $default = null) {
    $v = $GLOBALS['CFG'];
    foreach (explode('.', $path) as $k) { if (!is_array($v) || !array_key_exists($k, $v)) return $default; $v = $v[$k]; }
    return $v;
}

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $c = cfg('db');
    if (empty($c['name']) || empty($c['user'])) { http_response_code(503); exit('Isi konfigurasi database iFragrance terlebih dahulu.'); }
    try {
        $pdo = new PDO("mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET time_zone='+07:00'");
    } catch (PDOException $e) {
        error_log('iFragrance database connection failed: ' . $e->getMessage());
        http_response_code(500);
        exit('<h2>Database belum siap</h2><p>Periksa koneksi database dan impor data demo melalui panel hosting.</p>');
    }
    return $pdo;
}
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function one(string $sql, array $p = []) { return q($sql, $p)->fetch() ?: null; }
function all(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }

function base_url(string $path = ''): string {
    $b = cfg('base_url');
    if (!$b) {
        $scheme = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
        $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
        if (!preg_match('/\A(?:[a-z0-9.-]+|\[[0-9a-f:]+\])(?::[0-9]{1,5})?\z/i', $host)) $host = 'localhost';
        $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        if (str_ends_with($dir, '/admin') || str_ends_with($dir, '/api')) $dir = str_replace('\\', '/', dirname($dir));
        $b = $scheme . '://' . $host . rtrim($dir === '/' ? '' : $dir, '/');
    }
    return rtrim($b, '/') . '/' . ltrim($path, '/');
}
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function rp($n): string { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
function redirect(string $path): never {
    if (preg_match('/\Ahttps?:\/\//i', $path)) {
        $target = parse_url($path); $base = parse_url(base_url());
        if (!$target || !$base || strcasecmp((string)($target['host'] ?? ''), (string)($base['host'] ?? '')) !== 0
            || (int)($target['port'] ?? 0) !== (int)($base['port'] ?? 0)) $path = 'index.php';
        else { header('Location: ' . $path); exit; }
    }
    header('Location: ' . base_url($path)); exit;
}
function post(string $k, string $d = ''): string { return is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : $d; }
function get(string $k, string $d = ''): string { return is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : $d; }

// ---- flash & csrf
function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }
function csrf_token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void {
    $t = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(403);
        $message = 'Sesi tidak valid. Muat ulang halaman.';
        if (str_contains((string)($_SERVER['SCRIPT_NAME'] ?? ''), '/api/')) {
            header('Content-Type: application/json; charset=utf-8');
            exit(json_encode(['ok'=>false,'error'=>$message]));
        }
        exit($message);
    }
}

// ---- auth
function user(): ?array {
    static $u = false;
    if ($u === false) $u = isset($_SESSION['uid']) ? one('SELECT * FROM users WHERE user_id=?', [$_SESSION['uid']]) : null;
    return $u;
}
function require_login(): array { $u = user(); if (!$u) { $uri = (string)($_SERVER['REQUEST_URI'] ?? '');
    $prefix = (string)parse_url(base_url(), PHP_URL_PATH);
    $target = substr($uri, strlen($prefix));
    if (str_starts_with($uri, $prefix) && preg_match('/\A[a-z_]+\.php(?:\?[^\r\n]*)?\z/i', $target)) $_SESSION['back'] = $target;
     flash('info', 'Silakan masuk terlebih dahulu.'); redirect('auth.php'); } return $u; }
function require_admin(): array { $u = user(); if (!$u || $u['role'] !== 'admin') { flash('error', 'Akses khusus admin.'); redirect('auth.php'); } return $u; }
function login_user(int $id): void {
    session_regenerate_id(true);
    unset($_SESSION['csrf']);
    $_SESSION['uid'] = $id;
}

// ---- util
function normalize_phone(string $p): string {
    $p = preg_replace('/\D+/', '', $p);
    if (str_starts_with($p, '0')) $p = '62' . substr($p, 1);
    elseif (str_starts_with($p, '8')) $p = '62' . $p;
    return $p;
}
function cart_count(): int { $u = user(); return $u ? (int)(one('SELECT COALESCE(SUM(quantity),0) c FROM cart_items WHERE user_id=?', [$u['user_id']])['c']) : 0; }
function status_label(string $s): array {
    return ['pending' => ['Menunggu pembayaran', 'warn'], 'paid' => ['Dibayar', 'ok'], 'packed' => ['Dikemas', 'info'], 'shipped' => ['Dikirim', 'info'],
            'completed' => ['Selesai', 'ok'], 'cancelled' => ['Dibatalkan', 'bad'], 'expired' => ['Kedaluwarsa', 'bad']][$s] ?? [$s, 'info'];
}
function bottle(array $p, string $cls = ''): string {
    if (!empty($p['image'])) return '<img class="bottle-img ' . e($cls) . '" src="' . e(base_url('uploads/products/' . $p['image'])) . '" alt="' . e($p['name']) . '" loading="lazy" decoding="async">';
    return '<span class="bottle ' . e($cls) . '" style="--c:' . e($p['color'] ?? '#B8A088') . '"><i></i><b></b></span>';
}
function stars(float $r): string { $f = (int)round($r); return str_repeat('★', $f) . str_repeat('☆', 5 - $f); }
