<?php
require_once __DIR__ . '/includes/core.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Metode tidak didukung.'); }
csrf_check();
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy(); session_start(); session_regenerate_id(true);
flash('ok', 'Anda sudah keluar.'); redirect('index.php');
