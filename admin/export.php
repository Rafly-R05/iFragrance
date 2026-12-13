<?php
require_once __DIR__ . '/../includes/orders.php'; require_admin();
$type = get('type'); $out = [];
if ($type === 'orders') {
    $out[] = ['Invoice', 'Tanggal', 'Customer', 'Email', 'WhatsApp penerima', 'Status', 'Subtotal', 'Diskon', 'Kode voucher', 'Ongkir', 'Total', 'Metode bayar', 'Status bayar', 'Kurir', 'Resi'];
    foreach (all('SELECT o.*, u.name uname, u.email, p.method pm, p.status ps FROM orders o JOIN users u ON u.user_id=o.user_id LEFT JOIN payments p ON p.order_id=o.order_id ORDER BY o.order_id DESC') as $o)
        $out[] = [$o['invoice_no'], $o['order_date'], $o['uname'], $o['email'], $o['recipient_phone'], $o['status'], $o['total_price'] - $o['shipping_cost'] + $o['discount'], $o['discount'], $o['voucher_code'], $o['shipping_cost'], $o['total_price'], $o['pm'], $o['ps'], $o['courier'], $o['tracking_no']];
} elseif ($type === 'products') {
    $out[] = ['ID', 'Nama', 'Brand', 'Ukuran (ml)', 'Harga', 'Stok', 'Family', 'Kategori', 'Top notes', 'Middle notes', 'Base notes', 'Aktif'];
    foreach (all('SELECT p.*, (SELECT GROUP_CONCAT(c.name SEPARATOR ", ") FROM product_categories pc JOIN categories c ON c.category_id=pc.category_id WHERE pc.product_id=p.product_id) cats FROM products p ORDER BY p.product_id') as $p)
        $out[] = [$p['product_id'], $p['name'], $p['brand'], $p['size_ml'], $p['price'], $p['stock'], $p['family'], $p['cats'], $p['top_notes'], $p['middle_notes'], $p['base_notes'], $p['is_active'] ? 'ya' : 'tidak'];
} elseif ($type === 'customers') {
    $out[] = ['ID', 'Nama', 'Email', 'WhatsApp', 'Role', 'Jumlah pesanan', 'Total belanja', 'Bergabung'];
    foreach (all("SELECT u.*, COALESCE(s.n,0) n, COALESCE(s.spent,0) spent FROM users u LEFT JOIN (SELECT user_id, COUNT(*) n, SUM(CASE WHEN status IN ('paid','packed','shipped','completed') THEN total_price ELSE 0 END) spent FROM orders GROUP BY user_id) s ON s.user_id=u.user_id ORDER BY u.user_id") as $u)
        $out[] = [$u['user_id'], $u['name'], $u['email'], $u['phone'], $u['role'], $u['n'], $u['spent'], $u['created_at']];
} else { http_response_code(404); exit('Jenis export tidak dikenal.'); }
header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="ifragrance-' . $type . '-' . date('Ymd') . '.csv"');
echo "\xEF\xBB\xBF"; $f = fopen('php://output', 'w');
foreach ($out as $row) fputcsv($f, array_map(fn($c) => is_string($c) && preg_match('/^[=+\-@]/', $c) ? "'" . $c : $c, $row), ';', '"', '');
fclose($f);
