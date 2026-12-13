<?php
declare(strict_types=1);

/**
 * Safe defaults for a local academic demo. Put machine-specific values in
 * config.local.php or environment variables; never commit real credentials.
 */
$defaults = [
    'db' => ['host'=>'localhost','port'=>3306,'name'=>'','user'=>'','pass'=>''],
    'base_url' => '',
    'store' => [
        'name'=>'iFragrance', 'email'=>'demo@ifragrance.test', 'phone'=>'DEMO',
        'free_shipping_min' => 750000,
        'shipping' => [
            'regular' => ['label' => 'Regular Delivery', 'eta' => '2-4 business days', 'cost' => 20000],
            'express' => ['label' => 'Express Delivery', 'eta' => '1-2 business days', 'cost' => 40000],
        ],
        'order_expiry_hours' => 24,
    ],
    'payment' => [
        'proof_max_bytes' => 2097152,
        'bank_transfer'=>['bank_name'=>'Bank Demo','account_number'=>'DEMO-BANK','account_name'=>'iFragrance'],
        'ewallet'=>['provider'=>'Dompet Demo','account_number'=>'DEMO-WALLET','account_name'=>'iFragrance'],
        'qris_image'=>'',
    ],
    'mail'=>['host'=>'','port'=>587,'secure'=>'tls','user'=>'','pass'=>'','from_email'=>'','from_name'=>'iFragrance'],
    'whatsapp'=>['fonnte_token'=>''],
    'auth'=>['demo_otp'=>true],
    'notifications_enabled'=>false,
];

$localPath = __DIR__ . '/config.local.php';
$local = is_file($localPath) ? require $localPath : [];
if (!is_array($local)) $local = [];
$merge = static function (array $base, array $overrides) use (&$merge): array {
    foreach ($overrides as $key => $value) {
        $base[$key] = (isset($base[$key]) && is_array($base[$key]) && is_array($value))
            ? $merge($base[$key], $value) : $value;
    }
    return $base;
};
$cfg = $merge($defaults, $local);
$env = static function (string $name, $fallback) {
    $value = getenv($name);
    return $value === false ? $fallback : $value;
};
$cfg['db']['host'] = $env('IFRAGRANCE_DB_HOST', $cfg['db']['host']);
$cfg['db']['port'] = (int)$env('IFRAGRANCE_DB_PORT', $cfg['db']['port']);
$cfg['db']['name'] = $env('IFRAGRANCE_DB_NAME', $cfg['db']['name']);
$cfg['db']['user'] = $env('IFRAGRANCE_DB_USER', $cfg['db']['user']);
$cfg['db']['pass'] = $env('IFRAGRANCE_DB_PASS', $cfg['db']['pass']);
$cfg['base_url'] = $env('IFRAGRANCE_BASE_URL', $cfg['base_url']);
$cfg['auth']['demo_otp'] = filter_var($env('IFRAGRANCE_DEMO_OTP', $cfg['auth']['demo_otp']), FILTER_VALIDATE_BOOLEAN);
$cfg['notifications_enabled'] = filter_var($env('IFRAGRANCE_ENABLE_NOTIFICATIONS', $cfg['notifications_enabled']), FILTER_VALIDATE_BOOLEAN);
$cfg['mail']['host'] = $env('IFRAGRANCE_MAIL_HOST', $cfg['mail']['host']);
$cfg['mail']['port'] = (int)$env('IFRAGRANCE_MAIL_PORT', $cfg['mail']['port']);
$cfg['mail']['secure'] = $env('IFRAGRANCE_MAIL_SECURE', $cfg['mail']['secure']);
$cfg['mail']['user'] = $env('IFRAGRANCE_MAIL_USER', $cfg['mail']['user']);
$cfg['mail']['pass'] = $env('IFRAGRANCE_MAIL_PASS', $cfg['mail']['pass']);
$cfg['mail']['from_email'] = $env('IFRAGRANCE_MAIL_FROM', $cfg['mail']['from_email']);
$cfg['whatsapp']['fonnte_token'] = $env('IFRAGRANCE_FONNTE_TOKEN', $cfg['whatsapp']['fonnte_token']);
if ($cfg['base_url'] !== '' && (!filter_var($cfg['base_url'], FILTER_VALIDATE_URL) || !in_array(parse_url($cfg['base_url'], PHP_URL_SCHEME), ['http','https'], true))) {
    throw new RuntimeException('Isi base_url lengkap dengan https:// atau biarkan kosong.');
}

$secret = (string)$env('IFRAGRANCE_APP_SECRET', $cfg['secret'] ?? '');
if ($secret === '') {
    $storage = dirname(__DIR__) . '/storage';
    if (!is_dir($storage) && !@mkdir($storage, 0700, true) && !is_dir($storage)) {
        throw new RuntimeException('Penyimpanan aplikasi tidak dapat disiapkan.');
    }
    $keyFile = $storage . '/app.secret';
    if (is_file($keyFile)) {
        $secret = trim((string)file_get_contents($keyFile));
    } else {
        $candidate = bin2hex(random_bytes(32));
        $handle = @fopen($keyFile, 'x');
        if ($handle !== false) {
            fwrite($handle, $candidate);
            fclose($handle);
            $secret = $candidate;
        } elseif (is_file($keyFile)) {
            $secret = trim((string)file_get_contents($keyFile));
        }
    }
}
if (strlen($secret) < 32) throw new RuntimeException('Set IFRAGRANCE_APP_SECRET minimal 32 karakter di config/config.local.php.');
$cfg['secret'] = $secret;

return $cfg;
