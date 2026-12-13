<?php
// Saran pencarian cepat untuk kotak Search di header.
require_once __DIR__ . '/../includes/core.php';
header('Content-Type: application/json; charset=utf-8');
$q = trim(get('q'));
if (mb_strlen($q) < 2) { echo '[]'; exit; }
$like = '%' . addcslashes($q, '%_\\') . '%'; $start = addcslashes($q, '%_\\') . '%';
$rows = all('SELECT product_id,name,brand,price,color,image,family,stock FROM products WHERE is_active=1 AND (name LIKE ? OR brand LIKE ? OR family LIKE ? OR top_notes LIKE ? OR middle_notes LIKE ? OR base_notes LIKE ?)
             ORDER BY (name LIKE ?) DESC, (stock>0) DESC, name LIMIT 6', [$like, $like, $like, $like, $like, $like, $start]);
echo json_encode(array_map(fn($p) => ['name' => $p['name'], 'brand' => $p['brand'], 'family' => $p['family'], 'price' => rp($p['price']), 'color' => $p['color'], 'soldout' => $p['stock'] < 1,
    'img' => $p['image'] ? base_url('uploads/products/' . $p['image']) : null, 'url' => base_url('product.php?id=' . $p['product_id'])], $rows), JSON_UNESCAPED_UNICODE);
