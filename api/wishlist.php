<?php
require_once __DIR__ . '/../includes/wishlist.php';
header('Content-Type: application/json');
header('Cache-Control: no-store, max-age=0');
$u = user();
if (!$u) { echo json_encode(['ok' => false, 'login' => true]); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['ok' => false, 'error' => 'Metode tidak didukung.']); exit; }
csrf_check();
try {
    $pid = (int)post('product_id');
    if (!one('SELECT 1 FROM products WHERE product_id=? AND is_active=1', [$pid])) throw new DomainException('Produk tidak ditemukan.');
    $has = one('SELECT 1 FROM wishlists WHERE user_id=? AND product_id=?', [$u['user_id'], $pid]);
    if ($has) q('DELETE FROM wishlists WHERE user_id=? AND product_id=?', [$u['user_id'], $pid]);
    else q('INSERT IGNORE INTO wishlists (user_id,product_id) VALUES (?,?)', [$u['user_id'], $pid]);
    $n = (int)one('SELECT COUNT(*) c FROM wishlists w JOIN products p ON p.product_id=w.product_id WHERE w.user_id=? AND p.is_active=1', [$u['user_id']])['c'];
    echo json_encode(['ok' => true, 'on' => !$has, 'count' => $n]);
} catch (Throwable $e) {
    if ($e instanceof DomainException) { http_response_code(422); $message = $e->getMessage(); }
    else { error_log('iFragrance wishlist API failed: ' . $e->getMessage()); http_response_code(500); $message = 'Wishlist belum dapat diperbarui. Coba lagi.'; }
    echo json_encode(['ok' => false, 'error' => $message]);
}
