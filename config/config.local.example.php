<?php
// Salin menjadi config.local.php lalu isi sesuai lingkungan.
return [
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'ifragrance',
        'user' => 'root',
        'pass' => '',
    ],
    'base_url' => 'http://localhost/iFragrance-web',
    'notifications_enabled' => false,
    'mail' => [
        'host' => '',
        'port' => 465,
        'secure' => 'ssl',
        'user' => '',
        'pass' => '',
        'from_email' => '',
        'from_name' => 'iFragrance',
    ],
    'whatsapp' => [
        'fonnte_token' => '',
    ],
];
