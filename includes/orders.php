<?php
require_once __DIR__ . '/core.php';
require_once __DIR__ . '/notify.php';
require_once __DIR__ . '/vouchers.php';

function shipping_cost(float $subtotal, string $method): float {
    $m = cfg('store.shipping')[$method] ?? cfg('store.shipping')['regular'];
    if ($method === 'regular' && $subtotal >= cfg('store.free_shipping_min')) return 0;
    return (float)$m['cost'];
}
function cart_rows(int $uid): array {
    return all('SELECT c.cart_item_id, c.quantity, p.* FROM cart_items c JOIN products p ON p.product_id=c.product_id WHERE c.user_id=? ORDER BY c.cart_item_id', [$uid]);
}
function log_status(int $oid, string $status, string $note = ''): void { q('INSERT INTO order_status_logs (order_id,status,note) VALUES (?,?,?)', [$oid, $status, $note]); }

/** Lock current cart, stock and voucher together; the checkout key makes retries safe. */
function create_order(array $u, array $ship, string $idempotencyKey): int|string {
    if (!preg_match('/\A[a-f0-9]{64}\z/', $idempotencyKey)) return 'Sesi checkout tidak valid. Muat ulang halaman.';
    $existing = one('SELECT order_id FROM orders WHERE user_id=? AND idempotency_key=?', [$u['user_id'], $idempotencyKey]);
    if ($existing) return (int)$existing['order_id'];
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $rows = all('SELECT c.cart_item_id,c.quantity,p.* FROM cart_items c JOIN products p ON p.product_id=c.product_id WHERE c.user_id=? ORDER BY p.product_id FOR UPDATE', [$u['user_id']]);
        if (!$rows) throw new DomainException('Keranjang kosong.');
        $subtotal = 0.0;
        foreach ($rows as $row) {
            if ((int)$row['quantity'] < 1 || !(int)$row['is_active'] || (int)$row['stock'] < (int)$row['quantity']) {
                throw new DomainException('Stok "' . $row['name'] . '" tidak mencukupi. Perbarui keranjang lalu coba lagi.');
            }
            $subtotal += (float)$row['price'] * (int)$row['quantity'];
        }
        $shipMethod = isset(cfg('store.shipping')[$ship['method'] ?? '']) ? $ship['method'] : 'regular';
        $cost = shipping_cost($subtotal, $shipMethod); $discount = 0.0; $voucherCode = null;
        if (!empty($ship['voucher'])) {
            $voucher = one('SELECT * FROM vouchers WHERE code=? FOR UPDATE', [strtoupper(trim($ship['voucher']))]);
            [$discount, $voucherError] = voucher_calc($voucher, $subtotal);
            if ($voucherError) throw new DomainException($voucherError);
            $changed = q('UPDATE vouchers SET used_count=used_count+1 WHERE voucher_id=? AND is_active=1 AND (quota IS NULL OR used_count<quota)', [$voucher['voucher_id']])->rowCount();
            if ($changed !== 1) throw new DomainException('Kuota voucher sudah habis.');
            $voucherCode = $voucher['code'];
        }
        $total = $subtotal - $discount + $cost;
        $inv = 'INV-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(5)));
        q('INSERT INTO orders (user_id,invoice_no,idempotency_key,total_price,shipping_cost,discount,voucher_code,status,recipient_name,recipient_phone,shipping_address,shipping_method,expires_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [$u['user_id'], $inv, $idempotencyKey, $total, $cost, $discount, $voucherCode, 'pending', $ship['name'], $ship['phone'], $ship['address'], $shipMethod,
             date('Y-m-d H:i:s', time() + 3600 * (int)cfg('store.order_expiry_hours'))]);
        $orderId = (int)$pdo->lastInsertId();
        foreach ($rows as $row) {
            q('INSERT INTO order_items (order_id,product_id,quantity,price,product_name,product_brand,product_size_ml) VALUES (?,?,?,?,?,?,?)', [$orderId, $row['product_id'], $row['quantity'], $row['price'], $row['name'], $row['brand'], $row['size_ml']]);
            $changed = q('UPDATE products SET stock=stock-? WHERE product_id=? AND is_active=1 AND stock>=?', [$row['quantity'], $row['product_id'], $row['quantity']])->rowCount();
            if ($changed !== 1) throw new DomainException('Stok berubah saat checkout. Perbarui keranjang lalu coba lagi.');
        }
        q('INSERT INTO payments (order_id,method,amount,status) VALUES (?,?,?,?)', [$orderId, 'unselected', $total, 'pending']);
        q('DELETE FROM cart_items WHERE user_id=?', [$u['user_id']]);
        log_status($orderId, 'pending', 'Order placed');
        $pdo->commit();
        return $orderId;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($e instanceof PDOException && str_starts_with((string)$e->getCode(), '23')) {
            $existing = one('SELECT order_id FROM orders WHERE user_id=? AND idempotency_key=?', [$u['user_id'], $idempotencyKey]);
            if ($existing) return (int)$existing['order_id'];
        }
        if (!$e instanceof DomainException) error_log('iFragrance checkout failed: ' . $e->getMessage());
        return $e instanceof DomainException ? $e->getMessage() : 'Pesanan belum dapat dibuat. Periksa kembali stok dan coba lagi.';
    }
}

function restore_stock(int $oid): void {
    q('UPDATE products p JOIN order_items oi ON oi.product_id=p.product_id SET p.stock = p.stock + oi.quantity WHERE oi.order_id=?', [$oid]);
}
function cancel_order(int $oid, string $to, string $note): bool {
    $pdo = db();
    try {
        $pdo->beginTransaction();
        $o = one('SELECT status, voucher_code FROM orders WHERE order_id=? FOR UPDATE', [$oid]);
        if (!$o || $o['status'] !== 'pending') { $pdo->commit(); return false; }
        q('UPDATE orders SET status=? WHERE order_id=?', [$to, $oid]);
        q("UPDATE payments SET status=? WHERE order_id=? AND status<>'success'", [$to === 'expired' ? 'expired' : 'failed', $oid]);
        restore_stock($oid);
        if (!empty($o['voucher_code'])) q('UPDATE vouchers SET used_count = GREATEST(used_count - 1, 0) WHERE code=?', [$o['voucher_code']]);
        log_status($oid, $to, $note);
        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}
function expire_orders(): int {
    $rows = all("SELECT order_id FROM orders WHERE status='pending' AND expires_at IS NOT NULL AND expires_at<=? ORDER BY expires_at LIMIT 100", [date('Y-m-d H:i:s')]);
    $changed = 0;
    foreach ($rows as $row) if (cancel_order((int)$row['order_id'], 'expired', 'Batas waktu pembayaran habis')) $changed++;
    return $changed;
}

function payment_submission_schema_ready(): bool {
    static $ready = null;
    if ($ready !== null) return $ready;
    $required = ['payer_name', 'payer_provider', 'submitted_amount', 'transaction_reference', 'transaction_at', 'proof_file', 'proof_mime', 'submitted_at', 'confirmation_mode'];
    $present = array_column(all("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='payments'"), 'COLUMN_NAME');
    return $ready = count(array_diff($required, $present)) === 0;
}

function get_order(int $oid, ?int $uid = null): ?array {
    $o = one('SELECT o.*, u.name uname, u.email, p.method pay_method, p.status pay_status, p.paid_at, p.confirmation_mode FROM orders o JOIN users u ON u.user_id=o.user_id LEFT JOIN payments p ON p.order_id=o.order_id WHERE o.order_id=?' . ($uid ? ' AND o.user_id=?' : ''), $uid ? [$oid, $uid] : [$oid]);
    if (!$o) return null;
    $o['items'] = all('SELECT oi.*, oi.product_name name, oi.product_brand brand, oi.product_size_ml size_ml, pr.color, pr.image FROM order_items oi JOIN products pr ON pr.product_id=oi.product_id WHERE oi.order_id=?', [$oid]);
    $o['discount'] = (float)($o['discount'] ?? 0);
    $o['subtotal'] = $o['total_price'] - $o['shipping_cost'] + $o['discount'];
    return $o;
}
function set_order_status(int $oid, string $status, string $note = '', array $extra = []): bool {
    $from = ['packed'=>'paid','shipped'=>'packed','completed'=>'shipped'][$status] ?? null;
    if (!$from) return false;
    $pdo = db();
    $pdo->beginTransaction();
    try {
        if ($status === 'shipped') {
            $stmt = q('UPDATE orders SET status=?, courier=?, tracking_no=? WHERE order_id=? AND status=?',
                [$status, $extra['courier'], $extra['tracking_no'], $oid, $from]);
        } else {
            $stmt = q('UPDATE orders SET status=? WHERE order_id=? AND status=?', [$status, $oid, $from]);
        }
        $changed = $stmt->rowCount() === 1;
        if ($changed) log_status($oid, $status, $note);
        $pdo->commit();
        return $changed;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

// Process overdue orders before reading order or inventory state.
if (PHP_SAPI !== 'cli') expire_orders();
