<?php
require_once __DIR__ . '/orders.php';
require_once __DIR__ . '/payment_upload.php';

function demo_payment_methods(): array {
    return [
        'bank_transfer' => 'Transfer bank',
        'ewallet' => 'E-Wallet',
        'qris' => 'QRIS',
    ];
}

function payment_amount_cents(string $value): ?int {
    if (!preg_match('/\A(\d{1,10})(?:\.(\d{1,2}))?\z/', $value, $m)) return null;
    return ((int)$m[1] * 100) + (int)str_pad($m[2] ?? '', 2, '0');
}

function payment_datetime_mysql(string $value): string {
    $tz = new DateTimeZone('Asia/Jakarta');
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value, $tz);
    $errors = DateTimeImmutable::getLastErrors();
    if (!$dt || ($errors && ($errors['warning_count'] || $errors['error_count'])) || $dt->format('Y-m-d\TH:i') !== $value) {
        throw new DomainException('Isi tanggal dan waktu transaksi dengan benar.');
    }
    if ($dt->getTimestamp() > time() + 300) throw new DomainException('Waktu transaksi tidak boleh berada di masa depan.');
    return $dt->format('Y-m-d H:i:s');
}

/**
 * Demonstration only: accepts a submitted form and marks its payment successful.
 * It does not check a bank, wallet, QRIS provider, or actual receipt of funds.
 */
function submit_demo_payment(int $orderId, int $userId, array $data, array $upload): array {
    if (!payment_submission_schema_ready()) throw new DomainException('Fitur konfirmasi pembayaran belum disiapkan. Hubungi admin untuk menjalankan migrasi.');

    $methods = demo_payment_methods();
    $method = (string)($data['method'] ?? '');
    if (!isset($methods[$method])) throw new DomainException('Pilih metode pembayaran yang tersedia.');

    $payer = trim((string)($data['payer_name'] ?? ''));
    $provider = trim((string)($data['payer_provider'] ?? ''));
    $amountText = trim((string)($data['amount'] ?? ''));
    $reference = trim((string)($data['transaction_reference'] ?? ''));
    if ($payer === '' || mb_strlen($payer) > 100) throw new DomainException('Nama pemilik rekening atau akun wajib diisi (maksimal 100 karakter).');
    if ($method === 'bank_transfer') {
        if ($provider === 'other') {
            $provider = mb_strtoupper(trim((string)($data['payer_provider_other'] ?? '')), 'UTF-8');
        } else {
            $allowedBanks = ['BCA', 'BRI', 'MANDIRI'];
            if (!in_array($provider, $allowedBanks, true)) throw new DomainException('Pilih BCA, BRI, MANDIRI, atau isi nama bank lainnya.');
        }
        if ($provider === '' || mb_strlen($provider) > 60) throw new DomainException('Nama bank wajib diisi (maksimal 60 karakter).');
    } elseif ($method === 'ewallet') {
        if ($provider === 'other') {
            $provider = mb_strtoupper(trim((string)($data['payer_provider_other'] ?? '')), 'UTF-8');
        } else {
            $allowedWallets = ['GoPay', 'OVO', 'DANA'];
            if (!in_array($provider, $allowedWallets, true)) throw new DomainException('Pilih GoPay, OVO, DANA, atau isi penyedia E-Wallet lainnya.');
        }
        if ($provider === '' || mb_strlen($provider) > 60) throw new DomainException('Penyedia E-Wallet wajib diisi (maksimal 60 karakter).');
    } else {
        // QRIS can be scanned with any banking or wallet application.
        $provider = '';
    }
    if (mb_strlen($reference) > 100) throw new DomainException('Nomor referensi transaksi maksimal 100 karakter.');
    $amountCents = payment_amount_cents($amountText);
    if ($amountCents === null) throw new DomainException('Isi nominal transaksi dengan angka yang valid.');
    $transactionAt = payment_datetime_mysql((string)($data['transaction_at'] ?? ''));

    $proof = save_payment_proof($upload);
    $pdo = db();
    $expired = false;
    try {
        $pdo->beginTransaction();
        $order = one('SELECT order_id,status,total_price,expires_at FROM orders WHERE order_id=? AND user_id=? FOR UPDATE', [$orderId, $userId]);
        if (!$order) throw new DomainException('Pesanan tidak ditemukan.');
        if ($order['status'] !== 'pending') throw new DomainException('Pesanan ini tidak lagi menunggu pembayaran.');

        $payment = one('SELECT status FROM payments WHERE order_id=? FOR UPDATE', [$orderId]);
        if (!$payment || $payment['status'] !== 'pending') throw new DomainException('Pembayaran untuk pesanan ini sudah diproses.');
        if (!empty($order['expires_at']) && strtotime($order['expires_at']) <= time()) {
            $expired = true;
            throw new DomainException('Batas waktu pembayaran sudah habis. Pesanan akan dibatalkan dan stok dikembalikan.');
        }

        $expectedCents = payment_amount_cents(number_format((float)$order['total_price'], 2, '.', ''));
        if ($expectedCents === null || $amountCents !== $expectedCents) {
            throw new DomainException('Nominal transaksi harus sama dengan total pesanan (' . rp($order['total_price']) . ').');
        }

        q("UPDATE payments SET method=?,status='success',paid_at=NOW(),payer_name=?,payer_provider=?,submitted_amount=?,transaction_reference=?,transaction_at=?,proof_file=?,proof_mime=?,submitted_at=NOW(),confirmation_mode='demo_auto' WHERE order_id=? AND status='pending'",
            [$method, $payer, $provider !== '' ? $provider : null, number_format($amountCents / 100, 2, '.', ''), $reference !== '' ? $reference : null, $transactionAt, $proof['name'], $proof['mime'], $orderId]);
        $changed = q("UPDATE orders SET status='paid' WHERE order_id=? AND status='pending'", [$orderId])->rowCount();
        if ($changed !== 1) throw new DomainException('Status pesanan berubah saat pembayaran dikirim. Muat ulang halaman pesanan.');
        log_status($orderId, 'paid', 'Konfirmasi pembayaran dicatat otomatis setelah formulir dan bukti diunggah.');
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        delete_payment_proof($proof['name']);
        if ($expired) {
            cancel_order($orderId, 'expired', 'Batas waktu pembayaran habis');
            throw new DomainException('Batas waktu pembayaran sudah habis. Pesanan dibatalkan dan stok dikembalikan.');
        }
        throw $e;
    }

    $notificationWarning = false;
    try { send_invoice($orderId); } catch (Throwable $e) { $notificationWarning = true; }
    return ['notification_warning' => $notificationWarning];
}
