<?php
// Dipanggil otomatis oleh panel admin untuk memberi tahu pesanan baru yang sudah dibayar.
require_once __DIR__ . '/../includes/orders.php'; header('Content-Type: application/json');
$a = user(); if (!$a || $a['role'] !== 'admin') { http_response_code(403); echo '{"ok":false}'; exit; }
$paidSet = "status IN ('paid','packed','shipped','completed')";
$last = one("SELECT o.order_id, o.invoice_no, o.total_price, u.name FROM orders o JOIN users u ON u.user_id=o.user_id WHERE o.$paidSet ORDER BY o.order_id DESC LIMIT 1");
echo json_encode(['ok' => true, 'to_pack' => (int)one("SELECT COUNT(*) c FROM orders WHERE status='paid'")['c'], 'pending' => (int)one("SELECT COUNT(*) c FROM orders WHERE status='pending'")['c'],
    'latest_paid' => (int)($last['order_id'] ?? 0), 'latest_invoice' => $last['invoice_no'] ?? '', 'latest_name' => $last['name'] ?? '', 'latest_total' => $last ? rp($last['total_price']) : '']);
