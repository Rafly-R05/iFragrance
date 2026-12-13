<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/includes/orders.php';
try {
    $count = expire_orders();
    fwrite(STDOUT, 'Kedaluwarsa ditangani: ' . $count . PHP_EOL);
} catch (Throwable $e) {
    error_log('iFragrance order expiry failed: ' . $e->getMessage());
    fwrite(STDERR, "Pemeriksaan kedaluwarsa gagal. Periksa konfigurasi dan log PHP.\n");
    exit(1);
}
