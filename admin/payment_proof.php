<?php
require_once __DIR__ . '/../includes/payment_upload.php';
require_once __DIR__ . '/../includes/orders.php';
require_admin();

if (!payment_submission_schema_ready()) { http_response_code(404); exit('Bukti tidak ditemukan.'); }
$orderId = (int)get('id');
$row = one('SELECT proof_file,proof_mime FROM payments WHERE order_id=?', [$orderId]);
$path = $row && $row['proof_file'] ? payment_proof_path((string)$row['proof_file']) : null;
$allowedMime = ['image/jpeg', 'image/png', 'image/webp'];
if (!$path || !in_array((string)$row['proof_mime'], $allowedMime, true)) { http_response_code(404); exit('Bukti tidak ditemukan.'); }

header('Content-Type: ' . $row['proof_mime']);
header('Content-Length: ' . (string)filesize($path));
header('Content-Disposition: inline; filename="bukti-pembayaran.' . pathinfo($path, PATHINFO_EXTENSION) . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');
readfile($path);
