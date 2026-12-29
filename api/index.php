<?php
// Router untuk Vercel: semua request halaman masuk lewat sini.
$__root = dirname(__DIR__);
$__path = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
if ($__path === '') {
    $__path = 'index.php';
}

$__boleh = '#^((index|dashboard)\.php|(auth|akun|moderator|peserta|notulis|proses)/[a-z0-9-]+\.php)$#';
if (!preg_match($__boleh, $__path) || !is_file("$__root/$__path")) {
    http_response_code(404);
    exit('404 - Halaman tidak ditemukan');
}

$_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = "/$__path";
chdir(dirname("$__root/$__path"));
require "$__root/$__path";
