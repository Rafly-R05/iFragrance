<?php
require_once __DIR__ . '/../includes/auth_helpers.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['ok' => false, 'error' => 'Metode tidak didukung.']); exit; }
csrf_check();
$purpose = post('purpose'); $email = strtolower(post('email'));
if (!in_array($purpose, ['register', 'reset'], true) || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
    http_response_code(422); echo json_encode(['ok' => false, 'error' => 'Periksa alamat email dan coba lagi.']); exit;
}
$ipKey = 'otp-ip|' . $purpose . '|' . client_ip(); $emailKey = 'otp-email|' . $purpose . '|' . $email;
$wait = max(rl_wait($ipKey, 5, 600), rl_wait($emailKey, 3, 600));
if ($wait > 0) { http_response_code(429); echo json_encode(['ok' => false, 'error' => rl_message($wait)]); exit; }
if (!cfg('auth.demo_otp', false)) {
    http_response_code(503); echo json_encode(['ok' => false, 'error' => 'Pengiriman OTP belum dikonfigurasi. Mode aman ini tidak mengirim email atau WhatsApp.']); exit;
}
if ($purpose === 'register' && one('SELECT 1 FROM users WHERE email=?', [$email])) {
    rl_fail($ipKey, 600); rl_fail($emailKey, 600);
    http_response_code(409); echo json_encode(['ok' => false, 'error' => 'Email sudah terdaftar. Silakan log in.']); exit;
}
try {
    $code = otp_issue($purpose, $email);
    rl_fail($ipKey, 600); rl_fail($emailKey, 600);
    echo json_encode(['ok' => true, 'demo_code' => $code, 'message' => 'Kode berlaku 10 menit dan dapat dipakai satu kali.']);
} catch (Throwable $e) {
    error_log('iFragrance OTP issue failed: ' . $e->getMessage());
    http_response_code(503); echo json_encode(['ok' => false, 'error' => 'Kode OTP belum dapat dibuat. Coba lagi sebentar lagi.']);
}
