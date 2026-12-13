<?php
require_once __DIR__ . '/core.php';

function invoice_url(array $o): string {
    $sig = hash_hmac('sha256', (string)$o['invoice_no'], (string)cfg('secret'));
    return base_url('invoice.php?no=' . urlencode($o['invoice_no']) . '&key=' . $sig);
}

function invoice_html(array $o, bool $forEmail = false): string {
    $rows = '';
    foreach ($o['items'] as $it) {
        $rows .= '<tr><td style="padding:10px 0;border-bottom:1px solid #eadfce">' . e($it['name']) . ' <span style="color:#8a8174">(' . (int)$it['size_ml'] . ' ml)</span></td>'
              . '<td style="padding:10px 0;border-bottom:1px solid #eadfce;text-align:center">' . (int)$it['quantity'] . '</td>'
              . '<td style="padding:10px 0;border-bottom:1px solid #eadfce;text-align:right">' . rp($it['price']) . '</td>'
              . '<td style="padding:10px 0;border-bottom:1px solid #eadfce;text-align:right">' . rp($it['price'] * $it['quantity']) . '</td></tr>';
    }
    $paid = ($o['pay_status'] ?? '') === 'success';
    $method = strtoupper(str_replace('_', ' ', $o['pay_method'] ?? '-'));
    return '<div style="font-family:Georgia,serif;max-width:640px;margin:auto;background:#fbf7f0;color:#151a18;padding:32px;border:1px solid #eadfce">'
      . '<table width="100%"><tr><td><div style="font-size:30px;color:#1b3329">iFragrance</div><div style="color:#b08d4c;font-size:12px;letter-spacing:1px">FIND YOUR SIGNATURE SCENT</div></td>'
      . '<td style="text-align:right;font-family:Arial,sans-serif;font-size:13px"><b>INVOICE</b><br>' . e($o['invoice_no']) . '<br>' . e(date('d M Y H:i', strtotime($o['order_date']))) . '</td></tr></table>'
      . '<p style="font-family:Arial,sans-serif;font-size:14px;margin:24px 0 4px">Halo <b>' . e($o['recipient_name']) . '</b>, terima kasih sudah berbelanja. Pembayaran Anda ' . ($paid ? (($o['confirmation_mode'] ?? '') === 'demo_auto' ? '<b style="color:#1b3329">tercatat melalui konfirmasi otomatis</b>' : '<b style="color:#1b3329">sudah kami terima</b>') : 'belum lunas') . '.</p>'
      . '<div class="invoice-scroll"><table class="invoice-lines" width="100%" style="font-family:Arial,sans-serif;font-size:14px;border-collapse:collapse;margin-top:16px"><tr style="text-align:left;color:#8a8174;font-size:12px"><th>Produk</th><th style="text-align:center">Qty</th><th style="text-align:right">Harga</th><th style="text-align:right">Subtotal</th></tr>' . $rows . '</table></div>'
      . '<table width="100%" style="font-family:Arial,sans-serif;font-size:14px;margin-top:12px"><tr><td>Subtotal</td><td style="text-align:right">' . rp($o['subtotal']) . '</td></tr>'
      . (($o['discount'] ?? 0) > 0 ? '<tr><td>Diskon' . (!empty($o['voucher_code']) ? ' (' . e($o['voucher_code']) . ')' : '') . '</td><td style="text-align:right;color:#2f6b4a">- ' . rp($o['discount']) . '</td></tr>' : '')
      . '<tr><td>Ongkos kirim (' . e(ucfirst($o['shipping_method'])) . ')</td><td style="text-align:right">' . ($o['shipping_cost'] > 0 ? rp($o['shipping_cost']) : 'Gratis') . '</td></tr>'
      . '<tr><td style="padding-top:8px;font-size:17px"><b>Total</b></td><td style="padding-top:8px;text-align:right;font-size:17px"><b>' . rp($o['total_price']) . '</b></td></tr></table>'
      . '<p style="font-family:Arial,sans-serif;font-size:13px;color:#4a4a44;margin-top:20px"><b>Metode bayar:</b> ' . e($method) . '<br><b>Dikirim ke:</b> ' . e($o['recipient_name']) . ', ' . e($o['recipient_phone']) . '<br>' . nl2br(e($o['shipping_address'])) . '</p>'
      . ($forEmail ? '<p style="text-align:center;margin-top:24px"><a href="' . e(invoice_url($o)) . '" style="background:#1b3329;color:#fff;padding:12px 24px;border-radius:999px;text-decoration:none;font-family:Arial,sans-serif;font-size:14px">Lihat invoice online</a></p>' : '')
      . '</div>';
}

function wa_text(array $o): string {
    $l = [];
    foreach ($o['items'] as $it) $l[] = '• ' . $it['name'] . ' (' . $it['size_ml'] . 'ml) x' . $it['quantity'] . ' = ' . rp($it['price'] * $it['quantity']);
    $paymentNote = (($o['confirmation_mode'] ?? '') === 'demo_auto') ? 'pembayaran tercatat melalui konfirmasi otomatis.' : 'pembayaran Anda sudah kami terima.';
    return "*iFragrance - Invoice " . $o['invoice_no'] . "*\n\nHalo " . $o['recipient_name'] . ", " . $paymentNote . " 🎉\n\n"
        . implode("\n", $l) . (($o['discount'] ?? 0) > 0 ? "\n\nDiskon" . (!empty($o['voucher_code']) ? ' (' . $o['voucher_code'] . ')' : '') . ': -' . rp($o['discount']) : '') . "\nOngkir: " . ($o['shipping_cost'] > 0 ? rp($o['shipping_cost']) : 'Gratis') . "\n*Total: " . rp($o['total_price']) . "*\n\nInvoice lengkap:\n" . invoice_url($o)
        . "\n\nPantau pesanan: " . base_url('tracking.php?id=' . $o['order_id']);
}

function log_notif(int $oid, string $ch, string $to, string $status, string $detail = ''): void {
    q('INSERT INTO notification_logs (order_id,channel,recipient,status,detail) VALUES (?,?,?,?,?)', [$oid, $ch, $to, $status, mb_substr($detail, 0, 250)]);
}
function outbox(string $name, string $content): void {
    $d = ROOT . '/storage/outbox';
    if (!is_dir($d) && !@mkdir($d, 0700, true) && !is_dir($d)) throw new RuntimeException('Outbox is unavailable.');
    $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($name));
    if (file_put_contents($d . '/' . date('Ymd_His') . '_' . $safeName, $content, LOCK_EX) === false) throw new RuntimeException('Outbox write failed.');
}

/** SMTP client minimalis (tanpa library): SSL/TLS/STARTTLS + AUTH LOGIN. */
function smtp_send(string $to, string $subject, string $html): array {
    $m = cfg('mail');
    $host = ($m['secure'] === 'ssl' ? 'ssl://' : '') . $m['host'];
    $fp = @stream_socket_client($host . ':' . $m['port'], $en, $es, 15);
    if (!$fp) return [false, "Koneksi SMTP gagal: $es"];
    stream_set_timeout($fp, 15);
    $read = function () use ($fp) { $r = ''; while (($l = fgets($fp, 515)) !== false) { $r .= $l; if (isset($l[3]) && $l[3] === ' ') break; } return $r; };
    $cmd = function (string $c, string $ok) use ($fp, $read) { if ($c !== '') fwrite($fp, $c . "\r\n"); $r = $read(); return str_starts_with($r, $ok) ? [true, $r] : [false, trim($r)]; };
    $steps = [];
    $r = $read(); if (!str_starts_with($r, '220')) return [false, 'SMTP greeting: ' . trim($r)];
    $ehlo = 'EHLO ' . ($_SERVER['SERVER_NAME'] ?? 'localhost');
    [$ok, $x] = $cmd($ehlo, '250'); if (!$ok) return [false, $x];
    if ($m['secure'] === 'tls') {
        [$ok, $x] = $cmd('STARTTLS', '220'); if (!$ok) return [false, $x];
        if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) return [false, 'TLS gagal'];
        [$ok, $x] = $cmd($ehlo, '250'); if (!$ok) return [false, $x];
    }
    if ($m['user'] !== '') {
        [$ok, $x] = $cmd('AUTH LOGIN', '334'); if (!$ok) return [false, $x];
        [$ok, $x] = $cmd(base64_encode($m['user']), '334'); if (!$ok) return [false, $x];
        [$ok, $x] = $cmd(base64_encode($m['pass']), '235'); if (!$ok) return [false, 'Login SMTP ditolak: ' . $x];
    }
    foreach ([['MAIL FROM:<' . $m['from_email'] . '>', '250'], ['RCPT TO:<' . $to . '>', '250'], ['DATA', '354']] as [$c, $o]) { [$ok, $x] = $cmd($c, $o); if (!$ok) return [false, $x]; }
    $hdr = "From: =?UTF-8?B?" . base64_encode($m['from_name']) . "?= <{$m['from_email']}>\r\nTo: <$to>\r\nSubject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n"
         . "Date: " . date('r') . "\r\nMIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n";
    fwrite($fp, $hdr . chunk_split(base64_encode($html)) . "\r\n.\r\n");
    [$ok, $x] = $cmd('', '250');
    $cmd('QUIT', '221'); fclose($fp);
    return [$ok, $ok ? 'terkirim' : $x];
}

function wa_send(string $phone, string $text): array {
    $tok = trim((string) cfg('whatsapp.fonnte_token'));

    // Periksa token
    if ($tok === '') {
        return [false, 'Konfigurasi whatsapp.fonnte_token kosong atau tidak ditemukan'];
    }

    // Periksa ekstensi cURL
    if (!function_exists('curl_init')) {
        return [false, 'Ekstensi PHP cURL belum aktif'];
    }

    $ch = curl_init('https://api.fonnte.com/send');

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => [
            'Authorization: ' . $tok
        ],
        CURLOPT_POSTFIELDS => [
            'target' => $phone,
            'message' => $text,
            'countryCode' => '62'
        ]
    ]);

    $res = curl_exec($ch);
    $err = curl_error($ch);

    unset($ch);

    if ($res === false) {
        return [false, $err];
    }

    $j = json_decode($res, true);

    return [
        !empty($j['status']),
        $j['reason'] ?? $res
    ];
}

/** Dipanggil otomatis saat pembayaran sukses (dan oleh admin untuk kirim ulang). */
function send_invoice(int $oid): void {
    require_once __DIR__ . '/orders.php';
    $o = get_order($oid); if (!$o) return;
    $html = invoice_html($o, true);
    $subject = 'Invoice ' . $o['invoice_no'] . ' - iFragrance';
    // Email
    $notificationsEnabled = (bool)cfg('notifications_enabled', false);
    if ($notificationsEnabled && cfg('mail.host')) {
        [$ok, $msg] = smtp_send($o['email'], $subject, $html);
        log_notif($oid, 'email', $o['email'], $ok ? 'sent' : 'failed', $msg);
        if (!$ok) outbox($o['invoice_no'] . '_email-GAGAL.html', $html);
    } else {
        outbox($o['invoice_no'] . '_email.html', "<!-- To: {$o['email']} | Subject: $subject -->\n" . $html);
        log_notif($oid, 'email', $o['email'], 'simulated', 'Notifikasi tersimpan di server.');
    }
    // WhatsApp
    $phone = normalize_phone($o['recipient_phone']); $text = wa_text($o);
    [$ok, $msg] = $notificationsEnabled && trim((string)cfg('whatsapp.fonnte_token')) !== ''
        ? wa_send($phone, $text) : [false, 'Notifikasi tidak dikirim.'];
    if ($ok) log_notif($oid, 'whatsapp', $phone, 'sent', $msg);
    else { outbox($o['invoice_no'] . '_wa.txt', "To: $phone\n\n$text"); log_notif($oid, 'whatsapp', $phone, 'simulated', $msg); }
}
