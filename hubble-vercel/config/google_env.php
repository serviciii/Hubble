<?php
// Lokal: pakai config/google.php (tidak di-commit). Vercel: pakai Environment Variables.
if (is_file(__DIR__ . '/google.php')) {
    require_once __DIR__ . '/google.php';
} else {
    define('GOOGLE_CLIENT_ID', getenv('GOOGLE_CLIENT_ID') ?: '');
    define('GOOGLE_CLIENT_SECRET', getenv('GOOGLE_CLIENT_SECRET') ?: '');
    define('GOOGLE_REDIRECT_URI', getenv('GOOGLE_REDIRECT_URI') ?: '');
}
