<?php
require_once __DIR__ . '/core.php';
function voucher_find(string $code): ?array { return $code === '' ? null : one('SELECT * FROM vouchers WHERE code=?', [strtoupper(trim($code))]); }
/** @return array [diskon(float), error|null] */
function voucher_calc(?array $v, float $sub): array {
    if (!$v || !$v['is_active']) return [0, 'Kode voucher tidak valid.'];
    if ($v['expires_at'] && $v['expires_at'] < date('Y-m-d')) return [0, 'Voucher sudah kedaluwarsa.'];
    if ($v['quota'] !== null && (int)$v['used_count'] >= (int)$v['quota']) return [0, 'Kuota voucher sudah habis.'];
    if ($sub < (float)$v['min_subtotal']) return [0, 'Minimal belanja ' . rp($v['min_subtotal']) . ' untuk voucher ini.'];
    $d = $v['type'] === 'percent' ? $sub * (float)$v['value'] / 100 : (float)$v['value'];
    if ($v['type'] === 'percent' && $v['max_discount'] !== null) $d = min($d, (float)$v['max_discount']);
    return [round(min($d, $sub)), null];
}
function voucher_label(array $v): string { return $v['type'] === 'percent' ? rtrim(rtrim(number_format((float)$v['value'], 2, '.', ''), '0'), '.') . '%' : rp($v['value']); }
