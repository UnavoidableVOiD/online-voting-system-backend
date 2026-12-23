<?php
// Secrets live in secrets.local.php, which Git ignores. Copy secrets.example.php to create it.
$file = __DIR__ . '/secrets.local.php';
if (!is_file($file)) {
    http_response_code(500);
    exit('Missing backend/config/secrets.local.php');
}
return require $file;
