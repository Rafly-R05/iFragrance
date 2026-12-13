<?php
require_once __DIR__ . '/core.php';
function wish_ids(): array {
    static $ids = null; if ($ids !== null) return $ids;
    $u = user(); if (!$u) return $ids = [];
    try { return $ids = array_map('intval', array_column(all('SELECT w.product_id FROM wishlists w JOIN products p ON p.product_id=w.product_id WHERE w.user_id=? AND p.is_active=1', [$u['user_id']]), 'product_id')); }
    catch (Throwable $e) { return $ids = []; }
}
function wish_count(): int { return count(wish_ids()); }
function heart_svg(): string { return '<svg viewBox="0 0 24 24" width="18" height="18" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M12 20.5s-7.5-4.6-9.2-9.4C1.6 7.6 3.7 4.5 7 4.5c2 0 3.4 1 5 3 1.6-2 3-3 5-3 3.3 0 5.4 3.1 4.2 6.6-1.7 4.8-9.2 9.4-9.2 9.4z"/></svg>'; }
