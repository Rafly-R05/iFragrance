<?php
require_once __DIR__ . '/../includes/orders.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
$user = user();
if (!$user) { echo json_encode(['ok' => false, 'login' => true]); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['ok' => false, 'error' => 'Metode tidak didukung.']); exit; }
csrf_check();
$action = post('action'); $userId = (int)$user['user_id']; $pdo = db();
try {
    $pdo->beginTransaction();
    if ($action === 'add') {
        $productId = (int)post('product_id'); $quantity = max(1, min(99, (int)post('qty', '1')));
        $product = one('SELECT product_id,stock FROM products WHERE product_id=? AND is_active=1 FOR UPDATE', [$productId]);
        if (!$product) throw new DomainException('Produk tidak ditemukan.');
        $item = one('SELECT cart_item_id,quantity FROM cart_items WHERE user_id=? AND product_id=? FOR UPDATE', [$userId, $productId]);
        $current = (int)($item['quantity'] ?? 0);
        if ($current + $quantity > (int)$product['stock']) throw new DomainException('Stok tidak mencukupi (tersisa ' . (int)$product['stock'] . ').');
        if ($item) q('UPDATE cart_items SET quantity=? WHERE cart_item_id=?', [$current + $quantity, $item['cart_item_id']]);
        else q('INSERT INTO cart_items (user_id,product_id,quantity) VALUES (?,?,?)', [$userId, $productId, $quantity]);
    } elseif ($action === 'update') {
        $itemId = (int)post('item_id');
        $lookup = one('SELECT product_id FROM cart_items WHERE cart_item_id=? AND user_id=?', [$itemId, $userId]);
        if (!$lookup) throw new DomainException('Item tidak ada.');
        $product = one('SELECT stock,is_active FROM products WHERE product_id=? FOR UPDATE', [$lookup['product_id']]);
        $item = one('SELECT cart_item_id,quantity FROM cart_items WHERE cart_item_id=? AND user_id=? FOR UPDATE', [$itemId, $userId]);
        if (!$item) throw new DomainException('Item tidak ada.');
        $quantity = (int)post('qty');
        if ($quantity < 1) q('DELETE FROM cart_items WHERE cart_item_id=? AND user_id=?', [$itemId, $userId]);
        elseif (!$product || !(int)$product['is_active'] || $quantity > (int)$product['stock']) throw new DomainException('Stok tidak mencukupi. Perbarui keranjang lalu coba lagi.');
        else q('UPDATE cart_items SET quantity=? WHERE cart_item_id=? AND user_id=?', [$quantity, $itemId, $userId]);
    } elseif ($action === 'remove') {
        q('DELETE FROM cart_items WHERE cart_item_id=? AND user_id=?', [(int)post('item_id'), $userId]);
    } else {
        throw new DomainException('Aksi keranjang tidak dikenal.');
    }
    $pdo->commit();
    echo json_encode(['ok' => true, 'count' => cart_count()]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($e instanceof DomainException) { http_response_code(422); $message = $e->getMessage(); }
    else { error_log('iFragrance cart API failed: ' . $e->getMessage()); http_response_code(500); $message = 'Keranjang belum dapat diperbarui. Coba lagi.'; }
    echo json_encode(['ok' => false, 'error' => $message]);
}
